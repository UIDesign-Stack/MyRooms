<?php

namespace App\Http\Controllers;

use App\Http\Requests\UndanganRequest;
use App\Models\Invitation;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Services\PengirimUndangan;
use App\Services\TerimaUndangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class UndanganController extends Controller
{
    // Lewat constructor, karena untukSiswa() juga dipanggil langsung dari SiswaController
    public function __construct(private PengirimUndangan $pengirim, private TerimaUndangan $penerimaan)
    {
    }

    // ---------- Admin/guru ----------

    public function index()
    {
        return Inertia::render('Admin/Undangan', [
            'kelasList' => Kelas::orderBy('nama')->get(['id', 'nama']),
            'hasil' => session('hasil'),
            'daftar' => Invitation::with('kelas:id,nama')->latest()->get()->map(fn (Invitation $i) => [
                'id' => $i->id,
                'nama' => $i->nama,
                'username' => $i->username,
                'peran' => $i->peran,
                'kelas' => $i->kelas?->nama,
                'email' => $i->email,
                'kedaluwarsa' => $i->berlaku_sampai->isPast(),
            ]),
        ]);
    }

    public function store(UndanganRequest $request)
    {
        return $this->kembali($this->pengirim->baru($request->validated()));
    }

    // Dipanggil dari menu Siswa untuk siswa yang belum punya akun
    public function untukSiswa(Siswa $siswa)
    {
        abort_unless($siswa->user->wajib_ganti_password && $siswa->aktif, 422);

        return $this->kembali($this->pengirim->untukSiswa($siswa));
    }

    public function ulang(Invitation $invitation)
    {
        return $this->kembali($this->pengirim->ulang($invitation));
    }

    public function destroy(Invitation $invitation)
    {
        $invitation->delete();

        return back();
    }

    // ---------- Orang yang diundang ----------

    public function show(string $token)
    {
        $i = $this->penerimaan->cari($token)->first();

        return Inertia::render('Auth/TerimaUndangan', [
            'token' => $token,
            'undangan' => $i?->only('nama', 'username', 'peran', 'email'),
        ]);
    }

    public function daftar(Request $request, string $token)
    {
        $lama = User::where('username', $this->penerimaan->cari($token)->value('username'))->value('id');
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($lama)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], ['email.unique' => 'Email sudah dipakai.']);

        Auth::login($this->penerimaan->daftar($token, $data['email'], $data['password']));
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    // ---------- Bantuan ----------

    private function kembali(array $hasil)
    {
        return redirect()->route('admin.undangan.index')->with('hasil', $hasil);
    }
}