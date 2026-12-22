<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soal_kata_kunci', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->string('kata', 100);
            $table->timestamps();

            $table->unique(['soal_id', 'kata']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soal_kata_kunci');
    }
};
