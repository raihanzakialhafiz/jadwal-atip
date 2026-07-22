<?php

namespace App\Http\Controllers;

use App\Exports\JadwalExport;
use App\Models\PengaturanDokumen;
use App\Models\SesiJadwal;
use App\Models\VersiJadwal;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function jadwalPdf($versiJadwalId)
    {
        $versi = VersiJadwal::with(['blok', 'programStudi'])->findOrFail($versiJadwalId);

        $this->authorizeView($versi);

        $sesis = SesiJadwal::with(['mataKuliah', 'kelas.programStudi', 'dosen', 'ruangan', 'laboran'])
            ->where('versi_jadwal_id', $versiJadwalId)
            ->orderByRaw("FIELD(hari, 'SENIN','SELASA','RABU','KAMIS','JUMAT')")
            ->orderBy('jam_mulai')
            ->orderBy('kelas_id')
            ->get();

        $pengaturan = PengaturanDokumen::getInstance();

        $pdf = Pdf::loadView('exports.jadwal-pdf', compact('versi', 'sesis', 'pengaturan'))
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans');

        $filename = 'jadwal-' . str($versi->nama)->slug() . '.pdf';

        return $pdf->download($filename);
    }

    public function jadwalExcel($versiJadwalId)
    {
        $versi = VersiJadwal::findOrFail($versiJadwalId);

        $this->authorizeView($versi);

        $filename = 'jadwal-' . str($versi->nama)->slug() . '.xlsx';

        return Excel::download(
            new JadwalExport($versiJadwalId, $versi->nama),
            $filename
        );
    }

    private function authorizeView(VersiJadwal $versi): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        // Admin dan validator bisa ekspor semua
        if (in_array($user->role, ['admin', 'validator'])) {
            return;
        }

        // Kaprodi hanya bisa ekspor jadwal prodinya
        if ($user->role === 'kaprodi') {
            if ($versi->program_studi_id && $versi->program_studi_id !== $user->program_studi_id) {
                abort(403);
            }
            return;
        }

        // Role lain tidak boleh
        abort(403);
    }
}
