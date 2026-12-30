<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Models\Semester;
use App\Services\ExcelLaporan;
use App\Services\PenyusunLaporan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanController extends Controller
{
    // Jenis laporan => izin yang dibutuhkan
    private const IZIN = [
        'absensi' => 'laporan.absensi',
        'nilai' => 'laporan.nilai',
        'siswa' => 'laporan.administrasi',
    ];

    public function __construct(private PenyusunLaporan $penyusun)
    {
    }

    public function index(Request $request)
    {
        return Inertia::render('Admin/Laporan', $this->susun($request) + [
            'semesterList' => Semester::orderByDesc('tahun_ajaran')->get()
                ->map(fn ($s) => ['id' => $s->id, 'label' => $s->label]),
            'kelasList' => Kelas::orderBy('nama')->get(['id', 'nama']),
            'sekolah' => Pengaturan::pluck('nilai', 'kunci'),
        ]);
    }

    public function excel(Request $request, ExcelLaporan $excel)
    {
        $data = $this->susun($request);
        abort_unless($data['baris'], 404, 'Tidak ada data.');

        $buku = $excel->buat($data['judul'], $data['baris']);

        return response()->streamDownload(
            fn () => (new Xlsx($buku))->save('php://output'),
            "laporan-{$data['filter']['jenis']}.xlsx"
        );
    }

    // Menentukan jenis dan memeriksa izin sebelum data diambil
    private function susun(Request $request): array
    {
        $jenis = in_array($request->jenis, array_keys(self::IZIN), true) ? $request->jenis : 'absensi';
        abort_unless($request->user()->can(self::IZIN[$jenis]), 403);

        return $this->penyusun->susun($request, $jenis);
    }
}