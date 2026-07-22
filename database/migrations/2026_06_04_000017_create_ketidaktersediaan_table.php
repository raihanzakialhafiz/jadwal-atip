<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Slot ketika dosen/laboran TIDAK tersedia (dihormati engine - HC-14)
return new class extends Migration {
    public function up(): void
    {
        Schema::create('ketidaktersediaan', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['DOSEN', 'LABORAN']);
            $table->unsignedBigInteger('referensi_id');   // id dosen / laboran
            $table->enum('hari', ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->index(['jenis', 'referensi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ketidaktersediaan');
    }
};
