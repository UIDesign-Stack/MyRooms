<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SemesterController extends Controller
{
    public function index(): Response
    {
        $semester = Semester::query()
            ->withCount('mapel')
            ->orderByDesc('tahun_ajaran')
            ->orderBy('jenis') // di tahun ajaran yang sama, genap tampil sebelum ganjil
            ->get()
            ->map(fn (Semester $s) => [
                'id' => $s->id,
                'label' => $s->label,
                'tahun_ajaran' => $s->tahun_ajaran,
                'jenis' => $s->jenis,
                'aktif' => $s->aktif,
                'mapel' => $s->mapel_count,
            ]);

        $aktif = Semester::aktif()->withCount('mapel')->first();

        return Inertia::render('Admin/Semester/Index', [
            'semester' => $semester,
            'ringkas' => [
                'total' => Semester::count(),
                'aktif' => $aktif?->label,
                'mapel_aktif' => $aktif?->mapel_count ?? 0,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Semester/Form');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        DB::transaction(function () use ($request, $data) {
            $aktif = $request->boolean('aktif');

            if ($aktif) {
                Semester::where('aktif', true)->update(['aktif' => false]);
            }

            Semester::create([
                'tahun_ajaran' => $data['tahun_ajaran'],
                'jenis' => $data['jenis'],
                'aktif' => $aktif,
            ]);
        });

        return redirect()->route('admin.semester.index')
            ->with('success', "Semester {$data['tahun_ajaran']} " . ucfirst($data['jenis']) . ' berhasil ditambahkan.');
    }

    public function edit(Semester $semester): Response
    {
        return Inertia::render('Admin/Semester/Form', [
            'semester' => [
                'id' => $semester->id,
                'tahun_ajaran' => $semester->tahun_ajaran,
                'jenis' => $semester->jenis,
                'aktif' => $semester->aktif,
            ],
        ]);
    }

    public function update(Request $request, Semester $semester): RedirectResponse
    {
        $data = $this->validasi($request, $semester);

        DB::transaction(function () use ($request, $data, $semester) {
            // Semester aktif tidak bisa dimatikan langsung, harus dengan mengaktifkan semester lain
            $aktif = $semester->aktif || $request->boolean('aktif');

            if ($aktif && ! $semester->aktif) {
                Semester::where('aktif', true)->update(['aktif' => false]);
            }

            $semester->update([
                'tahun_ajaran' => $data['tahun_ajaran'],
                'jenis' => $data['jenis'],
                'aktif' => $aktif,
            ]);
        });

        return redirect()->route('admin.semester.index')
            ->with('success', "Semester {$semester->label} berhasil diperbarui.");
    }

    public function aktifkan(Semester $semester): RedirectResponse
    {
        DB::transaction(function () use ($semester) {
            Semester::where('aktif', true)->update(['aktif' => false]);
            $semester->update(['aktif' => true]);
        });

        return back()->with('success', "Semester {$semester->label} sekarang menjadi semester aktif.");
    }

    public function destroy(Semester $semester): RedirectResponse
    {
        if ($semester->aktif) {
            return back()->with('error', 'Semester aktif tidak bisa dihapus. Aktifkan semester lain terlebih dahulu.');
        }

        $jumlah = $semester->mapel()->count();
        if ($jumlah > 0) {
            return back()->with('error', "Semester {$semester->label} tidak bisa dihapus karena masih punya {$jumlah} mapel.");
        }

        $label = $semester->label;
        $semester->delete();

        return back()->with('success', "Semester {$label} berhasil dihapus.");
    }

    private function validasi(Request $request, ?Semester $semester = null): array
    {
        $request->merge(['tahun_ajaran' => trim((string) $request->input('tahun_ajaran'))]);

        return $request->validate([
            'tahun_ajaran' => [
                'bail', 'required', 'regex:/^\d{4}\/\d{4}$/',
                function ($attribute, $value, $fail) {
                    [$awal, $akhir] = array_map('intval', explode('/', $value));
                    if ($akhir !== $awal + 1) {
                        $fail('Tahun kedua harus satu tahun setelah tahun pertama, misalnya 2026/2027.');
                    }
                },
            ],
            'jenis' => [
                'required',
                Rule::in(['ganjil', 'genap']),
                Rule::unique('semester', 'jenis')
                    ->where(fn ($q) => $q->where('tahun_ajaran', $request->input('tahun_ajaran')))
                    ->ignore($semester?->id),
            ],
            'aktif' => ['sometimes', 'boolean'],
        ], [
            'tahun_ajaran.regex' => 'Format harus seperti 2026/2027.',
            'jenis.unique' => 'Semester ini sudah ada.',
        ]);
    }
}
