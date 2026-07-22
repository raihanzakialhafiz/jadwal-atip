<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KetidaktersediaanDosen extends Model
{
    protected $table    = 'ketidaktersediaan_dosen';
    protected $fillable = ['dosen_id', 'hari', 'jam_mulai', 'jam_selesai', 'keterangan'];

    public function dosen() { return $this->belongsTo(Dosen::class, 'dosen_id'); }
}
