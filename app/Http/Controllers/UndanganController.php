<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class UndanganController extends Controller
{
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

    public function store(Request $request)
    {
        $siswa = $request->input('peran') === 'siswa';

        $data = $request->validate([
            'peran' => ['required', Rule::in(['admin', 'siswa'])],
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'alpha_dash', 'max:30', 'unique:users,username', 'unique:siswa,nis', 'unique:invitations,username'],
            'kelas_id' => [Rule::requiredIf($siswa), 'nullable', 'exists:kelas,id'],
            'jenis_kelamin' => [Rule::requiredIf($siswa), 'nullable', Rule::in(['L', 'P'])],
            'email' => ['nullable', 'email', 'unique:users,email'],
        ], [
            'username.unique' => 'NIS atau username sudah terdaftar atau sudah diundang.',
            'email.unique' => 'Email sudah dipakai.',
        ]);

        if (! $siswa) {
            $data['kelas_id'] = $data['jenis_kelamin'] = null;
        }

        $token = Str::random(48);
        $undangan = Invitation::create($data + $this->tokenBaru($token));

        return $this->kirimkan($undangan, $token);
    }

    // Dipanggil dari menu Siswa untuk siswa yang belum punya akun
    public function untukSiswa(Siswa $siswa)
    {
        abort_unless($siswa->user->wajib_ganti_password && $siswa->aktif, 422);

        $token = Str::random(48);
        $undangan = Invitation::updateOrCreate(['username' => $siswa->nis], [
            'peran' => 'siswa',
            'nama' => $siswa->user->name,
            'kelas_id' => $siswa->kelas_id,
            'jenis_kelamin' => $siswa->jenis_kelamin,
            'email' => $siswa->user->email,
        ] + $this->tokenBaru($token));

        return $this->kirimkan($undangan, $token);
    }

    // Tautan baru, tautan lama langsung tidak berlaku
    public function ulang(Invitation $invitation)
    {
        $token = Str::random(48);
        $invitation->update($this->tokenBaru($token));

        return $this->kirimkan($invitation, $token);
    }

    public function destroy(Invitation $invitation)
    {
        $invitation->delete();

        return back();
    }

    // ---------- Orang yang diundang ----------

    public function show(string $token)
    {
        $i = $this->cari($token)->first();

        return Inertia::render('Auth/TerimaUndangan', [
            'token' => $token,
            'undangan' => $i ? ['nama' => $i->nama, 'username' => $i->username, 'peran' => $i->peran, 'email' => $i->email] : null,
        ]);
    }

    public function daftar(Request $request, string $token)
    {
        $lama = User::where('username', $this->cari($token)->value('username'))->value('id');
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($lama)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], ['email.unique' => 'Email sudah dipakai.']);

        $user = DB::transaction(function () use ($data, $token) {
            // Dikunci agar satu tautan hanya bisa dipakai sekali
            $i = $this->cari($token)->lockForUpdate()->firstOrFail();

            // Siswa dari menu Siswa sudah punya baris di users, tinggal diaktifkan
            $user = User::where('username', $i->username)->first();
            if ($user && ! $user->wajib_ganti_password) {
                throw ValidationException::withMessages(['email' => 'Akun ini sudah terdaftar. Hubungi guru.']);
            }

            if ($user) {
                $user->email = $data['email'];
                $user->password = Hash::make($data['password']);
                $user->wajib_ganti_password = false;
                $user->save();
            } else {
                $user = User::create([
                    'name' => $i->nama,
                    'username' => $i->username,
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'wajib_ganti_password' => false,
                ]);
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
            }
            $i->delete();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    // ---------- Bantuan ----------

    // Yang disimpan hanya hash token
    private function tokenBaru(string $token): array
    {
        return ['token' => hash('sha256', $token), 'berlaku_sampai' => now()->addDays(7)];
    }

    private function cari(string $token)
    {
        return Invitation::where('token', hash('sha256', $token))->where('berlaku_sampai', '>', now());
    }

    private function kirimkan(Invitation $i, string $token)
    {
        $tautan = route('undangan.terima', $token);
        $pesan = 'Tautan dibuat. Salin dan kirim ke yang diundang.';

        if ($i->email) {
            $isi = '<p>Halo ' . e($i->nama) . ',</p><p><a href="' . e($tautan) . '">Daftar akun MyRooms</a></p>'
                . '<p>Berlaku 7 hari, sekali pakai.</p>';

            try {
                Mail::html($isi, fn ($m) => $m->to($i->email, $i->nama)->subject('Undangan MyRooms'));
                $pesan = "Undangan terkirim ke {$i->email}.";
            } catch (\Throwable $e) {
                report($e);
                $pesan = 'Email gagal dikirim. Salin tautan di bawah, lalu periksa MAIL di .env.';
            }
        }

        return redirect()->route('admin.undangan.index')->with('hasil', ['pesan' => $pesan, 'tautan' => $tautan]);
    }
}
