<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogPengawasan extends Model
{
    protected $table = 'log_pengawasan';

    public $timestamps = false;

    protected $fillable = ['percobaan_id', 'kejadian', 'terjadi_pada', 'durasi_detik'];

    protected function casts(): array
    {
        return ['terjadi_pada' => 'datetime'];
    }

    public function percobaan(): BelongsTo
    {
        return $this->belongsTo(PercobaanUjian::class, 'percobaan_id');
    }
}
