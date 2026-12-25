<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Semester;
use App\Models\Siswa;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AbsensiController extends Controller
{
    public function index(): Response
    {
        $siswaId = Siswa::where('user_id', auth()->id())->firstOrFail()->id;
        $semesterId = Semester::aktif()->value('id');

        $absensi = Absensi::query()
            ->join('mapel', 'mapel.id', '=', 'absensi.mapel_id')
            ->where('absensi.siswa_id', $siswaId)
            ->where('mapel.semester_id', $semesterId)
            ->orderByDesc('absensi.tanggal')
            ->get(['absensi.id', 'absensi.tanggal', 'absensi.status', 'absensi.alasan', 'mapel.nama as mapel'])
            ->map(fn ($a) => [
                'id' => $a->id,
                'tanggal' => Carbon::parse($a->tanggal)->format('Y-m-d'),
                'status' => $a->status,
                'alasan' => $a->alasan,
                'mapel' => $a->mapel,
            ]);

        return Inertia::render('Siswa/Absensi', ['absensi' => $absensi]);
    }
}
