<?php

namespace App\Http\Controllers;

use App\Models\KetidaktersediaanDosen;
use App\Models\KetidaktersediaanLaboran;
use Illuminate\Http\Request;

class KetidaktersediaanController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis'        => 'required|in:DOSEN,LABORAN',
            'referensi_id' => 'required|integer|min:1',
            'hari'         => 'required|in:SENIN,SELASA,RABU,KAMIS,JUMAT,SABTU,MINGGU',
            'jam_mulai'    => 'required|date_format:H:i',
            'jam_selesai'  => 'required|date_format:H:i|after:jam_mulai',
            'keterangan'   => 'nullable|string|max:255',
        ]);

        $jam_mulai   = $data['jam_mulai'] . ':00';
        $jam_selesai = $data['jam_selesai'] . ':00';

        if ($data['jenis'] === 'DOSEN') {
            KetidaktersediaanDosen::create([
                'dosen_id'    => $data['referensi_id'],
                'hari'        => $data['hari'],
                'jam_mulai'   => $jam_mulai,
                'jam_selesai' => $jam_selesai,
                'keterangan'  => $data['keterangan'] ?? null,
            ]);
        } else {
            KetidaktersediaanLaboran::create([
                'laboran_id'  => $data['referensi_id'],
                'hari'        => $data['hari'],
                'jam_mulai'   => $jam_mulai,
                'jam_selesai' => $jam_selesai,
                'keterangan'  => $data['keterangan'] ?? null,
            ]);
        }

        return back()->with('flash.success', 'Slot ketidaktersediaan berhasil ditambahkan.');
    }

    public function destroyDosen($id)
    {
        KetidaktersediaanDosen::findOrFail($id)->delete();
        return back()->with('flash.success', 'Slot ketidaktersediaan berhasil dihapus.');
    }

    public function destroyLaboran($id)
    {
        KetidaktersediaanLaboran::findOrFail($id)->delete();
        return back()->with('flash.success', 'Slot ketidaktersediaan berhasil dihapus.');
    }
}
