<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengumpulanTugas extends Model
{
    protected $table = 'pengumpulan_tugas';

    protected $fillable = [
        'tugas_id', 'siswa_id', 'file_path', 'file_nama', 'jawaban_teks',
        'dikumpulkan_pada', 'terlambat', 'nilai', 'catatan', 'dinilai_pada',
    ];

    protected function casts(): array
    {
        return [
            'dikumpulkan_pada' => 'datetime',
            'dinilai_pada' => 'datetime',
            'terlambat' => 'boolean',
            'nilai' => 'decimal:2',
        ];
    }

    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class, 'tugas_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}
