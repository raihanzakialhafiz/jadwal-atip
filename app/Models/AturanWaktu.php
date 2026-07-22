<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanWaktu extends Model
{
    protected $table    = 'aturan_waktu';
    protected $fillable = ['hari', 'jam_buka', 'jam_tutup', 'granularitas_menit', 'is_aktif'];
    protected $casts    = ['is_aktif' => 'boolean'];
}
