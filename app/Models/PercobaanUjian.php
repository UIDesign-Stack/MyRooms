<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PercobaanUjian extends Model
{
    protected $table = 'percobaan_ujian';

    protected $fillable = [
        'ujian_id', 'siswa_id', 'mulai_pada', 'selesai_pada', 'status',
        'dikumpulkan_otomatis', 'jumlah_pindah', 'nilai_pg', 'nilai_essay',
        'nilai_akhir',
    ];

    protected function casts(): array
    {
        return [
            'mulai_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'dikumpulkan_otomatis' => 'boolean',
            'nilai_pg' => 'decimal:2',
            'nilai_essay' => 'decimal:2',
            'nilai_akhir' => 'decimal:2',
        ];
    }

    // Lama pengerjaan dalam menit (dihitung dari mulai dan selesai)
    protected function lamaMenit(): Attribute
    {
        return Attribute::get(fn () => $this->selesai_pada
            ? (int) $this->mulai_pada->diffInMinutes($this->selesai_pada, true)
            : null);
    }

    /**
     * Menghitung nilai PG, essay, dan akhir (skala 0-100) dari jawaban yang ada.
     * - Total poin diambil dari seluruh soal ujian, jadi soal yang tidak dijawab bernilai 0.
     * - Nilai essay baru terisi setelah semua jawaban essay selesai dikoreksi guru.
     * - Nilai akhir memakai bobot PG dan essay milik ujian. Kalau ujian hanya satu jenis, nilai akhir = jenis itu.
     */
    public function hitungUlang(): void
    {
        $ujian = $this->ujian()->first();
        $jawaban = $this->jawaban()->with('soal:id,tipe,bobot')->get();

        $pg = $jawaban->filter(fn ($j) => $j->soal->tipe === 'pg');
        $es = $jawaban->filter(fn ($j) => $j->soal->tipe === 'essay');

        $maksPg = (float) Soal::where('ujian_id', $this->ujian_id)->where('tipe', 'pg')->sum('bobot');
        $maksEs = (float) Soal::where('ujian_id', $this->ujian_id)->where('tipe', 'essay')->sum('bobot');

        $skor = fn ($set) => (float) $set->sum(fn ($j) => (float) ($j->skor ?? 0));

        $nilaiPg = $maksPg > 0 ? round($skor($pg) / $maksPg * 100, 2) : null;

        $essayLengkap = ! $es->contains(fn ($j) => $j->dinilai_pada === null);
        $nilaiEssay = ($maksEs > 0 && $essayLengkap) ? round($skor($es) / $maksEs * 100, 2) : null;

        if ($maksPg > 0 && $maksEs > 0) {
            $akhir = $nilaiEssay === null
                ? null
                : round(($nilaiPg * $ujian->bobot_pg + $nilaiEssay * (100 - $ujian->bobot_pg)) / 100, 2);
        } elseif ($maksPg > 0) {
            $akhir = $nilaiPg;
        } elseif ($maksEs > 0) {
            $akhir = $nilaiEssay;
        } else {
            $akhir = null;
        }

        $this->update([
            'nilai_pg' => $nilaiPg,
            'nilai_essay' => $nilaiEssay,
            'nilai_akhir' => $akhir,
        ]);
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(JawabanUjian::class, 'percobaan_id');
    }

    public function log(): HasMany
    {
        return $this->hasMany(LogPengawasan::class, 'percobaan_id');
    }
}
