<?php

namespace App\Services;

use App\Models\Semester;
use Illuminate\Support\Collection;

// Daftar semester untuk dropdown, dipakai di beberapa halaman admin
class DaftarSemester
{
    public function semua(): Collection
    {
        return Semester::orderByDesc('tahun_ajaran')->orderBy('jenis')->get()
            ->map(fn (Semester $s) => ['id' => $s->id, 'label' => $s->label, 'aktif' => $s->aktif]);
    }

    // Tanpa pilihan, pakai semester aktif (atau yang terbaru kalau belum ada yang aktif)
    public function terpilih(Collection $daftar, mixed $pilihan): int
    {
        return (int) ($pilihan
            ?: ($daftar->firstWhere('aktif', true)['id'] ?? $daftar->first()['id'] ?? 0));
    }
}