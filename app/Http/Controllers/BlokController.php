<?php

namespace App\Http\Controllers;

use App\Models\Blok;
use Illuminate\Http\Request;

class BlokController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'semester_id' => 'required|exists:semester,id',
            'nomor'       => 'required|integer|min:1|max:10',
            'tgl_mulai'   => 'nullable|date',
            'tgl_selesai' => 'nullable|date|after_or_equal:tgl_mulai',
            'is_aktif'    => 'boolean',
        ]);

        if (!empty($data['is_aktif'])) {
            Blok::where('is_aktif', true)->update(['is_aktif' => false]);
        }

        Blok::create($data);

        return back()->with('flash.success', 'Blok berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $blok = Blok::findOrFail($id);

        $data = $request->validate([
            'semester_id' => 'required|exists:semester,id',
            'nomor'       => 'required|integer|min:1|max:10',
            'tgl_mulai'   => 'nullable|date',
            'tgl_selesai' => 'nullable|date|after_or_equal:tgl_mulai',
            'is_aktif'    => 'boolean',
        ]);

        $blok->update($data);

        return back()->with('flash.success', 'Blok berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $blok = Blok::findOrFail($id);

        if ($blok->versiJadwal()->exists()) {
            return back()->with('flash.error', 'Blok tidak dapat dihapus karena sudah memiliki versi jadwal.');
        }

        $blok->delete();

        return back()->with('flash.success', 'Blok berhasil dihapus.');
    }

    public function aktif($id)
    {
        Blok::where('is_aktif', true)->update(['is_aktif' => false]);
        Blok::findOrFail($id)->update(['is_aktif' => true]);

        return back()->with('flash.success', 'Blok aktif berhasil diubah.');
    }
}
