<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

class SiswaSeeder extends Seeder
{
    public function run(): void
    {
        // Role 'siswa' dibuat oleh RoleSeeder, jadi RoleSeeder harus jalan lebih dulu
        if (! Role::where('name', 'siswa')->where('guard_name', 'web')->exists()) {
            throw new RuntimeException('Role "siswa" belum ada. Jalankan RoleSeeder dulu.');
        }

        $kelas = Kelas::pluck('id', 'nama');

        // [nama, jenis kelamin]
        $data = [
            'X-A' => [
                ['Andi Pratama', 'L'], ['Bella Safitri', 'P'], ['Citra Dewi', 'P'], ['Doni Kurniawan', 'L'],
                ['Eka Putri', 'P'], ['Fajar Nugroho', 'L'], ['Gita Permata', 'P'], ['Hendra Wijaya', 'L'],
            ],
            'X-B' => [
                ['Indah Lestari', 'P'], ['Joko Susilo', 'L'], ['Kartika Sari', 'P'],
                ['Lutfi Hakim', 'L'], ['Maya Anggraini', 'P'], ['Naufal Rizki', 'L'],
            ],
            'XI-A' => [
                ['Oktavia Putri', 'P'], ['Putra Mahendra', 'L'], ['Qori Amalia', 'P'], ['Rizal Fauzi', 'L'],
                ['Salsa Nabila', 'P'], ['Tegar Prakoso', 'L'], ['Umi Kalsum', 'P'],
            ],
        ];

        // Pastikan semua kelas sudah ada sebelum membuat data apa pun
        $belumAda = array_diff(array_keys($data), $kelas->keys()->all());
        if ($belumAda) {
            throw new RuntimeException('Kelas belum ada: ' . implode(', ', $belumAda));
        }

        $urut = 0;
        foreach ($data as $namaKelas => $daftar) {
            foreach ($daftar as [$nama, $jk]) {
                $urut++;
                $nis = '2024' . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);

                // Username = NIS, password awal = NIS dan wajib diganti saat login pertama.
                // firstOrCreate: kalau seeder dijalankan ulang, password yang sudah diganti tidak ditimpa.
                $user = User::firstOrCreate(
                    ['username' => $nis],
                    [
                        'name' => $nama,
                        'email' => $nis . '@myrooms.test',
                        'password' => Hash::make($nis),
                        'wajib_ganti_password' => true,
                    ]
                );
                $user->assignRole('siswa');

                // firstOrCreate: perubahan kelas atau status siswa tidak ditimpa
                Siswa::firstOrCreate(
                    ['nis' => $nis],
                    [
                        'user_id' => $user->id,
                        'kelas_id' => $kelas[$namaKelas],
                        'jenis_kelamin' => $jk,
                        'aktif' => true,
                    ]
                );
            }
        }

        // Akun contoh "siswa" dari RoleSeeder diberi data siswa juga,
        // supaya bisa dipakai menguji halaman siswa nanti.
        $contoh = User::where('username', 'siswa')->first();
        if ($contoh) {
            Siswa::firstOrCreate(
                ['nis' => '2024000'],
                [
                    'user_id' => $contoh->id,
                    'kelas_id' => $kelas['X-A'],
                    'jenis_kelamin' => 'L',
                    'aktif' => true,
                ]
            );
        }
    }
}
