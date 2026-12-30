<?php

namespace App\Services;

use App\Models\JawabanUjian;
use App\Models\PercobaanUjian;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use Illuminate\Support\Collection;

// Daftar ujian satu semester beserta rekap soal dan pengerjaannya
class DaftarUjian
{
    public function untukSemester(int $semesterId): Collection
    {
        $daftar = Ujian::query()
            ->whereHas('mapel', fn ($q) => $q->where('semester_id', $semesterId))
            ->with(['mapel:id,nama', 'kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->orderByDesc('mulai_pada')
            ->get();

        $ids = $daftar->pluck('id');
        $soalPer = $this->jumlahSoal($ids);
        $selesaiPer = $this->jumlahSelesai($ids);
        $menungguPer = $this->essayMenunggu($ids);
        $siswaPerKelas = $this->jumlahSiswaPerKelas();

        return $daftar->map(function (Ujian $u) use ($soalPer, $selesaiPer, $menungguPer, $siswaPerKelas) {
            $soal = $soalPer->get($u->id, collect())->pluck('total', 'tipe');

            return [
                'id' => $u->id,
                'judul' => $u->judul,
                'jenis' => $u->jenis,
                'mapel_id' => $u->mapel_id,
                'mapel' => $u->mapel->nama,
                'kelas_ids' => $u->kelas->pluck('id')->all(),
                'kelas' => $u->kelas->pluck('nama')->all(),
                'mulai' => $u->mulai_pada->format('Y-m-d\TH:i'),
                'durasi' => $u->durasi_menit,
                'pg' => (int) ($soal['pg'] ?? 0),
                'essay' => (int) ($soal['essay'] ?? 0),
                'selesai' => (int) ($selesaiPer[$u->id] ?? 0),
                'total' => (int) $u->kelas->sum(fn ($k) => (int) ($siswaPerKelas[$k->id] ?? 0)),
                'status' => $u->status,
                'essay_menunggu' => (int) ($menungguPer[$u->id] ?? 0),
            ];
        });
    }

    private function jumlahSoal(Collection $ids): Collection
    {
        return Soal::whereIn('ujian_id', $ids)
            ->selectRaw('ujian_id, tipe, count(*) as total')
            ->groupBy('ujian_id', 'tipe')
            ->get()
            ->groupBy('ujian_id');
    }

    private function jumlahSelesai(Collection $ids): Collection
    {
        return PercobaanUjian::whereIn('ujian_id', $ids)->where('status', 'selesai')
            ->selectRaw('ujian_id, count(*) as total')
            ->groupBy('ujian_id')
            ->pluck('total', 'ujian_id');
    }

    // Jawaban essay yang sudah dikumpulkan tapi belum dikoreksi guru
    private function essayMenunggu(Collection $ids): Collection
    {
        return JawabanUjian::query()
            ->join('percobaan_ujian', 'percobaan_ujian.id', '=', 'jawaban_ujian.percobaan_id')
            ->join('soal', 'soal.id', '=', 'jawaban_ujian.soal_id')
            ->whereIn('percobaan_ujian.ujian_id', $ids)
            ->where('percobaan_ujian.status', 'selesai')
            ->where('soal.tipe', 'essay')
            ->whereNull('jawaban_ujian.dinilai_pada')
            ->selectRaw('percobaan_ujian.ujian_id as ujian_id, count(*) as total')
            ->groupBy('percobaan_ujian.ujian_id')
            ->pluck('total', 'ujian_id');
    }

    private function jumlahSiswaPerKelas(): Collection
    {
        return Siswa::where('aktif', true)
            ->selectRaw('kelas_id, count(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');
    }
}