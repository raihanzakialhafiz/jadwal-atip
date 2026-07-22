<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Daftar dosen yang BOLEH mengampu tiap matkul (input untuk penentuan dosen otomatis)
return new class extends Migration {
    public function up(): void
    {
        Schema::create('matriks_kompetensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->cascadeOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->unsignedTinyInteger('prioritas')->default(1); // 1 = paling diutamakan
            $table->timestamps();
            $table->unique(['dosen_id', 'mata_kuliah_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matriks_kompetensi');
    }
};
