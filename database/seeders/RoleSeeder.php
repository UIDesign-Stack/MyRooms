<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // ---------- Daftar permission ----------
        $adminNames = [
            'semester.kelola',
            'kelas.kelola',
            'siswa.kelola',
            'mapel.kelola',
            'absensi.input',
            'absensi.lihat-semua',
            'materi.kelola',
            'tugas.kelola',
            'tugas.nilai',
            'soal.kelola',
            'ujian.kelola',
            'ujian.nilai-essay',
            'ujian.lihat-hasil',
            'komentar.moderasi',
            'laporan.absensi',
            'laporan.nilai',
            'laporan.administrasi',
        ];

        $siswaNames = [
            'materi.lihat',
            'tugas.lihat',
            'tugas.kumpul',
            'ujian.kerjakan',
            'nilai.lihat-sendiri',
            'absensi.lihat-sendiri',
            'komentar.tulis',
        ];

        // ---------- Buat permission (simpan sebagai objek) ----------
        $perm = [];
        foreach (array_merge($adminNames, $siswaNames) as $name) {
            $perm[$name] = Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // ---------- Buat role ----------
        $admin = Role::findOrCreate('admin', 'web');
        $siswa = Role::findOrCreate('siswa', 'web');

        // Hubungkan memakai objek, bukan nama teks
        $admin->syncPermissions(
            collect(array_merge($adminNames, ['materi.lihat', 'komentar.tulis']))
                ->map(fn ($n) => $perm[$n])
                ->all()
        );

        $siswa->syncPermissions(
            collect($siswaNames)->map(fn ($n) => $perm[$n])->all()
        );

       // ---------- Akun admin ----------
        $adminUser = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name'     => 'Guru Admin',
                'email'    => 'admin@myrooms.test',
                'password' => Hash::make('password'),
            ]
        );
        $adminUser->syncRoles([$admin]);

        // ---------- Akun siswa contoh ----------
        $siswaUser = User::updateOrCreate(
            ['username' => 'siswa'],
            [
                'name'     => 'Siswa',
                'email'    => 'siswa@myrooms.test',
                'password' => Hash::make('password!'),
            ]
        );
        $siswaUser->syncRoles([$siswa]);
    }
}
