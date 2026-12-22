<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas_mapel', function (Blueprint $table) {
            $table->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();

            $table->primary(['mapel_id', 'kelas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas_mapel');
    }
};
