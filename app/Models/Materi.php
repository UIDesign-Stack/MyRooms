<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Materi extends Model
{
    protected $table = 'materi';

    protected $fillable = [
        'mapel_id', 'judul', 'deskripsi', 'jenis', 'file_path', 'file_nama',
        'file_ukuran', 'pdf_path', 'url', 'isi', 'diterbitkan',
    ];

    protected function casts(): array
    {
        return ['diterbitkan' => 'boolean'];
    }

    // pdf | word | link | teks (PDF/Word dibaca dari ekstensi file)
    protected function tipe(): Attribute
    {
        return Attribute::get(function () {
            if ($this->jenis !== 'file') {
                return $this->jenis;
            }
            $ext = strtolower(pathinfo($this->file_nama ?? '', PATHINFO_EXTENSION));

            return $ext === 'pdf' ? 'pdf' : 'word';
        });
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
        return $this->belongsToMany(Kelas::class, 'materi_kelas', 'materi_id', 'kelas_id');
    }
}
