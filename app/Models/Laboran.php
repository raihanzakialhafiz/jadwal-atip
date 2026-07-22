<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Laboran extends Model
{
    protected $table    = 'laboran';
    protected $fillable = ['nama', 'is_aktif'];
    protected $casts    = ['is_aktif' => 'boolean'];

    public function ruangans()          { return $this->belongsToMany(Ruangan::class, 'laboran_ruangan', 'laboran_id', 'ruangan_id'); }
    public function sesiJadwal()        { return $this->hasMany(SesiJadwal::class, 'laboran_id'); }
    public function ketidaktersediaan() { return $this->hasMany(KetidaktersediaanLaboran::class, 'laboran_id'); }
}
