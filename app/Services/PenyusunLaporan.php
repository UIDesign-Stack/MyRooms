<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Semester;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

// Membaca filter, lalu meneruskan ke jenis laporan yang dipilih
class PenyusunLaporan
{
    public function __construct(
        private LaporanAbsensi $absensi,
        private LaporanNilai $nilai,
        private LaporanSiswa $dataSiswa,
    ) {
    }

    public function susun(Request $request, string $jenis): array
    {
        $semesterId = (int) ($request->semester_id ?: Semester::aktif()->value('id'));
        $kelas = Kelas::find($request->kelas_id);
        $mapelList = $this->mapelKelas($kelas, $semesterId);
        $mapel = $mapelList->firstWhere('id', (int) $request->mapel_id);

        $hasil = [
            'filter' => [
                'jenis' => $jenis,
                'semester_id' => $semesterId,
                'kelas_id' => $kelas?->id,
                'mapel_id' => $mapel?->id,
                'dari' => $request->dari,
                'sampai' => $request->sampai,
            ],
            'mapelList' => $mapelList,
            'judul' => [],
            'baris' => [],
            'kkm' => null,
        ];

        // Laporan nilai butuh kelas dan mapel, lainnya cukup kelas
        if (! $kelas || ($jenis === 'nilai' && ! $mapel)) {
            return $hasil;
        }

        $siswa = $this->siswaKelas($kelas);

        return array_merge($hasil, match ($jenis) {
            'absensi' => $this->absensi->susun(
                $siswa,
                $mapel ? [$mapel->id] : $mapelList->pluck('id')->all(),
                $kelas->id,
                $request->dari,
                $request->sampai
            ),
            'nilai' => $this->nilai->susun($siswa, $mapel->id, $kelas->nama),
            'siswa' => $this->dataSiswa->susun($siswa),
        });
    }

    private function mapelKelas(?Kelas $kelas, int $semesterId): Collection
    {
        if (! $kelas) {
            return collect();
        }

        return Mapel::where('semester_id', $semesterId)
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $kelas->id))
            ->orderBy('nama')
            ->get(['id', 'nama']);
    }

    private function siswaKelas(Kelas $kelas): Collection
    {
        return Siswa::with('user:id,name')
            ->where('kelas_id', $kelas->id)
            ->where('aktif', true)
            ->get()
            ->sortBy(fn ($s) => $s->user->name)
            ->values();
    }
}