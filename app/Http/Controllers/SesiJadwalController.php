<?php

namespace App\Http\Controllers;

use App\Models\AturanWaktu;
use App\Models\BlokirWaktu;
use App\Models\Kelas;
use App\Models\KetidaktersediaanDosen;
use App\Models\Ruangan;
use App\Models\SesiJadwal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SesiJadwalController extends Controller
{
    public function lock($id)
    {
        $sesi = SesiJadwal::findOrFail($id);
        $sesi->update(['is_locked' => true]);

        return back()->with('flash.success', 'Sesi jadwal berhasil dikunci.');
    }

    public function unlock($id)
    {
        $sesi = SesiJadwal::findOrFail($id);
        $sesi->update(['is_locked' => false]);

        return back()->with('flash.success', 'Kunci sesi jadwal berhasil dibuka.');
    }

    // FR-7: Edit manual sesi dengan validasi konflik
    public function update(Request $request, $id)
    {
        $sesi = SesiJadwal::with(['versiJadwal', 'mataKuliah', 'kelas'])->findOrFail($id);

        if ($sesi->versiJadwal->status === 'TERBIT') {
            return back()->with('flash.error', 'Sesi jadwal yang sudah diterbitkan tidak dapat diubah.');
        }
        if ($sesi->is_locked) {
            return back()->with('flash.error', 'Sesi ini terkunci. Buka kunci terlebih dahulu untuk mengedit.');
        }

        $data = $request->validate([
            'hari'        => 'required|in:SENIN,SELASA,RABU,KAMIS,JUMAT',
            'jam_mulai'   => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'dosen_id'    => 'required|exists:dosen,id',
            'ruangan_id'  => 'required|exists:ruangan,id',
            'laboran_id'  => 'nullable|exists:laboran,id',
        ]);

        $konflik = $this->detectConflicts($sesi, $data);

        if (! empty($konflik)) {
            return back()->with('flash.error', 'Konflik terdeteksi: ' . implode(' | ', $konflik));
        }

        $sesi->update([
            'hari'        => $data['hari'],
            'jam_mulai'   => $data['jam_mulai'] . ':00',
            'jam_selesai' => $data['jam_selesai'] . ':00',
            'dosen_id'    => $data['dosen_id'],
            'ruangan_id'  => $data['ruangan_id'],
            'laboran_id'  => $data['laboran_id'] ?? null,
        ]);

        return back()->with('flash.success', 'Sesi jadwal berhasil diperbarui.');
    }

    // FR-7: Real-time conflict check (AJAX JSON response)
    public function cekKonflik(Request $request)
    {
        $request->validate([
            'sesi_id'     => 'required|exists:sesi_jadwal,id',
            'hari'        => 'required|in:SENIN,SELASA,RABU,KAMIS,JUMAT',
            'jam_mulai'   => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'dosen_id'    => 'required|exists:dosen,id',
            'ruangan_id'  => 'required|exists:ruangan,id',
            'laboran_id'  => 'nullable|exists:laboran,id',
        ]);

        $sesi    = SesiJadwal::with(['versiJadwal', 'mataKuliah', 'kelas'])->findOrFail($request->sesi_id);
        $konflik = $this->detectConflicts($sesi, $request->only(['hari', 'jam_mulai', 'jam_selesai', 'dosen_id', 'ruangan_id', 'laboran_id']));

        return response()->json(['konflik' => $konflik]);
    }

    private function detectConflicts(SesiJadwal $sesi, array $data): array
    {
        $konflik  = [];
        $versiId  = $sesi->versi_jadwal_id;
        $sesiId   = $sesi->id;
        $hari     = $data['hari'];
        $mulai    = $data['jam_mulai'] . ':00';
        $selesai  = $data['jam_selesai'] . ':00';
        $dosenId  = $data['dosen_id'];
        $ruanganId = $data['ruangan_id'];
        $laboranId = $data['laboran_id'] ?? null;

        $overlap = fn (Builder $q) => $q
            ->where('versi_jadwal_id', $versiId)
            ->where('id', '!=', $sesiId)
            ->where('hari', $hari)
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai);

        // HC-1: Dosen conflict
        $c = $overlap(SesiJadwal::query())->where('dosen_id', $dosenId)
            ->with('mataKuliah', 'kelas')->first();
        if ($c) {
            $konflik[] = "HC-1 Bentrok dosen: sudah mengajar {$c->mataKuliah->nama} ({$c->kelas->kode}) {$c->jam_mulai}–{$c->jam_selesai}";
        }

        // HC-2: Ruangan conflict
        $c = $overlap(SesiJadwal::query())->where('ruangan_id', $ruanganId)
            ->with('mataKuliah', 'kelas')->first();
        if ($c) {
            $konflik[] = "HC-2 Bentrok ruangan: dipakai {$c->mataKuliah->nama} ({$c->kelas->kode})";
        }

        // HC-3: Kelas conflict
        $c = $overlap(SesiJadwal::query())->where('kelas_id', $sesi->kelas_id)
            ->with('mataKuliah')->first();
        if ($c) {
            $konflik[] = "HC-3 Bentrok kelas: sudah ada sesi {$c->mataKuliah->nama}";
        }

        // HC-4: Laboran conflict
        if ($laboranId) {
            $c = $overlap(SesiJadwal::query())->where('laboran_id', $laboranId)
                ->with('mataKuliah')->first();
            if ($c) {
                $konflik[] = "HC-4 Bentrok laboran: bertugas di {$c->mataKuliah->nama}";
            }
        }

        // HC-5: Room type match
        $ruangan = Ruangan::with('programStudi')->find($ruanganId);
        if ($ruangan) {
            if ($sesi->komponen === 'TEORI' && $ruangan->tipe !== 'KELAS') {
                $konflik[] = 'HC-5 Tipe ruangan salah: sesi teori harus di ruang kelas';
            }
            if ($sesi->komponen === 'PRAKTIKUM' && $ruangan->tipe !== 'LAB') {
                $konflik[] = 'HC-5 Tipe ruangan salah: sesi praktikum harus di lab';
            }

            // HC-6: Capacity
            $kelas = $sesi->kelas ?? Kelas::find($sesi->kelas_id);
            if ($kelas && $ruangan->kapasitas < $kelas->jumlah_mahasiswa) {
                $konflik[] = "HC-6 Kapasitas kurang: ruangan ({$ruangan->kapasitas}) < mahasiswa ({$kelas->jumlah_mahasiswa})";
            }

            // HC-15: Exclusive room
            if ($ruangan->is_eksklusif && $ruangan->program_studi_id && $ruangan->program_studi_id !== $kelas?->program_studi_id) {
                $konflik[] = 'HC-15 Ruangan eksklusif: hanya untuk prodi ' . ($ruangan->programStudi?->kode ?? '?');
            }
        }

        // HC-7: Operational hours
        $aw = AturanWaktu::where('hari', $hari)->where('is_aktif', true)->first();
        if ($aw) {
            if ($mulai < $aw->jam_buka) {
                $konflik[] = "HC-7 Di luar jam operasional: mulai sebelum {$aw->jam_buka}";
            }
            if ($selesai > $aw->jam_tutup) {
                $konflik[] = "HC-7 Di luar jam operasional: selesai setelah {$aw->jam_tutup}";
            }
        }

        // HC-8: Blocked times
        foreach (BlokirWaktu::where('hari', $hari)->get() as $bw) {
            if ($mulai < $bw->jam_selesai && $selesai > $bw->jam_mulai) {
                $konflik[] = "HC-8 Waktu terblokir: {$bw->jam_mulai}–{$bw->jam_selesai} ({$bw->keterangan})";
            }
        }

        // HC-10: Competency
        $kompeten = DB::table('matriks_kompetensi')
            ->where('dosen_id', $dosenId)
            ->where('mata_kuliah_id', $sesi->mata_kuliah_id)
            ->exists();
        if (! $kompeten) {
            $konflik[] = 'HC-10 Dosen tidak kompeten: tidak terdaftar di matriks kompetensi untuk mata kuliah ini';
        }

        // HC-14: Dosen unavailability
        foreach (KetidaktersediaanDosen::where('dosen_id', $dosenId)->where('hari', $hari)->get() as $kt) {
            if ($mulai < $kt->jam_selesai && $selesai > $kt->jam_mulai) {
                $konflik[] = "HC-14 Dosen tidak tersedia: {$kt->jam_mulai}–{$kt->jam_selesai}" . ($kt->keterangan ? " ({$kt->keterangan})" : '');
            }
        }

        return $konflik;
    }
}
