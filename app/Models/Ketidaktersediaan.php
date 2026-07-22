<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ketidaktersediaan extends Model
{
    protected $table    = 'ketidaktersediaan';
    protected $fillable = ['jenis', 'referensi_id', 'hari', 'jam_mulai', 'jam_selesai', 'keterangan'];

    public function dosen()   { return $this->belongsTo(Dosen::class, 'referensi_id'); }
    public function laboran() { return $this->belongsTo(Laboran::class, 'referensi_id'); }
}
