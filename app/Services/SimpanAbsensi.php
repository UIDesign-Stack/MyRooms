<?php

namespace App\Services;

use App\Enums\StatusAbsensi;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanAbsensi
{
    public function validasi(Request $request, Kelas $kelas): array
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'siswa' => ['required', 'array', 'min:1'],
            'siswa.*.siswa_id' => ['required', 'integer', 'distinct'],
            'siswa.*.status' => ['required', Rule::enum(StatusAbsensi::class)],
            'siswa.*.alasan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal absensi tidak boleh melewati hari ini.',
        ]);

        $this->periksaSiswa($data['siswa'], $kelas);

        return $data;
    }

    public function simpan(array $data, Mapel $mapel, Kelas $kelas): void
    {
        DB::transaction(function () use ($data, $mapel, $kelas) {
            foreach ($data['siswa'] as $baris) {
                $perluAlasan = StatusAbsensi::from($baris['status'])->perluAlasan();

                Absensi::updateOrCreate(
                    [
                        'mapel_id' => $mapel->id,
                        'siswa_id' => $baris['siswa_id'],
                        'tanggal' => $data['tanggal'],
                    ],
                    [
                        'kelas_id' => $kelas->id,
                        'status' => $baris['status'],
                        'alasan' => $perluAlasan ? trim($baris['alasan']) : null,
                    ]
                );
            }
        });
    }

    // Contoh hasil: "30 hadir, 1 izin, 0 sakit, 2 alpa"
    public function ringkasan(array $siswa): string
    {
        $hitung = collect($siswa)->countBy('status');

        return collect(StatusAbsensi::cases())
            ->map(fn (StatusAbsensi $s) => ($hitung[$s->value] ?? 0) . " {$s->value}")
            ->implode(', ');
    }

    // Hanya siswa aktif di kelas ini yang boleh diabsen
    private function periksaSiswa(array $siswa, Kelas $kelas): void
    {
        $sah = Siswa::where('kelas_id', $kelas->id)->where('aktif', true)->pluck('id')->all();

        foreach ($siswa as $i => $baris) {
            if (! in_array((int) $baris['siswa_id'], $sah, true)) {
                throw ValidationException::withMessages(["siswa.{$i}.siswa_id" => 'Siswa tidak terdaftar di kelas ini.']);
            }

            if (StatusAbsensi::from($baris['status'])->perluAlasan() && blank($baris['alasan'] ?? null)) {
                throw ValidationException::withMessages(["siswa.{$i}.alasan" => 'Alasan wajib diisi untuk izin atau sakit.']);
            }
        }
    }
}