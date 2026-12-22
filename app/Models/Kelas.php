<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = ['nama'];

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class);
    }

    public function mapel(): BelongsToMany
    {
        return $this->belongsToMany(Mapel::class, 'kelas_mapel', 'kelas_id', 'mapel_id');
    }

    public function materi(): BelongsToMany
    {
        return $this->belongsToMany(Materi::class, 'materi_kelas', 'kelas_id', 'materi_id');
    }

    public function tugas(): BelongsToMany
    {
        return $this->belongsToMany(Tugas::class, 'tugas_kelas', 'kelas_id', 'tugas_id');
    }

    public function ujian(): BelongsToMany
    {
        return $this->belongsToMany(Ujian::class, 'ujian_kelas', 'kelas_id', 'ujian_id');
    }
}
