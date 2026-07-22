<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('blok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semester')->cascadeOnDelete();
            $table->enum('nomor', ['I', 'II']);     // 1 semester = 2 blok
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->boolean('is_aktif')->default(false);
            $table->timestamps();
            $table->unique(['semester_id', 'nomor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blok');
    }
};
