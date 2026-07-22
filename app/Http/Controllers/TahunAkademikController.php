<?php

namespace App\Http\Controllers;

use App\Models\TahunAkademik;
use App\Models\Semester;
use Illuminate\Http\Request;

class TahunAkademikController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'tahun'    => 'required|string|max:20|unique:tahun_akademik,tahun',
            'is_aktif' => 'boolean',
        ]);

        if (!empty($data['is_aktif'])) {
            TahunAkademik::where('is_aktif', true)->update(['is_aktif' => false]);
        }

        $ta = TahunAkademik::create($data);

        // Buat 2 semester default
        Semester::insert([
            ['tahun_akademik_id' => $ta->id, 'jenis' => 'GANJIL', 'created_at' => now(), 'updated_at' => now()],
            ['tahun_akademik_id' => $ta->id, 'jenis' => 'GENAP',  'created_at' => now(), 'updated_at' => now()],
        ]);

        return back()->with('flash.success', 'Tahun akademik berhasil ditambahkan beserta 2 semester.');
    }

    public function update(Request $request, $id)
    {
        $ta = TahunAkademik::findOrFail($id);

        $data = $request->validate([
            'tahun'    => 'required|string|max:20|unique:tahun_akademik,tahun,' . $id,
            'is_aktif' => 'boolean',
        ]);

        $ta->update($data);

        return back()->with('flash.success', 'Tahun akademik berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $ta = TahunAkademik::findOrFail($id);

        if ($ta->semesters()->whereHas('bloks.versiJadwal')->exists()) {
            return back()->with('flash.error', 'Tahun akademik tidak dapat dihapus karena sudah memiliki jadwal.');
        }

        $ta->delete();

        return back()->with('flash.success', 'Tahun akademik berhasil dihapus.');
    }

    public function aktif($id)
    {
        TahunAkademik::where('is_aktif', true)->update(['is_aktif' => false]);
        TahunAkademik::findOrFail($id)->update(['is_aktif' => true]);

        return back()->with('flash.success', 'Tahun akademik aktif berhasil diubah.');
    }
}
