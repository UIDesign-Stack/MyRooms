<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\PengumpulanTugas;
use App\Models\PercobaanUjian;
use App\Models\Semester;
use App\Models\Siswa;
use App\Support\Kkm;
use Inertia\Inertia;
use Inertia\Response;

class NilaiController extends Controller
{
    public function index(): Response
    {
        $siswa = Siswa::with('kelas')->where('user_id', auth()->id())->firstOrFail();
        $semesterId = Semester::aktif()->value('id');
        $aktif = fn ($q) => $q->where('semester_id', $semesterId);

        // Nilai tugas disamakan ke skala 100
        $tugas = PengumpulanTugas::where('siswa_id', $siswa->id)
            ->whereNotNull('nilai')
            ->whereHas('tugas.mapel', $aktif)
            ->with('tugas.mapel:id,nama')
            ->get()
            ->map(fn ($p) => [
                'mapel' => $p->tugas->mapel->nama,
                'jenis' => 'Tugas',
                'judul' => $p->tugas->judul,
                'nilai' => round($p->nilai / $p->tugas->nilai_maks * 100, 1),
            ]);

        $label = ['harian' => 'Ujian harian', 'tengah_semester' => 'UTS', 'akhir_semester' => 'UAS'];

        // Nilai ujian hanya tampil kalau guru mengizinkan
        $ujian = PercobaanUjian::where('siswa_id', $siswa->id)
            ->whereNotNull('nilai_akhir')
            ->whereHas('ujian', fn ($q) => $q->where('tampilkan_nilai', true)->where('diterbitkan', true))
            ->whereHas('ujian.mapel', $aktif)
            ->with('ujian.mapel:id,nama')
            ->get()
            ->map(fn ($p) => [
                'mapel' => $p->ujian->mapel->nama,
                'jenis' => $label[$p->ujian->jenis] ?? 'Ujian',
                'judul' => $p->ujian->judul,
                'nilai' => (float) $p->nilai_akhir,
            ]);

        $kkm = Kkm::untuk($siswa->kelas->nama, Kkm::peta());

        $mapel = $tugas->concat($ujian)
            ->groupBy('mapel')
            ->map(fn ($daftar, $nama) => [
                'nama' => $nama,
                'rata' => round($daftar->avg('nilai'), 1),
                'daftar' => $daftar->values(),
            ])
            ->sortBy('nama')
            ->values();

        return Inertia::render('Siswa/Nilai', ['mapel' => $mapel, 'kkm' => $kkm]);
    }
}
