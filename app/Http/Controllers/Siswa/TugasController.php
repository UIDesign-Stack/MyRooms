<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\Tugas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TugasController extends Controller
{
    public function index(): Response
    {
        $siswa = Siswa::where('user_id', auth()->id())->firstOrFail();

        $tugas = $this->tugasSiswa($siswa)
            ->with(['mapel:id,nama', 'pengumpulan' => fn ($q) => $q->where('siswa_id', $siswa->id)])
            ->orderByDesc('batas_waktu')
            ->get()
            ->map(function (Tugas $t) {
                $p = $t->pengumpulan->first();

                return [
                    'id' => $t->id,
                    'judul' => $t->judul,
                    'mapel' => $t->mapel->nama,
                    'instruksi' => $t->instruksi,
                    'batas' => $t->batas_waktu->format('d-m-Y H:i'),
                    'lampiran_url' => $t->lampiran_path ? asset('storage/' . $t->lampiran_path) : null,
                    'lampiran_nama' => $t->lampiran_nama,
                    'kumpul_file' => $t->kumpul_file,
                    'kumpul_teks' => $t->kumpul_teks,
                    'bisa_kumpul' => ($p?->nilai === null) && ($t->status === 'berjalan' || $t->izinkan_terlambat),
                    'sudah' => (bool) $p,
                    'terlambat' => (bool) $p?->terlambat,
                    'file_nama' => $p?->file_nama,
                    'file_url' => $p?->file_path ? asset('storage/' . $p->file_path) : null,
                    'jawaban_teks' => $p?->jawaban_teks,
                    'nilai' => $p?->nilai !== null ? (float) $p->nilai : null,
                    'nilai_maks' => $t->nilai_maks,
                    'catatan' => $p?->catatan,
                ];
            });

        return Inertia::render('Siswa/Tugas', ['tugas' => $tugas]);
    }

    public function kumpul(Request $request, Tugas $tugas): RedirectResponse
    {
        $siswa = Siswa::where('user_id', auth()->id())->firstOrFail();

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

        $file = $tugas->kumpul_file ? $request->file('file') : null;
        $teks = $tugas->kumpul_teks ? ($data['jawaban_teks'] ?? null) : null;

        // Link disimpan bersama jawaban teks, jadi tidak perlu kolom baru
        if (! empty($data['link'])) {
            $teks = trim($teks . "\nLink: " . $data['link']);
        }

        if (! $file && ! $teks && ! $lama?->file_path) {
            throw ValidationException::withMessages(['file' => 'Pilih file, isi link, atau tulis jawaban terlebih dahulu.']);
        }

        $kolom = [
            'jawaban_teks' => $teks,
            'dikumpulkan_pada' => now(),
            'terlambat' => $terlambat,
        ];

        if ($file) {
            if ($lama?->file_path) {
                Storage::disk('public')->delete($lama->file_path);
            }
            $kolom['file_path'] = $file->store('pengumpulan-tugas', 'public');
            $kolom['file_nama'] = $file->getClientOriginalName();
        }

        $tugas->pengumpulan()->updateOrCreate(['siswa_id' => $siswa->id], $kolom);

        return back()->with('success', "Tugas {$tugas->judul} berhasil dikumpulkan.");
    }

    // Tugas terbit, untuk kelas siswa, pada semester aktif
    private function tugasSiswa(Siswa $siswa)
    {
        $semesterId = Semester::aktif()->value('id');

        return Tugas::diterbitkan()
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $siswa->kelas_id))
            ->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId));
    }
}
