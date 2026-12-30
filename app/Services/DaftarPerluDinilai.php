<?php

namespace App\Services;

use App\Models\JawabanUjian;
use App\Models\PengumpulanTugas;
use App\Models\Semester;
use Illuminate\Support\Collection;

// Tugas yang belum dinilai dan ujian dengan essay yang belum dikoreksi
class DaftarPerluDinilai
{
    public function ambil(?Semester $semester, int $batas = 6): array
    {
        return $this->tugas($semester)
            ->concat($this->essay($semester))
            ->sortByDesc('jumlah')
            ->take($batas)
            ->values()
            ->all();
    }

    private function tugas(?Semester $semester): Collection
    {
        return PengumpulanTugas::query()
            ->join('tugas', 'tugas.id', '=', 'pengumpulan_tugas.tugas_id')
            ->join('mapel', 'mapel.id', '=', 'tugas.mapel_id')
            ->whereNull('pengumpulan_tugas.nilai')
            ->when($semester, fn ($q) => $q->where('mapel.semester_id', $semester->id))
            ->selectRaw('tugas.id, tugas.judul, mapel.nama as mapel, count(*) as jumlah')
            ->groupBy('tugas.id', 'tugas.judul', 'mapel.nama')
            ->get()
            ->map(fn ($r) => $this->baris($r, 'Tugas', 'admin.tugas.nilai'));
    }

    // Jumlahnya dihitung per siswa yang essay-nya menunggu, bukan per jawaban
    private function essay(?Semester $semester): Collection
    {
        return JawabanUjian::query()
            ->join('percobaan_ujian', 'percobaan_ujian.id', '=', 'jawaban_ujian.percobaan_id')
            ->join('soal', 'soal.id', '=', 'jawaban_ujian.soal_id')
            ->join('ujian', 'ujian.id', '=', 'percobaan_ujian.ujian_id')
            ->join('mapel', 'mapel.id', '=', 'ujian.mapel_id')
            ->where('percobaan_ujian.status', 'selesai')
            ->where('soal.tipe', 'essay')
            ->whereNull('jawaban_ujian.dinilai_pada')
            ->when($semester, fn ($q) => $q->where('mapel.semester_id', $semester->id))
            ->selectRaw('ujian.id, ujian.judul, mapel.nama as mapel, count(distinct percobaan_ujian.id) as jumlah')
            ->groupBy('ujian.id', 'ujian.judul', 'mapel.nama')
            ->get()
            ->map(fn ($r) => $this->baris($r, 'Essay', 'admin.ujian.koreksi'));
    }

    private function baris(object $r, string $tipe, string $rute): array
    {
        return [
            'judul' => $r->judul . ' · ' . $r->mapel,
            'tipe' => $tipe,
            'jumlah' => (int) $r->jumlah,
            'url' => route($rute, $r->id),
        ];
    }
}