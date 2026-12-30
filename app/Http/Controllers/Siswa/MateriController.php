<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Materi;
use App\Models\Semester;
use App\Models\Siswa;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class MateriController extends Controller
{
    public function index(): Response
    {
        $kelasId = Siswa::where('user_id', auth()->id())->value('kelas_id');
        $materi = $this->materiKelas($kelasId)->map(fn (Materi $m) => $this->item($m));

        return Inertia::render('Siswa/Materi', ['materi' => $materi]);
    }

    // Hanya materi terbit, untuk kelas siswa ini, pada semester aktif
    private function materiKelas(?int $kelasId): Collection
    {
        $semesterId = Semester::aktif()->value('id');

        return Materi::diterbitkan()
            ->with('mapel:id,nama')
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $kelasId))
            ->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId))
            ->latest()
            ->get();
    }

    private function item(Materi $m): array
    {
        return [
            'id' => $m->id,
            'judul' => $m->judul,
            'deskripsi' => $m->deskripsi,
            'mapel' => $m->mapel->nama,
            'tipe' => $m->tipe,
            'tanggal' => $m->created_at->format('d-m-Y'),
            'file_url' => $this->urlBerkas($m->file_path),
            'file_nama' => $m->file_nama,
            'pdf_url' => $this->urlBerkas($m->pdf_path),
            'url' => $m->url,
            'isi' => $m->jenis === 'teks' ? $m->isi : null,
        ];
    }

    private function urlBerkas(?string $path): ?string
    {
        return $path ? asset('storage/' . $path) : null;
    }
}