<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\JawabanUjian;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PengumpulanTugas;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\Ujian;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $semesterAktif = Semester::aktif()->first();

        // Ujian yang sedang berlangsung: sudah mulai dan belum melewati durasinya
        $ujianAktif = Ujian::where('diterbitkan', true)
            ->where('mulai_pada', '<=', now())
            ->whereRaw('DATE_ADD(mulai_pada, INTERVAL durasi_menit MINUTE) > ?', [now()])
            ->count();

        // Absensi yang sudah diisi hari ini, dijumlahkan per status
        $absen = Absensi::whereDate('tanggal', now()->toDateString())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('Dashboard', [
            'stats' => [
                'siswa' => Siswa::where('aktif', true)->count(),
                'kelas' => Kelas::count(),
                'mapel' => $semesterAktif
                    ? Mapel::where('aktif', true)->where('semester_id', $semesterAktif->id)->count()
                    : 0,
                'ujian' => $ujianAktif,
            ],
            'absensi' => [
                'hadir' => (int) ($absen['hadir'] ?? 0),
                'izin' => (int) ($absen['izin'] ?? 0),
                'sakit' => (int) ($absen['sakit'] ?? 0),
                'alpa' => (int) ($absen['alpa'] ?? 0),
            ],
            'perluDinilai' => $this->perluDinilai($semesterAktif),
        ]);
    }

    // Dashboard siswa: hanya data milik siswa yang sedang login
    public function siswa(): Response
    {
        $semesterAktif = Semester::aktif()->first();
        $siswaId = Siswa::where('user_id', auth()->id())->value('id');

        // Akun tanpa data siswa tidak mendapat data apa pun
        if (! $siswaId) {
            return Inertia::render('Dashboard');
        }

        $absen = Absensi::query()
            ->join('mapel', 'mapel.id', '=', 'absensi.mapel_id')
            ->where('absensi.siswa_id', $siswaId)
            ->when($semesterAktif, fn ($q) => $q->where('mapel.semester_id', $semesterAktif->id))
            ->selectRaw('absensi.status, count(*) as total')
            ->groupBy('absensi.status')
            ->pluck('total', 'status');

        $nilai = PengumpulanTugas::query()
            ->join('tugas', 'tugas.id', '=', 'pengumpulan_tugas.tugas_id')
            ->join('mapel', 'mapel.id', '=', 'tugas.mapel_id')
            ->where('pengumpulan_tugas.siswa_id', $siswaId)
            ->whereNotNull('pengumpulan_tugas.nilai')
            ->when($semesterAktif, fn ($q) => $q->where('mapel.semester_id', $semesterAktif->id))
            ->orderByDesc('pengumpulan_tugas.dinilai_pada')
            ->limit(5)
            ->get(['tugas.judul', 'mapel.nama as mapel', 'pengumpulan_tugas.nilai']);

        return Inertia::render('Dashboard', [
            'kehadiranSaya' => [
                'hadir' => (int) ($absen['hadir'] ?? 0),
                'izin' => (int) ($absen['izin'] ?? 0),
                'sakit' => (int) ($absen['sakit'] ?? 0),
                'alpa' => (int) ($absen['alpa'] ?? 0),
            ],
            'nilaiSaya' => $nilai,
        ]);
    }

    // Tugas dengan pengumpulan yang belum dinilai, dan ujian dengan essay yang belum dikoreksi
    private function perluDinilai(?Semester $semesterAktif): array
    {
        $tugas = PengumpulanTugas::query()
            ->join('tugas', 'tugas.id', '=', 'pengumpulan_tugas.tugas_id')
            ->join('mapel', 'mapel.id', '=', 'tugas.mapel_id')
            ->whereNull('pengumpulan_tugas.nilai')
            ->when($semesterAktif, fn ($q) => $q->where('mapel.semester_id', $semesterAktif->id))
            ->selectRaw('tugas.id, tugas.judul, mapel.nama as mapel, count(*) as jumlah')
            ->groupBy('tugas.id', 'tugas.judul', 'mapel.nama')
            ->get()
            ->map(fn ($r) => [
                'judul' => $r->judul . ' · ' . $r->mapel,
                'tipe' => 'Tugas',
                'jumlah' => (int) $r->jumlah,
                'url' => route('admin.tugas.nilai', $r->id),
            ]);

        // Jumlahnya dihitung per siswa yang essay-nya menunggu, bukan per jawaban
        $essay = JawabanUjian::query()
            ->join('percobaan_ujian', 'percobaan_ujian.id', '=', 'jawaban_ujian.percobaan_id')
            ->join('soal', 'soal.id', '=', 'jawaban_ujian.soal_id')
            ->join('ujian', 'ujian.id', '=', 'percobaan_ujian.ujian_id')
            ->join('mapel', 'mapel.id', '=', 'ujian.mapel_id')
            ->where('percobaan_ujian.status', 'selesai')
            ->where('soal.tipe', 'essay')
            ->whereNull('jawaban_ujian.dinilai_pada')
            ->when($semesterAktif, fn ($q) => $q->where('mapel.semester_id', $semesterAktif->id))
            ->selectRaw('ujian.id, ujian.judul, mapel.nama as mapel, count(distinct percobaan_ujian.id) as jumlah')
            ->groupBy('ujian.id', 'ujian.judul', 'mapel.nama')
            ->get()
            ->map(fn ($r) => [
                'judul' => $r->judul . ' · ' . $r->mapel,
                'tipe' => 'Essay',
                'jumlah' => (int) $r->jumlah,
                'url' => route('admin.ujian.koreksi', $r->id),
            ]);

        return $tugas->concat($essay)
            ->sortByDesc('jumlah')
            ->take(6)
            ->values()
            ->all();
    }
}
