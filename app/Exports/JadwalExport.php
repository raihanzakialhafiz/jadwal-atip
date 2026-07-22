<?php

namespace App\Exports;

use App\Models\SesiJadwal;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class JadwalExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle, ShouldAutoSize
{
    private const HARI_ORDER = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT'];

    public function __construct(private int $versiJadwalId, private string $namaVersi) {}

    public function collection()
    {
        return SesiJadwal::with(['mataKuliah', 'kelas.programStudi', 'dosen', 'ruangan', 'laboran'])
            ->where('versi_jadwal_id', $this->versiJadwalId)
            ->orderByRaw("FIELD(hari, 'SENIN','SELASA','RABU','KAMIS','JUMAT')")
            ->orderBy('jam_mulai')
            ->orderBy('kelas_id')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Hari',
            'Jam Mulai',
            'Jam Selesai',
            'Prodi',
            'Kelas',
            'Mata Kuliah',
            'Komponen',
            'SKS',
            'Pertemuan ke-',
            'Dosen',
            'Ruangan',
            'Laboran',
            'Status Lock',
        ];
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            $row->hari,
            substr($row->jam_mulai, 0, 5),
            substr($row->jam_selesai, 0, 5),
            $row->kelas?->programStudi?->kode ?? '—',
            $row->kelas?->kode ?? '—',
            $row->mataKuliah?->nama ?? '—',
            $row->komponen,
            $row->mataKuliah?->sks ?? '—',
            $row->pertemuan_ke,
            $row->dosen?->nama ?? '—',
            $row->ruangan?->kode ?? '—',
            $row->laboran?->nama ?? '—',
            $row->is_locked ? 'Terkunci' : '—',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF1D4ED8']],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }

    public function title(): string
    {
        return 'Jadwal';
    }
}
