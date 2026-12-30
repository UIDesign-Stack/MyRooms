<?php

namespace App\Services;

use Closure;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Membaca file impor bank soal lalu memvalidasi seluruh barisnya
class PembacaImporSoal
{
    public function baca(string $jalur): array
    {
        $baris = $this->bacaFile($jalur);
        $peta = $this->petaKolom($baris[0] ?? []);

        $galat = [];
        $soalBaru = [];

        foreach (array_slice($baris, 1, null, true) as $i => $b) {
            if (collect($b)->every(fn ($sel) => trim((string) $sel) === '')) {
                continue;
            }

            $ambil = fn (string $kolom) => isset($peta[$kolom]) ? trim((string) ($b[$peta[$kolom]] ?? '')) : '';

            if (str_starts_with(mb_strtolower($ambil('pertanyaan')), '[contoh]')) {
                continue;
            }

            if (count($soalBaru) >= TemplatSoal::MAKS_BARIS) {
                $galat[] = 'File berisi lebih dari ' . TemplatSoal::MAKS_BARIS . ' soal. Pecah menjadi beberapa file.';
                break;
            }

            [$soal, $masalah] = $this->uraikanBaris($ambil);

            if ($masalah) {
                $no = $i + 1; // nomor baris seperti yang terlihat di Excel
                $galat[] = "Baris {$no}: " . implode('; ', $masalah) . '.';

                continue;
            }

            $soalBaru[] = $soal;
        }

        if ($galat) {
            $this->batalkan($galat);
        }

        if (! $soalBaru) {
            throw ValidationException::withMessages(['file' => 'File tidak berisi soal. Isi mulai dari baris kedua.']);
        }

        return $soalBaru;
    }

    private function bacaFile(string $jalur): array
    {
        try {
            $pembaca = IOFactory::createReaderForFile($jalur);
            $pembaca->setReadDataOnly(true);
            $buku = $pembaca->load($jalur);
            $lembar = $buku->sheetNameExists('Soal') ? $buku->getSheetByName('Soal') : $buku->getSheet(0);

            return $lembar->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'file' => 'File tidak bisa dibaca. Pastikan formatnya Excel (.xlsx) atau CSV dan tidak rusak.',
            ]);
        }
    }

    // Petakan judul kolom ke nomor kolom, urutan kolom boleh berbeda
    private function petaKolom(array $judulKolom): array
    {
        $peta = [];
        foreach ($judulKolom as $i => $judul) {
            $peta[str_replace(' ', '_', mb_strtolower(trim((string) $judul)))] = $i;
        }

        foreach (['tipe', 'pertanyaan', 'poin'] as $wajib) {
            if (! isset($peta[$wajib])) {
                throw ValidationException::withMessages([
                    'file' => 'Judul kolom tidak sesuai. Kolom wajib: tipe, pertanyaan, poin. Gunakan templat yang disediakan.',
                ]);
            }
        }

        return $peta;
    }

    // Mengembalikan [data soal, daftar masalah]
    private function uraikanBaris(Closure $ambil): array
    {
        $masalah = [];

        $tipe = match (mb_strtolower($ambil('tipe'))) {
            'pg', 'pilihan ganda', 'pilihan_ganda' => 'pg',
            'essay', 'esai', 'uraian' => 'essay',
            default => null,
        };
        if (! $tipe) {
            $masalah[] = 'tipe harus pg atau essay';
        }

        $pertanyaan = $ambil('pertanyaan');
        if ($pertanyaan === '') {
            $masalah[] = 'pertanyaan kosong';
        } elseif (mb_strlen($pertanyaan) > 5000) {
            $masalah[] = 'pertanyaan terlalu panjang (maksimal 5000 karakter)';
        }

        $poin = $ambil('poin');
        if (! preg_match('/^\d+$/', $poin) || (int) $poin < 1 || (int) $poin > 1000) {
            $masalah[] = 'poin harus bilangan bulat 1 sampai 1000';
        }

        $opsi = [];
        $kunci = null;
        $kata = [];

        if ($tipe === 'pg') {
            [$opsi, $kunci] = $this->uraikanPilihan($ambil, $masalah);
        } elseif ($tipe === 'essay') {
            $kata = $this->uraikanKataKunci($ambil('kata_kunci'), $masalah);
        }

        $contoh = $ambil('contoh_jawaban');

        $soal = [
            'tipe' => $tipe,
            'pertanyaan' => $pertanyaan,
            'bobot' => (int) $poin,
            'contoh_jawaban' => $tipe === 'essay' && $contoh !== '' ? mb_substr($contoh, 0, 5000) : null,
            'sumber_id' => null,
            'opsi' => $opsi,
            'kunci' => $kunci,
            'kata' => $kata,
        ];

        return [$soal, $masalah];
    }

    // Mengembalikan [daftar pilihan, indeks kunci]
    private function uraikanPilihan(Closure $ambil, array &$masalah): array
    {
        $opsi = [];
        $letakHuruf = [];

        foreach (['a', 'b', 'c', 'd', 'e'] as $h) {
            $teks = $ambil("opsi_{$h}");
            if ($teks === '') {
                continue;
            }
            if (mb_strlen($teks) > 500) {
                $masalah[] = "opsi_{$h} terlalu panjang (maksimal 500 karakter)";
            }
            $letakHuruf[strtoupper($h)] = count($opsi);
            $opsi[] = $teks;
        }

        if (count($opsi) < 2) {
            $masalah[] = 'soal pg butuh minimal 2 pilihan (opsi_a dan opsi_b)';
        }

        $kunci = $letakHuruf[strtoupper($ambil('kunci'))] ?? null;
        if ($kunci === null) {
            $masalah[] = 'kunci harus salah satu huruf pilihan yang terisi (A sampai E)';
        }

        return [$opsi, $kunci];
    }

    private function uraikanKataKunci(string $teks, array &$masalah): array
    {
        $kata = collect(preg_split('/[;,\n]+/', $teks))
            ->map(fn ($k) => mb_strtolower(trim((string) $k)))
            ->filter()->unique()->values()->all();

        if (! $kata) {
            $masalah[] = 'soal essay butuh minimal satu kata kunci';
        } elseif (count($kata) > 30) {
            $masalah[] = 'kata kunci terlalu banyak (maksimal 30)';
        } elseif (collect($kata)->contains(fn ($k) => mb_strlen($k) > 100)) {
            $masalah[] = 'ada kata kunci lebih dari 100 karakter';
        }

        return $kata;
    }

    private function batalkan(array $galat): never
    {
        $jumlah = count($galat);

        throw ValidationException::withMessages([
            'file' => "Impor dibatalkan karena ada {$jumlah} masalah. Tidak ada soal yang disimpan.",
            'baris' => implode("\n", array_slice($galat, 0, 20))
                . ($jumlah > 20 ? "\n...dan " . ($jumlah - 20) . ' masalah lain.' : ''),
        ]);
    }
}