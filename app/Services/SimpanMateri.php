<?php

namespace App\Services;

use App\Models\Materi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SimpanMateri
{
    public function __construct(private FileMateri $berkas)
    {
    }

    // Menambah materi baru, atau memperbarui $lama. Mengembalikan kolom yang disimpan.
    public function simpan(array $data, ?UploadedFile $file, bool $diterbitkan, ?Materi $lama = null): array
    {
        $kolom = [
            'mapel_id' => $data['mapel_id'],
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'jenis' => $data['jenis'],
            'diterbitkan' => $diterbitkan,
            ...$this->kolomIsi($data, $file, $lama),
        ];

        DB::transaction(function () use ($kolom, $data, $lama) {
            if ($lama) {
                $lama->update($kolom);
                $materi = $lama;
            } else {
                $materi = Materi::create($kolom);
            }

            $materi->kelas()->sync($data['kelas_ids']);
        });

        return $kolom;
    }

    // Kolom yang tergantung jenis materi, sekaligus mengurus file lama maupun baru
    private function kolomIsi(array $data, ?UploadedFile $file, ?Materi $lama): array
    {
        $kosong = [
            'file_path' => null,
            'file_nama' => null,
            'file_ukuran' => null,
            'pdf_path' => null,
            'url' => null,
            'isi' => null,
        ];

        if ($data['jenis'] === 'file') {
            if ($file) {
                if ($lama) {
                    $this->berkas->hapus($lama);
                }

                return array_merge($kosong, $this->berkas->simpan($file));
            }

            return $lama?->jenis === 'file'
                ? array_merge($kosong, $lama->only(['file_path', 'file_nama', 'file_ukuran', 'pdf_path']))
                : $kosong;
        }

        if ($lama) {
            $this->berkas->hapus($lama);
        }

        $kolom = $data['jenis'] === 'link' ? ['url' => $data['url']] : ['isi' => $data['isi']];

        return array_merge($kosong, $kolom);
    }
}