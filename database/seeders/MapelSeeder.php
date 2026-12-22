<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Semester;
use Illuminate\Database\Seeder;

class MapelSeeder extends Seeder
{
    public function run(): void
    {
        $kelas = Kelas::pluck('id', 'nama');

        $daftar = [
            // Semester berjalan: 2026/2027 Ganjil
            ['2026/2027', 'ganjil', 'BIO', 'Biologi',          4, true,  ['X-A', 'X-B']],
            ['2026/2027', 'ganjil', 'MTK', 'Matematika',       4, true,  ['X-A', 'X-B', 'XI-A']],
            ['2026/2027', 'ganjil', 'BIN', 'Bahasa Indonesia', 4, true,  ['XI-A']],
            ['2026/2027', 'ganjil', 'FIS', 'Fisika',           3, false, ['X-A']],
            ['2026/2027', 'ganjil', 'KIM', 'Kimia',            3, true,  ['X-B', 'XI-A']],
            ['2026/2027', 'ganjil', 'SEJ', 'Sejarah',          2, true,  ['XI-A']],
            // Semester sebelumnya: 2025/2026 Genap
            ['2025/2026', 'genap',  'KIM', 'Kimia',            3, true,  ['X-B']],
            ['2025/2026', 'genap',  'SEJ', 'Sejarah',          2, true,  ['XI-A']],
        ];

        foreach ($daftar as [$tahun, $jenis, $kode, $nama, $jam, $aktif, $kelasMapel]) {
            $semester = Semester::where('tahun_ajaran', $tahun)->where('jenis', $jenis)->firstOrFail();

            $mapel = Mapel::updateOrCreate(
                ['semester_id' => $semester->id, 'kode' => $kode],
                ['nama' => $nama, 'jam_per_minggu' => $jam, 'aktif' => $aktif]
            );

            $mapel->kelas()->sync(collect($kelasMapel)->map(fn ($k) => $kelas[$k])->all());
        }
    }
}
