<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Soal;
use Illuminate\Validation\Rule;

trait MengelolaSoal
{
    // Aturan dasar satu soal. $awalan: '' untuk satu soal, 'soal.*.' untuk daftar soal di dalam ujian.
    protected function aturanSoal(string $awalan = ''): array
    {
        return [
            "{$awalan}tipe" => ['required', Rule::in(['pg', 'essay'])],
            "{$awalan}pertanyaan" => ['required', 'string', 'max:5000'],
            "{$awalan}bobot" => ['required', 'integer', 'between:1,1000'],
            "{$awalan}contoh_jawaban" => ['nullable', 'string', 'max:5000'],
            "{$awalan}sumber_id" => ['nullable', 'integer', 'exists:soal,id'],
            "{$awalan}opsi" => ['nullable', 'array', 'max:5'],
            "{$awalan}opsi.*" => ['nullable', 'string', 'max:500'],
            "{$awalan}kunci" => ['nullable', 'integer', 'min:0', 'max:4'],
            "{$awalan}kata" => ['nullable', 'array', 'max:30'],
            "{$awalan}kata.*" => ['nullable', 'string', 'max:100'],
        ];
    }

    // Merapikan satu soal dan memeriksa kelengkapannya sesuai jenis. Mengembalikan [soal, daftar galat].
    protected function rapikanSoal(array $item, string $awalan = ''): array
    {
        $galat = [];
        $item['sumber_id'] = $item['sumber_id'] ?? null;
        $item['contoh_jawaban'] = $item['contoh_jawaban'] ?? null;

        if ($item['tipe'] === 'pg') {
            $opsi = array_values(array_map(fn ($o) => trim((string) $o), $item['opsi'] ?? []));
            $kunci = $item['kunci'] ?? null;

            if (count($opsi) < 2) {
                $galat["{$awalan}opsi"] = 'Soal pilihan ganda minimal punya 2 pilihan.';
            } elseif (in_array('', $opsi, true)) {
                $galat["{$awalan}opsi"] = 'Semua pilihan jawaban harus diisi.';
            }
            if ($kunci === null || $kunci >= count($opsi)) {
                $galat["{$awalan}kunci"] = 'Tandai satu jawaban yang benar.';
            }

            $item['opsi'] = $opsi;
            $item['kunci'] = $kunci;
            $item['kata'] = [];
            $item['contoh_jawaban'] = null;
        } else {
            $kata = collect($item['kata'] ?? [])
                ->map(fn ($k) => mb_strtolower(trim((string) $k)))
                ->filter()->unique()->values()->all();

            if (! $kata) {
                $galat["{$awalan}kata"] = 'Tambahkan minimal satu kata kunci.';
            }

            $item['kata'] = $kata;
            $item['opsi'] = [];
            $item['kunci'] = null;
        }

        return [$item, $galat];
    }

    protected function buatSoal(array $item, array $induk): Soal
    {
        $soal = Soal::create([
            'mapel_id' => $induk['mapel_id'],
            'ujian_id' => $induk['ujian_id'] ?? null,
            'sumber_id' => $induk['sumber_id'] ?? null,
            'tipe' => $item['tipe'],
            'pertanyaan' => $item['pertanyaan'],
            'bobot' => $item['bobot'],
            'contoh_jawaban' => $item['contoh_jawaban'],
            'urutan' => $induk['urutan'] ?? 0,
        ]);

        $this->isiRincianSoal($soal, $item);

        return $soal;
    }

    protected function isiRincianSoal(Soal $soal, array $item): void
    {
        if ($item['tipe'] === 'pg') {
            foreach ($item['opsi'] as $i => $teks) {
                $soal->opsi()->create(['urutan' => $i, 'teks' => $teks, 'benar' => $i === (int) $item['kunci']]);
            }
        } else {
            foreach ($item['kata'] as $kata) {
                $soal->kataKunci()->create(['kata' => $kata]);
            }
        }
    }

    // Bentuk soal untuk ditampilkan di form (butuh relasi opsi dan kataKunci sudah dimuat)
    protected function bentukSoal(Soal $s): array
    {
        $kunci = $s->opsi->search(fn ($o) => $o->benar);

        return [
            'tipe' => $s->tipe,
            'pertanyaan' => $s->pertanyaan,
            'bobot' => $s->bobot,
            'contoh_jawaban' => $s->contoh_jawaban,
            'sumber_id' => $s->sumber_id,
            'opsi' => $s->tipe === 'pg' ? $s->opsi->pluck('teks')->all() : ['', '', '', ''],
            'kunci' => $kunci === false ? null : $kunci,
            'kata' => $s->kataKunci->pluck('kata')->all(),
        ];
    }
}
