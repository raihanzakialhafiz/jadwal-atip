<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Setiap prodi memiliki BANYAK kelas/rombel (mis. IA, IB, IC, ID / IIA..IIE)
return new class extends Migration {
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_studi_id')->constrained('program_studi')->cascadeOnDelete();
            $table->foreignId('blok_id')->constrained('blok')->cascadeOnDelete();
            $table->enum('tingkat', ['I', 'II', 'III']);
            $table->string('paralel', 2);                 // A, B, C, D, E, ...
            $table->string('kode', 10);                   // IA, IIB, dst (turunan tingkat+paralel)
            $table->unsignedInteger('jumlah_mahasiswa')->default(30);
            $table->timestamps();
            $table->unique(['program_studi_id', 'blok_id', 'tingkat', 'paralel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
