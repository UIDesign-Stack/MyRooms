<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoalOpsi extends Model
{
    protected $table = 'soal_opsi';

    protected $fillable = ['soal_id', 'urutan', 'teks', 'benar'];

    protected function casts(): array
    {
        return ['benar' => 'boolean'];
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }
}
