<?php

namespace App\Services;

use App\Enums\StatusAbsensi;
use App\Models\Absensi;
use Illuminate\Support\Collection;

class LaporanAbsensi
{
    public function susun(Collection $siswa, array $mapelIds, int $kelasId, ?string $dari, ?string $sampai): array
    {
        $rekap = Absensi::where('kelas_id', $kelasId)->whereIn('mapel_id', $mapelIds)
            ->when($dari, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
            ->when($sampai, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v))
            ->selectRaw('siswa_id, status, count(*) as total')
            ->groupBy('siswa_id', 'status')
            ->get()
            ->groupBy('siswa_id');

        return [
            'judul' => ['No', 'NIS', 'Nama', 'Hadir', 'Izin', 'Sakit', 'Alpa', 'Kehadiran (%)'],
            'baris' => $siswa->map(
                fn ($s, $i) => $this->baris($s, $i, $rekap->get($s->id, collect())->pluck('total', 'status'))
            )->all(),
        ];
    }

    private function baris(object $s, int $i, Collection $jumlah): array
    {
        $total = $jumlah->sum();
        $perStatus = array_map(
            fn (StatusAbsensi $status) => (int) ($jumlah[$status->value] ?? 0),
            StatusAbsensi::cases()
        );
        $hadir = $jumlah[StatusAbsensi::Hadir->value] ?? 0;

        return [
            $i + 1, $s->nis, $s->user->name,
            ...$perStatus,
            $total ? (int) round($hadir / $total * 100) : '-',
        ];
    }
}