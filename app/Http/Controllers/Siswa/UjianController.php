<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\PercobaanUjian;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\Ujian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class UjianController extends Controller
{
    public function index()
    {
        $siswa = $this->siswa();

        $ujian = $this->ujianSiswa($siswa)
            ->with(['mapel:id,nama', 'percobaan' => fn ($q) => $q->where('siswa_id', $siswa->id)])
            ->orderByDesc('mulai_pada')
            ->get()
            ->map(function (Ujian $u) {
                $p = $u->percobaan->first();

                // Waktu habis tetapi belum dikumpulkan: kumpulkan sekarang
                if ($p && $p->status === 'mengerjakan' && now()->gte($u->selesai_pada)) {
                    $this->akhiri($p, true);
                    $p->refresh();
                }

                $status = match (true) {
                    $p?->status === 'selesai' => 'selesai',
                    $u->status === 'terjadwal' => 'terjadwal',
                    $u->status === 'selesai' => 'terlewat',
                    (bool) $p => 'lanjut',
                    default => 'buka',
                };

                return [
                    'id' => $u->id,
                    'judul' => $u->judul,
                    'mapel' => $u->mapel->nama,
                    'mulai' => $u->mulai_pada->format('d-m-Y H:i'),
                    'durasi' => $u->durasi_menit,
                    'batas_pindah' => $u->batas_pindah,
                    'status' => $status,
                    'bisa_review' => $this->bolehReview($u, $p),
                    // Nilai hanya dikirim kalau guru mengizinkan
                    'nilai' => $u->tampilkan_nilai && $p?->nilai_akhir !== null ? (float) $p->nilai_akhir : null,
                ];
            });

        return Inertia::render('Siswa/Ujian', ['ujian' => $ujian]);
    }

    public function mulai(Ujian $ujian)
    {
        $siswa = $this->siswa();
        abort_unless($this->ujianSiswa($siswa)->whereKey($ujian->id)->exists(), 403);

        if ($ujian->status !== 'berlangsung') {
            return back()->with('error', 'Ujian belum dibuka atau sudah ditutup.');
        }

        DB::transaction(function () use ($ujian, $siswa) {
            $p = PercobaanUjian::firstOrCreate(
                ['ujian_id' => $ujian->id, 'siswa_id' => $siswa->id],
                ['mulai_pada' => now(), 'status' => 'mengerjakan']
            );

            if (! $p->wasRecentlyCreated) {
                return;
            }

            // Urutan soal dan opsi ditetapkan sekali, jadi tidak berubah saat halaman dimuat ulang
            $soal = $ujian->soal()->with('opsi')->get();
            if ($ujian->acak_soal) {
                $soal = $soal->shuffle();
            }

            foreach ($soal->values() as $i => $s) {
                $opsi = $ujian->acak_opsi ? $s->opsi->shuffle() : $s->opsi;
                $p->jawaban()->create([
                    'soal_id' => $s->id,
                    'urutan' => $i + 1,
                    'urutan_opsi' => $s->tipe === 'pg' ? $opsi->pluck('id')->values()->all() : null,
                ]);
            }
        });

        return redirect()->route('siswa.ujian.kerjakan', $ujian->id);
    }

    public function kerjakan(Ujian $ujian)
    {
        $p = $this->percobaan($ujian);

        if ($p->status === 'mengerjakan' && now()->gte($ujian->selesai_pada)) {
            $this->akhiri($p, true);
        }
        if ($p->status === 'selesai') {
            return redirect()->route('siswa.ujian.index');
        }

        $soal = $p->jawaban()->with('soal.opsi')->orderBy('urutan')->get()->map(fn ($j) => [
            'jawaban_id' => $j->id,
            'tipe' => $j->soal->tipe,
            'pertanyaan' => $j->soal->pertanyaan,
            'opsi_id' => $j->opsi_id,
            'jawaban_teks' => $j->jawaban_teks ?? '',
            // Kunci jawaban tidak pernah dikirim ke browser
            'opsi' => collect($j->urutan_opsi ?? [])
                ->map(fn ($id) => $j->soal->opsi->firstWhere('id', $id))
                ->filter()
                ->map(fn ($o) => ['id' => $o->id, 'teks' => $o->teks])
                ->values(),
        ]);

        return Inertia::render('Siswa/UjianKerjakan', [
            'ujian' => ['id' => $ujian->id, 'judul' => $ujian->judul, 'batas_pindah' => $ujian->batas_pindah],
            'sisaDetik' => (int) now()->diffInSeconds($ujian->selesai_pada, true),
            'jumlahPindah' => $p->jumlah_pindah,
            'soal' => $soal,
        ]);
    }

    public function jawab(Request $request, Ujian $ujian)
    {
        $p = $this->percobaan($ujian);
        // Toleransi 10 detik untuk jawaban yang sedang dikirim saat waktu habis
        abort_if($p->status !== 'mengerjakan' || now()->gt($ujian->selesai_pada->copy()->addSeconds(10)), 409);

        $data = $request->validate([
            'jawaban_id' => ['required', 'integer'],
            'opsi_id' => ['nullable', 'integer'],
            'jawaban_teks' => ['nullable', 'string', 'max:20000'],
        ]);

        $j = $p->jawaban()->with('soal')->findOrFail($data['jawaban_id']);

        if ($j->soal->tipe === 'pg') {
            $opsi = $data['opsi_id'] ?? null;
            abort_if($opsi && ! in_array($opsi, $j->urutan_opsi ?? []), 422);
            $j->update(['opsi_id' => $opsi]);
        } else {
            $j->update(['jawaban_teks' => $data['jawaban_teks'] ?? null]);
        }

        return response()->json(['ok' => true]);
    }

    public function pindah(Request $request, Ujian $ujian)
    {
        $p = $this->percobaan($ujian);
        if ($p->status !== 'mengerjakan') {
            return response()->json(['jumlah' => $p->jumlah_pindah, 'dikumpulkan' => true]);
        }

        $data = $request->validate(['durasi' => ['required', 'integer', 'min:0']]);
        $p->increment('jumlah_pindah');
        $this->catat($p, 'keluar_halaman', min($data['durasi'], 65535));

        // Dikumpulkan otomatis jika melebihi batas pindah
        $lewat = $p->jumlah_pindah > $ujian->batas_pindah;
        if ($lewat) {
            $this->akhiri($p, true);
        }

        return response()->json(['jumlah' => $p->jumlah_pindah, 'dikumpulkan' => $lewat]);
    }

    public function selesai(Ujian $ujian)
    {
        $this->akhiri($this->percobaan($ujian), now()->gte($ujian->selesai_pada));

        return redirect()->route('siswa.ujian.index')->with('success', "Ujian {$ujian->judul} sudah dikumpulkan.");
    }

    public function review(Ujian $ujian)
    {
        $p = $this->percobaan($ujian);
        abort_unless($this->bolehReview($ujian, $p), 403);

        $soal = $p->jawaban()->with('soal.opsi')->orderBy('urutan')->get()->map(fn ($j) => [
            'tipe' => $j->soal->tipe,
            'pertanyaan' => $j->soal->pertanyaan,
            'bobot' => (float) $j->soal->bobot,
            // Skor essay baru tampil setelah dikoreksi guru
            'skor' => $j->soal->tipe === 'essay' && $j->dinilai_pada === null ? null : (float) $j->skor,
            'jawaban_teks' => $j->jawaban_teks,
            'contoh' => $j->soal->contoh_jawaban,
            'catatan' => $j->catatan,
            'opsi' => collect($j->urutan_opsi ?? [])
                ->map(fn ($id) => $j->soal->opsi->firstWhere('id', $id))
                ->filter()
                ->map(fn ($o) => ['teks' => $o->teks, 'benar' => $o->benar, 'dipilih' => $o->id === (int) $j->opsi_id])
                ->values(),
        ]);

        return Inertia::render('Siswa/UjianReview', [
            'ujian' => [
                'judul' => $ujian->judul,
                'mapel' => $ujian->mapel->nama,
                'nilai' => $p->nilai_akhir !== null ? (float) $p->nilai_akhir : null,
            ],
            'soal' => $soal,
        ]);
    }

    // ---------- Bantuan ----------

    // Kunci jawaban baru dibuka setelah ujian ditutup, agar tidak bocor ke siswa yang masih mengerjakan
    private function bolehReview(Ujian $ujian, ?PercobaanUjian $p): bool
    {
        return $p?->status === 'selesai'
            && $ujian->tampilkan_nilai
            && $ujian->status === 'selesai'
            && $p->jawaban()->exists();
    }

    private function akhiri(PercobaanUjian $p, bool $otomatis): void
    {
        DB::transaction(function () use ($p, $otomatis) {
            $kunci = PercobaanUjian::lockForUpdate()->findOrFail($p->id);
            if ($kunci->status === 'selesai') {
                return;
            }

            foreach ($kunci->jawaban()->with('soal.opsi', 'soal.kataKunci')->get() as $j) {
                $skor = $j->soal->tipe === 'pg'
                    ? ($j->soal->opsi->firstWhere('id', $j->opsi_id)?->benar ? $j->soal->bobot : 0)
                    : $j->soal->hitungSkorEssay($j->jawaban_teks ?? '');
                $j->update(['skor_otomatis' => $skor]);
            }

            $kunci->update([
                'status' => 'selesai',
                'selesai_pada' => now()->min($kunci->ujian->selesai_pada),
                'dikumpulkan_otomatis' => $otomatis,
            ]);
            if ($otomatis) {
                $this->catat($kunci, 'dikumpulkan_otomatis');
            }
            $kunci->hitungUlang();
        });

        $p->refresh();
    }

    private function catat(PercobaanUjian $p, string $kejadian, ?int $durasi = null): void
    {
        DB::table('log_pengawasan')->insert([
            'percobaan_id' => $p->id,
            'kejadian' => $kejadian,
            'terjadi_pada' => now(),
            'durasi_detik' => $durasi,
        ]);
    }

    private function siswa(): Siswa
    {
        return Siswa::where('user_id', auth()->id())->firstOrFail();
    }

    private function percobaan(Ujian $ujian): PercobaanUjian
    {
        return PercobaanUjian::where('ujian_id', $ujian->id)->where('siswa_id', $this->siswa()->id)->firstOrFail();
    }

    private function ujianSiswa(Siswa $siswa)
    {
        $semesterId = Semester::aktif()->value('id');

        return Ujian::where('diterbitkan', true)
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $siswa->kelas_id))
            ->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId));
    }
}
