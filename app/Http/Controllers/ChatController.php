<?php

namespace App\Http\Controllers;

use App\Events\PesanTerkirim;
use App\Events\SedangMengetik;
use App\Models\Pesan;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function kontak(Request $request)
    {
        $saya = $request->user();

        // Siswa melihat guru, guru melihat siswa aktif
        $daftar = $saya->hasRole('admin')
            ? User::whereIn('id', Siswa::where('aktif', true)->pluck('user_id'))->get()
            : User::role('admin')->get();

        $belum = Pesan::where('penerima_id', $saya->id)->whereNull('dibaca_pada')
            ->selectRaw('pengirim_id, count(*) as total')->groupBy('pengirim_id')->pluck('total', 'pengirim_id');

        $terakhir = Pesan::where('pengirim_id', $saya->id)->orWhere('penerima_id', $saya->id)
            ->latest('id')->limit(500)->get()
            ->groupBy(fn ($p) => $p->pengirim_id === $saya->id ? $p->penerima_id : $p->pengirim_id)
            ->map(fn ($g) => $g->first()->id);

        return response()->json(
            $daftar->map(fn (User $u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'belum' => (int) ($belum[$u->id] ?? 0),
                'urut' => $terakhir[$u->id] ?? 0,
            ])->sortBy([['urut', 'desc'], ['nama', 'asc']])->values()
        );
    }

    public function riwayat(Request $request, User $user)
    {
        $id = $this->boleh($request, $user);
        $this->tandai($id, $user->id);

        return response()->json(
            Pesan::where(fn ($q) => $q->where('pengirim_id', $id)->where('penerima_id', $user->id))
                ->orWhere(fn ($q) => $q->where('pengirim_id', $user->id)->where('penerima_id', $id))
                ->latest('id')->limit(50)->get()->reverse()->values()
                ->map->ringkas()
        );
    }

    public function kirim(Request $request, User $user)
    {
        $id = $this->boleh($request, $user);
        $data = $request->validate(['isi' => ['required', 'string', 'max:2000']]);

        $pesan = Pesan::create(['pengirim_id' => $id, 'penerima_id' => $user->id] + $data);
        // Kalau Reverb mati, pesan tetap tersimpan
        rescue(fn () => broadcast(new PesanTerkirim($pesan)));

        return response()->json($pesan->ringkas());
    }

    // Hanya sinyal sesaat, tidak disimpan
    public function mengetik(Request $request, User $user)
    {
        $id = $this->boleh($request, $user);
        rescue(fn () => broadcast(new SedangMengetik($id, $user->id)));

        return response()->noContent();
    }

    public function dibaca(Request $request, User $user)
    {
        $this->tandai($this->boleh($request, $user), $user->id);

        return response()->noContent();
    }

    private function tandai(int $saya, int $lawan): void
    {
        Pesan::where('penerima_id', $saya)->where('pengirim_id', $lawan)->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);
    }

    // Salah satu pihak harus guru/admin
    private function boleh(Request $request, User $lawan): int
    {
        $saya = $request->user();
        abort_unless($saya->id !== $lawan->id && ($saya->hasRole('admin') || $lawan->hasRole('admin')), 403);

        return $saya->id;
    }
}
