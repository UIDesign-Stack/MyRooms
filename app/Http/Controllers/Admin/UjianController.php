<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\MengelolaSoal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Concerns\MemeriksaKelasMapel;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Semester;
use App\Models\Soal;
use App\Models\Ujian;
use App\Services\DaftarMapel;
use App\Services\DaftarSemester;
use App\Services\DaftarUjian;
use App\Services\HasilUjian;
use App\Services\KoreksiEssay;
use App\Services\NilaiSusulan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UjianController extends Controller
{
    use MemeriksaKelasMapel;
    use MengelolaSoal;

    public function index(Request $request, DaftarSemester $semester, DaftarUjian $daftar): Response
    {
        $semesterList = $semester->semua();
        $semesterId = $semester->terpilih($semesterList, $request->semester_id);
        $baris = $daftar->untukSemester($semesterId);

        return Inertia::render('Admin/Ujian/Index', [
            'ujian' => $this->halaman($this->saring($baris, $request), $request),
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
            // Dihitung dari semua ujian, sebelum difilter
            'ringkas' => [
                'total' => $baris->count(),
                'berlangsung' => $baris->where('status', 'berlangsung')->count(),
                'terjadwal' => $baris->where('status', 'terjadwal')->count(),
                'essay' => (int) $baris->sum('essay_menunggu'),
            ],
        ]);
    }

    public function create(Request $request, DaftarSemester $semester, DaftarMapel $mapel): Response
    {
        return Inertia::render('Admin/Ujian/Form', [
            'semesterList' => $semester->semua(),
            'mapelList' => $mapel->untukForm(),
            'bank' => $this->bankSoal(),
            'semesterDefault' => (int) ($request->semester_id ?: Semester::aktif()->value('id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->aturanUjian() + $this->aturanIsi(), $this->pesan());

        $this->pastikanKelasMapel($data['mapel_id'], $data['kelas_ids']);
        $soal = $this->soalTervalidasi($data['soal'], $data['komposisi']);

        DB::transaction(function () use ($request, $data, $soal) {
            $ujian = Ujian::create($this->kolomUjian($request, $data) + $this->kolomIsi($data));
            $ujian->kelas()->sync($data['kelas_ids']);
            $this->simpanSoalUjian($ujian, $soal);
        });

        return redirect()
            ->route('admin.ujian.index', ['semester_id' => Mapel::whereKey($data['mapel_id'])->value('semester_id')])
            ->with('success', "Ujian {$data['judul']} berhasil dibuat dengan " . count($soal) . ' soal.');
    }

    public function edit(Ujian $ujian, DaftarSemester $semester, DaftarMapel $mapel): Response
    {
        $ujian->load(['mapel:id,semester_id', 'kelas']);

        $soal = Soal::where('ujian_id', $ujian->id)
            ->with(['opsi', 'kataKunci'])
            ->orderBy('urutan')
            ->get()
            ->map(fn (Soal $s) => $this->bentukSoal($s));

        return Inertia::render('Admin/Ujian/Form', [
            'ujian' => [
                ...$ujian->only(
                    'id', 'judul', 'jenis', 'mapel_id', 'durasi_menit', 'komposisi', 'bobot_pg',
                    'acak_soal', 'acak_opsi', 'tampilkan_nilai', 'batas_pindah', 'diterbitkan'
                ),
                'semester_id' => $ujian->mapel->semester_id,
                'kelas_ids' => $ujian->kelas->pluck('id')->all(),
                'tanggal' => $ujian->mulai_pada->format('Y-m-d'),
                'jam' => $ujian->mulai_pada->format('H:i'),
                'soal' => $soal,
                'terkunci' => $ujian->percobaan()->exists(),
            ],
            'semesterList' => $semester->semua(),
            'mapelList' => $mapel->untukForm($ujian->mapel_id),
            'bank' => $this->bankSoal(),
        ]);
    }

    public function update(Request $request, Ujian $ujian): RedirectResponse
    {
        // Ujian yang sudah dikerjakan siswa: soal, mapel, kelas, dan bobot dikunci supaya hasilnya tidak rusak
        $terkunci = $ujian->percobaan()->exists();
        $aturan = $this->aturanUjian() + ($terkunci ? [] : $this->aturanIsi());
        $data = $request->validate($aturan, $this->pesan());

        if ($terkunci) {
            $ujian->update($this->kolomUjian($request, $data));
            $pesan = "Ujian {$data['judul']} diperbarui. Soal dan kelas tidak bisa diubah karena sudah dikerjakan siswa.";
        } else {
            $this->perbaruiLengkap($request, $ujian, $data);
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

        $ujian->delete(); // soal dan kelas ikut terhapus (cascade)

        return back()->with('success', "Ujian {$ujian->judul} berhasil dihapus.");
    }

    // ---------- Hasil ----------

    public function hasil(Ujian $ujian, HasilUjian $hasil): Response
    {
        $ujian->load(['mapel:id,nama', 'kelas']);
        $adaEssay = Soal::where('ujian_id', $ujian->id)->where('tipe', 'essay')->exists();
        $baris = $hasil->baris($ujian, $adaEssay);

        return Inertia::render('Admin/Ujian/Hasil', [
            'ujian' => [
                ...$ujian->only('id', 'judul', 'jenis', 'komposisi', 'bobot_pg', 'bobot_essay', 'batas_pindah'),
                'mapel' => $ujian->mapel->nama,
                'kelas' => $ujian->kelas->pluck('nama')->implode(', '),
                'dapat_susulan' => $ujian->status === 'selesai',
                'ada_essay' => $adaEssay,
            ],
            'baris' => $baris,
            'ringkas' => $hasil->ringkas($baris),
        ]);
    }

    public function simpanSusulan(Request $request, Ujian $ujian, NilaiSusulan $susulan): RedirectResponse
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
        $susulan->simpan($ujian, $data['nilai']);

        return back()->with('success', 'Nilai susulan berhasil disimpan.');
    }

    // ---------- Koreksi essay ----------

    public function koreksi(Ujian $ujian, KoreksiEssay $koreksi): Response
    {
        $ujian->load(['mapel:id,nama', 'kelas']);

        return Inertia::render('Admin/Ujian/Koreksi', [
            'ujian' => [
                'id' => $ujian->id,
                'judul' => $ujian->judul,
                'mapel' => $ujian->mapel->nama,
                'kelas' => $ujian->kelas->pluck('nama')->implode(', '),
            ],
            ...$koreksi->data($ujian),
        ]);
    }

    public function simpanKoreksi(Request $request, Ujian $ujian, KoreksiEssay $koreksi): RedirectResponse
    {
        $data = $request->validate([
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*.jawaban_id' => ['required', 'integer', 'distinct'],
            'nilai.*.skor' => ['required', 'numeric', 'min:0'],
            'nilai.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $koreksi->simpan($ujian, $data['nilai']);

        return redirect()
            ->route('admin.ujian.hasil', $ujian->id)
            ->with('success', 'Nilai essay berhasil disimpan dan nilai akhir sudah dihitung ulang.');
    }

    // ---------- Bantuan: daftar ----------

    private function saring(Collection $baris, Request $request): Collection
    {
        return $baris
            ->when($request->mapel_id, fn ($c, $v) => $c->where('mapel_id', (int) $v))
            ->when($request->kelas_id, fn ($c, $v) => $c->filter(fn ($b) => in_array((int) $v, $b['kelas_ids'], true)))
            ->when($request->status, fn ($c, $v) => $c->where('status', $v))
            ->when($request->search, fn ($c, $v) => $c->filter(
                fn ($b) => str_contains(mb_strtolower($b['judul']), mb_strtolower($v))
            ))
            ->values();
    }

    private function halaman(Collection $baris, Request $request, int $perHalaman = 8): LengthAwarePaginator
    {
        $halaman = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $baris->forPage($halaman, $perHalaman)->values(),
            $baris->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    private function bankSoal(): Collection
    {
        return Soal::bank()->with(['opsi', 'kataKunci'])->orderBy('id')->get()
            ->map(fn (Soal $s) => ['id' => $s->id, 'mapel_id' => $s->mapel_id] + $this->bentukSoal($s));
    }

    // ---------- Bantuan: simpan ujian ----------

    private function perbaruiLengkap(Request $request, Ujian $ujian, array $data): void
    {
        $this->pastikanKelasMapel($data['mapel_id'], $data['kelas_ids']);
        $soal = $this->soalTervalidasi($data['soal'], $data['komposisi']);

        DB::transaction(function () use ($request, $data, $soal, $ujian) {
            $ujian->update($this->kolomUjian($request, $data) + $this->kolomIsi($data));
            $ujian->kelas()->sync($data['kelas_ids']);

            // Belum ada jawaban siswa, jadi soal aman dibuat ulang
            Soal::where('ujian_id', $ujian->id)->delete();
            $this->simpanSoalUjian($ujian, $soal);
        });
    }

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

    // Bagian yang dikunci setelah ujian dikerjakan siswa
    private function aturanIsi(): array
    {
        return [
            'mapel_id' => ['required', 'exists:mapel,id'],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', 'exists:kelas,id'],
            'komposisi' => ['required', Rule::in(['campuran', 'pg', 'essay'])],
            'bobot_pg' => ['required', 'integer', 'between:0,100'],
            'soal' => ['required', 'array', 'min:1', 'max:200'],
        ] + $this->aturanSoal('soal.*.');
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

    private function kolomIsi(array $data): array
    {
        return [
            'mapel_id' => $data['mapel_id'],
            'komposisi' => $data['komposisi'],
            // Ujian satu jenis selalu 100% dari jenis itu
            'bobot_pg' => match ($data['komposisi']) {
                'pg' => 100,
                'essay' => 0,
                default => (int) $data['bobot_pg'],
            },
        ];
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
}