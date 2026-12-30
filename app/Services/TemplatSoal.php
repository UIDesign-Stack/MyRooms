<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Membuat file templat Excel untuk impor bank soal
class TemplatSoal
{
    // Judul kolom pada templat impor, urutannya sama dengan file templat
    private const KOLOM = [
        'tipe', 'pertanyaan', 'poin',
        'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e',
        'kunci', 'kata_kunci', 'contoh_jawaban',
    ];

    public const MAKS_BARIS = 500;

    public function buat(): Spreadsheet
    {
        $buku = new Spreadsheet();
        $this->isiLembarSoal($buku->getActiveSheet());
        $this->isiLembarPetunjuk($buku->createSheet());
        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    private function isiLembarSoal(Worksheet $lembar): void
    {
        $lembar->setTitle('Soal');
        $lembar->fromArray(self::KOLOM, null, 'A1');
        $lembar->fromArray([
            ['pg', '[CONTOH] Organel penghasil energi pada sel adalah...', 2, 'Nukleus', 'Mitokondria', 'Ribosom', 'Lisosom', '', 'B', '', ''],
            ['essay', '[CONTOH] Jelaskan proses fotosintesis!', 10, '', '', '', '', '', '', 'klorofil; cahaya matahari; glukosa; oksigen', 'Tumbuhan menyerap cahaya matahari dengan klorofil...'],
        ], null, 'A2');
        $lembar->getStyle('A1:K1')->getFont()->setBold(true);

        foreach (range('A', 'K') as $kolom) {
            $lembar->getColumnDimension($kolom)->setAutoSize(true);
        }
    }

    private function isiLembarPetunjuk(Worksheet $lembar): void
    {
        $lembar->setTitle('Petunjuk');
        $lembar->fromArray(array_map(fn ($b) => [$b], [
            'Petunjuk pengisian',
            'Isi sheet "Soal". Baris pertama adalah judul kolom, jangan diubah atau dihapus.',
            'tipe: isi pg atau essay.',
            'pertanyaan: isi pertanyaan, wajib.',
            'poin: bilangan bulat 1 sampai 1000.',
            'Soal pg: isi minimal opsi_a dan opsi_b (sampai opsi_e), lalu isi kolom kunci dengan huruf jawaban yang benar, misalnya B.',
            'Soal essay: isi kata_kunci, pisahkan dengan titik koma atau koma. contoh_jawaban boleh dikosongkan.',
            'Baris yang pertanyaannya diawali [CONTOH] dilewati saat impor.',
            'Maksimal ' . self::MAKS_BARIS . ' soal per file.',
            'Kalau ada satu baris bermasalah, seluruh file tidak diimpor dan daftar masalahnya ditampilkan.',
        ]), null, 'A1');
        $lembar->getStyle('A1')->getFont()->setBold(true);
        $lembar->getColumnDimension('A')->setWidth(110);
    }
}