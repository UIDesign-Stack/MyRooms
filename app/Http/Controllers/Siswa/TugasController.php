<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Services\KumpulTugas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TugasController extends Controller
{
    public function index(): Response
    {
        $siswa = $this->siswa();

        $tugas = $this->tugasSiswa($siswa)
            ->with(['mapel:id,nama', 'pengumpulan' => fn ($q) => $q->where('siswa_id', $siswa->id)])
            ->orderByDesc('batas_waktu')
            ->get()
            ->map(fn (Tugas $t) => $this->item($t));

        return Inertia::render('Siswa/Tugas', ['tugas' => $tugas]);
    }

    public function kumpul(Request $request, Tugas $tugas, KumpulTugas $pengumpul): RedirectResponse
    {
        $siswa = $this->siswa();

        // Tugas harus memang ditujukan untuk siswa ini
        abort_unless($this->tugasSiswa($siswa)->whereKey($tugas->id)->exists(), 403);

        $lama = $tugas->pengumpulan()->where('siswa_id', $siswa->id)->first();
        $terlambat = now()->gt($tugas->batas_waktu);

        if ($lama && $lama->nilai !== null) {
            return back()->with('error', 'Tugas sudah dinilai, jawaban tidak bisa diubah.');
        }
        if ($terlambat && ! $tugas->izinkan_terlambat) {
            return back()->with('error', 'Batas waktu pengumpulan sudah lewat.');
        }

        $data = $request->validate([
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'jawaban_teks' => ['nullable', 'string', 'max:20000'],
            'link' => ['nullable', 'url:http,https', 'max:2048'],
        ], [
            'link.url' => 'Link harus diawali http:// atau https://.',
        ]);

        $pengumpul->simpan($tugas, $siswa, $lama, $data, $request->file('file'), $terlambat);

        return back()->with('success', "Tugas {$tugas->judul} berhasil dikumpulkan.");
    }

    private function item(Tugas $t): array
    {
        $p = $t->pengumpulan->first();

        return [
            'id' => $t->id,
            'judul' => $t->judul,
            'mapel' => $t->mapel->nama,
            'instruksi' => $t->instruksi,
            'batas' => $t->batas_waktu->format('d-m-Y H:i'),
            'lampiran_url' => $this->urlBerkas($t->lampiran_path),
            'lampiran_nama' => $t->lampiran_nama,
            'kumpul_file' => $t->kumpul_file,
            'kumpul_teks' => $t->kumpul_teks,
            'bisa_kumpul' => ($p?->nilai === null) && ($t->status === 'berjalan' || $t->izinkan_terlambat),
            'sudah' => (bool) $p,
            'terlambat' => (bool) $p?->terlambat,
            'file_nama' => $p?->file_nama,
            'file_url' => $this->urlBerkas($p?->file_path),
            'jawaban_teks' => $p?->jawaban_teks,
            'nilai' => $p?->nilai !== null ? (float) $p->nilai : null,
            'nilai_maks' => $t->nilai_maks,
            'catatan' => $p?->catatan,
        ];
    }

    private function urlBerkas(?string $path): ?string
    {
        return $path ? asset('storage/' . $path) : null;
    }

    private function siswa(): Siswa
    {
        return Siswa::where('user_id', auth()->id())->firstOrFail();
    }

    // Tugas terbit, untuk kelas siswa, pada semester aktif
    private function tugasSiswa(Siswa $siswa): Builder
    {
        $semesterId = Semester::aktif()->value('id');

        return Tugas::diterbitkan()
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $siswa->kelas_id))
            ->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId));
    }
}