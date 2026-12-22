<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Support\BobotNilai;
use App\Support\Kkm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PengaturanController extends Controller
{
    private const TEKS = [
        'nama_sekolah', 'npsn', 'alamat_sekolah',
        'kepala_sekolah', 'nip_kepala_sekolah',
        'nama_guru', 'nip_guru',
    ];

    public function edit(): Response
    {
        $nilai = Pengaturan::pluck('nilai', 'kunci');
        $kkm = Kkm::peta();
        $bobot = BobotNilai::ambil();

        return Inertia::render('Admin/Pengaturan/Index', [
            'pengaturan' => collect(self::TEKS)
                ->mapWithKeys(fn ($k) => [$k => $nilai[$k] ?? ''])
                ->all()
                + ['kkm_x' => $kkm['X'], 'kkm_xi' => $kkm['XI'], 'kkm_xii' => $kkm['XII']]
                + [
                    'bobot_tugas' => $bobot['tugas'],
                    'bobot_ujian_harian' => $bobot['harian'],
                    'bobot_uts' => $bobot['uts'],
                    'bobot_uas' => $bobot['uas'],
                ],
            // Kelas yang namanya tidak diawali X, XI, atau XII tidak punya KKM
            'kelasTanpaTingkat' => Kelas::orderBy('nama')->pluck('nama')
                ->filter(fn ($n) => Kkm::tingkat($n) === null)
                ->values(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_sekolah' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'alamat_sekolah' => ['nullable', 'string', 'max:255'],
            'kepala_sekolah' => ['nullable', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:30'],
            'nama_guru' => ['nullable', 'string', 'max:150'],
            'nip_guru' => ['nullable', 'string', 'max:30'],
            'kkm_x' => ['required', 'integer', 'between:1,100'],
            'kkm_xi' => ['required', 'integer', 'between:1,100'],
            'kkm_xii' => ['required', 'integer', 'between:1,100'],
            'bobot_tugas' => ['required', 'integer', 'between:0,100'],
            'bobot_ujian_harian' => ['required', 'integer', 'between:0,100'],
            'bobot_uts' => ['required', 'integer', 'between:0,100'],
            'bobot_uas' => ['required', 'integer', 'between:0,100'],
        ], [
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            '*.required' => 'Wajib diisi.',
            'kkm_x.between' => 'KKM harus antara 1 sampai 100.',
            'kkm_xi.between' => 'KKM harus antara 1 sampai 100.',
            'kkm_xii.between' => 'KKM harus antara 1 sampai 100.',
            '*.between' => 'Harus antara 0 sampai 100.',
        ]);

        $jumlah = $data['bobot_tugas'] + $data['bobot_ujian_harian'] + $data['bobot_uts'] + $data['bobot_uas'];
        if ($jumlah !== 100) {
            throw ValidationException::withMessages([
                'bobot' => "Jumlah bobot harus tepat 100%. Sekarang {$jumlah}%.",
            ]);
        }

        foreach (self::TEKS as $kunci) {
            $nilai = trim((string) ($data[$kunci] ?? ''));
            Pengaturan::simpan($kunci, $nilai === '' ? null : $nilai);
        }
        foreach (['kkm_x', 'kkm_xi', 'kkm_xii', 'bobot_tugas', 'bobot_ujian_harian', 'bobot_uts', 'bobot_uas'] as $kunci) {
            Pengaturan::simpan($kunci, (string) $data[$kunci]);
        }

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
