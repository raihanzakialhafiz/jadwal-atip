<?php

namespace App\Http\Controllers;

use App\Models\Laboran;
use Illuminate\Http\Request;

class LaboranController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama'     => 'required|string|max:150',
            'is_aktif' => 'boolean',
        ]);

        Laboran::create($data);

        return back()->with('flash.success', 'Laboran berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $laboran = Laboran::findOrFail($id);

        $data = $request->validate([
            'nama'     => 'required|string|max:150',
            'is_aktif' => 'boolean',
        ]);

        $laboran->update($data);

        return back()->with('flash.success', 'Data laboran berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $laboran = Laboran::findOrFail($id);

        if ($laboran->sesiJadwal()->exists()) {
            return back()->with('flash.error', 'Laboran tidak dapat dihapus karena sudah memiliki sesi jadwal.');
        }

        $laboran->ruangans()->detach();
        $laboran->ketidaktersediaan()->delete();
        $laboran->delete();

        return back()->with('flash.success', 'Laboran berhasil dihapus.');
    }
}
