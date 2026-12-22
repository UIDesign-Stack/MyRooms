<?php

namespace App\Support;

use App\Models\Pengaturan;

// Bobot nilai akhir semester. Disimpan di tabel pengaturan, jumlahnya harus 100.
class BobotNilai
{
    public const BAWAAN = ['tugas' => 20, 'harian' => 20, 'uts' => 30, 'uas' => 30];

    public const KUNCI = [
        'tugas' => 'bobot_tugas',
        'harian' => 'bobot_ujian_harian',
        'uts' => 'bobot_uts',
        'uas' => 'bobot_uas',
    ];

    // ['tugas' => 20, 'harian' => 20, 'uts' => 30, 'uas' => 30]
    public static function ambil(): array
    {
        $nilai = Pengaturan::whereIn('kunci', array_values(self::KUNCI))->pluck('nilai', 'kunci');

        $hasil = [];
        foreach (self::KUNCI as $nama => $kunci) {
            $hasil[$nama] = ($nilai[$kunci] ?? null) !== null ? (int) $nilai[$kunci] : self::BAWAAN[$nama];
        }

        return $hasil;
    }
}
