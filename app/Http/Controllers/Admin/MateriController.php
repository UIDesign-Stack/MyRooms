<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MateriRequest;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Materi;
use App\Models\Semester;
use App\Services\DaftarMapel;
use App\Services\DaftarSemester;
use App\Services\FileMateri;
use App\Services\SimpanMateri;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MateriController extends Controller
{
    public function index(Request $request, DaftarSemester $semester): Response
    {
        $semesterList = $semester->semua();
        $semesterId = $semester->terpilih($semesterList, $request->semester_id);
        $dasar = Materi::query()->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId));

        return Inertia::render('Admin/Materi/Index', [
            'materi' => $this->daftarMateri(clone $dasar, $request),
            'semesterList' => $semesterList,
            'mapelList' => Mapel::where('semester_id', $semesterId)->orderBy('nama')->get(['id', 'nama']),
            'kelasList' => Kelas::orderBy('nama')->get(['id', 'nama']),
            'filters' => [
                'semester_id' => $semesterId,
                'mapel_id' => $request->mapel_id,
                'kelas_id' => $request->kelas_id,
                'jenis' => $request->jenis,
                'search' => $request->search,
            ],
            'ringkas' => [
                'total' => (clone $dasar)->count(),
                'file' => (clone $dasar)->where('jenis', 'file')->count(),
                'link' => (clone $dasar)->where('jenis', 'link')->count(),
                'teks' => (clone $dasar)->where('jenis', 'teks')->count(),
            ],
        ]);
    }

    public function create(Request $request, DaftarSemester $semester, DaftarMapel $mapel): Response
    {
        return Inertia::render('Admin/Materi/Form', [
            'semesterList' => $semester->semua(),
            'mapelList' => $mapel->untukForm(),
            'semesterDefault' => (int) ($request->semester_id ?: Semester::aktif()->value('id')),
        ]);
    }

    public function store(MateriRequest $request, SimpanMateri $penyimpan): RedirectResponse
    {
        return $this->simpanDanKembali($request, $penyimpan);
    }

    public function edit(Materi $materi, DaftarSemester $semester, DaftarMapel $mapel): Response
    {
        $materi->load(['mapel:id,semester_id', 'kelas']);

        return Inertia::render('Admin/Materi/Form', [
            'materi' => [
                ...$materi->only(
                    'id', 'judul', 'deskripsi', 'mapel_id', 'jenis', 'url',
                    'isi', 'diterbitkan', 'file_nama', 'file_ukuran'
                ),
                'semester_id' => $materi->mapel->semester_id,
                'kelas_ids' => $materi->kelas->pluck('id')->all(),
            ],
            'semesterList' => $semester->semua(),
            'mapelList' => $mapel->untukForm($materi->mapel_id),
        ]);
    }

    public function update(MateriRequest $request, Materi $materi, SimpanMateri $penyimpan): RedirectResponse
    {
        return $this->simpanDanKembali($request, $penyimpan, $materi);
    }

    public function terbit(Materi $materi): RedirectResponse
    {
        $materi->update(['diterbitkan' => ! $materi->diterbitkan]);
        $keterangan = $materi->diterbitkan ? 'diterbitkan' : 'dijadikan draft';

        return back()->with('success', "Materi {$materi->judul} {$keterangan}.");
    }

    public function destroy(Materi $materi, FileMateri $berkas): RedirectResponse
    {
        $berkas->hapus($materi);
        $materi->delete(); // kelas yang terhubung ikut terhapus (cascade)

        return back()->with('success', "Materi {$materi->judul} berhasil dihapus.");
    }

    // ---------- Bantuan ----------

    private function simpanDanKembali(MateriRequest $request, SimpanMateri $penyimpan, ?Materi $lama = null): RedirectResponse
    {
        $data = $request->validated();
        $file = $request->file('file');

        $kolom = $penyimpan->simpan($data, $file, $request->boolean('diterbitkan', true), $lama);

        $aksi = $lama ? 'diperbarui' : 'ditambahkan';
        $pesan = "Materi {$data['judul']} berhasil {$aksi}.";

        // File Word baru diunggah tetapi tidak menghasilkan PDF
        $gagalKonversi = $file
            && $data['jenis'] === 'file'
            && $kolom['pdf_path'] === null
            && ! app(FileMateri::class)->adalahPdf($file);

        if ($gagalKonversi) {
            $pesan .= ' File Word belum bisa dikonversi ke PDF di server, jadi untuk sementara hanya bisa diunduh.';
        }

        $semesterId = Mapel::whereKey($data['mapel_id'])->value('semester_id');

        return redirect()
            ->route('admin.materi.index', ['semester_id' => $semesterId])
            ->with('success', $pesan);
    }

    private function daftarMateri(Builder $query, Request $request): LengthAwarePaginator
    {
        return $query
            ->with(['mapel:id,nama,semester_id', 'kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->when($request->mapel_id, fn ($q, $v) => $q->where('mapel_id', $v))
            ->when($request->kelas_id, fn ($q, $v) => $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', $v)))
            ->when($request->jenis, fn ($q, $j) => $this->saringJenis($q, $j))
            ->when($request->search, fn ($q, $s) => $q->where('judul', 'like', "%{$s}%"))
            ->latest()
            ->paginate(8)
            ->withQueryString()
            ->through(fn (Materi $m) => $this->item($m));
    }

    private function saringJenis(Builder $query, string $jenis): void
    {
        match ($jenis) {
            'pdf' => $query->where('jenis', 'file')->where('file_nama', 'like', '%.pdf'),
            'word' => $query->where('jenis', 'file')->where(
                fn ($w) => $w->where('file_nama', 'like', '%.doc')->orWhere('file_nama', 'like', '%.docx')
            ),
            'link', 'teks' => $query->where('jenis', $jenis),
            default => null,
        };
    }

    private function item(Materi $m): array
    {
        return [
            'id' => $m->id,
            'judul' => $m->judul,
            'deskripsi' => $m->deskripsi,
            'mapel' => $m->mapel->nama,
            'kelas' => $m->kelas->pluck('nama')->all(),
            'tipe' => $m->tipe,
            'tanggal' => $m->created_at->format('Y-m-d'),
            'diterbitkan' => $m->diterbitkan,
            'file_nama' => $m->file_nama,
            'file_ukuran' => $m->file_ukuran,
            'file_url' => $this->urlBerkas($m->file_path),
            // PDF langsung ditampilkan, Word ditampilkan lewat hasil konversi ke PDF
            'pdf_url' => $this->urlBerkas($m->tipe === 'pdf' ? $m->file_path : $m->pdf_path),
            'url' => $m->url,
            'isi' => $m->jenis === 'teks' ? $m->isi : null,
        ];
    }

    private function urlBerkas(?string $path): ?string
    {
        return $path ? asset('storage/' . $path) : null;
    }
}