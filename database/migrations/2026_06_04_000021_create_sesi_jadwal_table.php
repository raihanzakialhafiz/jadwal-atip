<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// OUTPUT penjadwalan: satu baris = satu sesi terjadwal
return new class extends Migration {
    public function up(): void
    {
        Schema::create('sesi_jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('versi_jadwal_id')->constrained('versi_jadwal')->cascadeOnDelete();
            $table->foreignId('blok_id')->constrained('blok')->cascadeOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->enum('komponen', ['TEORI', 'PRAKTIKUM'])->default('TEORI');
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('dosen')->restrictOnDelete();
            $table->foreignId('laboran_id')->nullable()->constrained('laboran')->nullOnDelete();
            $table->foreignId('ruangan_id')->constrained('ruangan')->restrictOnDelete();
            $table->enum('hari', ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedTinyInteger('pertemuan_ke')->default(1);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            // Index untuk pengecekan bentrok yang cepat
            $table->index(['dosen_id', 'hari', 'jam_mulai']);
            $table->index(['ruangan_id', 'hari', 'jam_mulai']);
            $table->index(['kelas_id', 'hari', 'jam_mulai']);
            $table->index(['laboran_id', 'hari', 'jam_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_jadwal');
    }
};
