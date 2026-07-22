<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Versi hasil generate (riwayat + status terbit)
return new class extends Migration {
    public function up(): void
    {
        Schema::create('versi_jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blok_id')->constrained('blok')->cascadeOnDelete();
            // null = jadwal global (5 prodi sekaligus); terisi = per prodi
            $table->foreignId('program_studi_id')->nullable()
                  ->constrained('program_studi')->nullOnDelete();
            $table->string('nama')->nullable();
            $table->enum('status', ['DRAFT', 'TERVALIDASI', 'TERBIT'])->default('DRAFT');
            $table->timestamp('generated_at')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('skor_jam_kosong')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versi_jadwal');
    }
};
