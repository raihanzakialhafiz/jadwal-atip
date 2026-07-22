<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ketidaktersediaan_laboran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboran_id')->constrained('laboran')->cascadeOnDelete();
            $table->enum('hari', ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU', 'MINGGU']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->index('laboran_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ketidaktersediaan_laboran');
    }
};
