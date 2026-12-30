<?php

namespace App\Services;

use App\Models\PercobaanUjian;
use App\Models\Siswa;
use App\Models\Ujian;
use Illuminate\Support\Facades\DB;

// Alur pengerjaan ujian siswa: mulai, menjawab, pindah halaman, dan pengumpulan
class PengerjaanUjian
{
    public function mulai(Ujian $ujian, Siswa $siswa): void
    {
        DB::transaction(function () use ($ujian, $siswa) {
            $p = PercobaanUjian::firstOrCreate(
                ['ujian_id' => $ujian->id, 'siswa_id' => $siswa->id],
                ['mulai_pada' => now(), 'status' => 'mengerjakan']
            );

            if ($p->wasRecentlyCreated) {
                $this->susunSoal($p, $ujian);
            }
        });
    }

    public function waktuHabis(Ujian $ujian): bool
    {
        return now()->gte($ujian->selesai_pada);
    }

    public function jawab(PercobaanUjian $p, array $data): void
    {
        $j = $p->jawaban()->with('soal')->findOrFail($data['jawaban_id']);

        if ($j->soal->tipe !== 'pg') {
            $j->update(['jawaban_teks' => $data['jawaban_teks'] ?? null]);

            return;
        }

        $opsi = $data['opsi_id'] ?? null;
        abort_if($opsi && ! in_array($opsi, $j->urutan_opsi ?? []), 422);
        $j->update(['opsi_id' => $opsi]);
    }

    // Mengembalikan true jika ujian otomatis dikumpulkan karena melebihi batas pindah
    public function pindahHalaman(PercobaanUjian $p, Ujian $ujian, int $durasi): bool
    {
        $p->increment('jumlah_pindah');
        $this->catat($p, 'keluar_halaman', min($durasi, 65535));

        $lewat = $p->jumlah_pindah > $ujian->batas_pindah;
        if ($lewat) {
            $this->akhiri($p, true);
        }

        return $lewat;
    }

    public function akhiri(PercobaanUjian $p, bool $otomatis): void
    {
        DB::transaction(function () use ($p, $otomatis) {
            $kunci = PercobaanUjian::lockForUpdate()->findOrFail($p->id);
            if ($kunci->status === 'selesai') {
                return;
            }

            $this->beriSkorOtomatis($kunci);

            $kunci->update([
                'status' => 'selesai',
                'selesai_pada' => now()->min($kunci->ujian->selesai_pada),
                'dikumpulkan_otomatis' => $otomatis,
            ]);
            if ($otomatis) {
                $this->catat($kunci, 'dikumpulkan_otomatis');
            }
            $kunci->hitungUlang();
        });

        $p->refresh();
    }

    // Urutan soal dan opsi ditetapkan sekali, jadi tidak berubah saat halaman dimuat ulang
    private function susunSoal(PercobaanUjian $p, Ujian $ujian): void
    {
        $soal = $ujian->soal()->with('opsi')->get();
        if ($ujian->acak_soal) {
            $soal = $soal->shuffle();
        }

        foreach ($soal->values() as $i => $s) {
            $opsi = $ujian->acak_opsi ? $s->opsi->shuffle() : $s->opsi;

            $p->jawaban()->create([
                'soal_id' => $s->id,
                'urutan' => $i + 1,
                'urutan_opsi' => $s->tipe === 'pg' ? $opsi->pluck('id')->values()->all() : null,
            ]);
        }
    }

    private function beriSkorOtomatis(PercobaanUjian $p): void
    {
        foreach ($p->jawaban()->with('soal.opsi', 'soal.kataKunci')->get() as $j) {
            $skor = $j->soal->tipe === 'pg'
                ? ($j->soal->opsi->firstWhere('id', $j->opsi_id)?->benar ? $j->soal->bobot : 0)
                : $j->soal->hitungSkorEssay($j->jawaban_teks ?? '');

            $j->update(['skor_otomatis' => $skor]);
        }
    }

    private function catat(PercobaanUjian $p, string $kejadian, ?int $durasi = null): void
    {
        DB::table('log_pengawasan')->insert([
            'percobaan_id' => $p->id,
            'kejadian' => $kejadian,
            'terjadi_pada' => now(),
            'durasi_detik' => $durasi,
        ]);
    }
}