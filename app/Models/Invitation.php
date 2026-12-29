<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invitation extends Model
{
    protected $fillable = ['peran', 'nama', 'username', 'kelas_id', 'jenis_kelamin', 'email', 'token', 'berlaku_sampai'];

    protected function casts(): array
    {
        return ['berlaku_sampai' => 'datetime'];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }
}
