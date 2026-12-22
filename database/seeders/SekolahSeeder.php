<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Models\Semester;
use Illuminate\Database\Seeder;

class SekolahSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Data sekolah dan guru (untuk kop laporan) ----------
        // Nilai di bawah hanya contoh, ubah sesuai data sebenarnya
        $pengaturan = [
            'nama_sekolah'       => 'SMA Contoh',
            'npsn'               => '00000000',
            'alamat_sekolah'     => 'Jl. Contoh No. 1, Bekasi',
            'kepala_sekolah'     => 'Nama Kepala Sekolah',
            'nip_kepala_sekolah' => '-',
            'nama_guru'          => 'Guru Admin',
            'nip_guru'           => '-',
        ];
        foreach ($pengaturan as $kunci => $nilai) {
            Pengaturan::firstOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }

        // ---------- Semester ----------
        Semester::updateOrCreate(
            ['tahun_ajaran' => '2025/2026', 'jenis' => 'genap'],
            ['aktif' => false]
        );
        Semester::updateOrCreate(
            ['tahun_ajaran' => '2026/2027', 'jenis' => 'ganjil'],
            ['aktif' => true]
        );

        // ---------- Kelas ----------
        foreach (['X-A', 'X-B', 'XI-A'] as $nama) {
            Kelas::firstOrCreate(['nama' => $nama]);
        }
    }
}
