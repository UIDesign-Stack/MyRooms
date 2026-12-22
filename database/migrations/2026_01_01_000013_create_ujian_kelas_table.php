<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ujian_kelas', function (Blueprint $table) {
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();

            $table->primary(['ujian_id', 'kelas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ujian_kelas');
    }
};
