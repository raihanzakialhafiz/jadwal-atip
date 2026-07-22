<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ruangan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();    // A.103, Lab. Kom 1, Tefa, dll
            $table->foreignId('gedung_id')->nullable()->constrained('gedung')->nullOnDelete();
            $table->enum('tipe', ['KELAS', 'LAB']);
            $table->unsignedInteger('kapasitas')->default(40);
            // Spesialisasi lab agar cocok dengan kebutuhan matkul praktikum
            $table->enum('lab_spesialisasi',
                ['KOMPUTER', 'BAHAN_AGRO', 'LOGISTIK', 'TEFA', 'KIMIA', 'UMUM'])->nullable();
            $table->foreignId('program_studi_id')->nullable()
                  ->constrained('program_studi')->nullOnDelete();
            $table->boolean('is_eksklusif')->default(false);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ruangan');
    }
};
