<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelasRequest;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class KelasController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Kelas/Index', [
            'kelas' => $this->daftarKelas($request->search),
            'filters' => $request->only('search'),
            'ringkas' => [
                'total' => Kelas::count(),
                'siswa_aktif' => Siswa::where('aktif', true)->count(),
                'kosong' => Kelas::doesntHave('siswa')->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Kelas/Form');
    }

    public function store(KelasRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Kelas::create($data);

        return redirect()->route('admin.kelas.index')
            ->with('success', "Kelas {$data['nama']} berhasil ditambahkan.");
    }

    public function edit(Kelas $kelas): Response
    {
        return Inertia::render('Admin/Kelas/Form', [
            'kelas' => $kelas->only('id', 'nama'),
        ]);
    }

    public function update(KelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validated();

        $kelas->update($data);

        return redirect()->route('admin.kelas.index')
            ->with('success', "Kelas {$data['nama']} berhasil diperbarui.");
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        // Kelas yang masih dipakai tidak boleh dihapus, supaya riwayat tidak hilang
        if ($dipakai = $this->pemakaian($kelas)) {
            return back()->with('error', "Kelas {$kelas->nama} tidak bisa dihapus karena masih dipakai: {$dipakai}.");
        }

        $kelas->delete();

        return back()->with('success', "Kelas {$kelas->nama} berhasil dihapus.");
    }

    private function daftarKelas(?string $cari): Collection
    {
        return Kelas::query()
            ->withCount([
                'siswa',
                'siswa as siswa_aktif_count' => fn ($q) => $q->where('aktif', true),
                // Jumlah mapel di semester yang sedang aktif
                'mapel as mapel_count' => fn ($q) => $q->whereHas('semester', fn ($s) => $s->where('aktif', true)),
            ])
            ->when($cari, fn ($q, $s) => $q->where('nama', 'like', "%{$s}%"))
            ->orderBy('nama')
            ->get()
            ->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'siswa_total' => $k->siswa_count,
                'siswa_aktif' => $k->siswa_aktif_count,
                'mapel' => $k->mapel_count,
            ]);
    }

    // Contoh hasil: "30 siswa, 4 mapel". Kosong berarti aman dihapus.
    private function pemakaian(Kelas $kelas): string
    {
        return collect([
            'siswa' => $kelas->siswa()->count(),
            'mapel' => $kelas->mapel()->count(),
            'materi' => $kelas->materi()->count(),
            'tugas' => $kelas->tugas()->count(),
            'ujian' => $kelas->ujian()->count(),
            'catatan absensi' => Absensi::where('kelas_id', $kelas->id)->count(),
        ])
            ->filter()
            ->map(fn (int $jumlah, string $nama) => "{$jumlah} {$nama}")
            ->implode(', ');
    }
}