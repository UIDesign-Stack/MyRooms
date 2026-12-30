<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ExcelLaporan
{
    public function buat(array $judul, array $baris): Spreadsheet
    {
        $buku = new Spreadsheet();
        $lembar = $buku->getActiveSheet();

        foreach ([$judul, ...$baris] as $r => $isi) {
            foreach (array_values($isi) as $k => $nilai) {
                // Teks ditulis apa adanya agar nol di depan tidak hilang dan tidak dibaca sebagai rumus
                $sel = $lembar->getCell([$k + 1, $r + 1]);
                is_string($nilai) ? $sel->setValueExplicit($nilai, DataType::TYPE_STRING) : $sel->setValue($nilai);
            }
        }

        $lembar->getStyle('1:1')->getFont()->setBold(true);
        for ($k = 1; $k <= count($judul); $k++) {
            $lembar->getColumnDimensionByColumn($k)->setAutoSize(true);
        }

        return $buku;
    }
}