<?php

namespace App\Services;

use App\Models\PengumpulanTugas;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Support\Kkm;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Daftar nilai satu tugas dan penyimpanannya
class PenilaianTugas
{
    public function daftar(Tugas $tugas): Collection
    {
        $kumpul = $tugas->pengumpulan()->get()->keyBy('siswa_id');
        $peta = Kkm::peta();

        return Siswa::query()
            ->join('users', 'users.id', '=', 'siswa.user_id')
            ->join('kelas', 'kelas.id', '=', 'siswa.kelas_id')
            ->where(function ($q) use ($tugas, $kumpul) {
                $q->where(fn ($w) => $w->whereIn('siswa.kelas_id', $tugas->kelas->pluck('id'))->where('siswa.aktif', true))
                    ->orWhereIn('siswa.id', $kumpul->keys());
            })
            ->orderBy('users.name')
            ->select('siswa.id', 'siswa.nis', 'users.name as nama', 'kelas.nama as kelas')
            ->get()
            ->map(fn ($s) => $this->baris($s, $kumpul->get($s->id), $peta))
            ->values();
    }

    public function simpan(Tugas $tugas, array $nilaiSiswa): void
    {
        $pengumpulan = $tugas->pengumpulan()->get()->keyBy('siswa_id');
        $this->periksa($tugas, $nilaiSiswa, $pengumpulan);

        DB::transaction(function () use ($nilaiSiswa, $pengumpulan, $tugas) {
            foreach ($nilaiSiswa as $b) {
                $nilai = isset($b['nilai']) ? round((float) $b['nilai'], 2) : null;
                $catatan = $b['catatan'] ?? null;

                if ($p = $pengumpulan->get($b['siswa_id'])) {
                    $this->perbarui($p, $nilai, $catatan);
                } elseif ($nilai !== null) {
                    $this->buatManual($tugas, $b['siswa_id'], $nilai, $catatan);
                }
            }
        });
    }

    private function baris(Siswa $s, ?PengumpulanTugas $p, mixed $peta): array
    {
        return [
            'id' => $s->id,
            'nis' => $s->nis,
            'nama' => $s->nama,
            'kelas' => $s->kelas,
            'kkm' => Kkm::untuk($s->kelas, $peta),
            'status' => $this->status($p),
            'waktu' => $p?->dikumpulkan_pada->format('Y-m-d\TH:i'),
            'file_nama' => $p?->file_nama,
            'file_url' => $p?->file_path ? asset('storage/' . $p->file_path) : null,
            'jawaban_teks' => $p?->jawaban_teks,
            'nilai' => $p && $p->nilai !== null ? (float) $p->nilai : '',
            'catatan' => $p?->catatan ?? '',
        ];
    }

    private function status(?PengumpulanTugas $p): string
    {
        return match (true) {
            ! $p => 'belum',
            $this->manual($p) => 'manual',
            (bool) $p->terlambat => 'terlambat',
            default => 'tepat',
        };
    }

    // Dinilai guru tanpa file atau jawaban (dikumpulkan di luar aplikasi)
    private function manual(PengumpulanTugas $p): bool
    {
        return $p->file_path === null && $p->jawaban_teks === null;
    }

    // Siswa yang boleh dinilai: siswa aktif di kelas tugas ini, atau yang sudah punya pengumpulan
    private function periksa(Tugas $tugas, array $nilaiSiswa, Collection $pengumpulan): void
    {
        $sah = Siswa::where('aktif', true)
            ->whereIn('kelas_id', $tugas->kelas->pluck('id'))
            ->pluck('id')
            ->all();

        $galat = [];
        foreach ($nilaiSiswa as $i => $b) {
            $nilai = $b['nilai'] ?? null;

            if (! $pengumpulan->has($b['siswa_id']) && ! in_array((int) $b['siswa_id'], $sah, true)) {
                $galat["nilai.{$i}.siswa_id"] = 'Siswa tidak terdaftar pada kelas tugas ini.';
            } elseif ($nilai !== null && (float) $nilai > $tugas->nilai_maks) {
                $galat["nilai.{$i}.nilai"] = "Nilai tidak boleh lebih dari {$tugas->nilai_maks}.";
            }
        }

        if ($galat) {
            throw ValidationException::withMessages($galat);
        }
    }

    private function buatManual(Tugas $tugas, int|string $siswaId, float $nilai, ?string $catatan): void
    {
        PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'siswa_id' => $siswaId,
            'dikumpulkan_pada' => now(),
            'terlambat' => false,
            'nilai' => $nilai,
            'catatan' => $catatan,
            'dinilai_pada' => now(),
        ]);
    }

    private function perbarui(PengumpulanTugas $p, ?float $nilai, ?string $catatan): void
    {
        // Nilai manual yang dikosongkan: siswa kembali berstatus "Belum"
        if ($nilai === null && $this->manual($p)) {
            $p->delete();

            return;
        }

        $berubah = $nilai !== null && ($p->nilai === null || (float) $p->nilai !== $nilai);

        $p->update([
            'nilai' => $nilai,
            'catatan' => $catatan,
            'dinilai_pada' => $nilai === null ? null : ($berubah ? now() : ($p->dinilai_pada ?? now())),
        ]);
    }
}