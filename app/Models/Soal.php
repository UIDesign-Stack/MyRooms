<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Soal extends Model
{
    protected $table = 'soal';

    protected $fillable = [
        'mapel_id', 'ujian_id', 'sumber_id', 'tipe', 'pertanyaan',
        'bobot', 'contoh_jawaban', 'urutan',
    ];

    // Soal yang ada di bank soal (belum menjadi bagian ujian)
    public function scopeBank($query)
    {
        return $query->whereNull('ujian_id');
    }

    // Skor awal essay: kata kunci cocok / total kata kunci x bobot
    public function hitungSkorEssay(string $jawaban): float
    {
        $kata = $this->kataKunci->pluck('kata');
        if ($kata->isEmpty()) {
            return 0.0;
        }
        $cocok = $kata->filter(fn ($k) => str_contains(mb_strtolower($jawaban), mb_strtolower($k)))->count();

        return round($cocok / $kata->count() * $this->bobot, 1);
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class);
    }

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'sumber_id');
    }

    public function salinan(): HasMany
    {
        return $this->hasMany(Soal::class, 'sumber_id');
    }

    public function opsi(): HasMany
    {
        return $this->hasMany(SoalOpsi::class, 'soal_id')->orderBy('urutan');
    }

    public function kataKunci(): HasMany
    {
        return $this->hasMany(SoalKataKunci::class, 'soal_id');
    }
}
