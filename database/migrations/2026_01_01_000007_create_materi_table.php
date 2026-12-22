<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mapel_id')->constrained('mapel')->restrictOnDelete();
            $table->string('judul', 200);
            $table->text('deskripsi')->nullable();
            $table->enum('jenis', ['file', 'link', 'teks']);
            $table->string('file_path')->nullable();
            $table->string('file_nama')->nullable();
            $table->unsignedBigInteger('file_ukuran')->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('url', 2048)->nullable();
            $table->longText('isi')->nullable();
            $table->boolean('diterbitkan')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materi');
    }
};
