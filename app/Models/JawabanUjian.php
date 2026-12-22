<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanUjian extends Model
{
    protected $table = 'jawaban_ujian';

    protected $fillable = [
        'percobaan_id', 'soal_id', 'urutan', 'urutan_opsi', 'opsi_id',
        'jawaban_teks', 'skor_otomatis', 'skor_guru', 'catatan', 'dinilai_pada',
    ];

    protected function casts(): array
    {
        return [
            'urutan_opsi' => 'array',
            'skor_otomatis' => 'decimal:2',
            'skor_guru' => 'decimal:2',
            'dinilai_pada' => 'datetime',
        ];
    }

    // Skor yang dipakai: koreksi guru kalau ada, kalau tidak skor otomatis
    protected function skor(): Attribute
    {
        return Attribute::get(fn () => $this->skor_guru ?? $this->skor_otomatis);
    }

    public function percobaan(): BelongsTo
    {
        return $this->belongsTo(PercobaanUjian::class, 'percobaan_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }

    public function opsi(): BelongsTo
    {
        return $this->belongsTo(SoalOpsi::class, 'opsi_id');
    }
}
