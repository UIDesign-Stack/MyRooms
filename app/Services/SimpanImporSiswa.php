<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SimpanImporSiswa
{
    public function simpan(array $data): void
    {
        // Kata sandi acak: siswa membuat sendiri lewat tautan undangan
        $sandi = Hash::make(Str::random(40));

        DB::transaction(function () use ($data, $sandi) {
            foreach ($data as $b) {
                $this->simpanSiswa($b, $sandi);
            }
        });
    }

    private function simpanSiswa(array $b, string $sandi): void
    {
        $user = User::create([
            'name' => $b['nama'],
            'username' => $b['nis'],
            'email' => $b['email'],
            'password' => $sandi,
            'wajib_ganti_password' => true,
        ]);
        $user->assignRole('siswa');

        Siswa::create(Arr::only($b, [
            'nis', 'kelas_id', 'jenis_kelamin', 'tempat_lahir',
            'tanggal_lahir', 'nama_wali', 'hp_wali', 'alamat',
        ]) + ['user_id' => $user->id, 'aktif' => true]);

        Invitation::where('username', $b['nis'])->delete();
    }
}