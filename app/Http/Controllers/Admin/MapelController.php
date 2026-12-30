<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MapelRequest;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Semester;
use App\Services\DaftarSemester;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MapelController extends Controller
{
    public function index(Request $request, DaftarSemester $semester): Response
    {
        $semesterList = $semester->semua();
        $semesterId = $semester->terpilih($semesterList, $request->semester_id);
        $urut = $request->urut === 'desc' ? 'desc' : 'asc';

        return Inertia::render('Admin/Mapel/Index', [
            'mapel' => $this->daftarMapel($request, $semesterId, $urut),
            'semesterList' => $semesterList,
            'filters' => [
                'semester_id' => $semesterId,
                'search' => $request->search,
                'status' => $request->status,
                'urut' => $urut,
            ],
            'ringkas' => $this->ringkas($semesterId),
        ]);
    }

    public function create(Request $request, DaftarSemester $semester): Response
    {
        return Inertia::render('Admin/Mapel/Form', [
            'semesterList' => $semester->semua(),
            'kelasList' => $this->kelasList(),
            'semesterDefault' => (int) ($request->semester_id ?: Semester::aktif()->value('id')),
        ]);
    }

    public function store(MapelRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $data) {
            $mapel = Mapel::create([
                'semester_id' => $data['semester_id'],
                ...$this->isian($data),
                'aktif' => $request->boolean('aktif', true),
            ]);
            $mapel->kelas()->sync($data['kelas_ids']);
        });

        return redirect()->route('admin.mapel.index', ['semester_id' => $data['semester_id']])
            ->with('success', "Mapel {$data['nama']} berhasil ditambahkan.");
    }

    public function edit(Mapel $mapel): Response
    {
        $mapel->load(['semester', 'kelas']);

        return Inertia::render('Admin/Mapel/Form', [
            'mapel' => [
                ...$mapel->only('id', 'kode', 'nama', 'jam_per_minggu', 'deskripsi', 'aktif'),
                'semester_label' => $mapel->semester->label,
                'kelas_ids' => $mapel->kelas->pluck('id')->all(),
            ],
            'kelasList' => $this->kelasList(),
        ]);
    }

    // Semester tidak bisa diubah. Untuk semester lain, buat mapel baru di semester itu.
    public function update(MapelRequest $request, Mapel $mapel): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $data, $mapel) {
            $mapel->update([
                ...$this->isian($data),
                'aktif' => $request->boolean('aktif', $mapel->aktif),
            ]);
            $mapel->kelas()->sync($data['kelas_ids']);
        });

        return redirect()->route('admin.mapel.index', ['semester_id' => $mapel->semester_id])
            ->with('success', "Mapel {$data['nama']} berhasil diperbarui.");
    }

    public function status(Mapel $mapel): RedirectResponse
    {
        $mapel->update(['aktif' => ! $mapel->aktif]);
        $keterangan = $mapel->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Mapel {$mapel->nama} {$keterangan}.");
    }

    public function destroy(Mapel $mapel): RedirectResponse
    {
        // Mapel yang sudah punya isi tidak boleh dihapus, cukup dinonaktifkan
        if ($dipakai = $this->pemakaian($mapel)) {
            return back()->with(
                'error',
                "Mapel {$mapel->nama} tidak bisa dihapus karena sudah punya: {$dipakai}. Nonaktifkan saja."
            );
        }

        $mapel->delete(); // kelas yang diajar ikut terhapus (cascade)

        return back()->with('success', "Mapel {$mapel->nama} berhasil dihapus.");
    }

    private function daftarMapel(Request $request, int $semesterId, string $urut): LengthAwarePaginator
    {
        return Mapel::query()
            ->where('semester_id', $semesterId)
            ->with(['kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->withCount(['materi', 'tugas', 'ujian'])
            ->when($request->search, function ($q, $s) {
                $q->where(fn ($q) => $q->where('nama', 'like', "%{$s}%")->orWhere('kode', 'like', "%{$s}%"));
            })
            ->when($request->status, fn ($q, $s) => $q->where('aktif', $s === 'aktif'))
            ->orderBy('nama', $urut)
            ->paginate(8)
            ->withQueryString()
            ->through(fn (Mapel $m) => [
                'id' => $m->id,
                'kode' => $m->kode,
                'nama' => $m->nama,
                'kelas' => $m->kelas->pluck('nama')->all(),
                'materi' => $m->materi_count,
                'tugas' => $m->tugas_count,
                'ujian' => $m->ujian_count,
                'aktif' => $m->aktif,
            ]);
    }

    private function ringkas(int $semesterId): array
    {
        $dasar = Mapel::where('semester_id', $semesterId);

        return [
            'total' => (clone $dasar)->count(),
            'aktif' => (clone $dasar)->where('aktif', true)->count(),
            'nonaktif' => (clone $dasar)->where('aktif', false)->count(),
        ];
    }

    private function kelasList(): Collection
    {
        return Kelas::orderBy('nama')->get(['id', 'nama']);
    }

    // Kolom yang sama-sama diisi saat tambah dan ubah
    private function isian(array $data): array
    {
        return [
            'kode' => $data['kode'],
            'nama' => $data['nama'],
            'jam_per_minggu' => $data['jam_per_minggu'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
        ];
    }

    // Contoh hasil: "2 materi, 1 tugas". Kosong berarti aman dihapus.
    private function pemakaian(Mapel $mapel): string
    {
        return collect([
            'materi' => $mapel->materi()->count(),
            'tugas' => $mapel->tugas()->count(),
            'ujian' => $mapel->ujian()->count(),
            'soal' => $mapel->soal()->count(),
            'catatan absensi' => $mapel->absensi()->count(),
        ])
            ->filter()
            ->map(fn (int $jumlah, string $nama) => "{$jumlah} {$nama}")
            ->implode(', ');
    }
}