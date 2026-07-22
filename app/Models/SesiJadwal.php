<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SesiJadwal extends Model
{
    protected $table    = 'sesi_jadwal';
    protected $fillable = [
        'versi_jadwal_id', 'blok_id', 'mata_kuliah_id', 'komponen',
        'kelas_id', 'dosen_id', 'laboran_id', 'ruangan_id',
        'hari', 'jam_mulai', 'jam_selesai', 'pertemuan_ke', 'is_locked',
    ];
    protected $casts = ['is_locked' => 'boolean'];

    public function versiJadwal() { return $this->belongsTo(VersiJadwal::class, 'versi_jadwal_id'); }
    public function mataKuliah()  { return $this->belongsTo(MataKuliah::class, 'mata_kuliah_id'); }
    public function kelas()       { return $this->belongsTo(Kelas::class, 'kelas_id'); }
    public function dosen()       { return $this->belongsTo(Dosen::class, 'dosen_id'); }
    public function laboran()     { return $this->belongsTo(Laboran::class, 'laboran_id'); }
    public function ruangan()     { return $this->belongsTo(Ruangan::class, 'ruangan_id'); }
    public function blok()        { return $this->belongsTo(Blok::class, 'blok_id'); }
}
