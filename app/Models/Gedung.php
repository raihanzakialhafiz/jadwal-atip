<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gedung extends Model
{
    protected $table    = 'gedung';
    protected $fillable = ['kode', 'nama', 'program_studi_id', 'is_eksklusif'];
    protected $casts    = ['is_eksklusif' => 'boolean'];

    public function programStudi() { return $this->belongsTo(ProgramStudi::class, 'program_studi_id'); }
    public function ruangan()      { return $this->hasMany(Ruangan::class, 'gedung_id'); }
}
