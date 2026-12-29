<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        // Riwayat lama dibersihkan agar tabel tidak menumpuk
        $request->user()->notifications()->where('created_at', '<', now()->subDays(30))->delete();

        return response()->json([
            'belum' => $request->user()->unreadNotifications()->count(),
            'daftar' => $request->user()->notifications()->latest()->limit(20)->get()
                ->map(fn ($n) => ['id' => $n->id] + $n->data),
        ]);
    }

    public function dibaca(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->noContent();
    }
}
