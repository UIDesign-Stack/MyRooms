<?php

namespace App\Services;

use App\Models\PercobaanUjian;
use App\Models\Siswa;
use App\Models\Ujian;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Nilai manual untuk siswa yang tidak mengerjakan ujian di aplikasi
class NilaiSusulan
{
    public function simpan(Ujian $ujian, array $daftarNilai): void
    {
        $percobaan = $ujian->percobaan()->withCount('jawaban')->get()->keyBy('siswa_id');
        $this->periksa($ujian, $daftarNilai, $percobaan);

        DB::transaction(function () use ($daftarNilai, $percobaan, $ujian) {
            foreach ($daftarNilai as $b) {
                $nilai = isset($b['nilai']) ? round((float) $b['nilai'], 2) : null;
                $p = $percobaan->get($b['siswa_id']);

                if (! $p) {
                    if ($nilai !== null) {
                        $this->buat($ujian, $b['siswa_id'], $nilai);
                    }
                } elseif ($nilai === null) {
                    // Nilai susulan yang dikosongkan: siswa kembali dihitung tidak mengikuti ujian
                    $p->delete();
                } else {
                    $p->update(['nilai_akhir' => $nilai]);
                }
            }
        });
    }

    private function periksa(Ujian $ujian, array $daftarNilai, Collection $percobaan): void
    {
        $sah = Siswa::where('aktif', true)->whereIn('kelas_id', $ujian->kelas->pluck('id'))->pluck('id')->all();
        $galat = [];

        foreach ($daftarNilai as $i => $b) {
            $p = $percobaan->get($b['siswa_id']);

            if ($p && $p->jawaban_count > 0) {
                $galat["nilai.{$i}.siswa_id"] = 'Siswa ini mengerjakan ujian secara normal, nilainya tidak bisa diganti manual.';
            } elseif (! $p && ! in_array((int) $b['siswa_id'], $sah, true)) {
                $galat["nilai.{$i}.siswa_id"] = 'Siswa tidak terdaftar pada kelas ujian ini.';
            }
        }

        if ($galat) {
            throw ValidationException::withMessages($galat);
        }
    }

    private function buat(Ujian $ujian, int|string $siswaId, float $nilai): void
    {
        PercobaanUjian::create([
            'ujian_id' => $ujian->id,
            'siswa_id' => $siswaId,
            'mulai_pada' => now(),
            'selesai_pada' => now(),
            'status' => 'selesai',
            'dikumpulkan_otomatis' => false,
            'jumlah_pindah' => 0,
            'nilai_pg' => null,
            'nilai_essay' => null,
            'nilai_akhir' => $nilai,
        ]);
    }
}