<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\LogPengawasan;
use App\Models\Mapel;
use App\Models\PercobaanUjian;
use App\Models\Siswa;
use App\Models\Ujian;
use Illuminate\Database\Seeder;

// OPSIONAL, hanya untuk mencoba halaman Hasil dan Koreksi sebelum sisi siswa dibuat.
// Jalankan manual: php artisan db:seed --class=UjianDemoSeeder
class UjianDemoSeeder extends Seeder
{
    public function run(): void
    {
        $mapel = Mapel::where('kode', 'BIO')->whereHas('semester', fn ($q) => $q->where('aktif', true))->first();
        $kelas = Kelas::where('nama', 'X-A')->first();

        if (! $mapel || ! $kelas) {
            $this->command->warn('Mapel Biologi (semester aktif) atau kelas X-A belum ada. Jalankan seeder utama dulu.');

            return;
        }

        $judul = 'Ujian Harian Bab 3 (contoh)';
        if (Ujian::where('judul', $judul)->exists()) {
            $this->command->info('Data contoh sudah ada, tidak dibuat ulang.');

            return;
        }

        $dasar = now()->subDay()->setTime(8, 0);

        $ujian = Ujian::create([
            'mapel_id' => $mapel->id,
            'judul' => $judul,
            'mulai_pada' => $dasar,
            'durasi_menit' => 60,
            'komposisi' => 'campuran',
            'bobot_pg' => 60,
            'acak_soal' => true,
            'acak_opsi' => true,
            'tampilkan_nilai' => false,
            'batas_pindah' => 3,
            'diterbitkan' => true,
        ]);
        $ujian->kelas()->sync([$kelas->id]);

        // [tipe, pertanyaan, poin, opsi, indeks kunci, kata kunci]
        $definisi = [
            ['pg', 'Organel penghasil energi pada sel adalah...', 2, ['Nukleus', 'Mitokondria', 'Ribosom', 'Lisosom'], 1, []],
            ['pg', 'Gas yang dihasilkan dari fotosintesis adalah...', 2, ['Oksigen', 'Nitrogen', 'Hidrogen', 'Metana'], 0, []],
            ['pg', 'Fotosintesis terjadi di bagian sel yang disebut...', 2, ['Mitokondria', 'Kloroplas', 'Nukleus', 'Ribosom'], 1, []],
            ['essay', 'Jelaskan proses fotosintesis!', 10, [], null, ['klorofil', 'cahaya matahari', 'glukosa', 'oksigen']],
            ['essay', 'Sebutkan faktor yang memengaruhi laju fotosintesis!', 10, [], null, ['cahaya', 'suhu', 'karbon dioksida', 'air']],
        ];

        foreach ($definisi as $i => [$tipe, $tanya, $poin, $opsi, $kunci, $kata]) {
            $soal = $ujian->soal()->create([
                'mapel_id' => $mapel->id,
                'tipe' => $tipe,
                'pertanyaan' => $tanya,
                'bobot' => $poin,
                'urutan' => $i + 1,
            ]);
            foreach ($opsi as $u => $teks) {
                $soal->opsi()->create(['urutan' => $u, 'teks' => $teks, 'benar' => $u === $kunci]);
            }
            foreach ($kata as $k) {
                $soal->kataKunci()->create(['kata' => $k]);
            }
        }

        $soalList = $ujian->soal()->with(['opsi', 'kataKunci'])->get();
        $siswa = Siswa::where('kelas_id', $kelas->id)->orderBy('nis')->take(8)->get();

        $teksEssay = [
            ['Tumbuhan menyerap cahaya matahari dengan klorofil lalu menghasilkan glukosa dan oksigen.', 'Faktor yang memengaruhi adalah cahaya, suhu, dan air.'],
            ['Fotosintesis terjadi di daun, hasilnya gula dan oksigen.', 'Cahaya dan karbon dioksida sangat berpengaruh.'],
            ['Proses tumbuhan membuat makanan dari cahaya matahari dan air, dibantu klorofil.', 'Suhu dan air.'],
            ['Tumbuhan mengubah makanan menjadi energi.', 'Tanah dan pupuk.'],
            ['Klorofil menangkap cahaya matahari untuk membuat glukosa, dan melepaskan oksigen.', 'Cahaya, suhu, karbon dioksida, dan air.'],
            ['Tumbuhan membuat makanan sendiri memakai sinar matahari.', 'Air dan cahaya.'],
        ];
        $pindah = [0, 0, 2, 3, 1, 0];

        foreach ($siswa as $n => $s) {
            // 6 siswa selesai, 1 masih mengerjakan, 1 belum mulai
            if ($n === 7) {
                continue;
            }

            $mulai = (clone $dasar)->addMinutes($n);

            if ($n === 6) {
                $p = PercobaanUjian::create([
                    'ujian_id' => $ujian->id, 'siswa_id' => $s->id, 'mulai_pada' => $mulai,
                    'status' => 'mengerjakan', 'jumlah_pindah' => 1,
                ]);
                LogPengawasan::create(['percobaan_id' => $p->id, 'kejadian' => 'keluar_halaman', 'terjadi_pada' => (clone $mulai)->addMinutes(12), 'durasi_detik' => 5]);

                continue;
            }

            $p = PercobaanUjian::create([
                'ujian_id' => $ujian->id,
                'siswa_id' => $s->id,
                'mulai_pada' => $mulai,
                'selesai_pada' => (clone $mulai)->addMinutes(45 + $n),
                'status' => 'selesai',
                'dikumpulkan_otomatis' => $pindah[$n] >= 3,
                'jumlah_pindah' => $pindah[$n],
            ]);

            for ($k = 0; $k < $pindah[$n]; $k++) {
                LogPengawasan::create([
                    'percobaan_id' => $p->id, 'kejadian' => 'keluar_halaman',
                    'terjadi_pada' => (clone $mulai)->addMinutes(8 + $k * 9), 'durasi_detik' => 4 + $k * 7,
                ]);
            }
            if ($pindah[$n] >= 3) {
                LogPengawasan::create(['percobaan_id' => $p->id, 'kejadian' => 'dikumpulkan_otomatis', 'terjadi_pada' => (clone $mulai)->addMinutes(31)]);
            }

            $urutPg = 0;
            $urutEssay = 0;
            foreach ($soalList as $i => $soal) {
                $data = ['percobaan_id' => $p->id, 'soal_id' => $soal->id, 'urutan' => $i + 1];

                if ($soal->tipe === 'pg') {
                    $benar = $soal->opsi->firstWhere('benar', true);
                    $salah = $soal->opsi->firstWhere('benar', false);
                    $pilih = (($n + $urutPg) % 3 !== 0) ? $benar : $salah;
                    $data += [
                        'urutan_opsi' => $soal->opsi->pluck('id')->all(),
                        'opsi_id' => $pilih->id,
                        'skor_otomatis' => $pilih->benar ? $soal->bobot : 0,
                    ];
                    $urutPg++;
                } else {
                    $teks = $teksEssay[$n][$urutEssay++];
                    $saran = $soal->hitungSkorEssay($teks);
                    $data += ['jawaban_teks' => $teks, 'skor_otomatis' => $saran];

                    // Dua siswa pertama sudah dikoreksi guru, sisanya masih menunggu
                    if ($n === 0) {
                        $data += ['skor_guru' => $saran, 'dinilai_pada' => now()];
                    } elseif ($n === 1) {
                        $data += ['skor_guru' => min($soal->bobot, $saran + 2), 'catatan' => 'Jawaban benar, kurang lengkap', 'dinilai_pada' => now()];
                    }
                }

                $p->jawaban()->create($data);
            }

            $p->hitungUlang();
        }

        $this->command->info('Data contoh ujian dibuat: 6 selesai, 1 mengerjakan, 1 belum mulai.');
    }
}
