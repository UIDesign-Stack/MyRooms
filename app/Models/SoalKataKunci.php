<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoalKataKunci extends Model
{
    protected $table = 'soal_kata_kunci';

    protected $fillable = ['soal_id', 'kata'];

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }
}
