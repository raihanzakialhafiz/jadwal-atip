<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dosen extends Model
{
    protected $table    = 'dosen';
    protected $fillable = ['nidn', 'nama', 'gelar', 'program_studi_id', 'beban_sks_maks', 'is_aktif'];
    protected $casts    = ['is_aktif' => 'boolean'];

    public function programStudi()      { return $this->belongsTo(ProgramStudi::class, 'program_studi_id'); }
    public function mataKuliahs()       { return $this->belongsToMany(MataKuliah::class, 'matriks_kompetensi', 'dosen_id', 'mata_kuliah_id')->withPivot('prioritas'); }
    public function sesiJadwal()        { return $this->hasMany(SesiJadwal::class, 'dosen_id'); }
    public function ketidaktersediaan() { return $this->hasMany(KetidaktersediaanDosen::class, 'dosen_id'); }
}
