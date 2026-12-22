<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_pengawasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percobaan_id')->constrained('percobaan_ujian')->cascadeOnDelete();
            $table->enum('kejadian', ['keluar_halaman', 'dikumpulkan_otomatis']);
            $table->dateTime('terjadi_pada');
            $table->unsignedSmallInteger('durasi_detik')->nullable();

            $table->index(['percobaan_id', 'terjadi_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_pengawasan');
    }
};
