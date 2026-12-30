<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TugasRequest;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PengumpulanTugas;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Services\DaftarMapel;
use App\Services\DaftarSemester;
use App\Services\PenilaianTugas;
use App\Services\SimpanTugas;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class TugasController extends Controller
{
    public function index(Request $request, DaftarSemester $semester): Response
    {
        $semesterList = $semester->semua();
        $semesterId = $semester->terpilih($semesterList, $request->semester_id);

        $dasar = Tugas::query()->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId));
        $semuaIds = (clone $dasar)->pluck('id');
        $kumpulPer = $this->rekapPengumpulan($semuaIds);

        return Inertia::render('Admin/Tugas/Index', [
            'tugas' => $this->daftarTugas(clone $dasar, $request, $kumpulPer),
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

    public function create(Request $request, DaftarSemester $semester, DaftarMapel $mapel): Response
    {
        return Inertia::render('Admin/Tugas/Form', [
            'semesterList' => $semester->semua(),
            'mapelList' => $mapel->untukForm(),
            'semesterDefault' => (int) ($request->semester_id ?: Semester::aktif()->value('id')),
        ]);
    }

    public function store(TugasRequest $request, SimpanTugas $penyimpan): RedirectResponse
    {
        $data = $request->validated();
        $penyimpan->buat($data, $this->opsi($request), $request->file('lampiran'));

        return redirect()
            ->route('admin.tugas.index', ['semester_id' => Mapel::whereKey($data['mapel_id'])->value('semester_id')])
            ->with('success', "Tugas {$data['judul']} berhasil dibuat.");
    }

    public function edit(Tugas $tugas, DaftarSemester $semester, DaftarMapel $mapel): Response
    {
        $tugas->load(['mapel:id,semester_id', 'kelas']);

        return Inertia::render('Admin/Tugas/Form', [
            'tugas' => [
                ...$tugas->only(
                    'id', 'judul', 'mapel_id', 'instruksi', 'nilai_maks', 'izinkan_terlambat',
                    'kumpul_file', 'kumpul_teks', 'diterbitkan', 'lampiran_nama'
                ),
                'semester_id' => $tugas->mapel->semester_id,
                'kelas_ids' => $tugas->kelas->pluck('id')->all(),
                'tanggal' => $tugas->batas_waktu->format('Y-m-d'),
                'jam' => $tugas->batas_waktu->format('H:i'),
                'terkunci' => $tugas->pengumpulan()->exists(),
            ],
            'semesterList' => $semester->semua(),
            'mapelList' => $mapel->untukForm($tugas->mapel_id),
        ]);
    }

    public function update(TugasRequest $request, Tugas $tugas, SimpanTugas $penyimpan): RedirectResponse
    {
        $data = $request->validated();

        $penyimpan->perbarui(
            $tugas,
            $data,
            $this->opsi($request),
            $request->file('lampiran'),
            $request->boolean('hapus_lampiran'),
            $request->terkunci()
        );

        return redirect()
            ->route('admin.tugas.index', ['semester_id' => $tugas->fresh()->mapel->semester_id])
            ->with('success', "Tugas {$data['judul']} berhasil diperbarui.");
    }

    public function destroy(Tugas $tugas, SimpanTugas $penyimpan): RedirectResponse
    {
        if ($tugas->pengumpulan()->exists()) {
            return back()->with('error', "Tugas {$tugas->judul} sudah dikumpulkan siswa, jadi tidak bisa dihapus. Jadikan draft saja lewat menu Ubah.");
        }

        $penyimpan->hapusLampiran($tugas);
        $tugas->delete(); // kelas yang terhubung ikut terhapus (cascade)

        return back()->with('success', "Tugas {$tugas->judul} berhasil dihapus.");
    }

    // ---------- Penilaian ----------

    public function nilai(Tugas $tugas, PenilaianTugas $penilaian): Response
    {
        $tugas->load(['mapel:id,nama', 'kelas']);

        return Inertia::render('Admin/Tugas/Nilai', [
            'tugas' => [
                'id' => $tugas->id,
                'judul' => $tugas->judul,
                'mapel' => $tugas->mapel->nama,
                'kelas' => $tugas->kelas->pluck('nama')->implode(', '),
                'batas' => $tugas->batas_waktu->format('Y-m-d\TH:i'),
                'nilai_maks' => $tugas->nilai_maks,
            ],
            'baris' => $penilaian->daftar($tugas),
        ]);
    }

    public function simpanNilai(Request $request, Tugas $tugas, PenilaianTugas $penilaian): RedirectResponse
    {
        $data = $request->validate([
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*.siswa_id' => ['required', 'integer', 'distinct'],
            'nilai.*.nilai' => ['nullable', 'numeric', 'min:0'],
            'nilai.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $tugas->load('kelas');
        $penilaian->simpan($tugas, $data['nilai']);

        return redirect()
            ->route('admin.tugas.index', ['semester_id' => $tugas->mapel->semester_id])
            ->with('success', "Nilai tugas {$tugas->judul} berhasil disimpan.");
    }

    // ---------- Bantuan ----------

    private function opsi(Request $request): array
    {
        return [
            'izinkan_terlambat' => $request->boolean('izinkan_terlambat'),
            'kumpul_file' => $request->boolean('kumpul_file'),
            'kumpul_teks' => $request->boolean('kumpul_teks'),
            'diterbitkan' => $request->boolean('diterbitkan', true),
        ];
    }

    private function rekapPengumpulan(Collection $tugasIds): Collection
    {
        return PengumpulanTugas::whereIn('tugas_id', $tugasIds)
            ->selectRaw('tugas_id, count(*) as total, sum(case when nilai is not null then 1 else 0 end) as dinilai')
            ->groupBy('tugas_id')
            ->get()
            ->keyBy('tugas_id');
    }

    private function daftarTugas(Builder $query, Request $request, Collection $kumpulPer): LengthAwarePaginator
    {
        $siswaPerKelas = Siswa::where('aktif', true)
            ->selectRaw('kelas_id, count(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        return $query
            ->with(['mapel:id,nama', 'kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->when($request->mapel_id, fn ($q, $v) => $q->where('mapel_id', $v))
            ->when($request->kelas_id, fn ($q, $v) => $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', $v)))
            ->when($request->status, fn ($q, $s) => $this->saringStatus($q, $s))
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
    }

    private function saringStatus(Builder $query, string $status): void
    {
        match ($status) {
            'draft' => $query->where('diterbitkan', false),
            'berjalan' => $query->where('diterbitkan', true)->where('batas_waktu', '>=', now()),
            'ditutup' => $query->where('diterbitkan', true)->where('batas_waktu', '<', now()),
            default => null,
        };
    }
}