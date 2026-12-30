<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAbsensi;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Services\DaftarAbsensi;
use App\Services\DaftarSemester;
use App\Services\SimpanAbsensi;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class AbsensiController extends Controller
{
    // Daftar kelas dan mapel yang diajar
    public function index(Request $request, DaftarAbsensi $daftar, DaftarSemester $semester): Response
    {
        $semesterList = $semester->semua();
        $semesterId = $semester->terpilih($semesterList, $request->semester_id);

        $baris = $daftar->untukSemester($semesterId);

        // Ringkasan dihitung sebelum filter diterapkan
        $ringkas = [
            'total' => $baris->count(),
            'sudah' => $baris->where('hari_ini', true)->count(),
            'belum' => $baris->where('hari_ini', false)->count(),
        ];

        return Inertia::render('Admin/Absensi/Index', [
            'baris' => $this->saring($baris, $request),
            'semesterList' => $semesterList,
            'filters' => [
                'semester_id' => $semesterId,
                'search' => $request->search,
                'status' => $request->status,
            ],
            'ringkas' => $ringkas,
        ]);
    }

    // Halaman isi absensi untuk satu kelas dan satu mapel
    public function input(Request $request, Mapel $mapel, Kelas $kelas): Response|RedirectResponse
    {
        if ($tolak = $this->periksa($mapel, $kelas)) {
            return $tolak;
        }

        $tanggal = $this->tanggal($request->query('tanggal'));

        $absensi = Absensi::query()
            ->where('mapel_id', $mapel->id)
            ->where('kelas_id', $kelas->id)
            ->whereDate('tanggal', $tanggal)
            ->get()
            ->keyBy('siswa_id');

        return Inertia::render('Admin/Absensi/Input', [
            'mapel' => $mapel->only('id', 'nama', 'kode'),
            'kelas' => $kelas->only('id', 'nama'),
            'tanggal' => $tanggal,
            'hariIni' => now()->toDateString(),
            'sudahAda' => $absensi->isNotEmpty(),
            'siswa' => $this->siswaKelas($kelas)->map(fn ($s) => [
                'id' => $s->id,
                'nis' => $s->nis,
                'nama' => $s->nama,
                'status' => $absensi[$s->id]->status ?? StatusAbsensi::Hadir->value,
                'alasan' => $absensi[$s->id]->alasan ?? '',
            ])->values(),
        ]);
    }

    public function simpan(Request $request, Mapel $mapel, Kelas $kelas, SimpanAbsensi $penyimpan): RedirectResponse
    {
        if ($tolak = $this->periksa($mapel, $kelas)) {
            return $tolak;
        }

        $data = $penyimpan->validasi($request, $kelas);
        $penyimpan->simpan($data, $mapel, $kelas);

        $tanggal = Carbon::parse($data['tanggal'])->format('d/m/Y');
        $ringkasan = $penyimpan->ringkasan($data['siswa']);

        return redirect()
            ->route('admin.absensi.index', ['semester_id' => $mapel->semester_id])
            ->with('success', "Absensi {$mapel->nama} kelas {$kelas->nama} tanggal {$tanggal} tersimpan: {$ringkasan}.");
    }

    // Filter pencarian (kelas/mapel) dan status absensi hari ini
    private function saring(Collection $baris, Request $request): Collection
    {
        $cari = mb_strtolower((string) $request->search);

        return $baris
            ->when($cari, fn (Collection $c) => $c->filter(
                fn ($b) => str_contains(mb_strtolower($b['kelas']), $cari)
                    || str_contains(mb_strtolower($b['mapel']), $cari)
            ))
            ->when($request->status === 'sudah', fn (Collection $c) => $c->where('hari_ini', true))
            ->when($request->status === 'belum', fn (Collection $c) => $c->where('hari_ini', false))
            ->values();
    }

    private function siswaKelas(Kelas $kelas): Collection
    {
        return Siswa::query()
            ->join('users', 'users.id', '=', 'siswa.user_id')
            ->where('siswa.kelas_id', $kelas->id)
            ->where('siswa.aktif', true)
            ->orderBy('users.name')
            ->select('siswa.id', 'siswa.nis', 'users.name as nama')
            ->get();
    }

    private function periksa(Mapel $mapel, Kelas $kelas): ?RedirectResponse
    {
        // Pasangan mapel dan kelas harus benar-benar ada
        abort_unless($mapel->kelas()->whereKey($kelas->id)->exists(), 404);

        if (! $mapel->aktif) {
            return redirect()->route('admin.absensi.index')
                ->with('error', "Mapel {$mapel->nama} sedang nonaktif, jadi tidak bisa diabsen.");
        }

        return null;
    }

    // Tanggal tidak valid atau di masa depan dianggap hari ini
    private function tanggal(?string $nilai): string
    {
        $hariIni = now()->toDateString();

        if (! $nilai || ! Carbon::hasFormat($nilai, 'Y-m-d')) {
            return $hariIni;
        }

        return min($nilai, $hariIni);
    }
}