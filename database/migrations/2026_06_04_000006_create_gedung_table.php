<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gedung', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            // Eksklusivitas diatur Admin: jika is_eksklusif, semua ruang di gedung
            // ini hanya untuk prodi pemilik.
            $table->foreignId('program_studi_id')->nullable()
                  ->constrained('program_studi')->nullOnDelete();
            $table->boolean('is_eksklusif')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gedung');
    }
};
