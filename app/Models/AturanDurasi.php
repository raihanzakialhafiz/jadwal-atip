<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanDurasi extends Model
{
    protected $table    = 'aturan_durasi';
    protected $fillable = ['tipe', 'menit_per_sks', 'pembulatan_menit'];
}
