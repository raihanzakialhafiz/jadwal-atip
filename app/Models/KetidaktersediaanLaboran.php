<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KetidaktersediaanLaboran extends Model
{
    protected $table    = 'ketidaktersediaan_laboran';
    protected $fillable = ['laboran_id', 'hari', 'jam_mulai', 'jam_selesai', 'keterangan'];

    public function laboran() { return $this->belongsTo(Laboran::class, 'laboran_id'); }
}
