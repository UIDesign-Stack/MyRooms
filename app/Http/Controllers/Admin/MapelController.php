<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MapelController extends Controller
{
    public function index(Request $request): Response
    {
        $semesterList = $this->semesterList();

        // Tanpa pilihan, tampilkan semester aktif (atau yang terbaru kalau belum ada yang aktif)
        $semesterId = (int) ($request->semester_id
            ?: ($semesterList->firstWhere('aktif', true)['id'] ?? $semesterList->first()['id'] ?? 0));
        $urut = $request->urut === 'desc' ? 'desc' : 'asc';

        $mapel = Mapel::query()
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

        $dasar = Mapel::where('semester_id', $semesterId);

        return Inertia::render('Admin/Mapel/Index', [
            'mapel' => $mapel,
            'semesterList' => $semesterList,
            'filters' => [
                'semester_id' => $semesterId,
                'search' => $request->search,
                'status' => $request->status,
                'urut' => $urut,
            ],
            'ringkas' => [
                'total' => (clone $dasar)->count(),
                'aktif' => (clone $dasar)->where('aktif', true)->count(),
                'nonaktif' => (clone $dasar)->where('aktif', false)->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Mapel/Form', [
            'semesterList' => $this->semesterList(),
            'kelasList' => Kelas::orderBy('nama')->get(['id', 'nama']),
            'semesterDefault' => (int) ($request->semester_id ?: Semester::aktif()->value('id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->aturan($request), $this->pesan());

        DB::transaction(function () use ($request, $data) {
            $mapel = Mapel::create([
                'semester_id' => $data['semester_id'],
                'kode' => $data['kode'],
                'nama' => $data['nama'],
                'jam_per_minggu' => $data['jam_per_minggu'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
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
                'id' => $mapel->id,
                'semester_label' => $mapel->semester->label,
                'kode' => $mapel->kode,
                'nama' => $mapel->nama,
                'jam_per_minggu' => $mapel->jam_per_minggu,
                'deskripsi' => $mapel->deskripsi,
                'kelas_ids' => $mapel->kelas->pluck('id')->all(),
                'aktif' => $mapel->aktif,
            ],
            'kelasList' => Kelas::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(Request $request, Mapel $mapel): RedirectResponse
    {
        $data = $request->validate($this->aturan($request, $mapel), $this->pesan());

        // Semester tidak bisa diubah. Untuk semester lain, buat mapel baru di semester itu.
        DB::transaction(function () use ($request, $data, $mapel) {
            $mapel->update([
                'kode' => $data['kode'],
                'nama' => $data['nama'],
                'jam_per_minggu' => $data['jam_per_minggu'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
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

        return back()->with('success', "Mapel {$mapel->nama} " . ($mapel->aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(Mapel $mapel): RedirectResponse
    {
        // Mapel yang sudah punya isi tidak boleh dihapus, cukup dinonaktifkan
        $dipakai = [];
        foreach ([
            'materi' => $mapel->materi()->count(),
            'tugas' => $mapel->tugas()->count(),
            'ujian' => $mapel->ujian()->count(),
            'soal' => $mapel->soal()->count(),
            'catatan absensi' => $mapel->absensi()->count(),
        ] as $nama => $jumlah) {
            if ($jumlah > 0) {
                $dipakai[] = "{$jumlah} {$nama}";
            }
        }

        if ($dipakai) {
            return back()->with(
                'error',
                "Mapel {$mapel->nama} tidak bisa dihapus karena sudah punya: " . implode(', ', $dipakai) . '. Nonaktifkan saja.'
            );
        }

        $nama = $mapel->nama;
        $mapel->delete(); // kelas yang diajar ikut terhapus (cascade)

        return back()->with('success', "Mapel {$nama} berhasil dihapus.");
    }

    private function semesterList()
    {
        return Semester::orderByDesc('tahun_ajaran')->orderBy('jenis')->get()
            ->map(fn (Semester $s) => ['id' => $s->id, 'label' => $s->label, 'aktif' => $s->aktif]);
    }

    private function aturan(Request $request, ?Mapel $mapel = null): array
    {
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode'))),
            'nama' => trim((string) $request->input('nama')),
        ]);

        $semesterId = $mapel?->semester_id ?? $request->input('semester_id');

        $aturan = [
            'kode' => [
                'required', 'string', 'max:5',
                Rule::unique('mapel', 'kode')->where('semester_id', $semesterId)->ignore($mapel?->id),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'jam_per_minggu' => ['nullable', 'integer', 'between:1,20'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', 'exists:kelas,id'],
            'aktif' => ['sometimes', 'boolean'],
        ];

        if (! $mapel) {
            $aturan['semester_id'] = ['required', 'exists:semester,id'];
        }

        return $aturan;
    }

    private function pesan(): array
    {
        return [
            'kode.unique' => 'Kode ini sudah dipakai di semester tersebut.',
            'kelas_ids.required' => 'Pilih minimal satu kelas.',
            'kelas_ids.min' => 'Pilih minimal satu kelas.',
            'semester_id.required' => 'Pilih semester.',
        ];
    }
}
