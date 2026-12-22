<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas_kelas', function (Blueprint $table) {
            $table->foreignId('tugas_id')->constrained('tugas')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();

            $table->primary(['tugas_id', 'kelas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas_kelas');
    }
};
