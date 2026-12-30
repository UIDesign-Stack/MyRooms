<?php

namespace App\Services;

use App\Models\Pesan;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Collection;

// Kontak chat: yang percakapannya terbaru tampil paling atas
class DaftarKontak
{
    public function untuk(User $saya): Collection
    {
        $belum = $this->belumDibaca($saya);
        $terakhir = $this->pesanTerakhir($saya);

        return $this->lawanBicara($saya)
            ->map(fn (User $u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'belum' => (int) ($belum[$u->id] ?? 0),
                'urut' => $terakhir[$u->id] ?? 0,
            ])
            ->sortBy([['urut', 'desc'], ['nama', 'asc']])
            ->values();
    }

    // Siswa melihat guru, guru melihat siswa aktif
    private function lawanBicara(User $saya): Collection
    {
        return $saya->hasRole('admin')
            ? User::whereIn('id', Siswa::where('aktif', true)->pluck('user_id'))->get()
            : User::role('admin')->get();
    }

    // [id pengirim => jumlah pesan belum dibaca]
    private function belumDibaca(User $saya): Collection
    {
        return Pesan::where('penerima_id', $saya->id)->whereNull('dibaca_pada')
            ->selectRaw('pengirim_id, count(*) as total')
            ->groupBy('pengirim_id')
            ->pluck('total', 'pengirim_id');
    }

    // [id lawan bicara => id pesan terakhir], dari 500 pesan terbaru
    private function pesanTerakhir(User $saya): Collection
    {
        return Pesan::where('pengirim_id', $saya->id)->orWhere('penerima_id', $saya->id)
            ->latest('id')->limit(500)->get()
            ->groupBy(fn ($p) => $p->pengirim_id === $saya->id ? $p->penerima_id : $p->pengirim_id)
            ->map(fn ($g) => $g->first()->id);
    }
}