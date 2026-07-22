<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $versi->nama }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1a1a1a; }
        .header { text-align: center; border-bottom: 2px solid #1D4ED8; padding-bottom: 10px; margin-bottom: 14px; }
        .header h1 { font-size: 15px; font-weight: bold; color: #1D4ED8; margin-bottom: 2px; }
        .header p { font-size: 9px; color: #555; }
        .meta { display: flex; gap: 20px; margin-bottom: 12px; font-size: 9px; color: #444; }
        .meta span { margin-right: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1D4ED8; color: #fff; padding: 5px 6px; text-align: left; font-size: 9px; white-space: nowrap; }
        td { padding: 4px 6px; border-bottom: 1px solid #e5e7eb; vertical-align: top; font-size: 9px; }
        tr:nth-child(even) td { background: #f8fafc; }
        .hari-badge { font-weight: bold; }
        .senin    { color: #1D4ED8; }
        .selasa   { color: #0891B2; }
        .rabu     { color: #059669; }
        .kamis    { color: #D97706; }
        .jumat    { color: #7C3AED; }
        .lock-icon { color: #DC2626; }
        .footer { margin-top: 14px; font-size: 8px; color: #999; text-align: right; }
        .skor { margin-top: 8px; font-size: 9px; color: #444; }
    </style>
</head>
<body>
    <div class="header">
        @if($pengaturan?->path_logo)
        <img src="{{ storage_path('app/public/' . $pengaturan->path_logo) }}" height="40" style="margin-bottom:6px;" alt="Logo">
        @endif
        @foreach($pengaturan?->baris_kop ?? ['Politeknik ATI Padang'] as $baris)
        <div style="font-size:{{ $loop->first ? 13 : 10 }}px; font-weight:{{ $loop->first ? 'bold' : 'normal' }}; color:#1D4ED8;">{{ $baris }}</div>
        @endforeach
        <h1 style="margin-top:6px;">{{ $versi->nama }}</h1>
        <p>
            Blok {{ $versi->blok?->nomor }}
            @if($versi->programStudi) — {{ $versi->programStudi->nama }} @endif
            &nbsp;|&nbsp; Status: {{ $versi->status }}
            &nbsp;|&nbsp; Di-generate: {{ $versi->generated_at?->format('d/m/Y H:i') ?? '—' }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Hari</th>
                <th>Jam</th>
                <th>Kelas</th>
                <th>Mata Kuliah</th>
                <th>Komp.</th>
                <th>SKS</th>
                <th>Prtm</th>
                <th>Dosen</th>
                <th>Ruangan</th>
                <th>Laboran</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sesis as $i => $s)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td class="hari-badge {{ strtolower($s->hari) }}">{{ $s->hari }}</td>
                <td style="white-space:nowrap;">{{ substr($s->jam_mulai,0,5) }}–{{ substr($s->jam_selesai,0,5) }}</td>
                <td>{{ $s->kelas?->kode }}</td>
                <td>{{ $s->mataKuliah?->nama }}</td>
                <td>{{ $s->komponen }}</td>
                <td style="text-align:center;">{{ $s->mataKuliah?->sks }}</td>
                <td style="text-align:center;">{{ $s->pertemuan_ke }}</td>
                <td>{{ $s->dosen?->nama ?? '—' }}</td>
                <td>{{ $s->ruangan?->kode ?? '—' }}</td>
                <td>{{ $s->laboran?->nama ?? '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="11" style="text-align:center;padding:12px;color:#999;">Belum ada sesi terjadwal.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="skor">
        Total sesi: {{ $sesis->count() }} &nbsp;|&nbsp;
        Skor gap rata-rata: {{ $versi->skor_jam_kosong ?? '—' }} menit
    </div>

    @if($versi->catatan)
    <div class="skor">Catatan: {{ $versi->catatan }}</div>
    @endif

    <div class="footer">
        Dicetak: {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
