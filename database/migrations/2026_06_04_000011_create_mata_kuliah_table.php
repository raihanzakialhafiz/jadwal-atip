<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->foreignId('program_studi_id')->constrained('program_studi')->cascadeOnDelete();
            $table->foreignId('blok_id')->constrained('blok')->cascadeOnDelete();
            $table->enum('semester_tingkat', ['I', 'II', 'III']);
            $table->unsignedTinyInteger('sks');
            $table->enum('tipe', ['TEORI', 'PRAKTIKUM']);
            // True jika matkul punya komponen teori DAN praktikum (mis. Packaging...)
            $table->boolean('punya_komponen_praktikum')->default(false);
            $table->unsignedTinyInteger('jumlah_pertemuan')->default(1); // "(2x Pertemuan)" = 2
            $table->enum('butuh_lab_spesialisasi',
                ['KOMPUTER', 'BAHAN_AGRO', 'LOGISTIK', 'TEFA', 'KIMIA', 'UMUM'])->nullable();
            // Override durasi (menit). Jika null, dihitung dari aturan_durasi x sks.
            $table->unsignedInteger('durasi_menit')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mata_kuliah');
    }
};
