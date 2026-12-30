<?php

namespace App\Services;

use App\Models\Kelas;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

// Membaca file Excel lalu memvalidasi seluruh barisnya
class PembacaImporSiswa
{
    public function baca(string $path): array
    {
        $baris = $this->bacaExcel($path);
        $this->periksaJudul(array_shift($baris) ?? []);

        $kelas = Kelas::pluck('id', 'nama')->mapWithKeys(fn ($id, $nama) => [mb_strtolower($nama) => $id]);
        $galat = [];
        $data = [];
        $sudahNis = [];
        $sudahEmail = [];

        foreach ($baris as $i => $isi) {
            $b = $this->rapikanBaris($isi);
            if ($b === null) {
                continue;
            }

            // +2: baris 1 adalah judul, indeks dimulai dari 0
            $no = $i + 2;
            $kelasId = $kelas[mb_strtolower((string) $b['kelas'])] ?? null;
            $email = $b['email'] ? mb_strtolower($b['email']) : null;

            foreach ($this->validasiKolom($b) as $pesan) {
                $galat[] = "Baris {$no}: {$pesan}";
            }
            if ($b['kelas'] && ! $kelasId) {
                $galat[] = "Baris {$no}: kelas {$b['kelas']} tidak ditemukan.";
            }
            if ($b['nis'] && isset($sudahNis[$b['nis']])) {
                $galat[] = "Baris {$no}: NIS {$b['nis']} ganda di dalam file.";
            }
            if ($email && isset($sudahEmail[$email])) {
                $galat[] = "Baris {$no}: email ganda di dalam file.";
            }

            if ($b['nis'] !== null) {
                $sudahNis[$b['nis']] = true;
            }
            if ($email) {
                $sudahEmail[$email] = true;
            }

            $data[] = $b + ['kelas_id' => $kelasId];
        }

        if (! $data) {
            $galat[] = 'File tidak berisi data siswa.';
        }
        if (count($data) > TemplatSiswa::MAKS_SISWA) {
            $galat[] = 'Maksimal ' . TemplatSiswa::MAKS_SISWA . ' siswa per file.';
        }
        if ($galat) {
            $this->gagal(collect($galat));
        }

        return $data;
    }

    private function bacaExcel(string $path): array
    {
        $pembaca = IOFactory::createReaderForFile($path);
        $pembaca->setReadDataOnly(true);

        return $pembaca->load($path)->getSheet(0)->toArray(null, true, false);
    }

    private function periksaJudul(array $judul): void
    {
        $judul = array_map(fn ($v) => strtolower(trim((string) $v)), $judul);
        $kolom = TemplatSiswa::KOLOM;

        if (array_slice($judul, 0, count($kolom)) !== $kolom) {
            $this->gagal(collect(['Judul kolom tidak sesuai. Gunakan file templat.']));
        }
    }

    // Mengembalikan null untuk baris kosong
    private function rapikanBaris(array $isi): ?array
    {
        $jumlah = count(TemplatSiswa::KOLOM);
        $isi = array_slice(array_pad($isi, $jumlah, null), 0, $jumlah);
        $b = array_combine(TemplatSiswa::KOLOM, array_map(fn ($v) => trim((string) $v), $isi));

        if (implode('', $b) === '') {
            return null;
        }

        $b['jenis_kelamin'] = strtoupper($b['jenis_kelamin']);
        $b = array_map(fn ($v) => $v === '' ? null : $v, $b);

        // Sel tanggal Excel terbaca sebagai angka serial
        if (is_numeric($b['tanggal_lahir'])) {
            $b['tanggal_lahir'] = Date::excelToDateTimeObject((float) $b['tanggal_lahir'])->format('Y-m-d');
        }

        return $b;
    }

    private function validasiKolom(array $b): array
    {
        return Validator::make($b, [
            'nis' => ['required', 'alpha_dash', 'max:30', 'unique:users,username', 'unique:siswa,nis'],
            'nama' => ['required', 'max:255'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'kelas' => ['required'],
            'email' => ['nullable', 'email', 'unique:users,email'],
            'tempat_lahir' => ['nullable', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'nama_wali' => ['nullable', 'max:255'],
            'hp_wali' => ['nullable', 'max:20'],
            'alamat' => ['nullable', 'max:1000'],
        ])->errors()->all();
    }

    // Satu saja yang salah, tidak ada data yang disimpan
    private function gagal(Collection $galat): never
    {
        $tampil = $galat->take(10);
        if ($galat->count() > 10) {
            $tampil->push('dan ' . ($galat->count() - 10) . ' kesalahan lainnya.');
        }

        throw ValidationException::withMessages(['file' => $tampil->implode("\n")]);
    }
}