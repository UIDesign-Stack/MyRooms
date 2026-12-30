<?php

namespace App\Http\Requests\Concerns;

use App\Models\Mapel;
use Illuminate\Validation\ValidationException;

trait MemeriksaKelasMapel
{
    // Kelas yang dipilih harus termasuk kelas yang diajar pada mapel tersebut
    protected function pastikanKelasMapel(int|string $mapelId, array $kelasIds): void
    {
        $mapel = Mapel::findOrFail($mapelId);
        $unik = array_unique(array_map('intval', $kelasIds));

        if ($mapel->kelas()->whereIn('kelas.id', $unik)->count() !== count($unik)) {
            throw ValidationException::withMessages(['kelas_ids' => 'Ada kelas yang tidak mengikuti mapel ini.']);
        }
    }
}