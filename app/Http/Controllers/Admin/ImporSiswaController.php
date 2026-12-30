<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PembacaImporSiswa;
use App\Services\SimpanImporSiswa;
use App\Services\TemplatSiswa;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImporSiswaController extends Controller
{
    public function templat(TemplatSiswa $templat)
    {
        $buku = $templat->buat();

        return response()->streamDownload(
            fn () => (new Xlsx($buku))->save('php://output'),
            'templat-siswa.xlsx'
        );
    }

    public function impor(Request $request, PembacaImporSiswa $pembaca, SimpanImporSiswa $penyimpan)
    {
        $request->validate(
            ['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:2048']],
            ['file.mimes' => 'File harus berformat Excel (.xlsx atau .xls).']
        );

        $data = $pembaca->baca($request->file('file')->getRealPath());
        $penyimpan->simpan($data);

        return back()->with('success', count($data) . ' siswa berhasil diimpor.');
    }
}