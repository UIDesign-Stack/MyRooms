<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    protected $table = 'semester';

    protected $fillable = ['tahun_ajaran', 'jenis', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    // Contoh: "2025/2026 Ganjil"
    protected function label(): Attribute
    {
        return Attribute::get(fn () => $this->tahun_ajaran . ' ' . ucfirst($this->jenis));
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function mapel(): HasMany
    {
        return $this->hasMany(Mapel::class);
    }
}
