<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunAkademik extends Model
{
    protected $table    = 'tahun_akademik';
    protected $fillable = ['tahun', 'is_aktif'];
    protected $casts    = ['is_aktif' => 'boolean'];

    public function semesters() { return $this->hasMany(Semester::class, 'tahun_akademik_id'); }
}
