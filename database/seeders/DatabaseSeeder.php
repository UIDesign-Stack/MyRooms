<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan penting: peran dan akun dulu, lalu data yang saling bergantung
        $this->call([
            RoleSeeder::class,
            SekolahSeeder::class,
            MapelSeeder::class,
            SiswaSeeder::class,
            UjianDemoSeeder::class,
        ]);
    }
}
