<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Bobot soft constraint (konfigurabel) untuk optimasi engine
return new class extends Migration {
    public function up(): void
    {
        Schema::create('pengaturan_bobot', function (Blueprint $table) {
            $table->id();
            $table->string('kode_constraint', 40)->unique(); // SC1_JAM_KOSONG, SC2_RATA_HARIAN, ...
            $table->string('label')->nullable();
            $table->integer('bobot')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_bobot');
    }
};
