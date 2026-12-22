<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jawaban_ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percobaan_id')->constrained('percobaan_ujian')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan');
            $table->json('urutan_opsi')->nullable();
            $table->foreignId('opsi_id')->nullable()->constrained('soal_opsi')->nullOnDelete();
            $table->text('jawaban_teks')->nullable();
            $table->decimal('skor_otomatis', 7, 2)->nullable();
            $table->decimal('skor_guru', 7, 2)->nullable();
            $table->string('catatan')->nullable();
            $table->dateTime('dinilai_pada')->nullable();
            $table->timestamps();

            $table->unique(['percobaan_id', 'soal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban_ujian');
    }
};
