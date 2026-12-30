<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\UndanganController;
use App\Http\Requests\Admin\SiswaRequest;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\KelolaSiswa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SiswaController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Siswa/Index', [
            'siswa' => $this->daftarSiswa($request),
            'kelas' => $this->kelasList(),
            'filters' => $request->only('search', 'kelas_id', 'status'),
            'ringkas' => [
                'total' => Siswa::count(),
                'laki' => Siswa::where('jenis_kelamin', 'L')->count(),
                'perempuan' => Siswa::where('jenis_kelamin', 'P')->count(),
                'kelas' => Kelas::count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Siswa/Create', [
            'kelas' => $this->kelasList(),
        ]);
    }

    public function store(SiswaRequest $request, KelolaSiswa $kelola): RedirectResponse
    {
        $siswa = $kelola->tambah($request->validated(), $request->file('foto'));

        return app(UndanganController::class)->untukSiswa($siswa);
    }

    public function edit(Siswa $siswa): Response
    {
        $siswa->load('user:id,name');

        return Inertia::render('Admin/Siswa/Edit', [
            'siswa' => [
                ...$siswa->only(
                    'id', 'nis', 'jenis_kelamin', 'kelas_id', 'tempat_lahir',
                    'nama_wali', 'hp_wali', 'alamat', 'aktif'
                ),
                'nama' => $siswa->user->name,
                'tanggal_lahir' => $siswa->tanggal_lahir?->format('Y-m-d'),
                'foto_url' => $this->fotoUrl($siswa->foto),
            ],
            'kelas' => $this->kelasList(),
        ]);
    }

    public function update(SiswaRequest $request, Siswa $siswa, KelolaSiswa $kelola): RedirectResponse
    {
        $data = $request->validated();

        $kelola->ubah(
            $siswa,
            $data,
            $request->file('foto'),
            $request->boolean('hapus_foto'),
            $request->boolean('aktif', $siswa->aktif)
        );

        return redirect()->route('admin.siswa.index')
            ->with('success', "Data {$data['nama']} berhasil diperbarui.");
    }

    public function status(Siswa $siswa): RedirectResponse
    {
        $siswa->update(['aktif' => ! $siswa->aktif]);
        $keterangan = $siswa->aktif ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('success', "{$siswa->user->name} {$keterangan}.");
    }

    public function destroy(Siswa $siswa, KelolaSiswa $kelola): RedirectResponse
    {
        $nama = $siswa->user->name;

        // Siswa yang sudah punya riwayat tidak boleh dihapus, cukup dinonaktifkan
        if ($this->punyaRiwayat($siswa)) {
            return back()->with('error', "{$nama} sudah punya riwayat absensi atau nilai, jadi tidak bisa dihapus. Nonaktifkan saja.");
        }

        $kelola->hapus($siswa);

        return back()->with('success', "Siswa {$nama} berhasil dihapus.");
    }

    private function daftarSiswa(Request $request): LengthAwarePaginator
    {
        return Siswa::query()
            ->with(['user:id,name,wajib_ganti_password', 'kelas:id,nama'])
            ->when($request->search, function ($q, $s) {
                $q->where(function ($q) use ($s) {
                    $q->where('nis', 'like', "%{$s}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%"));
                });
            })
            ->when($request->kelas_id, fn ($q, $k) => $q->where('kelas_id', $k))
            ->when($request->status, fn ($q, $s) => $q->where('aktif', $s === 'aktif'))
            ->orderBy('nis')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Siswa $s) => [
                'id' => $s->id,
                'nis' => $s->nis,
                'nama' => $s->user->name,
                'kelas' => $s->kelas->nama,
                'jenis_kelamin' => $s->jenis_kelamin,
                'aktif' => $s->aktif,
                'punya_akun' => ! $s->user->wajib_ganti_password,
                'foto_url' => $this->fotoUrl($s->foto),
            ]);
    }

    private function punyaRiwayat(Siswa $siswa): bool
    {
        return $siswa->absensi()->exists()
            || $siswa->pengumpulanTugas()->exists()
            || $siswa->percobaanUjian()->exists();
    }

    private function kelasList(): Collection
    {
        return Kelas::orderBy('nama')->get(['id', 'nama']);
    }

    private function fotoUrl(?string $path): ?string
    {
        return $path ? asset('storage/' . $path) : null;
    }
}