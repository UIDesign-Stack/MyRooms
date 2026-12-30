<?php

namespace App\Services;

use App\Models\Tugas;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SimpanTugas
{
    public function buat(array $data, array $opsi, ?UploadedFile $lampiran): void
    {
        $kolom = $this->kolom($data, $opsi) + ['mapel_id' => $data['mapel_id']];
        if ($lampiran) {
            $kolom = array_merge($kolom, $this->simpanLampiran($lampiran));
        }

        DB::transaction(function () use ($kolom, $data) {
            $tugas = Tugas::create($kolom);
            $tugas->kelas()->sync($data['kelas_ids']);
        });
    }

    public function perbarui(Tugas $tugas, array $data, array $opsi, ?UploadedFile $lampiran, bool $hapus, bool $terkunci): void
    {
        $kolom = $this->kolom($data, $opsi);

        if ($lampiran) {
            $this->hapusLampiran($tugas);
            $kolom = array_merge($kolom, $this->simpanLampiran($lampiran));
        } elseif ($hapus) {
            $this->hapusLampiran($tugas);
            $kolom['lampiran_path'] = null;
            $kolom['lampiran_nama'] = null;
        }

        DB::transaction(function () use ($kolom, $data, $tugas, $terkunci) {
            if (! $terkunci) {
                $kolom['mapel_id'] = $data['mapel_id'];
            }
            $tugas->update($kolom);
            if (! $terkunci) {
                $tugas->kelas()->sync($data['kelas_ids']);
            }

            // Penanda terlambat mengikuti batas waktu yang baru
            $batas = $kolom['batas_waktu'];
            $tugas->pengumpulan()->where('dikumpulkan_pada', '>', $batas)->update(['terlambat' => true]);
            $tugas->pengumpulan()->where('dikumpulkan_pada', '<=', $batas)->update(['terlambat' => false]);
        });
    }

    public function hapusLampiran(Tugas $tugas): void
    {
        if ($tugas->lampiran_path) {
            Storage::disk('public')->delete($tugas->lampiran_path);
        }
    }

    // $opsi berisi nilai boolean dari checkbox di form
    private function kolom(array $data, array $opsi): array
    {
        return [
            'judul' => $data['judul'],
            'instruksi' => $data['instruksi'] ?? null,
            'batas_waktu' => Carbon::createFromFormat('Y-m-d H:i', $data['tanggal'] . ' ' . $data['jam']),
            'nilai_maks' => $data['nilai_maks'],
            ...$opsi,
        ];
    }

    private function simpanLampiran(UploadedFile $file): array
    {
        $nama = $file->getClientOriginalName();

        return [
            'lampiran_path' => $file->store('lampiran-tugas', 'public'),
            'lampiran_nama' => $nama,
        ];
    }
}