<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semester')->restrictOnDelete();
            $table->string('kode', 5);
            $table->string('nama', 100);
            $table->unsignedTinyInteger('jam_per_minggu')->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['semester_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapel');
    }
};
