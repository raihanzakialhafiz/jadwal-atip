<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    protected $table    = 'semester';
    protected $fillable = ['tahun_akademik_id', 'jenis'];

    public function tahunAkademik() { return $this->belongsTo(TahunAkademik::class, 'tahun_akademik_id'); }
    public function bloks()         { return $this->hasMany(Blok::class, 'semester_id'); }
}
