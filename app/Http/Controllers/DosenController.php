<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use Illuminate\Http\Request;

class DosenController extends Controller
{
    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'nidn'             => 'nullable|string|max:20|unique:dosen,nidn',
            'nama'             => 'required|string|max:150',
            'gelar'            => 'nullable|string|max:50',
            'program_studi_id' => 'nullable|exists:program_studi,id',
            'beban_sks_maks'   => 'required|integer|min:1|max:24',
            'is_aktif'         => 'boolean',
        ]);

        $data['nidn']  = $data['nidn']  ?: null;
        $data['gelar'] = $data['gelar'] ?: null;

        // Kaprodi hanya boleh menambah dosen untuk prodinya sendiri
        if ($user->role === 'kaprodi') {
            $data['program_studi_id'] = $user->program_studi_id;
        }

        Dosen::create($data);

        return back()->with('flash.success', 'Dosen berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $user  = $request->user();
        $dosen = Dosen::findOrFail($id);

        // Kaprodi hanya boleh edit dosen dari prodinya
        if ($user->role === 'kaprodi' && $dosen->program_studi_id !== $user->program_studi_id) {
            return back()->with('flash.error', 'Anda tidak memiliki akses untuk mengubah dosen dari prodi lain.');
        }

        $data = $request->validate([
            'nidn'             => 'nullable|string|max:20|unique:dosen,nidn,' . $id,
            'nama'             => 'required|string|max:150',
            'gelar'            => 'nullable|string|max:50',
            'program_studi_id' => 'nullable|exists:program_studi,id',
            'beban_sks_maks'   => 'required|integer|min:1|max:24',
            'is_aktif'         => 'boolean',
        ]);

        $data['nidn']  = $data['nidn']  ?: null;
        $data['gelar'] = $data['gelar'] ?: null;

        // Kaprodi tidak boleh memindah dosen ke prodi lain
        if ($user->role === 'kaprodi') {
            $data['program_studi_id'] = $user->program_studi_id;
        }

        $dosen->update($data);

        return back()->with('flash.success', 'Data dosen berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $user  = auth()->user();
        $dosen = Dosen::findOrFail($id);

        // Hanya admin yang boleh menghapus dosen
        if ($user->role !== 'admin') {
            return back()->with('flash.error', 'Hanya Admin yang dapat menghapus data dosen.');
        }

        if ($dosen->sesiJadwal()->exists()) {
            return back()->with('flash.error', 'Dosen tidak dapat dihapus karena sudah memiliki sesi jadwal.');
        }

        $dosen->mataKuliahs()->detach();
        $dosen->ketidaktersediaan()->delete();
        $dosen->delete();

        return back()->with('flash.success', 'Dosen berhasil dihapus.');
    }
}
