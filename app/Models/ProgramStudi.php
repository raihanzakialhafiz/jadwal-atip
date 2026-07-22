<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramStudi extends Model
{
    protected $table    = 'program_studi';
    protected $fillable = ['kode', 'nama', 'jenjang'];

    public function dosen()        { return $this->hasMany(Dosen::class, 'program_studi_id'); }
    public function mataKuliah()   { return $this->hasMany(MataKuliah::class, 'program_studi_id'); }
    public function kelas()        { return $this->hasMany(Kelas::class, 'program_studi_id'); }
    public function users()        { return $this->hasMany(User::class, 'program_studi_id'); }
    public function gedung()       { return $this->hasMany(Gedung::class, 'program_studi_id'); }
    public function ruangan()      { return $this->hasMany(Ruangan::class, 'program_studi_id'); }
    public function versiJadwal()  { return $this->hasMany(VersiJadwal::class, 'program_studi_id'); }
}
