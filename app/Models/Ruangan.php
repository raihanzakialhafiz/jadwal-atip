<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ruangan extends Model
{
    protected $table    = 'ruangan';
    protected $fillable = ['kode', 'gedung_id', 'tipe', 'kapasitas', 'lab_spesialisasi', 'program_studi_id', 'is_eksklusif', 'is_aktif'];
    protected $casts    = ['is_eksklusif' => 'boolean', 'is_aktif' => 'boolean'];

    public function gedung()        { return $this->belongsTo(Gedung::class, 'gedung_id'); }
    public function programStudi()  { return $this->belongsTo(ProgramStudi::class, 'program_studi_id'); }
    public function laborans()      { return $this->belongsToMany(Laboran::class, 'laboran_ruangan', 'ruangan_id', 'laboran_id'); }
    public function sesiJadwal()    { return $this->hasMany(SesiJadwal::class, 'ruangan_id'); }
}
