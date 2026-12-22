<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tugas extends Model
{
    protected $table = 'tugas';

    protected $fillable = [
        'mapel_id', 'judul', 'instruksi', 'lampiran_path', 'lampiran_nama',
        'batas_waktu', 'nilai_maks', 'izinkan_terlambat', 'kumpul_file',
        'kumpul_teks', 'diterbitkan',
    ];

    protected function casts(): array
    {
        return [
            'batas_waktu' => 'datetime',
            'izinkan_terlambat' => 'boolean',
            'kumpul_file' => 'boolean',
            'kumpul_teks' => 'boolean',
            'diterbitkan' => 'boolean',
        ];
    }

    // berjalan | ditutup (dihitung dari batas waktu)
    protected function status(): Attribute
    {
        return Attribute::get(fn () => now()->lte($this->batas_waktu) ? 'berjalan' : 'ditutup');
    }

    public function scopeDiterbitkan($query)
    {
        return $query->where('diterbitkan', true);
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'tugas_kelas', 'tugas_id', 'kelas_id');
    }

    public function pengumpulan(): HasMany
    {
        return $this->hasMany(PengumpulanTugas::class, 'tugas_id');
    }
}
