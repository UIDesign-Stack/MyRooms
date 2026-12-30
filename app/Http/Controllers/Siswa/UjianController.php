<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\PercobaanUjian;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Services\PengerjaanUjian;
use App\Services\SoalUjianSiswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UjianController extends Controller
{
    public function __construct(private PengerjaanUjian $pengerjaan)
    {
    }

    public function index()
    {
        $siswa = $this->siswa();

        $ujian = $this->ujianSiswa($siswa)
            ->with(['mapel:id,nama', 'percobaan' => fn ($q) => $q->where('siswa_id', $siswa->id)])
            ->orderByDesc('mulai_pada')
            ->get()
            ->map(fn (Ujian $u) => $this->item($u));

        return Inertia::render('Siswa/Ujian', ['ujian' => $ujian]);
    }

    public function mulai(Ujian $ujian)
    {
        $siswa = $this->siswa();
        abort_unless($this->ujianSiswa($siswa)->whereKey($ujian->id)->exists(), 403);

        if ($ujian->status !== 'berlangsung') {
            return back()->with('error', 'Ujian belum dibuka atau sudah ditutup.');
        }

        $this->pengerjaan->mulai($ujian, $siswa);

        return redirect()->route('siswa.ujian.kerjakan', $ujian->id);
    }

    public function kerjakan(Ujian $ujian, SoalUjianSiswa $soal)
    {
        $p = $this->percobaan($ujian);
        $this->akhiriJikaWaktuHabis($p, $ujian);

        if ($p->status === 'selesai') {
            return redirect()->route('siswa.ujian.index');
        }

        return Inertia::render('Siswa/UjianKerjakan', [
            'ujian' => $ujian->only('id', 'judul', 'batas_pindah'),
            'sisaDetik' => (int) now()->diffInSeconds($ujian->selesai_pada, true),
            'jumlahPindah' => $p->jumlah_pindah,
            'soal' => $soal->untukDikerjakan($p),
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

        $this->pengerjaan->jawab($p, $data);

        return response()->json(['ok' => true]);
    }

    public function pindah(Request $request, Ujian $ujian)
    {
        $p = $this->percobaan($ujian);
        if ($p->status !== 'mengerjakan') {
            return response()->json(['jumlah' => $p->jumlah_pindah, 'dikumpulkan' => true]);
        }

        $data = $request->validate(['durasi' => ['required', 'integer', 'min:0']]);
        $dikumpulkan = $this->pengerjaan->pindahHalaman($p, $ujian, (int) $data['durasi']);

        return response()->json(['jumlah' => $p->jumlah_pindah, 'dikumpulkan' => $dikumpulkan]);
    }

    public function selesai(Ujian $ujian)
    {
        $this->pengerjaan->akhiri($this->percobaan($ujian), $this->pengerjaan->waktuHabis($ujian));

        return redirect()->route('siswa.ujian.index')->with('success', "Ujian {$ujian->judul} sudah dikumpulkan.");
    }

    public function review(Ujian $ujian, SoalUjianSiswa $soal)
    {
        $p = $this->percobaan($ujian);
        abort_unless($this->bolehReview($ujian, $p), 403);

        return Inertia::render('Siswa/UjianReview', [
            'ujian' => [
                'judul' => $ujian->judul,
                'mapel' => $ujian->mapel->nama,
                'nilai' => $p->nilai_akhir !== null ? (float) $p->nilai_akhir : null,
            ],
            'soal' => $soal->untukReview($p),
        ]);
    }

    // ---------- Bantuan ----------

    private function item(Ujian $u): array
    {
        $p = $u->percobaan->first();

        // Waktu habis tetapi belum dikumpulkan: kumpulkan sekarang
        if ($p) {
            $this->akhiriJikaWaktuHabis($p, $u);
        }

        return [
            'id' => $u->id,
            'judul' => $u->judul,
            'mapel' => $u->mapel->nama,
            'mulai' => $u->mulai_pada->format('d-m-Y H:i'),
            'durasi' => $u->durasi_menit,
            'batas_pindah' => $u->batas_pindah,
            'status' => $this->status($u, $p),
            'bisa_review' => $this->bolehReview($u, $p),
            // Nilai hanya dikirim kalau guru mengizinkan
            'nilai' => $u->tampilkan_nilai && $p?->nilai_akhir !== null ? (float) $p->nilai_akhir : null,
        ];
    }

    private function status(Ujian $u, ?PercobaanUjian $p): string
    {
        return match (true) {
            $p?->status === 'selesai' => 'selesai',
            $u->status === 'terjadwal' => 'terjadwal',
            $u->status === 'selesai' => 'terlewat',
            (bool) $p => 'lanjut',
            default => 'buka',
        };
    }

    private function akhiriJikaWaktuHabis(PercobaanUjian $p, Ujian $ujian): void
    {
        if ($p->status === 'mengerjakan' && $this->pengerjaan->waktuHabis($ujian)) {
            $this->pengerjaan->akhiri($p, true);
        }
    }

    // Kunci jawaban baru dibuka setelah ujian ditutup, agar tidak bocor ke siswa yang masih mengerjakan
    private function bolehReview(Ujian $ujian, ?PercobaanUjian $p): bool
    {
        return $p?->status === 'selesai'
            && $ujian->tampilkan_nilai
            && $ujian->status === 'selesai'
            && $p->jawaban()->exists();
    }

    private function siswa(): Siswa
    {
        return Siswa::where('user_id', auth()->id())->firstOrFail();
    }

    private function percobaan(Ujian $ujian): PercobaanUjian
    {
        return PercobaanUjian::where('ujian_id', $ujian->id)->where('siswa_id', $this->siswa()->id)->firstOrFail();
    }

    private function ujianSiswa(Siswa $siswa): Builder
    {
        $semesterId = Semester::aktif()->value('id');

        return Ujian::where('diterbitkan', true)
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $siswa->kelas_id))
            ->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId));
    }
}