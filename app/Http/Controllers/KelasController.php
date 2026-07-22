<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use Illuminate\Http\Request;

class KelasController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'program_studi_id' => 'required|exists:program_studi,id',
            'blok_id'          => 'required|exists:blok,id',
            'tingkat'          => 'required|integer|min:1|max:8',
            'paralel'          => 'required|string|max:3',
            'kode'             => 'required|string|max:10',
            'jumlah_mahasiswa' => 'required|integer|min:1|max:100',
        ]);

        $data['paralel'] = strtoupper($data['paralel']);
        $data['kode']    = strtoupper($data['kode']);

        $exists = Kelas::where('program_studi_id', $data['program_studi_id'])
            ->where('blok_id', $data['blok_id'])
            ->where('kode', $data['kode'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['kode' => 'Kode kelas sudah ada untuk prodi dan blok yang sama.']);
        }

        Kelas::create($data);

        return back()->with('flash.success', 'Kelas berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $kelas = Kelas::findOrFail($id);

        $data = $request->validate([
            'program_studi_id' => 'required|exists:program_studi,id',
            'blok_id'          => 'required|exists:blok,id',
            'tingkat'          => 'required|integer|min:1|max:8',
            'paralel'          => 'required|string|max:3',
            'kode'             => 'required|string|max:10',
            'jumlah_mahasiswa' => 'required|integer|min:1|max:100',
        ]);

        $data['paralel'] = strtoupper($data['paralel']);
        $data['kode']    = strtoupper($data['kode']);

        $exists = Kelas::where('program_studi_id', $data['program_studi_id'])
            ->where('blok_id', $data['blok_id'])
            ->where('kode', $data['kode'])
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return back()->withErrors(['kode' => 'Kode kelas sudah ada untuk prodi dan blok yang sama.']);
        }

        $kelas->update($data);

        return back()->with('flash.success', 'Kelas berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $kelas = Kelas::findOrFail($id);

        if ($kelas->sesiJadwal()->exists()) {
            return back()->with('flash.error', 'Kelas tidak dapat dihapus karena sudah memiliki sesi jadwal.');
        }

        $kelas->delete();

        return back()->with('flash.success', 'Kelas berhasil dihapus.');
    }

    public function duplikasi(Request $request)
    {
        $data = $request->validate([
            'source_id' => 'required|exists:kelas,id',
            'tingkats'  => 'required|array|min:1',
            'tingkats.*'=> 'integer|min:1|max:8',
        ]);

        $sumber  = Kelas::findOrFail($data['source_id']);
        $berhasil = 0;
        $lewati   = 0;

        foreach ($data['tingkats'] as $tingkat) {
            if ($tingkat == $sumber->tingkat) {
                $lewati++;
                continue;
            }

            $kode = $tingkat . $sumber->paralel;

            $exists = Kelas::where('program_studi_id', $sumber->program_studi_id)
                ->where('blok_id', $sumber->blok_id)
                ->where('kode', $kode)
                ->exists();

            if ($exists) {
                $lewati++;
                continue;
            }

            Kelas::create([
                'program_studi_id' => $sumber->program_studi_id,
                'blok_id'          => $sumber->blok_id,
                'tingkat'          => $tingkat,
                'paralel'          => $sumber->paralel,
                'kode'             => $kode,
                'jumlah_mahasiswa' => $sumber->jumlah_mahasiswa,
            ]);

            $berhasil++;
        }

        $msg = "Duplikasi selesai: {$berhasil} kelas dibuat.";
        if ($lewati > 0) {
            $msg .= " {$lewati} dilewati (sudah ada atau sama dengan sumber).";
        }

        return back()->with('flash.success', $msg);
    }
}
