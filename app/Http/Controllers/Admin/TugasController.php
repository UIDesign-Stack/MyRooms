<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PengumpulanTugas;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Support\Kkm;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TugasController extends Controller
{
    public function index(Request $request): Response
    {
        $semesterList = $this->semesterList();
        $semesterId = (int) ($request->semester_id
            ?: ($semesterList->firstWhere('aktif', true)['id'] ?? $semesterList->first()['id'] ?? 0));

        $dasar = Tugas::query()->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId));
        $semuaIds = (clone $dasar)->pluck('id');

        $kumpulPer = PengumpulanTugas::whereIn('tugas_id', $semuaIds)
            ->selectRaw('tugas_id, count(*) as total, sum(case when nilai is not null then 1 else 0 end) as dinilai')
            ->groupBy('tugas_id')
            ->get()
            ->keyBy('tugas_id');

        $siswaPerKelas = Siswa::where('aktif', true)
            ->selectRaw('kelas_id, count(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $tugas = (clone $dasar)
            ->with(['mapel:id,nama', 'kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->when($request->mapel_id, fn ($q, $v) => $q->where('mapel_id', $v))
            ->when($request->kelas_id, fn ($q, $v) => $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', $v)))
            ->when($request->status, function ($q, $s) {
                match ($s) {
                    'draft' => $q->where('diterbitkan', false),
                    'berjalan' => $q->where('diterbitkan', true)->where('batas_waktu', '>=', now()),
                    'ditutup' => $q->where('diterbitkan', true)->where('batas_waktu', '<', now()),
                    default => null,
                };
            })
            ->when($request->search, fn ($q, $s) => $q->where('judul', 'like', "%{$s}%"))
            ->orderByDesc('batas_waktu')
            ->paginate(8)
            ->withQueryString()
            ->through(function (Tugas $t) use ($kumpulPer, $siswaPerKelas) {
                $k = $kumpulPer->get($t->id);

                return [
                    'id' => $t->id,
                    'judul' => $t->judul,
                    'mapel' => $t->mapel->nama,
                    'kelas' => $t->kelas->pluck('nama')->all(),
                    'batas' => $t->batas_waktu->format('Y-m-d\TH:i'),
                    'terkumpul' => (int) ($k->total ?? 0),
                    'dinilai' => (int) ($k->dinilai ?? 0),
                    'total' => (int) $t->kelas->sum(fn ($kl) => (int) ($siswaPerKelas[$kl->id] ?? 0)),
                    'status' => $t->diterbitkan ? $t->status : 'draft',
                ];
            });

        return Inertia::render('Admin/Tugas/Index', [
            'tugas' => $tugas,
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
            'ringkas' => [
                'total' => $semuaIds->count(),
                'berjalan' => (clone $dasar)->where('diterbitkan', true)->where('batas_waktu', '>=', now())->count(),
                'perlu_dinilai' => (int) $kumpulPer->sum(fn ($r) => (int) $r->total - (int) $r->dinilai),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Tugas/Form', [
            'semesterList' => $this->semesterList(),
            'mapelList' => $this->mapelList(),
            'semesterDefault' => (int) ($request->semester_id ?: Semester::aktif()->value('id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->aturan(), $this->pesan());
        $this->periksaCara($request);

        $mapel = Mapel::findOrFail($data['mapel_id']);
        $this->pastikanKelas($mapel, $data['kelas_ids']);

        $kolom = $this->kolom($request, $data);
        if ($request->hasFile('lampiran')) {
            $kolom = array_merge($kolom, $this->simpanLampiran($request));
        }

        DB::transaction(function () use ($kolom, $data, $mapel) {
            $tugas = Tugas::create($kolom + ['mapel_id' => $mapel->id]);
            $tugas->kelas()->sync($data['kelas_ids']);
        });

        return redirect()
            ->route('admin.tugas.index', ['semester_id' => $mapel->semester_id])
            ->with('success', "Tugas {$data['judul']} berhasil dibuat.");
    }

    public function edit(Tugas $tugas): Response
    {
        $tugas->load(['mapel:id,semester_id', 'kelas']);

        return Inertia::render('Admin/Tugas/Form', [
            'tugas' => [
                'id' => $tugas->id,
                'judul' => $tugas->judul,
                'semester_id' => $tugas->mapel->semester_id,
                'mapel_id' => $tugas->mapel_id,
                'kelas_ids' => $tugas->kelas->pluck('id')->all(),
                'instruksi' => $tugas->instruksi,
                'tanggal' => $tugas->batas_waktu->format('Y-m-d'),
                'jam' => $tugas->batas_waktu->format('H:i'),
                'nilai_maks' => $tugas->nilai_maks,
                'izinkan_terlambat' => $tugas->izinkan_terlambat,
                'kumpul_file' => $tugas->kumpul_file,
                'kumpul_teks' => $tugas->kumpul_teks,
                'diterbitkan' => $tugas->diterbitkan,
                'lampiran_nama' => $tugas->lampiran_nama,
                'terkunci' => $tugas->pengumpulan()->exists(),
            ],
            'semesterList' => $this->semesterList(),
            'mapelList' => $this->mapelList($tugas->mapel_id),
        ]);
    }

    public function update(Request $request, Tugas $tugas): RedirectResponse
    {
        // Sudah ada siswa yang mengumpulkan: mapel dan kelas dikunci
        $terkunci = $tugas->pengumpulan()->exists();

        $aturan = $this->aturan();
        if ($terkunci) {
            unset($aturan['mapel_id'], $aturan['kelas_ids'], $aturan['kelas_ids.*']);
        }
        $aturan['hapus_lampiran'] = ['sometimes', 'boolean'];

        $data = $request->validate($aturan, $this->pesan());
        $this->periksaCara($request);

        // Nilai maksimal tidak boleh lebih kecil dari nilai tertinggi yang sudah diberikan
        $tertinggi = (float) $tugas->pengumpulan()->max('nilai');
        if ((float) $data['nilai_maks'] < $tertinggi) {
            throw ValidationException::withMessages([
                'nilai_maks' => "Nilai maksimal tidak boleh lebih kecil dari nilai tertinggi yang sudah diberikan ({$tertinggi}).",
            ]);
        }

        if (! $terkunci) {
            $mapel = Mapel::findOrFail($data['mapel_id']);
            $this->pastikanKelas($mapel, $data['kelas_ids']);
        }

        $kolom = $this->kolom($request, $data);

        if ($request->hasFile('lampiran')) {
            $this->hapusLampiran($tugas);
            $kolom = array_merge($kolom, $this->simpanLampiran($request));
        } elseif ($request->boolean('hapus_lampiran')) {
            $this->hapusLampiran($tugas);
            $kolom['lampiran_path'] = null;
            $kolom['lampiran_nama'] = null;
        }

        DB::transaction(function () use ($kolom, $data, $tugas, $terkunci) {
            if (! $terkunci) {
                $kolom['mapel_id'] = $data['mapel_id'];
            }
            $tugas->update($kolom);
            if (! $terkunci) {
                $tugas->kelas()->sync($data['kelas_ids']);
            }

            // Penanda terlambat mengikuti batas waktu yang baru
            $batas = $kolom['batas_waktu'];
            $tugas->pengumpulan()->where('dikumpulkan_pada', '>', $batas)->update(['terlambat' => true]);
            $tugas->pengumpulan()->where('dikumpulkan_pada', '<=', $batas)->update(['terlambat' => false]);
        });

        return redirect()
            ->route('admin.tugas.index', ['semester_id' => $tugas->fresh()->mapel->semester_id])
            ->with('success', "Tugas {$data['judul']} berhasil diperbarui.");
    }

    public function destroy(Tugas $tugas): RedirectResponse
    {
        if ($tugas->pengumpulan()->exists()) {
            return back()->with('error', "Tugas {$tugas->judul} sudah dikumpulkan siswa, jadi tidak bisa dihapus. Jadikan draft saja lewat menu Ubah.");
        }

        $judul = $tugas->judul;
        $this->hapusLampiran($tugas);
        $tugas->delete(); // kelas yang terhubung ikut terhapus (cascade)

        return back()->with('success', "Tugas {$judul} berhasil dihapus.");
    }

    // ---------- Penilaian ----------

    public function nilai(Tugas $tugas): Response
    {
        $tugas->load(['mapel:id,nama', 'kelas']);
        $kumpul = $tugas->pengumpulan()->get()->keyBy('siswa_id');
        $peta = Kkm::peta();

        $siswa = Siswa::query()
            ->join('users', 'users.id', '=', 'siswa.user_id')
            ->join('kelas', 'kelas.id', '=', 'siswa.kelas_id')
            ->where(function ($q) use ($tugas, $kumpul) {
                $q->where(fn ($w) => $w->whereIn('siswa.kelas_id', $tugas->kelas->pluck('id'))->where('siswa.aktif', true))
                    ->orWhereIn('siswa.id', $kumpul->keys());
            })
            ->orderBy('users.name')
            ->select('siswa.id', 'siswa.nis', 'users.name as nama', 'kelas.nama as kelas')
            ->get();

        $baris = $siswa->map(function ($s) use ($kumpul, $peta) {
            $p = $kumpul->get($s->id);

            // "manual": dinilai guru tanpa file atau jawaban (dikumpulkan di luar aplikasi)
            $status = 'belum';
            if ($p) {
                $status = ($p->file_path === null && $p->jawaban_teks === null)
                    ? 'manual'
                    : ($p->terlambat ? 'terlambat' : 'tepat');
            }

            return [
                'id' => $s->id,
                'nis' => $s->nis,
                'nama' => $s->nama,
                'kelas' => $s->kelas,
                'kkm' => Kkm::untuk($s->kelas, $peta),
                'status' => $status,
                'waktu' => $p?->dikumpulkan_pada->format('Y-m-d\TH:i'),
                'file_nama' => $p?->file_nama,
                'file_url' => $p?->file_path ? asset('storage/' . $p->file_path) : null,
                'jawaban_teks' => $p?->jawaban_teks,
                'nilai' => $p && $p->nilai !== null ? (float) $p->nilai : '',
                'catatan' => $p?->catatan ?? '',
            ];
        })->values();

        return Inertia::render('Admin/Tugas/Nilai', [
            'tugas' => [
                'id' => $tugas->id,
                'judul' => $tugas->judul,
                'mapel' => $tugas->mapel->nama,
                'kelas' => $tugas->kelas->pluck('nama')->implode(', '),
                'batas' => $tugas->batas_waktu->format('Y-m-d\TH:i'),
                'nilai_maks' => $tugas->nilai_maks,
            ],
            'baris' => $baris,
        ]);
    }

    public function simpanNilai(Request $request, Tugas $tugas): RedirectResponse
    {
        $data = $request->validate([
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*.siswa_id' => ['required', 'integer', 'distinct'],
            'nilai.*.nilai' => ['nullable', 'numeric', 'min:0'],
            'nilai.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $tugas->load('kelas');
        $pengumpulan = $tugas->pengumpulan()->get()->keyBy('siswa_id');

        // Siswa yang boleh dinilai: siswa aktif di kelas tugas ini, atau yang sudah punya pengumpulan
        $sah = Siswa::where('aktif', true)
            ->whereIn('kelas_id', $tugas->kelas->pluck('id'))
            ->pluck('id')
            ->all();

        $galat = [];
        foreach ($data['nilai'] as $i => $b) {
            $nilai = $b['nilai'] ?? null;

            if (! $pengumpulan->has($b['siswa_id']) && ! in_array((int) $b['siswa_id'], $sah, true)) {
                $galat["nilai.{$i}.siswa_id"] = 'Siswa tidak terdaftar pada kelas tugas ini.';
            } elseif ($nilai !== null && (float) $nilai > $tugas->nilai_maks) {
                $galat["nilai.{$i}.nilai"] = "Nilai tidak boleh lebih dari {$tugas->nilai_maks}.";
            }
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        DB::transaction(function () use ($data, $pengumpulan, $tugas) {
            foreach ($data['nilai'] as $b) {
                $nilai = isset($b['nilai']) ? round((float) $b['nilai'], 2) : null;
                $p = $pengumpulan->get($b['siswa_id']);

                // Belum mengumpulkan di aplikasi, tapi guru memberi nilai (dikumpulkan di luar aplikasi)
                if (! $p) {
                    if ($nilai === null) {
                        continue;
                    }
                    PengumpulanTugas::create([
                        'tugas_id' => $tugas->id,
                        'siswa_id' => $b['siswa_id'],
                        'dikumpulkan_pada' => now(),
                        'terlambat' => false,
                        'nilai' => $nilai,
                        'catatan' => $b['catatan'] ?? null,
                        'dinilai_pada' => now(),
                    ]);

                    continue;
                }

                // Nilai manual yang dikosongkan: siswa kembali berstatus "Belum"
                $manual = $p->file_path === null && $p->jawaban_teks === null;
                if ($manual && $nilai === null) {
                    $p->delete();

                    continue;
                }

                $berubah = $nilai === null
                    ? $p->nilai !== null
                    : ($p->nilai === null || (float) $p->nilai !== $nilai);

                $p->update([
                    'nilai' => $nilai,
                    'catatan' => $b['catatan'] ?? null,
                    'dinilai_pada' => $nilai === null ? null : ($berubah ? now() : ($p->dinilai_pada ?? now())),
                ]);
            }
        });

        return redirect()
            ->route('admin.tugas.index', ['semester_id' => $tugas->mapel->semester_id])
            ->with('success', "Nilai tugas {$tugas->judul} berhasil disimpan.");
    }

    // ---------- Bantuan ----------

    private function aturan(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'mapel_id' => ['required', 'exists:mapel,id'],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', 'exists:kelas,id'],
            'instruksi' => ['nullable', 'string', 'max:10000'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam' => ['required', 'date_format:H:i'],
            'nilai_maks' => ['required', 'integer', 'between:1,1000'],
            'izinkan_terlambat' => ['sometimes', 'boolean'],
            'kumpul_file' => ['sometimes', 'boolean'],
            'kumpul_teks' => ['sometimes', 'boolean'],
            'diterbitkan' => ['sometimes', 'boolean'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ];
    }

    private function pesan(): array
    {
        return [
            'mapel_id.required' => 'Pilih mata pelajaran.',
            'kelas_ids.required' => 'Pilih minimal satu kelas.',
            'kelas_ids.min' => 'Pilih minimal satu kelas.',
            'tanggal.required' => 'Pilih batas tanggal.',
            'nilai_maks.between' => 'Nilai maksimal harus antara 1 sampai 1000.',
            'lampiran.mimes' => 'Lampiran harus berformat PDF, Word, atau gambar (JPG/PNG).',
            'lampiran.max' => 'Ukuran lampiran maksimal 10 MB.',
            'lampiran.uploaded' => 'Lampiran gagal diunggah. Ukurannya mungkin melebihi batas server (upload_max_filesize di php.ini).',
        ];
    }

    private function periksaCara(Request $request): void
    {
        if (! $request->boolean('kumpul_file') && ! $request->boolean('kumpul_teks')) {
            throw ValidationException::withMessages(['kumpul_file' => 'Pilih minimal satu cara pengumpulan.']);
        }
    }

    private function kolom(Request $request, array $data): array
    {
        return [
            'judul' => $data['judul'],
            'instruksi' => $data['instruksi'] ?? null,
            'batas_waktu' => Carbon::createFromFormat('Y-m-d H:i', $data['tanggal'] . ' ' . $data['jam']),
            'nilai_maks' => $data['nilai_maks'],
            'izinkan_terlambat' => $request->boolean('izinkan_terlambat'),
            'kumpul_file' => $request->boolean('kumpul_file'),
            'kumpul_teks' => $request->boolean('kumpul_teks'),
            'diterbitkan' => $request->boolean('diterbitkan', true),
        ];
    }

    private function simpanLampiran(Request $request): array
    {
        $file = $request->file('lampiran');
        $nama = $file->getClientOriginalName();

        return [
            'lampiran_path' => $file->store('lampiran-tugas', 'public'),
            'lampiran_nama' => $nama,
        ];
    }

    private function hapusLampiran(Tugas $tugas): void
    {
        if ($tugas->lampiran_path) {
            Storage::disk('public')->delete($tugas->lampiran_path);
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
}
