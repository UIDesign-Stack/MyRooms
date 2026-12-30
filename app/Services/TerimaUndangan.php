<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

// Mencari undangan yang masih berlaku dan mengubahnya menjadi akun
class TerimaUndangan
{
    public function cari(string $token): Builder
    {
        return Invitation::where('token', hash('sha256', $token))->where('berlaku_sampai', '>', now());
    }

    public function daftar(string $token, string $email, string $password): User
    {
        return DB::transaction(function () use ($token, $email, $password) {
            // Dikunci agar satu tautan hanya bisa dipakai sekali
            $i = $this->cari($token)->lockForUpdate()->firstOrFail();

            // Siswa dari menu Siswa sudah punya baris di users, tinggal diaktifkan
            $user = User::where('username', $i->username)->first();
            if ($user && ! $user->wajib_ganti_password) {
                throw ValidationException::withMessages(['email' => 'Akun ini sudah terdaftar. Hubungi guru.']);
            }

            $akun = [
                'email' => $email,
                'password' => Hash::make($password),
                'wajib_ganti_password' => false,
            ];

            if ($user) {
                $user->forceFill($akun)->save();
            } else {
                $user = $this->buatAkun($i, $akun);
            }

            $i->delete();

            return $user;
        });
    }

    private function buatAkun(Invitation $i, array $akun): User
    {
        $user = User::create(['name' => $i->nama, 'username' => $i->username] + $akun);
        $user->assignRole($i->peran);

        if ($i->peran === 'siswa') {
            Siswa::create([
                'user_id' => $user->id,
                'kelas_id' => $i->kelas_id,
                'nis' => $i->username,
                'jenis_kelamin' => $i->jenis_kelamin,
                'aktif' => true,
            ]);
        }

        return $user;
    }
}