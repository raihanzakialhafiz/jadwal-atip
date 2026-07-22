<?php

namespace App\Http\Controllers;

use App\Models\Gedung;
use Illuminate\Http\Request;

class GedungController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'kode'             => 'required|string|max:10|unique:gedung,kode',
            'nama'             => 'required|string|max:100',
            'program_studi_id' => 'nullable|exists:program_studi,id',
            'is_eksklusif'     => 'boolean',
        ]);

        Gedung::create($data);

        return back()->with('flash.success', 'Gedung berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $gedung = Gedung::findOrFail($id);

        $data = $request->validate([
            'kode'             => 'required|string|max:10|unique:gedung,kode,' . $id,
            'nama'             => 'required|string|max:100',
            'program_studi_id' => 'nullable|exists:program_studi,id',
            'is_eksklusif'     => 'boolean',
        ]);

        $gedung->update($data);

        return back()->with('flash.success', 'Gedung berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $gedung = Gedung::findOrFail($id);

        if ($gedung->ruangan()->exists()) {
            return back()->with('flash.error', 'Gedung tidak dapat dihapus karena masih memiliki ruangan.');
        }

        $gedung->delete();

        return back()->with('flash.success', 'Gedung berhasil dihapus.');
    }
}
