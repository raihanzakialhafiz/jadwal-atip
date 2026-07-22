<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Diatur Admin: menit per SKS untuk tiap tipe -> sumber default durasi matkul
return new class extends Migration {
    public function up(): void
    {
        Schema::create('aturan_durasi', function (Blueprint $table) {
            $table->id();
            $table->enum('tipe', ['TEORI', 'PRAKTIKUM'])->unique();
            $table->unsignedInteger('menit_per_sks');     // mis. teori 50, praktikum 170
            $table->unsignedInteger('pembulatan_menit')->default(10);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_durasi');
    }
};
