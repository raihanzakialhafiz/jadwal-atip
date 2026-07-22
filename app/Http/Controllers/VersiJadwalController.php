<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateJadwalJob;
use App\Models\Blok;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\VersiJadwal;
use Illuminate\Http\Request;

class VersiJadwalController extends Controller
{
    /**
     * Buat VersiJadwal baru (trigger generate).
     * Engine penjadwalan otomatis akan diimplementasikan di Fase 1.
     * Saat ini membuat DRAFT kosong yang siap diisi manual.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        abort_unless(
            in_array($user?->role, ['admin', 'kaprodi']),
            403,
            'Hanya Admin Sistem atau Kaprodi yang dapat men-generate jadwal.'
        );

        $data = $request->validate([
            'blok_id'          => 'required|exists:blok,id',
            'program_studi_id' => 'nullable|exists:program_studi,id',
            'nama'             => 'nullable|string|max:100',
            'mode'             => 'nullable|in:global,bertahap',
        ]);

        // Kaprodi hanya boleh generate untuk prodinya sendiri
        if ($user->role === 'kaprodi') {
            $data['program_studi_id'] = $user->program_studi_id;
        }

        $blok = Blok::findOrFail($data['blok_id']);

        // Validasi prasyarat minimal
        $psId    = $data['program_studi_id'] ?? null;
        $mkCount = MataKuliah::where('blok_id', $data['blok_id'])
            ->when($psId, fn ($q) => $q->where('program_studi_id', $psId))
            ->count();
        $kCount  = Kelas::where('blok_id', $data['blok_id'])
            ->when($psId, fn ($q) => $q->where('program_studi_id', $psId))
            ->count();

        if ($mkCount === 0) {
            return back()->with('flash.error', 'Tidak ada mata kuliah untuk blok ini. Tambahkan terlebih dahulu.');
        }
        if ($kCount === 0) {
            return back()->with('flash.error', 'Tidak ada kelas untuk blok ini. Tambahkan terlebih dahulu.');
        }

        $nama = $data['nama'] ?: ('Jadwal Blok ' . $blok->nomor . ' — ' . now()->format('d/m/Y H:i'));

        $versi = VersiJadwal::create([
            'blok_id'          => $data['blok_id'],
            'program_studi_id' => $psId,
            'nama'             => $nama,
            'status'           => 'DRAFT',
            'dibuat_oleh'      => auth()->id(),
            'catatan'          => 'Antri untuk di-generate…',
        ]);

        GenerateJadwalJob::dispatch($versi->id);

        return redirect()->route('jadwal.index', ['versi_jadwal_id' => $versi->id])
            ->with('flash.success', 'Versi jadwal "' . $nama . '" dibuat. Engine sedang menjadwalkan ' . $mkCount . ' mata kuliah untuk ' . $kCount . ' kelas.');
    }

    public function sahkan($id)
    {
        abort_unless(
            in_array(auth()->user()?->role, ['admin', 'validator']),
            403
        );

        $versi = VersiJadwal::findOrFail($id);

        if ($versi->status !== 'DRAFT') {
            return back()->with('flash.error', 'Hanya jadwal berstatus DRAFT yang dapat divalidasi.');
        }

        $versi->update(['status' => 'TERVALIDASI']);

        return back()->with('flash.success', 'Jadwal "' . $versi->nama . '" berhasil divalidasi.');
    }

    public function terbitkan($id)
    {
        abort_unless(
            in_array(auth()->user()?->role, ['admin', 'validator']),
            403
        );

        $versi = VersiJadwal::findOrFail($id);

        if (! in_array($versi->status, ['DRAFT', 'TERVALIDASI'])) {
            return back()->with('flash.error', 'Jadwal ini sudah diterbitkan atau statusnya tidak valid.');
        }

        $versi->update(['status' => 'TERBIT']);

        return back()->with('flash.success', 'Jadwal "' . $versi->nama . '" berhasil diterbitkan dan tersedia di halaman publik.');
    }

    public function regenerasi($id)
    {
        $user  = auth()->user();

        abort_unless(
            in_array($user?->role, ['admin', 'kaprodi']),
            403,
            'Hanya Admin atau Kaprodi yang dapat me-regenerasi jadwal.'
        );

        $versi = VersiJadwal::findOrFail($id);

        if ($versi->status === 'TERBIT') {
            return back()->with('flash.error', 'Jadwal yang sudah diterbitkan tidak dapat di-regenerasi.');
        }

        if ($user->role === 'kaprodi' && $versi->program_studi_id !== $user->program_studi_id) {
            abort(403);
        }

        $versi->update([
            'status'  => 'DRAFT',
            'catatan' => 'Antri untuk di-regenerasi (sesi terkunci akan dipertahankan)…',
        ]);

        GenerateJadwalJob::dispatch($versi->id);

        return back()->with('flash.success', 'Regenerasi dimulai. Sesi yang terkunci akan dipertahankan.');
    }

    public function destroy($id)
    {
        abort_unless(
            auth()->user()?->role === 'admin',
            403
        );

        $versi = VersiJadwal::findOrFail($id);

        if ($versi->status === 'TERBIT') {
            return back()->with('flash.error', 'Jadwal yang sudah diterbitkan tidak dapat dihapus. Hubungi Admin.');
        }

        $versi->sesiJadwal()->delete();
        $versi->delete();

        return back()->with('flash.success', 'Versi jadwal berhasil dihapus.');
    }
}
