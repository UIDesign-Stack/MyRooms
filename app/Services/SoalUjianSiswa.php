<?php

namespace App\Services;

use App\Models\PercobaanUjian;
use Illuminate\Support\Collection;

// Data soal yang dikirim ke browser siswa
class SoalUjianSiswa
{
    public function untukDikerjakan(PercobaanUjian $p): Collection
    {
        return $this->jawaban($p)->map(fn ($j) => [
            'jawaban_id' => $j->id,
            'tipe' => $j->soal->tipe,
            'pertanyaan' => $j->soal->pertanyaan,
            'opsi_id' => $j->opsi_id,
            'jawaban_teks' => $j->jawaban_teks ?? '',
            // Kunci jawaban tidak pernah dikirim ke browser
            'opsi' => $this->opsiBerurutan($j)->map(fn ($o) => ['id' => $o->id, 'teks' => $o->teks]),
        ]);
    }

    public function untukReview(PercobaanUjian $p): Collection
    {
        return $this->jawaban($p)->map(fn ($j) => [
            'tipe' => $j->soal->tipe,
            'pertanyaan' => $j->soal->pertanyaan,
            'bobot' => (float) $j->soal->bobot,
            // Skor essay baru tampil setelah dikoreksi guru
            'skor' => $j->soal->tipe === 'essay' && $j->dinilai_pada === null ? null : (float) $j->skor,
            'jawaban_teks' => $j->jawaban_teks,
            'contoh' => $j->soal->contoh_jawaban,
            'catatan' => $j->catatan,
            'opsi' => $this->opsiBerurutan($j)->map(fn ($o) => [
                'teks' => $o->teks,
                'benar' => $o->benar,
                'dipilih' => $o->id === (int) $j->opsi_id,
            ]),
        ]);
    }

    private function jawaban(PercobaanUjian $p): Collection
    {
        return $p->jawaban()->with('soal.opsi')->orderBy('urutan')->get();
    }

    // Opsi sesuai urutan acak milik siswa ini
    private function opsiBerurutan(object $jawaban): Collection
    {
        return collect($jawaban->urutan_opsi ?? [])
            ->map(fn ($id) => $jawaban->soal->opsi->firstWhere('id', $id))
            ->filter()
            ->values();
    }
}