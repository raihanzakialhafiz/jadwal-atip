<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lab apa saja yang dapat ditangani seorang laboran (relasi many-to-many)
return new class extends Migration {
    public function up(): void
    {
        Schema::create('laboran_ruangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboran_id')->constrained('laboran')->cascadeOnDelete();
            $table->foreignId('ruangan_id')->constrained('ruangan')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['laboran_id', 'ruangan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laboran_ruangan');
    }
};
