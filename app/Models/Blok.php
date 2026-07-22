<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Blok extends Model
{
    protected $table    = 'blok';
    protected $fillable = ['semester_id', 'nomor', 'tgl_mulai', 'tgl_selesai', 'is_aktif'];
    protected $casts    = ['is_aktif' => 'boolean'];

    public function semester()     { return $this->belongsTo(Semester::class, 'semester_id'); }
    public function mataKuliah()   { return $this->hasMany(MataKuliah::class, 'blok_id'); }
    public function kelas()        { return $this->hasMany(Kelas::class, 'blok_id'); }
    public function versiJadwal()  { return $this->hasMany(VersiJadwal::class, 'blok_id'); }
    public function sesiJadwal()   { return $this->hasMany(SesiJadwal::class, 'blok_id'); }
}
