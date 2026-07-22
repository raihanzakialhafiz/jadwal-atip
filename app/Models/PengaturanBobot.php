<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanBobot extends Model
{
    protected $table    = 'pengaturan_bobot';
    protected $fillable = ['kode_constraint', 'label', 'bobot', 'aktif'];
    protected $casts    = ['aktif' => 'boolean'];
}
