<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mapel_id')->constrained('mapel')->restrictOnDelete();
            // kosong = soal ada di bank soal; terisi = soal milik sebuah ujian
            $table->foreignId('ujian_id')->nullable()->constrained('ujian')->cascadeOnDelete();
            // soal bank asal (untuk menghitung kolom "Dipakai" di bank soal)
            $table->foreignId('sumber_id')->nullable()->constrained('soal')->nullOnDelete();
            $table->enum('tipe', ['pg', 'essay']);
            $table->text('pertanyaan');
            $table->unsignedSmallInteger('bobot');
            $table->text('contoh_jawaban')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['ujian_id', 'urutan']);
            $table->index(['mapel_id', 'tipe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soal');
    }
};
