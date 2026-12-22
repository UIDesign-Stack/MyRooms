<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mapel_id')->constrained('mapel')->restrictOnDelete();
            $table->string('judul', 200);
            $table->enum('jenis', ['harian', 'tengah_semester', 'akhir_semester'])->default('harian');
            $table->dateTime('mulai_pada');
            $table->unsignedSmallInteger('durasi_menit');
            $table->enum('komposisi', ['campuran', 'pg', 'essay'])->default('campuran');
            $table->unsignedTinyInteger('bobot_pg')->default(60);
            $table->boolean('acak_soal')->default(true);
            $table->boolean('acak_opsi')->default(true);
            $table->boolean('tampilkan_nilai')->default(false);
            $table->unsignedTinyInteger('batas_pindah')->default(3);
            $table->boolean('diterbitkan')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian');
    }
};
