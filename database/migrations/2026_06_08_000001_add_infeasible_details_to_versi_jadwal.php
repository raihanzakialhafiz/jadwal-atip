<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('versi_jadwal', function (Blueprint $table) {
            $table->json('infeasible_details')->nullable()->after('catatan');
        });
    }

    public function down(): void
    {
        Schema::table('versi_jadwal', function (Blueprint $table) {
            $table->dropColumn('infeasible_details');
        });
    }
};
