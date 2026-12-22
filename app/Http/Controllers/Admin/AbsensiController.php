<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Semester;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AbsensiController extends Controller
{
    // Daftar kelas dan mapel yang diajar
    public function index(Request $request): Response
    {
        $semesterList = Semester::orderByDesc('tahun_ajaran')->orderBy('jenis')->get()
            ->map(fn (Semester $s) => ['id' => $s->id, 'label' => $s->label, 'aktif' => $s->aktif]);

        $semesterId = (int) ($request->semester_id
            ?: ($semesterList->firstWhere('aktif', true)['id'] ?? $semesterList->first()['id'] ?? 0));

        // Hanya mapel aktif yang muncul di absensi
        $mapel = Mapel::query()
            ->where('semester_id', $semesterId)
            ->where('aktif', true)
            ->with(['kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->orderBy('nama')
            ->get();

        $mapelIds = $mapel->pluck('id');

        $jumlahSiswa = Siswa::where('aktif', true)
            ->selectRaw('kelas_id, count(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $rekap = Absensi::query()
            ->whereIn('mapel_id', $mapelIds)
            ->selectRaw("mapel_id, kelas_id, count(*) as total, sum(case when status = 'hadir' then 1 else 0 end) as hadir, max(tanggal) as terakhir")
            ->groupBy('mapel_id', 'kelas_id')
            ->get()
            ->keyBy(fn ($r) => "{$r->mapel_id}-{$r->kelas_id}");

        $hariIni = Absensi::query()
            ->whereIn('mapel_id', $mapelIds)
            ->whereDate('tanggal', now()->toDateString())
            ->select('mapel_id', 'kelas_id')
            ->distinct()
            ->get()
            ->map(fn ($r) => "{$r->mapel_id}-{$r->kelas_id}")
            ->flip();

        $baris = $mapel->flatMap(fn (Mapel $m) => $m->kelas->map(function (Kelas $k) use ($m, $jumlahSiswa, $rekap, $hariIni) {
            $kunci = "{$m->id}-{$k->id}";
            $r = $rekap->get($kunci);

            return [
                'mapel_id' => $m->id,
                'kelas_id' => $k->id,
                'mapel' => $m->nama,
                'kelas' => $k->nama,
                'siswa' => (int) ($jumlahSiswa[$k->id] ?? 0),
                'hari_ini' => $hariIni->has($kunci),
                'persen' => $r ? (int) round($r->hadir / $r->total * 100) : null,
                'terakhir' => $r?->terakhir,
            ];
        }))->values();

        $ringkas = [
            'total' => $baris->count(),
            'sudah' => $baris->where('hari_ini', true)->count(),
            'belum' => $baris->where('hari_ini', false)->count(),
        ];

        if ($cari = mb_strtolower((string) $request->search)) {
            $baris = $baris->filter(fn ($b) => str_contains(mb_strtolower($b['kelas']), $cari)
                || str_contains(mb_strtolower($b['mapel']), $cari));
        }
        if ($request->status === 'sudah') {
            $baris = $baris->where('hari_ini', true);
        } elseif ($request->status === 'belum') {
            $baris = $baris->where('hari_ini', false);
        }

        return Inertia::render('Admin/Absensi/Index', [
            'baris' => $baris->values(),
            'semesterList' => $semesterList,
            'filters' => [
                'semester_id' => $semesterId,
                'search' => $request->search,
                'status' => $request->status,
            ],
            'ringkas' => $ringkas,
        ]);
    }

    // Halaman isi absensi untuk satu kelas dan satu mapel
    public function input(Request $request, Mapel $mapel, Kelas $kelas): Response|RedirectResponse
    {
        if ($tolak = $this->periksa($mapel, $kelas)) {
            return $tolak;
        }

        $tanggal = $this->tanggal($request->query('tanggal'));

        $siswa = Siswa::query()
            ->join('users', 'users.id', '=', 'siswa.user_id')
            ->where('siswa.kelas_id', $kelas->id)
            ->where('siswa.aktif', true)
            ->orderBy('users.name')
            ->select('siswa.id', 'siswa.nis', 'users.name as nama')
            ->get();

        $ada = Absensi::query()
            ->where('mapel_id', $mapel->id)
            ->where('kelas_id', $kelas->id)
            ->whereDate('tanggal', $tanggal)
            ->get()
            ->keyBy('siswa_id');

        return Inertia::render('Admin/Absensi/Input', [
            'mapel' => ['id' => $mapel->id, 'nama' => $mapel->nama, 'kode' => $mapel->kode],
            'kelas' => ['id' => $kelas->id, 'nama' => $kelas->nama],
            'tanggal' => $tanggal,
            'hariIni' => now()->toDateString(),
            'sudahAda' => $ada->isNotEmpty(),
            'siswa' => $siswa->map(fn ($s) => [
                'id' => $s->id,
                'nis' => $s->nis,
                'nama' => $s->nama,
                'status' => $ada[$s->id]->status ?? 'hadir',
                'alasan' => $ada[$s->id]->alasan ?? '',
            ])->values(),
        ]);
    }

    public function simpan(Request $request, Mapel $mapel, Kelas $kelas): RedirectResponse
    {
        if ($tolak = $this->periksa($mapel, $kelas)) {
            return $tolak;
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'siswa' => ['required', 'array', 'min:1'],
            'siswa.*.siswa_id' => ['required', 'integer', 'distinct'],
            'siswa.*.status' => ['required', Rule::in(['hadir', 'izin', 'sakit', 'alpa'])],
            'siswa.*.alasan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal absensi tidak boleh melewati hari ini.',
        ]);

        // Hanya siswa aktif di kelas ini yang boleh diabsen
        $sah = Siswa::where('kelas_id', $kelas->id)->where('aktif', true)->pluck('id')->all();
        foreach ($data['siswa'] as $i => $baris) {
            if (! in_array((int) $baris['siswa_id'], $sah, true)) {
                throw ValidationException::withMessages(["siswa.{$i}.siswa_id" => 'Siswa tidak terdaftar di kelas ini.']);
            }
            if (in_array($baris['status'], ['izin', 'sakit'], true) && blank($baris['alasan'] ?? null)) {
                throw ValidationException::withMessages(["siswa.{$i}.alasan" => 'Alasan wajib diisi untuk izin atau sakit.']);
            }
        }

        DB::transaction(function () use ($data, $mapel, $kelas) {
            foreach ($data['siswa'] as $baris) {
                $perluAlasan = in_array($baris['status'], ['izin', 'sakit'], true);

                Absensi::updateOrCreate(
                    [
                        'mapel_id' => $mapel->id,
                        'siswa_id' => $baris['siswa_id'],
                        'tanggal' => $data['tanggal'],
                    ],
                    [
                        'kelas_id' => $kelas->id,
                        'status' => $baris['status'],
                        'alasan' => $perluAlasan ? trim($baris['alasan']) : null,
                    ]
                );
            }
        });

        $hitung = collect($data['siswa'])->countBy('status');
        $ringkasan = sprintf(
            '%d hadir, %d izin, %d sakit, %d alpa',
            $hitung['hadir'] ?? 0, $hitung['izin'] ?? 0, $hitung['sakit'] ?? 0, $hitung['alpa'] ?? 0
        );

        return redirect()
            ->route('admin.absensi.index', ['semester_id' => $mapel->semester_id])
            ->with('success', "Absensi {$mapel->nama} kelas {$kelas->nama} tanggal "
                . Carbon::parse($data['tanggal'])->format('d/m/Y') . " tersimpan: {$ringkasan}.");
    }

    private function periksa(Mapel $mapel, Kelas $kelas): ?RedirectResponse
    {
        // Pasangan mapel dan kelas harus benar-benar ada
        abort_unless($mapel->kelas()->whereKey($kelas->id)->exists(), 404);

        if (! $mapel->aktif) {
            return redirect()->route('admin.absensi.index')
                ->with('error', "Mapel {$mapel->nama} sedang nonaktif, jadi tidak bisa diabsen.");
        }

        return null;
    }

    // Tanggal tidak valid atau di masa depan dianggap hari ini
    private function tanggal(?string $nilai): string
    {
        $hariIni = now()->toDateString();

        if (! $nilai || ! Carbon::hasFormat($nilai, 'Y-m-d')) {
            return $hariIni;
        }

        return $nilai > $hariIni ? $hariIni : $nilai;
    }
}
