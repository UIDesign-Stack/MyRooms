<?php

namespace App\Services;

use App\Models\PengumpulanTugas;
use App\Models\PercobaanUjian;
use App\Support\BobotNilai;
use App\Support\Kkm;
use Illuminate\Support\Collection;

class LaporanNilai
{
    public function susun(Collection $siswa, int $mapelId, string $namaKelas): array
    {
        $ids = $siswa->pluck('id');
        $bobot = BobotNilai::ambil();
        $kkm = Kkm::untuk($namaKelas, Kkm::peta());
        $tugas = $this->nilaiTugas($ids, $mapelId);
        $ujian = $this->nilaiUjian($ids, $mapelId);

        $baris = $siswa->map(function ($s, $i) use ($tugas, $ujian, $bobot, $kkm) {
            $komponen = $this->komponen($tugas->get($s->id, collect()), $ujian->get($s->id, collect()));
            [$akhir, $lengkap] = $this->nilaiAkhir($komponen, $bobot);

            return [
                $i + 1, $s->nis, $s->user->name,
                ...array_values(array_map(fn ($n) => $n === null ? '-' : round($n, 1), $komponen)),
                $akhir ?? '-',
                $this->keterangan($akhir, $lengkap, $kkm),
            ];
        })->all();

        return [
            'judul' => ['No', 'NIS', 'Nama', 'Tugas', 'Harian', 'UTS', 'UAS', 'Nilai akhir', 'Keterangan'],
            'baris' => $baris,
            'kkm' => $kkm,
        ];
    }

    private function nilaiTugas(Collection $siswaIds, int $mapelId): Collection
    {
        return PengumpulanTugas::with('tugas:id,nilai_maks')
            ->whereIn('siswa_id', $siswaIds)
            ->whereNotNull('nilai')
            ->whereHas('tugas', fn ($q) => $q->where('mapel_id', $mapelId))
            ->get()
            ->groupBy('siswa_id');
    }

    private function nilaiUjian(Collection $siswaIds, int $mapelId): Collection
    {
        return PercobaanUjian::with('ujian:id,jenis')
            ->whereIn('siswa_id', $siswaIds)
            ->whereNotNull('nilai_akhir')
            ->whereHas('ujian', fn ($q) => $q->where('mapel_id', $mapelId))
            ->get()
            ->groupBy('siswa_id');
    }

    // Rata-rata tiap komponen dalam skala 100, null kalau belum ada nilainya
    private function komponen(Collection $tugas, Collection $ujian): array
    {
        return [
            'tugas' => $tugas->avg(fn ($p) => $p->nilai / $p->tugas->nilai_maks * 100),
            'harian' => $ujian->where('ujian.jenis', 'harian')->avg('nilai_akhir'),
            'uts' => $ujian->where('ujian.jenis', 'tengah_semester')->avg('nilai_akhir'),
            'uas' => $ujian->where('ujian.jenis', 'akhir_semester')->avg('nilai_akhir'),
        ];
    }

    // Komponen kosong tidak ikut dihitung. Mengembalikan [nilai akhir, apakah lengkap]
    private function nilaiAkhir(array $komponen, mixed $bobot): array
    {
        $jumlah = $total = 0;
        $lengkap = true;

        foreach ($komponen as $k => $n) {
            if ($n === null) {
                $lengkap = $lengkap && ! $bobot[$k];

                continue;
            }
            $jumlah += $n * $bobot[$k];
            $total += $bobot[$k];
        }

        return [$total ? (int) round($jumlah / $total) : null, $lengkap];
    }

    private function keterangan(?int $akhir, bool $lengkap, mixed $kkm): string
    {
        return match (true) {
            $akhir === null => 'Belum ada nilai',
            ! $lengkap => 'Sementara',
            $kkm === null => '-',
            $akhir >= $kkm => 'Tuntas',
            default => 'Belum tuntas',
        };
    }
}