<?php

namespace App\Services;

use App\Models\JawabanUjian;
use App\Models\PercobaanUjian;
use App\Models\Soal;
use App\Models\Ujian;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KoreksiEssay
{
    // Soal essay dan jawaban tiap siswa yang sudah mengumpulkan
    public function data(Ujian $ujian): array
    {
        $soalEssay = Soal::where('ujian_id', $ujian->id)->where('tipe', 'essay')
            ->with('kataKunci')->orderBy('urutan')->get();

        $percobaan = PercobaanUjian::where('ujian_id', $ujian->id)
            ->where('status', 'selesai')
            ->with([
                'siswa.user:id,name',
                'jawaban' => fn ($q) => $q->whereIn('soal_id', $soalEssay->pluck('id')),
            ])
            ->get()
            ->sortBy(fn ($p) => $p->siswa->user->name)
            ->values();

        return [
            'soalList' => $soalEssay->map(fn (Soal $s) => [
                'id' => $s->id,
                'pertanyaan' => $s->pertanyaan,
                'bobot' => $s->bobot,
                'kata' => $s->kataKunci->pluck('kata')->all(),
            ])->values(),
            'siswa' => $percobaan->map(fn (PercobaanUjian $p) => [
                'percobaan_id' => $p->id,
                'nama' => $p->siswa->user->name,
                'nis' => $p->siswa->nis,
                'jawaban' => $p->jawaban->mapWithKeys(fn (JawabanUjian $j) => [$j->soal_id => $this->jawaban($j)]),
            ])->values(),
        ];
    }

    public function simpan(Ujian $ujian, array $daftarNilai): void
    {
        // Hanya jawaban essay milik ujian ini yang sudah dikumpulkan
        $jawaban = JawabanUjian::with('soal:id,bobot')
            ->whereIn('id', collect($daftarNilai)->pluck('jawaban_id'))
            ->whereHas('percobaan', fn ($q) => $q->where('ujian_id', $ujian->id)->where('status', 'selesai'))
            ->whereHas('soal', fn ($q) => $q->where('tipe', 'essay'))
            ->get()
            ->keyBy('id');

        $this->periksa($daftarNilai, $jawaban);

        DB::transaction(function () use ($daftarNilai, $jawaban) {
            foreach ($daftarNilai as $baris) {
                $jawaban[$baris['jawaban_id']]->update([
                    'skor_guru' => round((float) $baris['skor'], 2),
                    'catatan' => $baris['catatan'] ?? null,
                    'dinilai_pada' => now(),
                ]);
            }

            PercobaanUjian::whereIn('id', $jawaban->pluck('percobaan_id')->unique())
                ->get()
                ->each->hitungUlang();
        });
    }

    private function jawaban(JawabanUjian $j): array
    {
        return [
            'id' => $j->id,
            'teks' => $j->jawaban_teks ?? '',
            'saran' => (float) ($j->skor_otomatis ?? 0),
            'nilai' => (float) ($j->skor_guru ?? $j->skor_otomatis ?? 0),
            'catatan' => $j->catatan ?? '',
            'sudah' => $j->dinilai_pada !== null,
        ];
    }

    private function periksa(array $daftarNilai, Collection $jawaban): void
    {
        $galat = [];

        foreach ($daftarNilai as $i => $baris) {
            $j = $jawaban->get($baris['jawaban_id']);

            if (! $j) {
                $galat["nilai.{$i}.jawaban_id"] = 'Jawaban tidak ditemukan pada ujian ini.';
            } elseif ((float) $baris['skor'] > $j->soal->bobot) {
                $galat["nilai.{$i}.skor"] = "Nilai tidak boleh lebih dari {$j->soal->bobot}.";
            }
        }

        if ($galat) {
            throw ValidationException::withMessages($galat);
        }
    }
}