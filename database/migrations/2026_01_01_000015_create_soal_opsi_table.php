<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soal_opsi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->unsignedTinyInteger('urutan');
            $table->text('teks');
            $table->boolean('benar')->default(false);
            $table->timestamps();

            $table->unique(['soal_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soal_opsi');
    }
};
