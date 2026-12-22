<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumpulan_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_id')->constrained('tugas')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('file_path')->nullable();
            $table->string('file_nama')->nullable();
            $table->text('jawaban_teks')->nullable();
            $table->dateTime('dikumpulkan_pada');
            $table->boolean('terlambat')->default(false);
            $table->decimal('nilai', 7, 2)->nullable();
            $table->string('catatan')->nullable();
            $table->dateTime('dinilai_pada')->nullable();
            $table->timestamps();

            $table->unique(['tugas_id', 'siswa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumpulan_tugas');
    }
};
