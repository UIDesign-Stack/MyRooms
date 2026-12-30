<?php

namespace App\Services;

use App\Models\PengumpulanTugas;
use App\Models\PercobaanUjian;
use App\Models\Siswa;
use Closure;
use Illuminate\Support\Collection;

// Nilai tugas dan ujian seorang siswa, dikelompokkan per mapel
class RekapNilaiSiswa
{
    private const LABEL_UJIAN = [
        'harian' => 'Ujian harian',
        'tengah_semester' => 'UTS',
        'akhir_semester' => 'UAS',
    ];

    public function perMapel(Siswa $siswa, ?int $semesterId): Collection
    {
        $diSemester = fn ($q) => $q->where('semester_id', $semesterId);

        return $this->tugas($siswa, $diSemester)
            ->concat($this->ujian($siswa, $diSemester))
            ->groupBy('mapel')
            ->map(fn ($daftar, $nama) => [
                'nama' => $nama,
                'rata' => round($daftar->avg('nilai'), 1),
                'daftar' => $daftar->values(),
            ])
            ->sortBy('nama')
            ->values();
    }

    private function tugas(Siswa $siswa, Closure $diSemester): Collection
    {
        return PengumpulanTugas::where('siswa_id', $siswa->id)
            ->whereNotNull('nilai')
            ->whereHas('tugas.mapel', $diSemester)
            ->with('tugas.mapel:id,nama')
            ->get()
            ->map(fn ($p) => [
                'mapel' => $p->tugas->mapel->nama,
                'jenis' => 'Tugas',
                'judul' => $p->tugas->judul,
                // Nilai tugas disamakan ke skala 100
                'nilai' => round($p->nilai / $p->tugas->nilai_maks * 100, 1),
            ]);
    }

    // Nilai ujian hanya tampil kalau guru mengizinkan
    private function ujian(Siswa $siswa, Closure $diSemester): Collection
    {
        return PercobaanUjian::where('siswa_id', $siswa->id)
            ->whereNotNull('nilai_akhir')
            ->whereHas('ujian', fn ($q) => $q->where('tampilkan_nilai', true)->where('diterbitkan', true))
            ->whereHas('ujian.mapel', $diSemester)
            ->with('ujian.mapel:id,nama')
            ->get()
            ->map(fn ($p) => [
                'mapel' => $p->ujian->mapel->nama,
                'jenis' => self::LABEL_UJIAN[$p->ujian->jenis] ?? 'Ujian',
                'judul' => $p->ujian->judul,
                'nilai' => (float) $p->nilai_akhir,
            ]);
    }
}