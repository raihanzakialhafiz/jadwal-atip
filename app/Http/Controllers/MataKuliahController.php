<?php

namespace App\Http\Controllers;

use App\Models\MataKuliah;
use Illuminate\Http\Request;

class MataKuliahController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'kode'                   => 'required|string|max:20|unique:mata_kuliah,kode',
            'nama'                   => 'required|string|max:200',
            'program_studi_id'       => 'required|exists:program_studi,id',
            'blok_id'                => 'required|exists:blok,id',
            'semester_tingkat'       => 'required|integer|min:1|max:8',
            'sks'                    => 'required|integer|min:1|max:6',
            'tipe'                   => 'required|in:TEORI,PRAKTIKUM',
            'punya_komponen_praktikum' => 'boolean',
            'jumlah_pertemuan'       => 'required|integer|min:1|max:10',
            'butuh_lab_spesialisasi' => 'nullable|string|max:50',
            'durasi_menit'           => 'nullable|integer|min:30|max:480',
        ]);

        $data['butuh_lab_spesialisasi'] = $data['butuh_lab_spesialisasi'] ?: null;
        $data['durasi_menit']           = $data['durasi_menit'] ?: null;

        MataKuliah::create($data);

        return back()->with('flash.success', 'Mata kuliah berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $mk = MataKuliah::findOrFail($id);

        $data = $request->validate([
            'kode'                   => 'required|string|max:20|unique:mata_kuliah,kode,' . $id,
            'nama'                   => 'required|string|max:200',
            'program_studi_id'       => 'required|exists:program_studi,id',
            'blok_id'                => 'required|exists:blok,id',
            'semester_tingkat'       => 'required|integer|min:1|max:8',
            'sks'                    => 'required|integer|min:1|max:6',
            'tipe'                   => 'required|in:TEORI,PRAKTIKUM',
            'punya_komponen_praktikum' => 'boolean',
            'jumlah_pertemuan'       => 'required|integer|min:1|max:10',
            'butuh_lab_spesialisasi' => 'nullable|string|max:50',
            'durasi_menit'           => 'nullable|integer|min:30|max:480',
        ]);

        $data['butuh_lab_spesialisasi'] = $data['butuh_lab_spesialisasi'] ?: null;
        $data['durasi_menit']           = $data['durasi_menit'] ?: null;

        $mk->update($data);

        return back()->with('flash.success', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $mk = MataKuliah::findOrFail($id);

        if ($mk->sesiJadwal()->exists()) {
            return back()->with('flash.error', 'Mata kuliah tidak dapat dihapus karena sudah memiliki sesi jadwal.');
        }

        $mk->dosens()->detach();
        $mk->delete();

        return back()->with('flash.success', 'Mata kuliah berhasil dihapus.');
    }
}
