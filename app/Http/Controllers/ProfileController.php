<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $siswa = Siswa::with('kelas:id,nama')->where('user_id', $user->id)->first();

        return Inertia::render('Profile/Edit', [
            'akun' => [
                'nama' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'admin' => $user->hasRole('admin'),
            ],
            'siswa' => $siswa ? [
                'nis' => $siswa->nis,
                'kelas' => $siswa->kelas->nama,
                'hp_wali' => $siswa->hp_wali,
                'alamat' => $siswa->alamat,
                'foto_url' => $siswa->foto ? asset('storage/' . $siswa->foto) : null,
            ] : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $siswa = Siswa::where('user_id', $user->id)->first();

        $data = $request->validate([
            'nama' => [$user->hasRole('admin') ? 'required' : 'nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'hp_wali' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], ['email.unique' => 'Email sudah dipakai.']);

        // Nama siswa adalah data sekolah, hanya diubah oleh guru
        if ($user->hasRole('admin')) {
            $user->name = $data['nama'];
        }
        $user->email = $data['email'];
        $user->save();

        if ($siswa) {
            $kolom = ['hp_wali' => $data['hp_wali'] ?? null, 'alamat' => $data['alamat'] ?? null];
            if ($request->hasFile('foto')) {
                if ($siswa->foto) {
                    Storage::disk('public')->delete($siswa->foto);
                }
                $kolom['foto'] = $request->file('foto')->store('foto-siswa', 'public');
            }
            $siswa->update($kolom);
        }

        return back()->with('success', 'Profil berhasil disimpan.');
    }
}
