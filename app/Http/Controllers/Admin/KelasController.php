<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KelasController extends Controller
{
    public function index(Request $request): Response
    {
        $kelas = Kelas::query()
            ->withCount([
                'siswa',
                'siswa as siswa_aktif_count' => fn ($q) => $q->where('aktif', true),
                // jumlah mapel di semester yang sedang aktif
                'mapel as mapel_count' => fn ($q) => $q->whereHas('semester', fn ($s) => $s->where('aktif', true)),
            ])
            ->when($request->search, fn ($q, $s) => $q->where('nama', 'like', "%{$s}%"))
            ->orderBy('nama')
            ->get()
            ->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'siswa_total' => $k->siswa_count,
                'siswa_aktif' => $k->siswa_aktif_count,
                'mapel' => $k->mapel_count,
            ]);

        return Inertia::render('Admin/Kelas/Index', [
            'kelas' => $kelas,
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

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['nama' => trim((string) $request->input('nama'))]);
        $data = $request->validate($this->aturan());

        Kelas::create($data);

        return redirect()->route('admin.kelas.index')
            ->with('success', "Kelas {$data['nama']} berhasil ditambahkan.");
    }

    public function edit(Kelas $kelas): Response
    {
        return Inertia::render('Admin/Kelas/Form', [
            'kelas' => ['id' => $kelas->id, 'nama' => $kelas->nama],
        ]);
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $request->merge(['nama' => trim((string) $request->input('nama'))]);
        $data = $request->validate($this->aturan($kelas));

        $kelas->update($data);

        return redirect()->route('admin.kelas.index')
            ->with('success', "Kelas {$data['nama']} berhasil diperbarui.");
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        // Kelas yang masih dipakai tidak boleh dihapus, supaya riwayat tidak hilang
        $dipakai = [];
        foreach ([
            'siswa' => $kelas->siswa()->count(),
            'mapel' => $kelas->mapel()->count(),
            'materi' => $kelas->materi()->count(),
            'tugas' => $kelas->tugas()->count(),
            'ujian' => $kelas->ujian()->count(),
            'catatan absensi' => Absensi::where('kelas_id', $kelas->id)->count(),
        ] as $nama => $jumlah) {
            if ($jumlah > 0) {
                $dipakai[] = "{$jumlah} {$nama}";
            }
        }

        if ($dipakai) {
            return back()->with(
                'error',
                "Kelas {$kelas->nama} tidak bisa dihapus karena masih dipakai: " . implode(', ', $dipakai) . '.'
            );
        }

        $nama = $kelas->nama;
        $kelas->delete();

        return back()->with('success', "Kelas {$nama} berhasil dihapus.");
    }

    private function aturan(?Kelas $kelas = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:30', Rule::unique('kelas', 'nama')->ignore($kelas?->id)],
        ];
    }
}
