<?php

namespace App\Services;

use App\Models\Kelas;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Membuat file templat Excel untuk impor siswa
class TemplatSiswa
{
    public const KOLOM = [
        'nis', 'nama', 'jenis_kelamin', 'kelas', 'email',
        'tempat_lahir', 'tanggal_lahir', 'nama_wali', 'hp_wali', 'alamat',
    ];

    public const MAKS_SISWA = 500;

    public function buat(): Spreadsheet
    {
        $buku = new Spreadsheet();
        $this->isiLembarData($buku->getActiveSheet());
        $this->isiLembarPetunjuk($buku->createSheet()->setTitle('Petunjuk'));
        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    private function isiLembarData(Worksheet $lembar): void
    {
        $lembar->fromArray(self::KOLOM, null, 'A1');
        $lembar->getStyle('A1:J1')->getFont()->setBold(true);

        // NIS dan nomor HP sebagai teks agar angka nol di depan tidak hilang
        $barisAkhir = self::MAKS_SISWA + 1;
        foreach (['A', 'I'] as $k) {
            $lembar->getStyle("{$k}2:{$k}{$barisAkhir}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }

        foreach (range('A', 'J') as $k) {
            $lembar->getColumnDimension($k)->setWidth(18);
        }
    }

    private function isiLembarPetunjuk(Worksheet $lembar): void
    {
        $lembar->fromArray([
            ['Isi data mulai baris 2 pada lembar pertama. Maksimal ' . self::MAKS_SISWA . ' siswa.'],
            ['Wajib: nis, nama, jenis_kelamin (L atau P), kelas.'],
            ['Format tanggal_lahir: 2009-05-21'],
            ['Kelas yang tersedia: ' . Kelas::orderBy('nama')->pluck('nama')->implode(', ')],
        ], null, 'A1');
        $lembar->setCellValueExplicit('A5', 'Email boleh kosong.', DataType::TYPE_STRING);
    }
}