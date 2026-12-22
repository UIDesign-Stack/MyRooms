<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mapel_id')->constrained('mapel')->restrictOnDelete();
            $table->string('judul', 200);
            $table->text('instruksi')->nullable();
            $table->string('lampiran_path')->nullable();
            $table->string('lampiran_nama')->nullable();
            $table->dateTime('batas_waktu');
            $table->unsignedSmallInteger('nilai_maks')->default(100);
            $table->boolean('izinkan_terlambat')->default(false);
            $table->boolean('kumpul_file')->default(true);
            $table->boolean('kumpul_teks')->default(false);
            $table->boolean('diterbitkan')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas');
    }
};
