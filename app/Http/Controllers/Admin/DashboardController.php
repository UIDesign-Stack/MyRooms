<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAbsensi;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PengumpulanTugas;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Services\DaftarPerluDinilai;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(DaftarPerluDinilai $perluDinilai): Response
    {
        $semesterAktif = Semester::aktif()->first();

        // Absensi yang sudah diisi hari ini, dijumlahkan per status
        $absen = Absensi::whereDate('tanggal', now()->toDateString())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('Dashboard', [
            'stats' => [
                'siswa' => Siswa::where('aktif', true)->count(),
                'kelas' => Kelas::count(),
                'mapel' => $this->jumlahMapel($semesterAktif),
                'ujian' => $this->jumlahUjianBerlangsung(),
            ],
            'absensi' => $this->perStatus($absen),
            'perluDinilai' => $perluDinilai->ambil($semesterAktif),
        ]);
    }

    // Dashboard siswa: hanya data milik siswa yang sedang login
    public function siswa(): Response
    {
        $siswaId = Siswa::where('user_id', auth()->id())->value('id');

        // Akun tanpa data siswa tidak mendapat data apa pun
        if (! $siswaId) {
            return Inertia::render('Dashboard');
        }

        $semesterAktif = Semester::aktif()->first();

        return Inertia::render('Dashboard', [
            'kehadiranSaya' => $this->perStatus($this->absensiSiswa($siswaId, $semesterAktif)),
            'nilaiSaya' => $this->nilaiTerbaru($siswaId, $semesterAktif),
        ]);
    }

    private function jumlahMapel(?Semester $semester): int
    {
        if (! $semester) {
            return 0;
        }

        return Mapel::where('aktif', true)->where('semester_id', $semester->id)->count();
    }

    // Sudah mulai dan belum melewati durasinya
    private function jumlahUjianBerlangsung(): int
    {
        return Ujian::where('diterbitkan', true)
            ->where('mulai_pada', '<=', now())
            ->whereRaw('DATE_ADD(mulai_pada, INTERVAL durasi_menit MINUTE) > ?', [now()])
            ->count();
    }

    private function absensiSiswa(int $siswaId, ?Semester $semester): Collection
    {
        return Absensi::query()
            ->join('mapel', 'mapel.id', '=', 'absensi.mapel_id')
            ->where('absensi.siswa_id', $siswaId)
            ->when($semester, fn ($q) => $q->where('mapel.semester_id', $semester->id))
            ->selectRaw('absensi.status, count(*) as total')
            ->groupBy('absensi.status')
            ->pluck('total', 'status');
    }

    private function nilaiTerbaru(int $siswaId, ?Semester $semester): Collection
    {
        return PengumpulanTugas::query()
            ->join('tugas', 'tugas.id', '=', 'pengumpulan_tugas.tugas_id')
            ->join('mapel', 'mapel.id', '=', 'tugas.mapel_id')
            ->where('pengumpulan_tugas.siswa_id', $siswaId)
            ->whereNotNull('pengumpulan_tugas.nilai')
            ->when($semester, fn ($q) => $q->where('mapel.semester_id', $semester->id))
            ->orderByDesc('pengumpulan_tugas.dinilai_pada')
            ->limit(5)
            ->get(['tugas.judul', 'mapel.nama as mapel', 'pengumpulan_tugas.nilai']);
    }

    // Semua status selalu muncul, yang tidak ada datanya bernilai 0
    private function perStatus(Collection $total): array
    {
        return collect(StatusAbsensi::cases())
            ->mapWithKeys(fn (StatusAbsensi $s) => [$s->value => (int) ($total[$s->value] ?? 0)])
            ->all();
    }
}