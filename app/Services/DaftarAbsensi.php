<?php

namespace App\Services;

use App\Enums\StatusAbsensi;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use Illuminate\Support\Collection;

// Menyusun daftar pasangan mapel-kelas beserta rekap absensinya
class DaftarAbsensi
{
    public function untukSemester(int $semesterId): Collection
    {
        // Hanya mapel aktif yang muncul di absensi
        $mapel = Mapel::query()
            ->where('semester_id', $semesterId)
            ->where('aktif', true)
            ->with(['kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->orderBy('nama')
            ->get();

        $mapelIds = $mapel->pluck('id');
        $jumlahSiswa = $this->jumlahSiswaPerKelas();
        $rekap = $this->rekap($mapelIds);
        $hariIni = $this->sudahDiabsenHariIni($mapelIds);

        return $mapel->flatMap(fn (Mapel $m) => $m->kelas->map(function (Kelas $k) use ($m, $jumlahSiswa, $rekap, $hariIni) {
            $kunci = $this->kunci($m->id, $k->id);
            $r = $rekap->get($kunci);

            return [
                'mapel_id' => $m->id,
                'kelas_id' => $k->id,
                'mapel' => $m->nama,
                'kelas' => $k->nama,
                'siswa' => (int) ($jumlahSiswa[$k->id] ?? 0),
                'hari_ini' => $hariIni->has($kunci),
                'persen' => $r ? (int) round($r->hadir / $r->total * 100) : null,
                'terakhir' => $r?->terakhir,
            ];
        }))->values();
    }

    private function jumlahSiswaPerKelas(): Collection
    {
        return Siswa::where('aktif', true)
            ->selectRaw('kelas_id, count(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');
    }

    private function rekap(Collection $mapelIds): Collection
    {
        return Absensi::query()
            ->whereIn('mapel_id', $mapelIds)
            ->selectRaw(
                'mapel_id, kelas_id, count(*) as total, sum(case when status = ? then 1 else 0 end) as hadir, max(tanggal) as terakhir',
                [StatusAbsensi::Hadir->value]
            )
            ->groupBy('mapel_id', 'kelas_id')
            ->get()
            ->keyBy(fn ($r) => $this->kunci($r->mapel_id, $r->kelas_id));
    }

    private function sudahDiabsenHariIni(Collection $mapelIds): Collection
    {
        return Absensi::query()
            ->whereIn('mapel_id', $mapelIds)
            ->whereDate('tanggal', now()->toDateString())
            ->select('mapel_id', 'kelas_id')
            ->distinct()
            ->get()
            ->map(fn ($r) => $this->kunci($r->mapel_id, $r->kelas_id))
            ->flip();
    }

    private function kunci(int|string $mapelId, int|string $kelasId): string
    {
        return "{$mapelId}-{$kelasId}";
    }
}