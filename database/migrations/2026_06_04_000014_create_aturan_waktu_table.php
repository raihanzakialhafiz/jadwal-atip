<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Jam operasional global (SAMA untuk semua prodi), per hari
return new class extends Migration {
    public function up(): void
    {
        Schema::create('aturan_waktu', function (Blueprint $table) {
            $table->id();
            $table->enum('hari', ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT'])->unique();
            $table->time('jam_buka')->default('07:00:00');
            $table->time('jam_tutup')->default('17:50:00');
            $table->unsignedInteger('granularitas_menit')->default(10);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_waktu');
    }
};
