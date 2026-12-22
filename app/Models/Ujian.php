<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ujian extends Model
{
    protected $table = 'ujian';

    protected $fillable = [
        'mapel_id', 'judul', 'jenis', 'mulai_pada', 'durasi_menit', 'komposisi',
        'bobot_pg', 'acak_soal', 'acak_opsi', 'tampilkan_nilai',
        'batas_pindah', 'diterbitkan',
    ];

    protected function casts(): array
    {
        return [
            'mulai_pada' => 'datetime',
            'acak_soal' => 'boolean',
            'acak_opsi' => 'boolean',
            'tampilkan_nilai' => 'boolean',
            'diterbitkan' => 'boolean',
        ];
    }

    // Batas akhir siswa boleh masuk dan batas akhir ujian
    protected function selesaiPada(): Attribute
    {
        return Attribute::get(fn () => $this->mulai_pada->copy()->addMinutes($this->durasi_menit));
    }

    protected function bobotEssay(): Attribute
    {
        return Attribute::get(fn () => 100 - $this->bobot_pg);
    }

    // draft | terjadwal | berlangsung | selesai (dihitung, tidak disimpan)
    protected function status(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->diterbitkan) {
                return 'draft';
            }
            if (now()->lt($this->mulai_pada)) {
                return 'terjadwal';
            }

            return now()->lt($this->selesai_pada) ? 'berlangsung' : 'selesai';
        });
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'ujian_kelas', 'ujian_id', 'kelas_id');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'ujian_id')->orderBy('urutan');
    }

    public function percobaan(): HasMany
    {
        return $this->hasMany(PercobaanUjian::class, 'ujian_id');
    }
}
