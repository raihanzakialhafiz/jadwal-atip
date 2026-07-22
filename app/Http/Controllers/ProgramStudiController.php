<?php

namespace App\Http\Controllers;

use App\Models\ProgramStudi;
use Illuminate\Http\Request;

class ProgramStudiController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'kode'    => 'required|string|max:10|unique:program_studi,kode',
            'nama'    => 'required|string|max:100',
            'jenjang' => 'required|string|max:20',
        ]);

        ProgramStudi::create($data);

        return back()->with('flash.success', 'Program studi berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $ps = ProgramStudi::findOrFail($id);

        $data = $request->validate([
            'kode'    => 'required|string|max:10|unique:program_studi,kode,' . $id,
            'nama'    => 'required|string|max:100',
            'jenjang' => 'required|string|max:20',
        ]);

        $ps->update($data);

        return back()->with('flash.success', 'Program studi berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $ps = ProgramStudi::findOrFail($id);

        if ($ps->dosen()->exists() || $ps->mataKuliah()->exists() || $ps->kelas()->exists()) {
            return back()->with('flash.error', 'Program studi tidak dapat dihapus karena masih memiliki data terkait.');
        }

        $ps->delete();

        return back()->with('flash.success', 'Program studi berhasil dihapus.');
    }
}
