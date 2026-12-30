<?php

namespace App\Services;

use Illuminate\Support\Collection;

class LaporanSiswa
{
    public function susun(Collection $siswa): array
    {
        return [
            'judul' => ['No', 'NIS', 'Nama', 'L/P', 'Nama wali', 'HP wali', 'Alamat'],
            'baris' => $siswa->map(fn ($s, $i) => [
                $i + 1, $s->nis, $s->user->name, $s->jenis_kelamin,
                $s->nama_wali ?? '-', $s->hp_wali ?? '-', $s->alamat ?? '-',
            ])->all(),
        ];
    }
}