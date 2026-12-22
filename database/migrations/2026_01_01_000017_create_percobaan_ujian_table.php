<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('percobaan_ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->dateTime('mulai_pada');
            $table->dateTime('selesai_pada')->nullable();
            $table->enum('status', ['mengerjakan', 'selesai'])->default('mengerjakan');
            $table->boolean('dikumpulkan_otomatis')->default(false);
            $table->unsignedSmallInteger('jumlah_pindah')->default(0);
            $table->decimal('nilai_pg', 5, 2)->nullable();
            $table->decimal('nilai_essay', 5, 2)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->timestamps();

            // satu siswa hanya satu kali percobaan per ujian
            $table->unique(['ujian_id', 'siswa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('percobaan_ujian');
    }
};
