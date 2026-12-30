<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SemesterRequest;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SemesterController extends Controller
{
    public function index(): Response
    {
        $aktif = Semester::aktif()->withCount('mapel')->first();

        return Inertia::render('Admin/Semester/Index', [
            'semester' => $this->daftarSemester(),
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

    public function store(SemesterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $data) {
            $aktif = $request->boolean('aktif');

            if ($aktif) {
                $this->nonaktifkanSemua();
            }

            Semester::create([
                'tahun_ajaran' => $data['tahun_ajaran'],
                'jenis' => $data['jenis'],
                'aktif' => $aktif,
            ]);
        });

        $jenis = ucfirst($data['jenis']);

        return redirect()->route('admin.semester.index')
            ->with('success', "Semester {$data['tahun_ajaran']} {$jenis} berhasil ditambahkan.");
    }

    public function edit(Semester $semester): Response
    {
        return Inertia::render('Admin/Semester/Form', [
            'semester' => $semester->only('id', 'tahun_ajaran', 'jenis', 'aktif'),
        ]);
    }

    public function update(SemesterRequest $request, Semester $semester): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $data, $semester) {
            // Semester aktif tidak bisa dimatikan langsung, harus dengan mengaktifkan semester lain
            $aktif = $semester->aktif || $request->boolean('aktif');

            if ($aktif && ! $semester->aktif) {
                $this->nonaktifkanSemua();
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
            $this->nonaktifkanSemua();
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

        $semester->delete();

        return back()->with('success', "Semester {$semester->label} berhasil dihapus.");
    }

    private function daftarSemester(): Collection
    {
        return Semester::query()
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
    }

    private function nonaktifkanSemua(): void
    {
        Semester::where('aktif', true)->update(['aktif' => false]);
    }
}