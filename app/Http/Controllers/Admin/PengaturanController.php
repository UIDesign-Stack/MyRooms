<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PengaturanRequest;
use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Support\BobotNilai;
use App\Support\Kkm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class PengaturanController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Pengaturan/Index', [
            'pengaturan' => $this->teks() + $this->kkm() + $this->bobot(),
            // Kelas yang namanya tidak diawali X, XI, atau XII tidak punya KKM
            'kelasTanpaTingkat' => Kelas::orderBy('nama')->pluck('nama')
                ->filter(fn ($n) => Kkm::tingkat($n) === null)
                ->values(),
        ]);
    }

    public function update(PengaturanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        foreach (PengaturanRequest::TEKS as $kunci) {
            $nilai = trim((string) ($data[$kunci] ?? ''));
            Pengaturan::simpan($kunci, $nilai === '' ? null : $nilai);
        }

        foreach ([...PengaturanRequest::KKM, ...PengaturanRequest::BOBOT] as $kunci) {
            Pengaturan::simpan($kunci, (string) $data[$kunci]);
        }

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }

    private function teks(): array
    {
        $nilai = Pengaturan::pluck('nilai', 'kunci');

        return (new Collection(PengaturanRequest::TEKS))
            ->mapWithKeys(fn ($k) => [$k => $nilai[$k] ?? ''])
            ->all();
    }

    private function kkm(): array
    {
        $kkm = Kkm::peta();

        return ['kkm_x' => $kkm['X'], 'kkm_xi' => $kkm['XI'], 'kkm_xii' => $kkm['XII']];
    }

    private function bobot(): array
    {
        $bobot = BobotNilai::ambil();

        return [
            'bobot_tugas' => $bobot['tugas'],
            'bobot_ujian_harian' => $bobot['harian'],
            'bobot_uts' => $bobot['uts'],
            'bobot_uas' => $bobot['uas'],
        ];
    }
}