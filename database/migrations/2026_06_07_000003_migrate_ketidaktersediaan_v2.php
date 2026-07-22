<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Move existing data from polymorphic table to typed tables
        $rows = DB::table('ketidaktersediaan')->get();

        foreach ($rows as $row) {
            if ($row->jenis === 'DOSEN') {
                DB::table('ketidaktersediaan_dosen')->insert([
                    'dosen_id'    => $row->referensi_id,
                    'hari'        => $row->hari,
                    'jam_mulai'   => $row->jam_mulai,
                    'jam_selesai' => $row->jam_selesai,
                    'keterangan'  => $row->keterangan,
                    'created_at'  => $row->created_at,
                    'updated_at'  => $row->updated_at,
                ]);
            } elseif ($row->jenis === 'LABORAN') {
                DB::table('ketidaktersediaan_laboran')->insert([
                    'laboran_id'  => $row->referensi_id,
                    'hari'        => $row->hari,
                    'jam_mulai'   => $row->jam_mulai,
                    'jam_selesai' => $row->jam_selesai,
                    'keterangan'  => $row->keterangan,
                    'created_at'  => $row->created_at,
                    'updated_at'  => $row->updated_at,
                ]);
            }
        }

        // Drop the old polymorphic table
        Schema::dropIfExists('ketidaktersediaan');
    }

    public function down(): void
    {
        // Recreate the original table for rollback
        Schema::create('ketidaktersediaan', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['DOSEN', 'LABORAN']);
            $table->unsignedBigInteger('referensi_id');
            $table->enum('hari', ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->index(['jenis', 'referensi_id']);
        });

        // Move data back
        foreach (DB::table('ketidaktersediaan_dosen')->get() as $row) {
            DB::table('ketidaktersediaan')->insert([
                'jenis'        => 'DOSEN',
                'referensi_id' => $row->dosen_id,
                'hari'         => $row->hari,
                'jam_mulai'    => $row->jam_mulai,
                'jam_selesai'  => $row->jam_selesai,
                'keterangan'   => $row->keterangan,
                'created_at'   => $row->created_at,
                'updated_at'   => $row->updated_at,
            ]);
        }

        foreach (DB::table('ketidaktersediaan_laboran')->get() as $row) {
            DB::table('ketidaktersediaan')->insert([
                'jenis'        => 'LABORAN',
                'referensi_id' => $row->laboran_id,
                'hari'         => $row->hari,
                'jam_mulai'    => $row->jam_mulai,
                'jam_selesai'  => $row->jam_selesai,
                'keterangan'   => $row->keterangan,
                'created_at'   => $row->created_at,
                'updated_at'   => $row->updated_at,
            ]);
        }
    }
};
