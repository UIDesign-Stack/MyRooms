<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Siswa;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Membuat tautan undangan lalu mengirimnya. Semua method mengembalikan ['pesan' => ..., 'tautan' => ...]
class PengirimUndangan
{
    public function baru(array $data): array
    {
        if ($data['peran'] !== 'siswa') {
            $data['kelas_id'] = $data['jenis_kelamin'] = null;
        }

        $token = Str::random(48);
        $undangan = Invitation::create($data + $this->kolomToken($token));

        return $this->kirim($undangan, $token);
    }

    public function untukSiswa(Siswa $siswa): array
    {
        $token = Str::random(48);
        $undangan = Invitation::updateOrCreate(['username' => $siswa->nis], [
            'peran' => 'siswa',
            'nama' => $siswa->user->name,
            'kelas_id' => $siswa->kelas_id,
            'jenis_kelamin' => $siswa->jenis_kelamin,
            'email' => $siswa->user->email,
        ] + $this->kolomToken($token));

        return $this->kirim($undangan, $token);
    }

    // Tautan baru, tautan lama langsung tidak berlaku
    public function ulang(Invitation $undangan): array
    {
        $token = Str::random(48);
        $undangan->update($this->kolomToken($token));

        return $this->kirim($undangan, $token);
    }

    // Yang disimpan hanya hash token
    private function kolomToken(string $token): array
    {
        return ['token' => hash('sha256', $token), 'berlaku_sampai' => now()->addDays(7)];
    }

    private function kirim(Invitation $i, string $token): array
    {
        $tautan = route('undangan.terima', $token);

        return [
            'pesan' => $i->email
                ? $this->kirimEmail($i, $tautan)
                : 'Tautan dibuat. Salin dan kirim ke yang diundang.',
            'tautan' => $tautan,
        ];
    }

    private function kirimEmail(Invitation $i, string $tautan): string
    {
        $isi = '<p>Halo ' . e($i->nama) . ',</p><p><a href="' . e($tautan) . '">Daftar akun MyRooms</a></p>'
            . '<p>Berlaku 7 hari, sekali pakai.</p>';

        try {
            Mail::html($isi, fn ($m) => $m->to($i->email, $i->nama)->subject('Undangan MyRooms'));

            return "Undangan terkirim ke {$i->email}.";
        } catch (\Throwable $e) {
            report($e);

            return 'Email gagal dikirim. Salin tautan di bawah, lalu periksa MAIL di .env.';
        }
    }
}