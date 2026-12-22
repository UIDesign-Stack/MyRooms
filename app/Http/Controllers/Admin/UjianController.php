<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\MengelolaSoal;
use App\Http\Controllers\Controller;
use App\Models\JawabanUjian;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PercobaanUjian;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use App\Support\Kkm;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UjianController extends Controller
{
    use MengelolaSoal;

    public function index(Request $request): Response
    {
        $semesterList = $this->semesterList();
        $semesterId = (int) ($request->semester_id
            ?: ($semesterList->firstWhere('aktif', true)['id'] ?? $semesterList->first()['id'] ?? 0));

        $daftar = Ujian::query()
            ->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId))
            ->with(['mapel:id,nama', 'kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->orderByDesc('mulai_pada')
            ->get();

        $ids = $daftar->pluck('id');

        $soalPer = Soal::whereIn('ujian_id', $ids)
            ->selectRaw('ujian_id, tipe, count(*) as total')
            ->groupBy('ujian_id', 'tipe')
            ->get()
            ->groupBy('ujian_id');

        $selesaiPer = PercobaanUjian::whereIn('ujian_id', $ids)->where('status', 'selesai')
            ->selectRaw('ujian_id, count(*) as total')
            ->groupBy('ujian_id')
            ->pluck('total', 'ujian_id');

        // Jawaban essay yang sudah dikumpulkan tapi belum dikoreksi guru
        $menungguPer = JawabanUjian::query()
            ->join('percobaan_ujian', 'percobaan_ujian.id', '=', 'jawaban_ujian.percobaan_id')
            ->join('soal', 'soal.id', '=', 'jawaban_ujian.soal_id')
            ->whereIn('percobaan_ujian.ujian_id', $ids)
            ->where('percobaan_ujian.status', 'selesai')
            ->where('soal.tipe', 'essay')
            ->whereNull('jawaban_ujian.dinilai_pada')
            ->selectRaw('percobaan_ujian.ujian_id as ujian_id, count(*) as total')
            ->groupBy('percobaan_ujian.ujian_id')
            ->pluck('total', 'ujian_id');

        $siswaPerKelas = Siswa::where('aktif', true)
            ->selectRaw('kelas_id, count(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $baris = $daftar->map(function (Ujian $u) use ($soalPer, $selesaiPer, $menungguPer, $siswaPerKelas) {
            $soal = $soalPer->get($u->id, collect())->pluck('total', 'tipe');

            return [
                'id' => $u->id,
                'judul' => $u->judul,
                'jenis' => $u->jenis,
                'mapel_id' => $u->mapel_id,
                'mapel' => $u->mapel->nama,
                'kelas_ids' => $u->kelas->pluck('id')->all(),
                'kelas' => $u->kelas->pluck('nama')->all(),
                'mulai' => $u->mulai_pada->format('Y-m-d\TH:i'),
                'durasi' => $u->durasi_menit,
                'pg' => (int) ($soal['pg'] ?? 0),
                'essay' => (int) ($soal['essay'] ?? 0),
                'selesai' => (int) ($selesaiPer[$u->id] ?? 0),
                'total' => (int) $u->kelas->sum(fn ($k) => (int) ($siswaPerKelas[$k->id] ?? 0)),
                'status' => $u->status,
                'essay_menunggu' => (int) ($menungguPer[$u->id] ?? 0),
            ];
        });

        $ringkas = [
            'total' => $baris->count(),
            'berlangsung' => $baris->where('status', 'berlangsung')->count(),
            'terjadwal' => $baris->where('status', 'terjadwal')->count(),
            'essay' => (int) $baris->sum('essay_menunggu'),
        ];

        $baris = $baris
            ->when($request->mapel_id, fn ($c, $v) => $c->where('mapel_id', (int) $v))
            ->when($request->kelas_id, fn ($c, $v) => $c->filter(fn ($b) => in_array((int) $v, $b['kelas_ids'], true)))
            ->when($request->status, fn ($c, $v) => $c->where('status', $v))
            ->when($request->search, fn ($c, $v) => $c->filter(
                fn ($b) => str_contains(mb_strtolower($b['judul']), mb_strtolower($v))
            ))
            ->values();

        $perHalaman = 8;
        $halaman = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $baris->forPage($halaman, $perHalaman)->values(),
            $baris->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return Inertia::render('Admin/Ujian/Index', [
            'ujian' => $paginator,
            'semesterList' => $semesterList,
            'mapelList' => Mapel::where('semester_id', $semesterId)->orderBy('nama')->get(['id', 'nama']),
            'kelasList' => Kelas::orderBy('nama')->get(['id', 'nama']),
            'filters' => [
                'semester_id' => $semesterId,
                'mapel_id' => $request->mapel_id,
                'kelas_id' => $request->kelas_id,
                'status' => $request->status,
                'search' => $request->search,
            ],
            'ringkas' => $ringkas,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Ujian/Form', [
            'semesterList' => $this->semesterList(),
            'mapelList' => $this->mapelList(),
            'bank' => $this->bankSoal(),
            'semesterDefault' => (int) ($request->semester_id ?: Semester::aktif()->value('id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            $this->aturanUjian() + [
                'mapel_id' => ['required', 'exists:mapel,id'],
                'kelas_ids' => ['required', 'array', 'min:1'],
                'kelas_ids.*' => ['integer', 'exists:kelas,id'],
                'komposisi' => ['required', Rule::in(['campuran', 'pg', 'essay'])],
                'bobot_pg' => ['required', 'integer', 'between:0,100'],
                'soal' => ['required', 'array', 'min:1', 'max:200'],
            ] + $this->aturanSoal('soal.*.'),
            $this->pesan()
        );

        $mapel = Mapel::findOrFail($data['mapel_id']);
        $this->pastikanKelas($mapel, $data['kelas_ids']);
        $soal = $this->soalTervalidasi($data['soal'], $data['komposisi']);

        DB::transaction(function () use ($request, $data, $mapel, $soal) {
            $ujian = Ujian::create(array_merge($this->kolomUjian($request, $data), [
                'mapel_id' => $mapel->id,
                'komposisi' => $data['komposisi'],
                'bobot_pg' => $this->bobotPg($data['komposisi'], (int) $data['bobot_pg']),
            ]));
            $ujian->kelas()->sync($data['kelas_ids']);
            $this->simpanSoalUjian($ujian, $soal);
        });

        return redirect()
            ->route('admin.ujian.index', ['semester_id' => $mapel->semester_id])
            ->with('success', "Ujian {$data['judul']} berhasil dibuat dengan " . count($soal) . ' soal.');
    }

    public function edit(Ujian $ujian): Response
    {
        $ujian->load(['mapel:id,semester_id', 'kelas']);

        $soal = Soal::where('ujian_id', $ujian->id)
            ->with(['opsi', 'kataKunci'])
            ->orderBy('urutan')
            ->get()
            ->map(fn (Soal $s) => $this->bentukSoal($s));

        return Inertia::render('Admin/Ujian/Form', [
            'ujian' => [
                'id' => $ujian->id,
                'judul' => $ujian->judul,
                'jenis' => $ujian->jenis,
                'semester_id' => $ujian->mapel->semester_id,
                'mapel_id' => $ujian->mapel_id,
                'kelas_ids' => $ujian->kelas->pluck('id')->all(),
                'tanggal' => $ujian->mulai_pada->format('Y-m-d'),
                'jam' => $ujian->mulai_pada->format('H:i'),
                'durasi_menit' => $ujian->durasi_menit,
                'komposisi' => $ujian->komposisi,
                'bobot_pg' => $ujian->bobot_pg,
                'acak_soal' => $ujian->acak_soal,
                'acak_opsi' => $ujian->acak_opsi,
                'tampilkan_nilai' => $ujian->tampilkan_nilai,
                'batas_pindah' => $ujian->batas_pindah,
                'diterbitkan' => $ujian->diterbitkan,
                'soal' => $soal,
                'terkunci' => $ujian->percobaan()->exists(),
            ],
            'semesterList' => $this->semesterList(),
            'mapelList' => $this->mapelList($ujian->mapel_id),
            'bank' => $this->bankSoal(),
        ]);
    }

    public function update(Request $request, Ujian $ujian): RedirectResponse
    {
        // Ujian yang sudah dikerjakan siswa: soal, mapel, kelas, dan bobot dikunci supaya hasilnya tidak rusak
        $terkunci = $ujian->percobaan()->exists();

        $aturan = $this->aturanUjian();
        if (! $terkunci) {
            $aturan += [
                'mapel_id' => ['required', 'exists:mapel,id'],
                'kelas_ids' => ['required', 'array', 'min:1'],
                'kelas_ids.*' => ['integer', 'exists:kelas,id'],
                'komposisi' => ['required', Rule::in(['campuran', 'pg', 'essay'])],
                'bobot_pg' => ['required', 'integer', 'between:0,100'],
                'soal' => ['required', 'array', 'min:1', 'max:200'],
            ] + $this->aturanSoal('soal.*.');
        }

        $data = $request->validate($aturan, $this->pesan());

        if ($terkunci) {
            $ujian->update($this->kolomUjian($request, $data));
            $pesan = "Ujian {$data['judul']} diperbarui. Soal dan kelas tidak bisa diubah karena sudah dikerjakan siswa.";
        } else {
            $mapel = Mapel::findOrFail($data['mapel_id']);
            $this->pastikanKelas($mapel, $data['kelas_ids']);
            $soal = $this->soalTervalidasi($data['soal'], $data['komposisi']);

            DB::transaction(function () use ($request, $data, $mapel, $soal, $ujian) {
                $ujian->update(array_merge($this->kolomUjian($request, $data), [
                    'mapel_id' => $mapel->id,
                    'komposisi' => $data['komposisi'],
                    'bobot_pg' => $this->bobotPg($data['komposisi'], (int) $data['bobot_pg']),
                ]));
                $ujian->kelas()->sync($data['kelas_ids']);

                // Belum ada jawaban siswa, jadi soal aman dibuat ulang
                Soal::where('ujian_id', $ujian->id)->delete();
                $this->simpanSoalUjian($ujian, $soal);
            });

            $pesan = "Ujian {$data['judul']} berhasil diperbarui.";
        }

        return redirect()
            ->route('admin.ujian.index', ['semester_id' => $ujian->fresh()->mapel->semester_id])
            ->with('success', $pesan);
    }

    public function destroy(Ujian $ujian): RedirectResponse
    {
        if ($ujian->percobaan()->exists()) {
            return back()->with('error', "Ujian {$ujian->judul} sudah dikerjakan siswa, jadi tidak bisa dihapus. Jadikan draft saja lewat menu Ubah.");
        }

        $judul = $ujian->judul;
        $ujian->delete(); // soal dan kelas ikut terhapus (cascade)

        return back()->with('success', "Ujian {$judul} berhasil dihapus.");
    }

    // ---------- Hasil ----------

    public function hasil(Ujian $ujian): Response
    {
        $ujian->load(['mapel:id,nama', 'kelas']);
        $kelasIds = $ujian->kelas->pluck('id');
        $percobaan = $ujian->percobaan()->withCount('jawaban')->with('log')->get()->keyBy('siswa_id');
        $adaEssay = Soal::where('ujian_id', $ujian->id)->where('tipe', 'essay')->exists();

        $siswa = Siswa::query()
            ->join('users', 'users.id', '=', 'siswa.user_id')
            ->join('kelas', 'kelas.id', '=', 'siswa.kelas_id')
            ->where(function ($q) use ($kelasIds, $percobaan) {
                $q->where(fn ($w) => $w->whereIn('siswa.kelas_id', $kelasIds)->where('siswa.aktif', true))
                    ->orWhereIn('siswa.id', $percobaan->keys());
            })
            ->orderBy('users.name')
            ->select('siswa.id', 'siswa.nis', 'users.name as nama', 'kelas.nama as kelas')
            ->get();

        $angka = fn ($v) => $v === null ? null : (float) $v;

        $kkmPeta = Kkm::peta();

        $baris = $siswa->map(function ($s) use ($percobaan, $adaEssay, $angka, $kkmPeta) {
            $p = $percobaan->get($s->id);

            return [
                'id' => $s->id,
                'nis' => $s->nis,
                'nama' => $s->nama,
                'kelas' => $s->kelas,
                'kkm' => Kkm::untuk($s->kelas, $kkmPeta),
                // "susulan": percobaan tanpa jawaban sama sekali, nilainya diisi manual oleh guru
                'status' => $p ? ($p->status === 'selesai' && $p->jawaban_count === 0 ? 'susulan' : $p->status) : 'belum',
                'durasi' => $p?->lama_menit,
                'pg' => $p ? $angka($p->nilai_pg) : null,
                'essay' => $p ? $angka($p->nilai_essay) : null,
                'akhir' => $p ? $angka($p->nilai_akhir) : null,
                'menunggu' => $p && $p->status === 'selesai' && $p->jawaban_count > 0 && $adaEssay && $p->nilai_essay === null,
                'pindah' => $p?->jumlah_pindah ?? 0,
                'log' => $p
                    ? $p->log->sortBy('terjadi_pada')->map(fn ($l) => $l->terjadi_pada->format('H.i') . ': '
                        . ($l->kejadian === 'keluar_halaman'
                            ? 'keluar dari halaman ujian' . ($l->durasi_detik !== null ? " ({$l->durasi_detik} detik)" : '')
                            : 'ujian otomatis dikumpulkan'))->values()->all()
                    : [],
            ];
        })->values();

        $nilai = $baris->pluck('akhir')->filter(fn ($v) => $v !== null);

        return Inertia::render('Admin/Ujian/Hasil', [
            'ujian' => [
                'id' => $ujian->id,
                'judul' => $ujian->judul,
                'mapel' => $ujian->mapel->nama,
                'kelas' => $ujian->kelas->pluck('nama')->implode(', '),
                'jenis' => $ujian->jenis,
                'dapat_susulan' => $ujian->status === 'selesai',
                'komposisi' => $ujian->komposisi,
                'bobot_pg' => $ujian->bobot_pg,
                'bobot_essay' => $ujian->bobot_essay,
                'batas_pindah' => $ujian->batas_pindah,
                'ada_essay' => $adaEssay,
            ],
            'baris' => $baris,
            'ringkas' => [
                'selesai' => $baris->where('status', 'selesai')->count(),
                'total' => $baris->count(),
                'rata' => $nilai->count() ? (int) round($nilai->avg()) : 0,
                'tertinggi' => $nilai->count() ? (int) round($nilai->max()) : 0,
                'menunggu' => $baris->where('menunggu', true)->count(),
                'pelanggar' => $baris->where('pindah', '>', 0)->count(),
                // Tuntas diukur dari nilai yang sudah dibulatkan, sama seperti yang tampil di layar
                'belum_tuntas' => $baris->filter(fn ($b) => $b['akhir'] !== null && $b['kkm'] !== null && round($b['akhir']) < $b['kkm'])->count(),
                'tanpa_kkm' => $baris->whereNull('kkm')->count(),
            ],
        ]);
    }

    public function simpanSusulan(Request $request, Ujian $ujian): RedirectResponse
    {
        // Setelah ujian selesai, supaya tidak menghalangi siswa yang masih bisa mengikuti ujian
        if ($ujian->status !== 'selesai') {
            return back()->with('error', 'Nilai susulan hanya bisa diisi setelah ujian selesai.');
        }

        $data = $request->validate([
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*.siswa_id' => ['required', 'integer', 'distinct'],
            'nilai.*.nilai' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'nilai.*.nilai.max' => 'Nilai tidak boleh lebih dari 100.',
            'nilai.*.nilai.min' => 'Nilai tidak boleh kurang dari 0.',
        ]);

        $ujian->load('kelas');
        $percobaan = $ujian->percobaan()->withCount('jawaban')->get()->keyBy('siswa_id');
        $sah = Siswa::where('aktif', true)->whereIn('kelas_id', $ujian->kelas->pluck('id'))->pluck('id')->all();

        $galat = [];
        foreach ($data['nilai'] as $i => $b) {
            $p = $percobaan->get($b['siswa_id']);

            if ($p && $p->jawaban_count > 0) {
                $galat["nilai.{$i}.siswa_id"] = 'Siswa ini mengerjakan ujian secara normal, nilainya tidak bisa diganti manual.';
            } elseif (! $p && ! in_array((int) $b['siswa_id'], $sah, true)) {
                $galat["nilai.{$i}.siswa_id"] = 'Siswa tidak terdaftar pada kelas ujian ini.';
            }
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        DB::transaction(function () use ($data, $percobaan, $ujian) {
            foreach ($data['nilai'] as $b) {
                $nilai = isset($b['nilai']) ? round((float) $b['nilai'], 2) : null;
                $p = $percobaan->get($b['siswa_id']);

                if (! $p) {
                    if ($nilai === null) {
                        continue;
                    }
                    PercobaanUjian::create([
                        'ujian_id' => $ujian->id,
                        'siswa_id' => $b['siswa_id'],
                        'mulai_pada' => now(),
                        'selesai_pada' => now(),
                        'status' => 'selesai',
                        'dikumpulkan_otomatis' => false,
                        'jumlah_pindah' => 0,
                        'nilai_pg' => null,
                        'nilai_essay' => null,
                        'nilai_akhir' => $nilai,
                    ]);

                    continue;
                }

                // Nilai susulan yang dikosongkan: siswa kembali dihitung tidak mengikuti ujian
                if ($nilai === null) {
                    $p->delete();

                    continue;
                }

                $p->update(['nilai_akhir' => $nilai]);
            }
        });

        return back()->with('success', 'Nilai susulan berhasil disimpan.');
    }

    // ---------- Koreksi essay ----------

    public function koreksi(Ujian $ujian): Response
    {
        $ujian->load(['mapel:id,nama', 'kelas']);

        $soalEssay = Soal::where('ujian_id', $ujian->id)->where('tipe', 'essay')
            ->with('kataKunci')->orderBy('urutan')->get();

        $percobaan = PercobaanUjian::where('ujian_id', $ujian->id)
            ->where('status', 'selesai')
            ->with([
                'siswa.user:id,name',
                'jawaban' => fn ($q) => $q->whereIn('soal_id', $soalEssay->pluck('id')),
            ])
            ->get()
            ->sortBy(fn ($p) => $p->siswa->user->name)
            ->values();

        return Inertia::render('Admin/Ujian/Koreksi', [
            'ujian' => [
                'id' => $ujian->id,
                'judul' => $ujian->judul,
                'mapel' => $ujian->mapel->nama,
                'kelas' => $ujian->kelas->pluck('nama')->implode(', '),
            ],
            'soalList' => $soalEssay->map(fn (Soal $s) => [
                'id' => $s->id,
                'pertanyaan' => $s->pertanyaan,
                'bobot' => $s->bobot,
                'kata' => $s->kataKunci->pluck('kata')->all(),
            ])->values(),
            'siswa' => $percobaan->map(fn (PercobaanUjian $p) => [
                'percobaan_id' => $p->id,
                'nama' => $p->siswa->user->name,
                'nis' => $p->siswa->nis,
                'jawaban' => $p->jawaban->mapWithKeys(fn (JawabanUjian $j) => [
                    $j->soal_id => [
                        'id' => $j->id,
                        'teks' => $j->jawaban_teks ?? '',
                        'saran' => (float) ($j->skor_otomatis ?? 0),
                        'nilai' => (float) ($j->skor_guru ?? $j->skor_otomatis ?? 0),
                        'catatan' => $j->catatan ?? '',
                        'sudah' => $j->dinilai_pada !== null,
                    ],
                ]),
            ])->values(),
        ]);
    }

    public function simpanKoreksi(Request $request, Ujian $ujian): RedirectResponse
    {
        $data = $request->validate([
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*.jawaban_id' => ['required', 'integer', 'distinct'],
            'nilai.*.skor' => ['required', 'numeric', 'min:0'],
            'nilai.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $ids = collect($data['nilai'])->pluck('jawaban_id');

        // Hanya jawaban essay milik ujian ini yang sudah dikumpulkan
        $jawaban = JawabanUjian::with('soal:id,bobot')
            ->whereIn('id', $ids)
            ->whereHas('percobaan', fn ($q) => $q->where('ujian_id', $ujian->id)->where('status', 'selesai'))
            ->whereHas('soal', fn ($q) => $q->where('tipe', 'essay'))
            ->get()
            ->keyBy('id');

        $galat = [];
        foreach ($data['nilai'] as $i => $baris) {
            $j = $jawaban->get($baris['jawaban_id']);
            if (! $j) {
                $galat["nilai.{$i}.jawaban_id"] = 'Jawaban tidak ditemukan pada ujian ini.';
            } elseif ((float) $baris['skor'] > $j->soal->bobot) {
                $galat["nilai.{$i}.skor"] = "Nilai tidak boleh lebih dari {$j->soal->bobot}.";
            }
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        DB::transaction(function () use ($data, $jawaban) {
            foreach ($data['nilai'] as $baris) {
                $jawaban[$baris['jawaban_id']]->update([
                    'skor_guru' => round((float) $baris['skor'], 2),
                    'catatan' => $baris['catatan'] ?? null,
                    'dinilai_pada' => now(),
                ]);
            }

            PercobaanUjian::whereIn('id', $jawaban->pluck('percobaan_id')->unique())
                ->get()
                ->each->hitungUlang();
        });

        return redirect()
            ->route('admin.ujian.hasil', $ujian->id)
            ->with('success', 'Nilai essay berhasil disimpan dan nilai akhir sudah dihitung ulang.');
    }

    // ---------- Bantuan ----------

    private function aturanUjian(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'jenis' => ['required', Rule::in(['harian', 'tengah_semester', 'akhir_semester'])],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam' => ['required', 'date_format:H:i'],
            'durasi_menit' => ['required', 'integer', 'between:5,600'],
            'acak_soal' => ['sometimes', 'boolean'],
            'acak_opsi' => ['sometimes', 'boolean'],
            'tampilkan_nilai' => ['sometimes', 'boolean'],
            'batas_pindah' => ['required', 'integer', 'between:0,10'],
            'diterbitkan' => ['sometimes', 'boolean'],
        ];
    }

    private function pesan(): array
    {
        return [
            'mapel_id.required' => 'Pilih mata pelajaran.',
            'jenis.required' => 'Pilih jenis ujian.',
            'kelas_ids.required' => 'Pilih minimal satu kelas.',
            'kelas_ids.min' => 'Pilih minimal satu kelas.',
            'soal.required' => 'Tambahkan minimal satu soal.',
            'soal.min' => 'Tambahkan minimal satu soal.',
            'tanggal.required' => 'Pilih tanggal ujian.',
            'durasi_menit.between' => 'Durasi harus antara 5 sampai 600 menit.',
        ];
    }

    private function kolomUjian(Request $request, array $data): array
    {
        return [
            'judul' => $data['judul'],
            'jenis' => $data['jenis'],
            'mulai_pada' => Carbon::createFromFormat('Y-m-d H:i', $data['tanggal'] . ' ' . $data['jam']),
            'durasi_menit' => $data['durasi_menit'],
            'acak_soal' => $request->boolean('acak_soal', true),
            'acak_opsi' => $request->boolean('acak_opsi', true),
            'tampilkan_nilai' => $request->boolean('tampilkan_nilai', false),
            'batas_pindah' => $data['batas_pindah'],
            'diterbitkan' => $request->boolean('diterbitkan', true),
        ];
    }

    // Ujian satu jenis selalu 100% dari jenis itu
    private function bobotPg(string $komposisi, int $bobot): int
    {
        return match ($komposisi) {
            'pg' => 100,
            'essay' => 0,
            default => $bobot,
        };
    }

    private function soalTervalidasi(array $soal, string $komposisi): array
    {
        $galat = [];
        $hasil = [];

        foreach (array_values($soal) as $i => $item) {
            [$rapi, $g] = $this->rapikanSoal($item, "soal.{$i}.");
            $galat = array_merge($galat, $g);

            if ($komposisi === 'pg' && $rapi['tipe'] !== 'pg') {
                $galat["soal.{$i}.tipe"] = 'Komposisi hanya pilihan ganda, hapus soal essay ini.';
            }
            if ($komposisi === 'essay' && $rapi['tipe'] !== 'essay') {
                $galat["soal.{$i}.tipe"] = 'Komposisi hanya essay, hapus soal pilihan ganda ini.';
            }

            $hasil[] = $rapi;
        }

        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        return $hasil;
    }

    private function simpanSoalUjian(Ujian $ujian, array $soal): void
    {
        // sumber_id hanya boleh menunjuk soal di bank soal
        $bank = Soal::whereNull('ujian_id')
            ->whereIn('id', collect($soal)->pluck('sumber_id')->filter())
            ->pluck('id')
            ->all();

        foreach ($soal as $i => $item) {
            $this->buatSoal($item, [
                'mapel_id' => $ujian->mapel_id,
                'ujian_id' => $ujian->id,
                'sumber_id' => in_array($item['sumber_id'], $bank, true) ? $item['sumber_id'] : null,
                'urutan' => $i + 1,
            ]);
        }
    }

    private function pastikanKelas(Mapel $mapel, array $kelasIds): void
    {
        $unik = array_unique(array_map('intval', $kelasIds));

        if ($mapel->kelas()->whereIn('kelas.id', $unik)->count() !== count($unik)) {
            throw ValidationException::withMessages(['kelas_ids' => 'Ada kelas yang tidak mengikuti mapel ini.']);
        }
    }

    private function semesterList()
    {
        return Semester::orderByDesc('tahun_ajaran')->orderBy('jenis')->get()
            ->map(fn (Semester $s) => ['id' => $s->id, 'label' => $s->label, 'aktif' => $s->aktif]);
    }

    private function mapelList(?int $termasukId = null)
    {
        return Mapel::query()
            ->with(['kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->where(fn ($q) => $q->where('aktif', true)->when($termasukId, fn ($q) => $q->orWhere('id', $termasukId)))
            ->orderBy('nama')
            ->get()
            ->map(fn (Mapel $m) => [
                'id' => $m->id,
                'nama' => $m->nama,
                'semester_id' => $m->semester_id,
                'kelas' => $m->kelas->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama])->all(),
            ]);
    }

    private function bankSoal()
    {
        return Soal::bank()->with(['opsi', 'kataKunci'])->orderBy('id')->get()
            ->map(fn (Soal $s) => ['id' => $s->id, 'mapel_id' => $s->mapel_id] + $this->bentukSoal($s));
    }
}
