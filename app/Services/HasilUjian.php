<?php

namespace App\Services;

use App\Models\PercobaanUjian;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Support\Kkm;
use Illuminate\Support\Collection;

// Menyusun hasil ujian per siswa beserta ringkasannya
class HasilUjian
{
    public function baris(Ujian $ujian, bool $adaEssay): Collection
    {
        $kelasIds = $ujian->kelas->pluck('id');
        $percobaan = $ujian->percobaan()->withCount('jawaban')->with('log')->get()->keyBy('siswa_id');
        $kkmPeta = Kkm::peta();

        return Siswa::query()
            ->join('users', 'users.id', '=', 'siswa.user_id')
            ->join('kelas', 'kelas.id', '=', 'siswa.kelas_id')
            ->where(function ($q) use ($kelasIds, $percobaan) {
                $q->where(fn ($w) => $w->whereIn('siswa.kelas_id', $kelasIds)->where('siswa.aktif', true))
                    ->orWhereIn('siswa.id', $percobaan->keys());
            })
            ->orderBy('users.name')
            ->select('siswa.id', 'siswa.nis', 'users.name as nama', 'kelas.nama as kelas')
            ->get()
            ->map(function ($s) use ($percobaan, $adaEssay, $kkmPeta) {
                $p = $percobaan->get($s->id);

                return [
                    'id' => $s->id,
                    'nis' => $s->nis,
                    'nama' => $s->nama,
                    'kelas' => $s->kelas,
                    'kkm' => Kkm::untuk($s->kelas, $kkmPeta),
                    'status' => $this->status($p),
                    'durasi' => $p?->lama_menit,
                    'pg' => $this->angka($p?->nilai_pg),
                    'essay' => $this->angka($p?->nilai_essay),
                    'akhir' => $this->angka($p?->nilai_akhir),
                    'menunggu' => $p && $p->status === 'selesai' && $p->jawaban_count > 0 && $adaEssay && $p->nilai_essay === null,
                    'pindah' => $p?->jumlah_pindah ?? 0,
                    'log' => $p ? $this->log($p) : [],
                ];
            })
            ->values();
    }

    public function ringkas(Collection $baris): array
    {
        $nilai = $baris->pluck('akhir')->filter(fn ($v) => $v !== null);

        return [
            'selesai' => $baris->where('status', 'selesai')->count(),
            'total' => $baris->count(),
            'rata' => $nilai->count() ? (int) round($nilai->avg()) : 0,
            'tertinggi' => $nilai->count() ? (int) round($nilai->max()) : 0,
            'menunggu' => $baris->where('menunggu', true)->count(),
            'pelanggar' => $baris->where('pindah', '>', 0)->count(),
            // Tuntas diukur dari nilai yang sudah dibulatkan, sama seperti yang tampil di layar
            'belum_tuntas' => $baris->filter(fn ($b) => $b['akhir'] !== null && $b['kkm'] !== null && round($b['akhir']) < $b['kkm'])->count(),
            'tanpa_kkm' => $baris->whereNull('kkm')->count(),
        ];
    }

    // "susulan": percobaan tanpa jawaban sama sekali, nilainya diisi manual oleh guru
    private function status(?PercobaanUjian $p): string
    {
        if (! $p) {
            return 'belum';
        }

        return $p->status === 'selesai' && $p->jawaban_count === 0 ? 'susulan' : $p->status;
    }

    private function angka(mixed $nilai): ?float
    {
        return $nilai === null ? null : (float) $nilai;
    }

    private function log(PercobaanUjian $p): array
    {
        return $p->log->sortBy('terjadi_pada')->map(function ($l) {
            $durasi = $l->durasi_detik !== null ? " ({$l->durasi_detik} detik)" : '';
            $keterangan = $l->kejadian === 'keluar_halaman'
                ? 'keluar dari halaman ujian' . $durasi
                : 'ujian otomatis dikumpulkan';

            return $l->terjadi_pada->format('H.i') . ': ' . $keterangan;
        })->values()->all();
    }
}