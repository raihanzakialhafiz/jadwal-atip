<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MataKuliah extends Model
{
    protected $table    = 'mata_kuliah';
    protected $fillable = [
        'kode', 'nama', 'program_studi_id', 'blok_id',
        'semester_tingkat', 'sks', 'tipe',
        'punya_komponen_praktikum', 'jumlah_pertemuan',
        'butuh_lab_spesialisasi', 'durasi_menit',
    ];
    protected $casts = ['punya_komponen_praktikum' => 'boolean'];

    public function programStudi()  { return $this->belongsTo(ProgramStudi::class, 'program_studi_id'); }
    public function blok()          { return $this->belongsTo(Blok::class, 'blok_id'); }
    public function dosens()        { return $this->belongsToMany(Dosen::class, 'matriks_kompetensi', 'mata_kuliah_id', 'dosen_id')->withPivot('prioritas'); }
    public function sesiJadwal()    { return $this->hasMany(SesiJadwal::class, 'mata_kuliah_id'); }
}
