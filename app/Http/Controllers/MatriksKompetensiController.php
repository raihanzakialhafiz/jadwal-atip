<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\MataKuliah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MatriksKompetensiController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'dosen_id'      => 'required|exists:dosen,id',
            'mata_kuliah_id'=> 'required|exists:mata_kuliah,id',
            'prioritas'     => 'required|integer|min:1|max:5',
        ]);

        $exists = DB::table('matriks_kompetensi')
            ->where('dosen_id', $data['dosen_id'])
            ->where('mata_kuliah_id', $data['mata_kuliah_id'])
            ->exists();

        if ($exists) {
            return back()->with('flash.error', 'Dosen sudah terdaftar sebagai pengampu mata kuliah ini.');
        }

        DB::table('matriks_kompetensi')->insert([
            'dosen_id'       => $data['dosen_id'],
            'mata_kuliah_id' => $data['mata_kuliah_id'],
            'prioritas'      => $data['prioritas'],
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return back()->with('flash.success', 'Dosen berhasil ditambahkan ke matriks kompetensi.');
    }

    public function destroy($dosenId, $mkId)
    {
        $deleted = DB::table('matriks_kompetensi')
            ->where('dosen_id', $dosenId)
            ->where('mata_kuliah_id', $mkId)
            ->delete();

        if (! $deleted) {
            return back()->with('flash.error', 'Data kompetensi tidak ditemukan.');
        }

        return back()->with('flash.success', 'Kompetensi berhasil dihapus.');
    }
}
