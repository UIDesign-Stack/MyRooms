<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\Siswa;
use App\Services\RekapNilaiSiswa;
use App\Support\Kkm;
use Inertia\Inertia;
use Inertia\Response;

class NilaiController extends Controller
{
    public function index(RekapNilaiSiswa $rekap): Response
    {
        $siswa = Siswa::with('kelas')->where('user_id', auth()->id())->firstOrFail();

        return Inertia::render('Siswa/Nilai', [
            'mapel' => $rekap->perMapel($siswa, Semester::aktif()->value('id')),
            'kkm' => Kkm::untuk($siswa->kelas->nama, Kkm::peta()),
        ]);
    }
}