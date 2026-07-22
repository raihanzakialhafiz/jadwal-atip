<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanDokumen extends Model
{
    protected $table    = 'pengaturan_dokumen';
    protected $fillable = [
        'baris_kop', 'path_logo', 'template_judul',
        'jabatan_ttd', 'nama_ttd', 'nip_ttd', 'kota', 'tanggal_teks',
    ];
    protected $casts = ['baris_kop' => 'array'];

    public static function getInstance(): static
    {
        return static::firstOrCreate([]);
    }
}
