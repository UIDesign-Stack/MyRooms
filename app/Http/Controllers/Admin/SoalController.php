<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\MengelolaSoal;
use App\Http\Controllers\Controller;
use App\Models\Mapel;
use App\Models\Soal;
use App\Services\PembacaImporSoal;
use App\Services\TemplatSoal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Bank soal: soal yang belum menjadi bagian dari ujian mana pun (ujian_id kosong)
class SoalController extends Controller
{
    use MengelolaSoal;

    public function index(Request $request): Response
    {
        $soal = Soal::bank()
            ->with(['mapel.semester', 'opsi', 'kataKunci'])
            ->withCount('salinan')
            ->when($request->mapel_id, fn ($q, $v) => $q->where('mapel_id', $v))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->search, fn ($q, $v) => $q->where('pertanyaan', 'like', "%{$v}%"))
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString()
            ->through(fn (Soal $s) => $this->item($s));

        return Inertia::render('Admin/Ujian/BankSoal', [
            'soal' => $soal,
            'mapelList' => $this->mapelList(),
            'filters' => $request->only('mapel_id', 'tipe', 'search'),
            'ringkas' => [
                'total' => Soal::bank()->count(),
                'pg' => Soal::bank()->where('tipe', 'pg')->count(),
                'essay' => Soal::bank()->where('tipe', 'essay')->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Ujian/SoalForm', [
            'mapelList' => $this->mapelList(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $item] = $this->validasiSoalBank($request);

        $this->buatSoal($item, ['mapel_id' => $data['mapel_id']]);

        return redirect()->route('admin.ujian.bank')->with('success', 'Soal berhasil ditambahkan ke bank soal.');
    }

    public function edit(Soal $soal): Response
    {
        $this->pastikanSoalBank($soal);
        $soal->load(['opsi', 'kataKunci']);

        return Inertia::render('Admin/Ujian/SoalForm', [
            'mapelList' => $this->mapelList(),
            'soal' => ['id' => $soal->id, 'mapel_id' => $soal->mapel_id] + $this->bentukSoal($soal),
        ]);
    }

    public function update(Request $request, Soal $soal): RedirectResponse
    {
        $this->pastikanSoalBank($soal);
        [$data, $item] = $this->validasiSoalBank($request);

        DB::transaction(function () use ($soal, $item, $data) {
            $soal->update([
                'mapel_id' => $data['mapel_id'],
                'tipe' => $item['tipe'],
                'pertanyaan' => $item['pertanyaan'],
                'bobot' => $item['bobot'],
                'contoh_jawaban' => $item['contoh_jawaban'],
            ]);

            // Pilihan dan kata kunci dibuat ulang. Salinan di ujian tidak ikut berubah.
            $soal->opsi()->delete();
            $soal->kataKunci()->delete();
            $this->isiRincianSoal($soal, $item);
        });

        return redirect()->route('admin.ujian.bank')->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroy(Soal $soal): RedirectResponse
    {
        $this->pastikanSoalBank($soal);

        // Salinan soal di ujian tetap aman, hanya penunjuk asalnya yang dilepas (nullOnDelete)
        $soal->delete();

        return back()->with('success', 'Soal berhasil dihapus dari bank soal.');
    }

    // ---------- Impor dari Excel ----------

    public function templat(TemplatSoal $templat): StreamedResponse
    {
        $buku = $templat->buat();

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, 'templat-bank-soal.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function impor(Request $request, PembacaImporSoal $pembaca): RedirectResponse
    {
        $request->validate([
            'mapel_id' => ['required', 'exists:mapel,id'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'mapel_id.required' => 'Pilih mata pelajaran tujuan.',
            'file.required' => 'Pilih file Excel yang akan diimpor.',
            'file.mimes' => 'File harus berformat Excel (.xlsx, .xls) atau CSV.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
            'file.uploaded' => 'File gagal diunggah. Ukurannya mungkin melebihi batas server (upload_max_filesize di php.ini).',
        ]);

        $soalBaru = $pembaca->baca($request->file('file')->getRealPath());

        DB::transaction(function () use ($soalBaru, $request) {
            foreach ($soalBaru as $item) {
                $this->buatSoal($item, ['mapel_id' => $request->input('mapel_id')]);
            }
        });

        return redirect()->route('admin.ujian.bank')
            ->with('success', count($soalBaru) . ' soal berhasil diimpor ke bank soal.');
    }

    // ---------- Bantuan ----------

    // Soal milik ujian tidak boleh diakses lewat bank soal
    private function pastikanSoalBank(Soal $soal): void
    {
        abort_unless($soal->ujian_id === null, 404);
    }

    // Mengembalikan [data tervalidasi, soal yang sudah dirapikan]
    private function validasiSoalBank(Request $request): array
    {
        $data = $request->validate(['mapel_id' => ['required', 'exists:mapel,id']] + $this->aturanSoal(), [
            'mapel_id.required' => 'Pilih mata pelajaran.',
        ]);

        [$item, $galat] = $this->rapikanSoal($data);
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        return [$data, $item];
    }

    private function item(Soal $s): array
    {
        $kunci = $s->opsi->search(fn ($o) => $o->benar);

        return [
            'id' => $s->id,
            'pertanyaan' => $s->pertanyaan,
            'mapel' => $s->mapel->nama . ' · ' . $s->mapel->semester->label,
            'tipe' => $s->tipe,
            'info' => $s->tipe === 'pg'
                ? 'Kunci: ' . ($kunci === false ? '-' : chr(65 + $kunci))
                : $s->kataKunci->count() . ' kata kunci',
            'bobot' => $s->bobot,
            'dipakai' => $s->salinan_count,
        ];
    }

    // Semua mapel (aktif maupun tidak) beserta semesternya, karena bank soal terikat ke satu mapel
    private function mapelList(): Collection
    {
        return Mapel::query()
            ->join('semester', 'semester.id', '=', 'mapel.semester_id')
            ->orderByDesc('semester.tahun_ajaran')
            ->orderBy('semester.jenis')
            ->orderBy('mapel.nama')
            ->select('mapel.*')
            ->with('semester')
            ->get()
            ->map(fn (Mapel $m) => ['id' => $m->id, 'label' => $m->nama . ' · ' . $m->semester->label]);
    }
}