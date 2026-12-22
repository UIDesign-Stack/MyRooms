<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\MengelolaSoal;
use App\Http\Controllers\Controller;
use App\Models\Mapel;
use App\Models\Soal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Bank soal: soal yang belum menjadi bagian dari ujian mana pun (ujian_id kosong)
class SoalController extends Controller
{
    use MengelolaSoal;

    // Judul kolom pada templat impor, urutannya sama dengan file templat
    private const KOLOM = [
        'tipe', 'pertanyaan', 'poin',
        'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e',
        'kunci', 'kata_kunci', 'contoh_jawaban',
    ];

    private const MAKS_BARIS = 500;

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
            ->through(function (Soal $s) {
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
            });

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
        $data = $request->validate(['mapel_id' => ['required', 'exists:mapel,id']] + $this->aturanSoal(), [
            'mapel_id.required' => 'Pilih mata pelajaran.',
        ]);

        [$item, $galat] = $this->rapikanSoal($data);
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        $this->buatSoal($item, ['mapel_id' => $data['mapel_id']]);

        return redirect()->route('admin.ujian.bank')->with('success', 'Soal berhasil ditambahkan ke bank soal.');
    }

    public function edit(Soal $soal): Response
    {
        abort_unless($soal->ujian_id === null, 404);
        $soal->load(['opsi', 'kataKunci']);

        return Inertia::render('Admin/Ujian/SoalForm', [
            'mapelList' => $this->mapelList(),
            'soal' => ['id' => $soal->id, 'mapel_id' => $soal->mapel_id] + $this->bentukSoal($soal),
        ]);
    }

    public function update(Request $request, Soal $soal): RedirectResponse
    {
        abort_unless($soal->ujian_id === null, 404);

        $data = $request->validate(['mapel_id' => ['required', 'exists:mapel,id']] + $this->aturanSoal(), [
            'mapel_id.required' => 'Pilih mata pelajaran.',
        ]);

        [$item, $galat] = $this->rapikanSoal($data);
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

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
        abort_unless($soal->ujian_id === null, 404);

        // Salinan soal di ujian tetap aman, hanya penunjuk asalnya yang dilepas (nullOnDelete)
        $soal->delete();

        return back()->with('success', 'Soal berhasil dihapus dari bank soal.');
    }

    // ---------- Impor dari Excel ----------

    public function templat(): StreamedResponse
    {
        $buku = new Spreadsheet();

        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('Soal');
        $lembar->fromArray(self::KOLOM, null, 'A1');
        $lembar->fromArray([
            ['pg', '[CONTOH] Organel penghasil energi pada sel adalah...', 2, 'Nukleus', 'Mitokondria', 'Ribosom', 'Lisosom', '', 'B', '', ''],
            ['essay', '[CONTOH] Jelaskan proses fotosintesis!', 10, '', '', '', '', '', '', 'klorofil; cahaya matahari; glukosa; oksigen', 'Tumbuhan menyerap cahaya matahari dengan klorofil...'],
        ], null, 'A2');
        $lembar->getStyle('A1:K1')->getFont()->setBold(true);
        foreach (range('A', 'K') as $kolom) {
            $lembar->getColumnDimension($kolom)->setAutoSize(true);
        }

        $petunjuk = $buku->createSheet();
        $petunjuk->setTitle('Petunjuk');
        $petunjuk->fromArray(array_map(fn ($b) => [$b], [
            'Petunjuk pengisian',
            'Isi sheet "Soal". Baris pertama adalah judul kolom, jangan diubah atau dihapus.',
            'tipe: isi pg atau essay.',
            'pertanyaan: isi pertanyaan, wajib.',
            'poin: bilangan bulat 1 sampai 1000.',
            'Soal pg: isi minimal opsi_a dan opsi_b (sampai opsi_e), lalu isi kolom kunci dengan huruf jawaban yang benar, misalnya B.',
            'Soal essay: isi kata_kunci, pisahkan dengan titik koma atau koma. contoh_jawaban boleh dikosongkan.',
            'Baris yang pertanyaannya diawali [CONTOH] dilewati saat impor.',
            'Maksimal ' . self::MAKS_BARIS . ' soal per file.',
            'Kalau ada satu baris bermasalah, seluruh file tidak diimpor dan daftar masalahnya ditampilkan.',
        ]), null, 'A1');
        $petunjuk->getStyle('A1')->getFont()->setBold(true);
        $petunjuk->getColumnDimension('A')->setWidth(110);

        $buku->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, 'templat-bank-soal.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function impor(Request $request): RedirectResponse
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

        $jalur = $request->file('file')->getRealPath();

        try {
            $pembaca = IOFactory::createReaderForFile($jalur);
            $pembaca->setReadDataOnly(true);
            $buku = $pembaca->load($jalur);
            $lembar = $buku->sheetNameExists('Soal') ? $buku->getSheetByName('Soal') : $buku->getSheet(0);
            $baris = $lembar->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages([
                'file' => 'File tidak bisa dibaca. Pastikan formatnya Excel (.xlsx) atau CSV dan tidak rusak.',
            ]);
        }

        // Petakan judul kolom ke nomor kolom, urutan kolom boleh berbeda
        $peta = [];
        foreach (($baris[0] ?? []) as $i => $judul) {
            $peta[str_replace(' ', '_', mb_strtolower(trim((string) $judul)))] = $i;
        }
        foreach (['tipe', 'pertanyaan', 'poin'] as $wajib) {
            if (! isset($peta[$wajib])) {
                throw ValidationException::withMessages([
                    'file' => 'Judul kolom tidak sesuai. Kolom wajib: tipe, pertanyaan, poin. Gunakan templat yang disediakan.',
                ]);
            }
        }

        $ambil = fn (array $b, string $kolom) => isset($peta[$kolom]) ? trim((string) ($b[$peta[$kolom]] ?? '')) : '';

        $galat = [];
        $soalBaru = [];

        foreach (array_slice($baris, 1, null, true) as $i => $b) {
            $no = $i + 1; // nomor baris seperti yang terlihat di Excel

            if (collect($b)->every(fn ($sel) => trim((string) $sel) === '')) {
                continue;
            }

            $pertanyaan = $ambil($b, 'pertanyaan');
            if (str_starts_with(mb_strtolower($pertanyaan), '[contoh]')) {
                continue;
            }

            if (count($soalBaru) >= self::MAKS_BARIS) {
                $galat[] = 'File berisi lebih dari ' . self::MAKS_BARIS . ' soal. Pecah menjadi beberapa file.';
                break;
            }

            $masalah = [];

            $tipe = match (mb_strtolower($ambil($b, 'tipe'))) {
                'pg', 'pilihan ganda', 'pilihan_ganda' => 'pg',
                'essay', 'esai', 'uraian' => 'essay',
                default => null,
            };
            if (! $tipe) {
                $masalah[] = 'tipe harus pg atau essay';
            }

            if ($pertanyaan === '') {
                $masalah[] = 'pertanyaan kosong';
            } elseif (mb_strlen($pertanyaan) > 5000) {
                $masalah[] = 'pertanyaan terlalu panjang (maksimal 5000 karakter)';
            }

            $poin = $ambil($b, 'poin');
            if (! preg_match('/^\d+$/', $poin) || (int) $poin < 1 || (int) $poin > 1000) {
                $masalah[] = 'poin harus bilangan bulat 1 sampai 1000';
            }

            $opsi = [];
            $kunci = null;
            $kata = [];

            if ($tipe === 'pg') {
                $letakHuruf = [];
                foreach (['a', 'b', 'c', 'd', 'e'] as $h) {
                    $teks = $ambil($b, "opsi_{$h}");
                    if ($teks === '') {
                        continue;
                    }
                    if (mb_strlen($teks) > 500) {
                        $masalah[] = "opsi_{$h} terlalu panjang (maksimal 500 karakter)";
                    }
                    $letakHuruf[strtoupper($h)] = count($opsi);
                    $opsi[] = $teks;
                }
                if (count($opsi) < 2) {
                    $masalah[] = 'soal pg butuh minimal 2 pilihan (opsi_a dan opsi_b)';
                }

                $huruf = strtoupper($ambil($b, 'kunci'));
                if (! isset($letakHuruf[$huruf])) {
                    $masalah[] = 'kunci harus salah satu huruf pilihan yang terisi (A sampai E)';
                } else {
                    $kunci = $letakHuruf[$huruf];
                }
            } elseif ($tipe === 'essay') {
                $kata = collect(preg_split('/[;,\n]+/', $ambil($b, 'kata_kunci')))
                    ->map(fn ($k) => mb_strtolower(trim((string) $k)))
                    ->filter()->unique()->values()->all();

                if (! $kata) {
                    $masalah[] = 'soal essay butuh minimal satu kata kunci';
                } elseif (count($kata) > 30) {
                    $masalah[] = 'kata kunci terlalu banyak (maksimal 30)';
                } elseif (collect($kata)->contains(fn ($k) => mb_strlen($k) > 100)) {
                    $masalah[] = 'ada kata kunci lebih dari 100 karakter';
                }
            }

            if ($masalah) {
                $galat[] = "Baris {$no}: " . implode('; ', $masalah) . '.';

                continue;
            }

            $contoh = $ambil($b, 'contoh_jawaban');
            $soalBaru[] = [
                'tipe' => $tipe,
                'pertanyaan' => $pertanyaan,
                'bobot' => (int) $poin,
                'contoh_jawaban' => $tipe === 'essay' && $contoh !== '' ? mb_substr($contoh, 0, 5000) : null,
                'sumber_id' => null,
                'opsi' => $opsi,
                'kunci' => $kunci,
                'kata' => $kata,
            ];
        }

        if ($galat) {
            $jumlah = count($galat);
            throw ValidationException::withMessages([
                'file' => "Impor dibatalkan karena ada {$jumlah} masalah. Tidak ada soal yang disimpan.",
                'baris' => implode("\n", array_slice($galat, 0, 20))
                    . ($jumlah > 20 ? "\n...dan " . ($jumlah - 20) . ' masalah lain.' : ''),
            ]);
        }

        if (! $soalBaru) {
            throw ValidationException::withMessages(['file' => 'File tidak berisi soal. Isi mulai dari baris kedua.']);
        }

        DB::transaction(function () use ($soalBaru, $request) {
            foreach ($soalBaru as $item) {
                $this->buatSoal($item, ['mapel_id' => $request->input('mapel_id')]);
            }
        });

        return redirect()->route('admin.ujian.bank')
            ->with('success', count($soalBaru) . ' soal berhasil diimpor ke bank soal.');
    }

    // Semua mapel (aktif maupun tidak) beserta semesternya, karena bank soal terikat ke satu mapel
    private function mapelList()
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
