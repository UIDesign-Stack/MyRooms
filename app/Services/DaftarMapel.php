<?php

namespace App\Services;

use App\Models\Mapel;
use Illuminate\Support\Collection;

class DaftarMapel
{
    // Mapel aktif beserta kelasnya (mapel nonaktif ikut kalau sedang dipakai data yang diubah)
    public function untukForm(?int $termasukId = null): Collection
    {
        return Mapel::query()
            ->with(['kelas' => fn ($q) => $q->orderBy('kelas.nama')])
            ->where(fn ($q) => $q->where('aktif', true)->when($termasukId, fn ($q) => $q->orWhere('id', $termasukId)))
            ->orderBy('nama')
            ->get()
            ->map(fn (Mapel $m) => [
                'id' => $m->id,
                'nama' => $m->nama,
                'semester_id' => $m->semester_id,
                'kelas' => $m->kelas->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama])->all(),
            ]);
    }
}