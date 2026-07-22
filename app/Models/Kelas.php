<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table    = 'kelas';
    protected $fillable = ['program_studi_id', 'blok_id', 'tingkat', 'paralel', 'kode', 'jumlah_mahasiswa'];

    public function programStudi() { return $this->belongsTo(ProgramStudi::class, 'program_studi_id'); }
    public function blok()         { return $this->belongsTo(Blok::class, 'blok_id'); }
    public function sesiJadwal()   { return $this->hasMany(SesiJadwal::class, 'kelas_id'); }
}
