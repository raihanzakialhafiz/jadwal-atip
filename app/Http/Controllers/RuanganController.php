<?php

namespace App\Http\Controllers;

use App\Models\Ruangan;
use Illuminate\Http\Request;

class RuanganController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'kode'              => 'required|string|max:20|unique:ruangan,kode',
            'gedung_id'         => 'required|exists:gedung,id',
            'tipe'              => 'required|in:KELAS,LAB',
            'kapasitas'         => 'required|integer|min:1|max:500',
            'lab_spesialisasi'  => 'nullable|string|max:50',
            'program_studi_id'  => 'nullable|exists:program_studi,id',
            'is_eksklusif'      => 'boolean',
            'is_aktif'          => 'boolean',
        ]);

        $data['lab_spesialisasi'] = $data['lab_spesialisasi'] ?: null;

        Ruangan::create($data);

        return back()->with('flash.success', 'Ruangan berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $ruangan = Ruangan::findOrFail($id);

        $data = $request->validate([
            'kode'             => 'required|string|max:20|unique:ruangan,kode,' . $id,
            'gedung_id'        => 'required|exists:gedung,id',
            'tipe'             => 'required|in:KELAS,LAB',
            'kapasitas'        => 'required|integer|min:1|max:500',
            'lab_spesialisasi' => 'nullable|string|max:50',
            'program_studi_id' => 'nullable|exists:program_studi,id',
            'is_eksklusif'     => 'boolean',
            'is_aktif'         => 'boolean',
        ]);

        $data['lab_spesialisasi'] = $data['lab_spesialisasi'] ?: null;

        $ruangan->update($data);

        return back()->with('flash.success', 'Ruangan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $ruangan = Ruangan::findOrFail($id);

        if ($ruangan->sesiJadwal()->exists()) {
            return back()->with('flash.error', 'Ruangan tidak dapat dihapus karena sudah digunakan di jadwal.');
        }

        $ruangan->laborans()->detach();
        $ruangan->delete();

        return back()->with('flash.success', 'Ruangan berhasil dihapus.');
    }
}
