<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dosen', function (Blueprint $table) {
            $table->id();
            $table->string('nidn', 30)->nullable()->unique();
            $table->string('nama');
            $table->string('gelar')->nullable();
            $table->foreignId('program_studi_id')->nullable()
                  ->constrained('program_studi')->nullOnDelete();   // prodi asal
            $table->unsignedInteger('beban_sks_maks')->default(12);  // batas beban / blok
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen');
    }
};
