<?php

namespace App\Http\Controllers;

use App\Events\PesanTerkirim;
use App\Events\SedangMengetik;
use App\Models\Pesan;
use App\Models\User;
use App\Services\DaftarKontak;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function kontak(Request $request, DaftarKontak $kontak)
    {
        return response()->json($kontak->untuk($request->user()));
    }

    public function riwayat(Request $request, User $user)
    {
        $id = $this->pastikanBoleh($request, $user);
        $this->tandai($id, $user->id);

        return response()->json($this->percakapan($id, $user->id));
    }

    public function kirim(Request $request, User $user)
    {
        $id = $this->pastikanBoleh($request, $user);
        $data = $request->validate(['isi' => ['required', 'string', 'max:2000']]);

        $pesan = Pesan::create(['pengirim_id' => $id, 'penerima_id' => $user->id] + $data);
        // Kalau Reverb mati, pesan tetap tersimpan
        rescue(fn () => broadcast(new PesanTerkirim($pesan)));

        return response()->json($pesan->ringkas());
    }

    // Hanya sinyal sesaat, tidak disimpan
    public function mengetik(Request $request, User $user)
    {
        $id = $this->pastikanBoleh($request, $user);
        rescue(fn () => broadcast(new SedangMengetik($id, $user->id)));

        return response()->noContent();
    }

    public function dibaca(Request $request, User $user)
    {
        $this->tandai($this->pastikanBoleh($request, $user), $user->id);

        return response()->noContent();
    }

    // 50 pesan terakhir antara dua pengguna, urut dari yang paling lama
    private function percakapan(int $saya, int $lawan)
    {
        return Pesan::where(fn ($q) => $q->where('pengirim_id', $saya)->where('penerima_id', $lawan))
            ->orWhere(fn ($q) => $q->where('pengirim_id', $lawan)->where('penerima_id', $saya))
            ->latest('id')->limit(50)->get()->reverse()->values()
            ->map->ringkas();
    }

    private function tandai(int $saya, int $lawan): void
    {
        Pesan::where('penerima_id', $saya)->where('pengirim_id', $lawan)->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);
    }

    // Salah satu pihak harus guru/admin. Mengembalikan id pengguna yang login.
    private function pastikanBoleh(Request $request, User $lawan): int
    {
        $saya = $request->user();
        abort_unless($saya->id !== $lawan->id && ($saya->hasRole('admin') || $lawan->hasRole('admin')), 403);

        return $saya->id;
    }
}