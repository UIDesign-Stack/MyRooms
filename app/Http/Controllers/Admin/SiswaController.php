<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\UndanganController;
use App\Models\Invitation;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SiswaController extends Controller
{
    public function index(Request $request): Response
    {
        $siswa = Siswa::query()
            ->with(['user:id,name,wajib_ganti_password', 'kelas:id,nama'])
            ->when($request->search, function ($q, $s) {
                $q->where(function ($q) use ($s) {
                    $q->where('nis', 'like', "%{$s}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%"));
                });
            })
            ->when($request->kelas_id, fn ($q, $k) => $q->where('kelas_id', $k))
            ->when($request->status, fn ($q, $s) => $q->where('aktif', $s === 'aktif'))
            ->orderBy('nis')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Siswa $s) => [
                'id' => $s->id,
                'nis' => $s->nis,
                'nama' => $s->user->name,
                'kelas' => $s->kelas->nama,
                'jenis_kelamin' => $s->jenis_kelamin,
                'aktif' => $s->aktif,
                'punya_akun' => ! $s->user->wajib_ganti_password,
                'foto_url' => $this->fotoUrl($s->foto),
            ]);

        return Inertia::render('Admin/Siswa/Index', [
            'siswa' => $siswa,
            'kelas' => Kelas::orderBy('nama')->get(['id', 'nama']),
            'filters' => $request->only('search', 'kelas_id', 'status'),
            'ringkas' => [
                'total' => Siswa::count(),
                'laki' => Siswa::where('jenis_kelamin', 'L')->count(),
                'perempuan' => Siswa::where('jenis_kelamin', 'P')->count(),
                'kelas' => Kelas::count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Siswa/Create', [
            'kelas' => Kelas::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['nis' => trim((string) $request->input('nis'))]);
        $data = $request->validate($this->aturan() + [
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
        ], ['email.unique' => 'Email sudah dipakai.']);

        $siswa = DB::transaction(function () use ($request, $data) {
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
                'kelas_id' => $data['kelas_id'],
                'nis' => $data['nis'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'nama_wali' => $data['nama_wali'] ?? null,
                'hp_wali' => $data['hp_wali'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'foto' => $request->file('foto')?->store('foto-siswa', 'public'),
                'aktif' => true,
            ]);
        });

        return app(UndanganController::class)->untukSiswa($siswa);
    }

    public function edit(Siswa $siswa): Response
    {
        $siswa->load('user:id,name');

        return Inertia::render('Admin/Siswa/Edit', [
            'siswa' => [
                'id' => $siswa->id,
                'nama' => $siswa->user->name,
                'nis' => $siswa->nis,
                'jenis_kelamin' => $siswa->jenis_kelamin,
                'kelas_id' => $siswa->kelas_id,
                'tempat_lahir' => $siswa->tempat_lahir,
                'tanggal_lahir' => $siswa->tanggal_lahir?->format('Y-m-d'),
                'nama_wali' => $siswa->nama_wali,
                'hp_wali' => $siswa->hp_wali,
                'alamat' => $siswa->alamat,
                'aktif' => $siswa->aktif,
                'foto_url' => $this->fotoUrl($siswa->foto),
            ],
            'kelas' => Kelas::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(Request $request, Siswa $siswa): RedirectResponse
    {
        $request->merge(['nis' => trim((string) $request->input('nis'))]);
        $data = $request->validate($this->aturan($siswa));

        DB::transaction(function () use ($request, $data, $siswa) {
            // Undangan lama tidak berlaku kalau NIS berubah
            if ($siswa->nis !== $data['nis']) {
                Invitation::where('username', $siswa->nis)->delete();
            }

            $user = $siswa->user;
            $user->name = $data['nama'];
            $user->username = $data['nis'];
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
                $user->wajib_ganti_password = true;
            }
            $user->save();

            $foto = $siswa->foto;
            if ($request->hasFile('foto')) {
                if ($foto) {
                    Storage::disk('public')->delete($foto);
                }
                $foto = $request->file('foto')->store('foto-siswa', 'public');
            } elseif ($request->boolean('hapus_foto') && $foto) {
                Storage::disk('public')->delete($foto);
                $foto = null;
            }

            $siswa->update([
                'kelas_id' => $data['kelas_id'],
                'nis' => $data['nis'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'nama_wali' => $data['nama_wali'] ?? null,
                'hp_wali' => $data['hp_wali'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'foto' => $foto,
                'aktif' => $request->boolean('aktif', $siswa->aktif),
            ]);
        });

        return redirect()->route('admin.siswa.index')
            ->with('success', "Data {$data['nama']} berhasil diperbarui.");
    }

    public function status(Siswa $siswa): RedirectResponse
    {
        $siswa->update(['aktif' => ! $siswa->aktif]);

        return back()->with('success', $siswa->user->name . ($siswa->aktif ? ' diaktifkan kembali.' : ' dinonaktifkan.'));
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        // Siswa yang sudah punya riwayat tidak boleh dihapus, cukup dinonaktifkan
        $punyaRiwayat = $siswa->absensi()->exists()
            || $siswa->pengumpulanTugas()->exists()
            || $siswa->percobaanUjian()->exists();

        if ($punyaRiwayat) {
            return back()->with('error', $siswa->user->name . ' sudah punya riwayat absensi atau nilai, jadi tidak bisa dihapus. Nonaktifkan saja.');
        }

        $nama = $siswa->user->name;
        if ($siswa->foto) {
            Storage::disk('public')->delete($siswa->foto);
        }
        Invitation::where('username', $siswa->nis)->delete();
        $siswa->user->delete(); // data siswa ikut terhapus (cascade)

        return back()->with('success', "Siswa {$nama} berhasil dihapus.");
    }

    private function aturan(?Siswa $siswa = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'nis' => [
                'required', 'string', 'max:30',
                Rule::unique('siswa', 'nis')->ignore($siswa?->id),
                Rule::unique('users', 'username')->ignore($siswa?->user_id),
            ],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'hp_wali' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'hapus_foto' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
            'aktif' => ['sometimes', 'boolean'],
        ];
    }

    private function fotoUrl(?string $path): ?string
    {
        return $path ? asset('storage/' . $path) : null;
    }
}
