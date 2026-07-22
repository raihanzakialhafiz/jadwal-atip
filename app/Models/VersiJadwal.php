<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VersiJadwal extends Model
{
    protected $table    = 'versi_jadwal';
    protected $fillable = ['blok_id', 'program_studi_id', 'nama', 'status', 'generated_at', 'dibuat_oleh', 'skor_jam_kosong', 'catatan', 'infeasible_details'];
    protected $casts    = ['generated_at' => 'datetime', 'infeasible_details' => 'array'];

    public function blok()         { return $this->belongsTo(Blok::class, 'blok_id'); }
    public function programStudi() { return $this->belongsTo(ProgramStudi::class, 'program_studi_id'); }
    public function dibuatOleh()   { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function sesiJadwal()   { return $this->hasMany(SesiJadwal::class, 'versi_jadwal_id'); }
}
