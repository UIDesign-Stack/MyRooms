<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Materi;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Process\Process;

class MateriController extends Controller
{
    private bool $konversiGagal = false;

    public function index(Request $request): Response
    {
        $semesterList = $this->semesterList();

        $semesterId = (int) ($request->semester_id
            ?: ($semesterList->firstWhere('aktif', true)['id'] ?? $semesterList->first()['id'] ?? 0));

        $dasar = Materi::query()->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId));

        $materi = (clone $dasar)
            ->with(['mapel:id,nama,semester_id', 'kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->when($request->mapel_id, fn ($q, $v) => $q->where('mapel_id', $v))
            ->when($request->kelas_id, fn ($q, $v) => $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', $v)))
            ->when($request->jenis, function ($q, $j) {
                match ($j) {
                    'pdf' => $q->where('jenis', 'file')->where('file_nama', 'like', '%.pdf'),
                    'word' => $q->where('jenis', 'file')->where(
                        fn ($w) => $w->where('file_nama', 'like', '%.doc')->orWhere('file_nama', 'like', '%.docx')
                    ),
                    'link' => $q->where('jenis', 'link'),
                    'teks' => $q->where('jenis', 'teks'),
                    default => null,
                };
            })
            ->when($request->search, fn ($q, $s) => $q->where('judul', 'like', "%{$s}%"))
            ->latest()
            ->paginate(8)
            ->withQueryString()
            ->through(fn (Materi $m) => $this->item($m));

        return Inertia::render('Admin/Materi/Index', [
            'materi' => $materi,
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

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Materi/Form', [
            'semesterList' => $this->semesterList(),
            'mapelList' => $this->mapelList(),
            'semesterDefault' => (int) ($request->semester_id ?: Semester::aktif()->value('id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $mapel = Mapel::findOrFail($data['mapel_id']);
        $this->pastikanKelas($mapel, $data['kelas_ids']);

        $kolom = $this->kolom($request, $data);

        DB::transaction(function () use ($kolom, $data) {
            $materi = Materi::create($kolom);
            $materi->kelas()->sync($data['kelas_ids']);
        });

        return redirect()
            ->route('admin.materi.index', ['semester_id' => $mapel->semester_id])
            ->with('success', "Materi {$data['judul']} berhasil ditambahkan." . $this->catatanKonversi());
    }

    public function edit(Materi $materi): Response
    {
        $materi->load(['mapel:id,semester_id', 'kelas']);

        return Inertia::render('Admin/Materi/Form', [
            'materi' => [
                'id' => $materi->id,
                'judul' => $materi->judul,
                'deskripsi' => $materi->deskripsi,
                'semester_id' => $materi->mapel->semester_id,
                'mapel_id' => $materi->mapel_id,
                'kelas_ids' => $materi->kelas->pluck('id')->all(),
                'jenis' => $materi->jenis,
                'url' => $materi->url,
                'isi' => $materi->isi,
                'diterbitkan' => $materi->diterbitkan,
                'file_nama' => $materi->file_nama,
                'file_ukuran' => $materi->file_ukuran,
            ],
            'semesterList' => $this->semesterList(),
            'mapelList' => $this->mapelList($materi->mapel_id),
        ]);
    }

    public function update(Request $request, Materi $materi): RedirectResponse
    {
        $data = $this->validasi($request, $materi);
        $mapel = Mapel::findOrFail($data['mapel_id']);
        $this->pastikanKelas($mapel, $data['kelas_ids']);

        $kolom = $this->kolom($request, $data, $materi);

        DB::transaction(function () use ($kolom, $data, $materi) {
            $materi->update($kolom);
            $materi->kelas()->sync($data['kelas_ids']);
        });

        return redirect()
            ->route('admin.materi.index', ['semester_id' => $mapel->semester_id])
            ->with('success', "Materi {$data['judul']} berhasil diperbarui." . $this->catatanKonversi());
    }

    public function terbit(Materi $materi): RedirectResponse
    {
        $materi->update(['diterbitkan' => ! $materi->diterbitkan]);

        return back()->with('success', "Materi {$materi->judul} " . ($materi->diterbitkan ? 'diterbitkan.' : 'dijadikan draft.'));
    }

    public function destroy(Materi $materi): RedirectResponse
    {
        $judul = $materi->judul;
        $this->hapusFile($materi);
        $materi->delete(); // kelas yang terhubung ikut terhapus (cascade)

        return back()->with('success', "Materi {$judul} berhasil dihapus.");
    }

    // ---------- Bantuan ----------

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
            'file_url' => $m->file_path ? asset('storage/' . $m->file_path) : null,
            // PDF langsung ditampilkan, Word ditampilkan lewat hasil konversi ke PDF
            'pdf_url' => $m->tipe === 'pdf'
                ? asset('storage/' . $m->file_path)
                : ($m->pdf_path ? asset('storage/' . $m->pdf_path) : null),
            'url' => $m->url,
            'isi' => $m->jenis === 'teks' ? $m->isi : null,
        ];
    }

    private function semesterList()
    {
        return Semester::orderByDesc('tahun_ajaran')->orderBy('jenis')->get()
            ->map(fn (Semester $s) => ['id' => $s->id, 'label' => $s->label, 'aktif' => $s->aktif]);
    }

    // Mapel aktif beserta kelas yang diajar (mapel nonaktif ikut kalau sedang dipakai materi yang diubah)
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

    private function validasi(Request $request, ?Materi $lama = null): array
    {
        $request->merge([
            'judul' => trim((string) $request->input('judul')),
            'url' => trim((string) $request->input('url')),
        ]);

        $jenis = $request->input('jenis');
        $perluFile = $jenis === 'file' && ! ($lama && $lama->jenis === 'file' && $lama->file_path);

        return $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'mapel_id' => ['required', 'exists:mapel,id'],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', 'exists:kelas,id'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'jenis' => ['required', Rule::in(['file', 'link', 'teks'])],
            'file' => [Rule::requiredIf($perluFile), 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'url' => [Rule::requiredIf($jenis === 'link'), 'nullable', 'url:http,https', 'max:2048'],
            'isi' => [Rule::requiredIf($jenis === 'teks'), 'nullable', 'string', 'max:200000'],
            'diterbitkan' => ['sometimes', 'boolean'],
        ], [
            'mapel_id.required' => 'Pilih mata pelajaran.',
            'kelas_ids.required' => 'Pilih minimal satu kelas.',
            'kelas_ids.min' => 'Pilih minimal satu kelas.',
            'file.required' => 'Pilih file PDF atau Word.',
            'file.mimes' => 'File harus berformat PDF, DOC, atau DOCX.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'file.uploaded' => 'File gagal diunggah. Ukurannya mungkin melebihi batas server (upload_max_filesize di php.ini).',
            'url.required' => 'Link wajib diisi.',
            'url.url' => 'Link harus diawali http:// atau https://.',
            'isi.required' => 'Isi materi wajib diisi.',
        ]);
    }

    // Kelas yang dipilih harus termasuk kelas yang diajar pada mapel tersebut
    private function pastikanKelas(Mapel $mapel, array $kelasIds): void
    {
        $unik = array_unique(array_map('intval', $kelasIds));
        $cocok = $mapel->kelas()->whereIn('kelas.id', $unik)->count();

        if ($cocok !== count($unik)) {
            throw ValidationException::withMessages([
                'kelas_ids' => 'Ada kelas yang tidak mengikuti mapel ini.',
            ]);
        }
    }

    // Menyusun kolom tabel sesuai jenis materi, dan mengurus file lama maupun baru
    private function kolom(Request $request, array $data, ?Materi $lama = null): array
    {
        $this->konversiGagal = false;

        $kolom = [
            'mapel_id' => $data['mapel_id'],
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'jenis' => $data['jenis'],
            'diterbitkan' => $request->boolean('diterbitkan', true),
            'file_path' => null,
            'file_nama' => null,
            'file_ukuran' => null,
            'pdf_path' => null,
            'url' => null,
            'isi' => null,
        ];

        if ($data['jenis'] === 'file') {
            if ($request->hasFile('file')) {
                if ($lama) {
                    $this->hapusFile($lama);
                }
                $kolom = array_merge($kolom, $this->simpanFile($request->file('file')));
            } elseif ($lama && $lama->jenis === 'file') {
                $kolom = array_merge($kolom, $lama->only(['file_path', 'file_nama', 'file_ukuran', 'pdf_path']));
            }
        } else {
            if ($lama) {
                $this->hapusFile($lama);
            }
            if ($data['jenis'] === 'link') {
                $kolom['url'] = $data['url'];
            } else {
                $kolom['isi'] = $data['isi'];
            }
        }

        return $kolom;
    }

    private function simpanFile(UploadedFile $file): array
    {
        $ukuran = $file->getSize();
        $nama = $file->getClientOriginalName();
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->store('materi', 'public');

        $hasil = [
            'file_path' => $path,
            'file_nama' => $nama,
            'file_ukuran' => $ukuran,
            'pdf_path' => null,
        ];

        if ($ext !== 'pdf') {
            $hasil['pdf_path'] = $this->konversiKePdf($path);
            $this->konversiGagal = $hasil['pdf_path'] === null;
        }

        return $hasil;
    }

    // Konversi Word ke PDF memakai LibreOffice. Gagal bukan masalah, file asli tetap tersimpan.
    private function konversiKePdf(string $path): ?string
    {
        try {
            $disk = Storage::disk('public');
            $disk->makeDirectory('materi-pdf');

            $profil = storage_path('app/libreoffice-profile');
            if (! is_dir($profil)) {
                @mkdir($profil, 0775, true);
            }

            $proses = new Process([
                env('LIBREOFFICE_PATH', 'soffice'),
                '--headless',
                '-env:UserInstallation=file:///' . ltrim(str_replace('\\', '/', $profil), '/'),
                '--convert-to', 'pdf',
                '--outdir', $disk->path('materi-pdf'),
                $disk->path($path),
            ]);
            $proses->setTimeout(90);
            $proses->run();

            $hasil = 'materi-pdf/' . pathinfo($path, PATHINFO_FILENAME) . '.pdf';

            return $proses->isSuccessful() && $disk->exists($hasil) ? $hasil : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    private function hapusFile(Materi $materi): void
    {
        $berkas = array_filter([$materi->file_path, $materi->pdf_path]);
        if ($berkas) {
            Storage::disk('public')->delete($berkas);
        }
    }

    private function catatanKonversi(): string
    {
        return $this->konversiGagal
            ? ' File Word belum bisa dikonversi ke PDF di server, jadi untuk sementara hanya bisa diunduh.'
            : '';
    }
}
