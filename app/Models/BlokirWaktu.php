<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlokirWaktu extends Model
{
    protected $table    = 'blokir_waktu';
    protected $fillable = ['hari', 'jam_mulai', 'jam_selesai', 'keterangan'];
}
