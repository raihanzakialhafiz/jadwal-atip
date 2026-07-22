<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Waktu yang tidak boleh dipakai (istirahat, salat Jumat, dll) — global
return new class extends Migration {
    public function up(): void
    {
        Schema::create('blokir_waktu', function (Blueprint $table) {
            $table->id();
            $table->enum('hari', ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('keterangan')->nullable();  // mis. "Salat Jumat", "Istirahat"
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blokir_waktu');
    }
};
