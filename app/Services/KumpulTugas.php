<?php

namespace App\Services;

use App\Models\PengumpulanTugas;
use App\Models\Siswa;
use App\Models\Tugas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

// Menyimpan pengumpulan tugas dari siswa
class KumpulTugas
{
    public function simpan(Tugas $tugas, Siswa $siswa, ?PengumpulanTugas $lama, array $data, ?UploadedFile $file, bool $terlambat): void
    {
        // Hanya cara pengumpulan yang diizinkan guru yang dipakai
        $file = $tugas->kumpul_file ? $file : null;
        $teks = $this->susunTeks($tugas, $data);

        if (! $file && ! $teks && ! $lama?->file_path) {
            throw ValidationException::withMessages(['file' => 'Pilih file, isi link, atau tulis jawaban terlebih dahulu.']);
        }

        $kolom = [
            'jawaban_teks' => $teks,
            'dikumpulkan_pada' => now(),
            'terlambat' => $terlambat,
        ];

        if ($file) {
            $kolom = array_merge($kolom, $this->gantiFile($lama, $file));
        }

        $tugas->pengumpulan()->updateOrCreate(['siswa_id' => $siswa->id], $kolom);
    }

    // Link disimpan bersama jawaban teks, jadi tidak perlu kolom baru
    private function susunTeks(Tugas $tugas, array $data): ?string
    {
        $teks = $tugas->kumpul_teks ? ($data['jawaban_teks'] ?? null) : null;

        if (! empty($data['link'])) {
            $teks = trim($teks . "\nLink: " . $data['link']);
        }

        return $teks;
    }

    private function gantiFile(?PengumpulanTugas $lama, UploadedFile $file): array
    {
        if ($lama?->file_path) {
            Storage::disk('public')->delete($lama->file_path);
        }

        return [
            'file_path' => $file->store('pengumpulan-tugas', 'public'),
            'file_nama' => $file->getClientOriginalName(),
        ];
    }
}