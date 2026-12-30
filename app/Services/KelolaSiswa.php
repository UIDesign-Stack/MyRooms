<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Tambah, ubah, dan hapus data siswa beserta akun dan fotonya
class KelolaSiswa
{
    public function tambah(array $data, ?UploadedFile $foto): Siswa
    {
        return DB::transaction(function () use ($data, $foto) {
            // Belum menjadi akun yang bisa dipakai: kata sandinya acak sampai siswa mendaftar lewat tautan
            $user = User::create([
                'name' => $data['nama'],
                'username' => $data['nis'],
                'email' => $data['email'] ?? null,
                'password' => Hash::make(Str::random(40)),
                'wajib_ganti_password' => true,
            ]);
            $user->assignRole('siswa');

            return Siswa::create([
                'user_id' => $user->id,
                ...$this->isian($data),
                'foto' => $foto?->store('foto-siswa', 'public'),
                'aktif' => true,
            ]);
        });
    }

    public function ubah(Siswa $siswa, array $data, ?UploadedFile $foto, bool $hapusFoto, bool $aktif): void
    {
        DB::transaction(function () use ($siswa, $data, $foto, $hapusFoto, $aktif) {
            // Undangan lama tidak berlaku kalau NIS berubah
            if ($siswa->nis !== $data['nis']) {
                Invitation::where('username', $siswa->nis)->delete();
            }

            $this->ubahAkun($siswa->user, $data);

            $siswa->update([
                ...$this->isian($data),
                'foto' => $this->gantiFoto($siswa->foto, $foto, $hapusFoto),
                'aktif' => $aktif,
            ]);
        });
    }

    public function hapus(Siswa $siswa): void
    {
        $this->hapusFoto($siswa->foto);
        Invitation::where('username', $siswa->nis)->delete();
        $siswa->user->delete(); // data siswa ikut terhapus (cascade)
    }

    private function ubahAkun(User $user, array $data): void
    {
        $user->name = $data['nama'];
        $user->username = $data['nis'];

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            $user->wajib_ganti_password = true;
        }

        $user->save();
    }

    // Mengembalikan path foto yang harus disimpan
    private function gantiFoto(?string $lama, ?UploadedFile $baru, bool $hapus): ?string
    {
        if ($baru) {
            $this->hapusFoto($lama);

            return $baru->store('foto-siswa', 'public');
        }

        if ($hapus) {
            $this->hapusFoto($lama);

            return null;
        }

        return $lama;
    }

    private function hapusFoto(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    // Kolom yang sama-sama diisi saat tambah dan ubah
    private function isian(array $data): array
    {
        return [
            'kelas_id' => $data['kelas_id'],
            'nis' => $data['nis'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'tempat_lahir' => $data['tempat_lahir'] ?? null,
            'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
            'nama_wali' => $data['nama_wali'] ?? null,
            'hp_wali' => $data['hp_wali'] ?? null,
            'alamat' => $data['alamat'] ?? null,
        ];
    }
}