<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pengaturan kop & tanda tangan untuk ekspor (diisi via form - FR-12). 1 baris (singleton).
return new class extends Migration {
    public function up(): void
    {
        Schema::create('pengaturan_dokumen', function (Blueprint $table) {
            $table->id();
            $table->json('baris_kop')->nullable();        // array baris teks kop
            $table->string('path_logo')->nullable();
            $table->string('template_judul')->nullable(); // mis. "Jadwal Kuliah Blok {blok}..."
            $table->string('jabatan_ttd')->nullable();    // "Pembantu Direktur I"
            $table->string('nama_ttd')->nullable();       // "Dr. Harmiwati NH, S.T., M.T."
            $table->string('nip_ttd', 40)->nullable();
            $table->string('kota')->nullable();           // "Padang"
            $table->string('tanggal_teks')->nullable();   // "September 2025"
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_dokumen');
    }
};
