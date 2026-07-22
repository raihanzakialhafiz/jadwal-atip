<?php

namespace App\Http\Controllers;

use App\Models\AturanWaktu;
use App\Models\AturanDurasi;
use App\Models\BlokirWaktu;
use App\Models\PengaturanBobot;
use App\Models\PengaturanDokumen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PengaturanController extends Controller
{
    // ── Aturan Waktu ──────────────────────────────────────────────────
    public function updateAturanWaktu(Request $request, $id)
    {
        $aturan = AturanWaktu::findOrFail($id);

        $data = $request->validate([
            'jam_buka'          => 'required|date_format:H:i',
            'jam_tutup'         => 'required|date_format:H:i|after:jam_buka',
            'granularitas_menit'=> 'required|integer|in:5,10,15,30',
            'is_aktif'          => 'boolean',
        ]);

        $aturan->update($data);

        return back()->with('flash.success', 'Aturan waktu ' . $aturan->hari . ' berhasil diperbarui.');
    }

    // ── Blokir Waktu ──────────────────────────────────────────────────
    public function storeBlokirWaktu(Request $request)
    {
        $data = $request->validate([
            'hari'        => 'required|in:SENIN,SELASA,RABU,KAMIS,JUMAT,SABTU,MINGGU',
            'jam_mulai'   => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'keterangan'  => 'nullable|string|max:255',
        ]);

        BlokirWaktu::create($data);

        return back()->with('flash.success', 'Blokir waktu berhasil ditambahkan.');
    }

    public function destroyBlokirWaktu($id)
    {
        BlokirWaktu::findOrFail($id)->delete();

        return back()->with('flash.success', 'Blokir waktu berhasil dihapus.');
    }

    // ── Aturan Durasi ─────────────────────────────────────────────────
    public function updateAturanDurasi(Request $request, $id)
    {
        $aturan = AturanDurasi::findOrFail($id);

        $data = $request->validate([
            'menit_per_sks'    => 'required|integer|min:10|max:300',
            'pembulatan_menit' => 'required|integer|in:5,10,15,30',
        ]);

        $aturan->update($data);

        return back()->with('flash.success', 'Aturan durasi ' . $aturan->tipe . ' berhasil diperbarui.');
    }

    // ── Pengaturan Dokumen ────────────────────────────────────────────
    public function updateDokumen(Request $request)
    {
        $data = $request->validate([
            'baris_kop'      => 'nullable|string',
            'logo'           => 'nullable|file|image|max:2048',
            'template_judul' => 'nullable|string|max:255',
            'jabatan_ttd'    => 'nullable|string|max:100',
            'nama_ttd'       => 'nullable|string|max:150',
            'nip_ttd'        => 'nullable|string|max:30',
            'kota'           => 'nullable|string|max:100',
            'tanggal_teks'   => 'nullable|string|max:100',
        ]);

        $dok = PengaturanDokumen::firstOrCreate([], []);

        // Proses baris_kop: simpan sebagai JSON array (split by newline)
        if (isset($data['baris_kop'])) {
            $lines = array_values(array_filter(
                array_map('trim', explode("\n", $data['baris_kop']))
            ));
            $dok->baris_kop = $lines;
        }

        // Upload logo
        if ($request->hasFile('logo')) {
            if ($dok->path_logo && Storage::disk('public')->exists($dok->path_logo)) {
                Storage::disk('public')->delete($dok->path_logo);
            }
            $dok->path_logo = $request->file('logo')->store('kop', 'public');
        }

        $dok->fill(array_filter([
            'template_judul' => $data['template_judul'] ?? null,
            'jabatan_ttd'    => $data['jabatan_ttd'] ?? null,
            'nama_ttd'       => $data['nama_ttd'] ?? null,
            'nip_ttd'        => $data['nip_ttd'] ?? null,
            'kota'           => $data['kota'] ?? null,
            'tanggal_teks'   => $data['tanggal_teks'] ?? null,
        ], fn ($v) => $v !== null));

        $dok->save();

        return back()->with('flash.success', 'Pengaturan dokumen berhasil disimpan.');
    }

    // ── Pengaturan Bobot ──────────────────────────────────────────────
    public function updateBobot(Request $request, $id)
    {
        $bobot = PengaturanBobot::findOrFail($id);

        $data = $request->validate([
            'bobot' => 'required|numeric|min:0|max:10',
            'aktif' => 'boolean',
        ]);

        $bobot->update($data);

        return back()->with('flash.success', 'Bobot constraint ' . $bobot->kode_constraint . ' berhasil diperbarui.');
    }
}
