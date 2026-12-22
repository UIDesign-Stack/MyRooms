<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Materi;
use App\Models\Semester;
use App\Models\Siswa;
use Inertia\Inertia;
use Inertia\Response;

class MateriController extends Controller
{
    public function index(): Response
    {
        $kelasId = Siswa::where('user_id', auth()->id())->value('kelas_id');
        $semesterId = Semester::aktif()->value('id');

        // Hanya materi terbit, untuk kelas siswa ini, pada semester aktif
        $materi = Materi::diterbitkan()
            ->with('mapel:id,nama')
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $kelasId))
            ->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId))
            ->latest()
            ->get()
            ->map(fn (Materi $m) => [
                'id' => $m->id,
                'judul' => $m->judul,
                'deskripsi' => $m->deskripsi,
                'mapel' => $m->mapel->nama,
                'tipe' => $m->tipe,
                'tanggal' => $m->created_at->format('d-m-Y'),
                'file_url' => $m->file_path ? asset('storage/' . $m->file_path) : null,
                'file_nama' => $m->file_nama,
                'pdf_url' => $m->pdf_path ? asset('storage/' . $m->pdf_path) : null,
                'url' => $m->url,
                'isi' => $m->jenis === 'teks' ? $m->isi : null,
            ]);

        return Inertia::render('Siswa/Materi', ['materi' => $materi]);
    }
}
