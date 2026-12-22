<?php

namespace App\Support;

use App\Models\Pengaturan;

// KKM mengikuti tingkat kelas (X, XI, XII). Tingkat dibaca dari awal nama kelas.
class Kkm
{
    public const BAWAAN = ['X' => 70, 'XI' => 73, 'XII' => 78];

    // "X-A", "X PPLG 1" => X | "XI-A" => XI | "XII IPA 1" => XII | nama lain => null
    public static function tingkat(string $namaKelas): ?string
    {
        if (preg_match('/^\s*(XII|XI|X)(?=$|[\s\-_.\d])/i', $namaKelas, $m)) {
            return strtoupper($m[1]);
        }

        return null;
    }

    // Satu kali baca dari pengaturan, hasilnya dipakai ulang untuk banyak siswa
    public static function peta(): array
    {
        $nilai = Pengaturan::whereIn('kunci', ['kkm_x', 'kkm_xi', 'kkm_xii'])->pluck('nilai', 'kunci');

        $ambil = fn (string $kunci, int $bawaan) => ($nilai[$kunci] ?? null) !== null ? (int) $nilai[$kunci] : $bawaan;

        return [
            'X' => $ambil('kkm_x', self::BAWAAN['X']),
            'XI' => $ambil('kkm_xi', self::BAWAAN['XI']),
            'XII' => $ambil('kkm_xii', self::BAWAAN['XII']),
        ];
    }

    public static function untuk(string $namaKelas, ?array $peta = null): ?int
    {
        $peta ??= self::peta();
        $tingkat = self::tingkat($namaKelas);

        return $tingkat ? $peta[$tingkat] : null;
    }
}
