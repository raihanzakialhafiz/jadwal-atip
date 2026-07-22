<?php

namespace App\Services;

use App\Models\AturanDurasi;
use App\Models\AturanWaktu;
use App\Models\BlokirWaktu;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Laboran;
use App\Models\MataKuliah;
use App\Models\Ruangan;
use App\Models\SesiJadwal;
use App\Models\VersiJadwal;
use Illuminate\Support\Collection;

/**
 * Engine penjadwalan otomatis SIPENJAD — Fase 1.
 *
 * Pendekatan: Greedy (most-constrained-first) + deteksi konflik in-memory.
 * Hard Constraints: HC-1..HC-16 (sesuai PRD v4.0).
 * Soft Constraints: SC-1 (minimize gaps) dipertimbangkan via slot ordering.
 */
class PenjadwalanService
{
    // ── Urutan hari ────────────────────────────────────────────────
    private const HARI_ORDER = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT'];

    // ── Data master (dimuat sekali) ───────────────────────────────
    private VersiJadwal $versi;
    private array $aturanWaktu  = []; // hari => AturanWaktu
    private array $blokirWaktu  = []; // [{hari,mulai_m,selesai_m}]
    private array $aturanDurasi = []; // tipe => AturanDurasi
    private Collection $dosens;
    private Collection $ruangans;
    private Collection $laborans;
    private Collection $mataKuliahs;
    private Collection $kelass;

    // ── Occupation index (HC-1..4) ────────────────────────────────
    // format: id => hari => [[mulai_m, selesai_m]]
    private array $dosenOcc   = [];
    private array $ruanganOcc = [];
    private array $kelasOcc   = [];
    private array $laboranOcc = [];

    // ── Dosen beban tracker (HC-10) ───────────────────────────────
    private array $dosenBeban = []; // dosen_id => sks_total

    // ── HC-12: hari per sesi (matkul+kelas+komponen => [hari]) ────
    private array $sesiHari = []; // "mkId_kelasId_komponen" => [hari]

    // ── Hasil ─────────────────────────────────────────────────────
    private array $placed = [];
    private array $failed = [];

    // ══════════════════════════════════════════════════════════════
    // PUBLIC ENTRY POINT
    // ══════════════════════════════════════════════════════════════

    public function generate(int $versiJadwalId): array
    {
        $this->versi = VersiJadwal::with(['blok'])->findOrFail($versiJadwalId);

        $this->loadMasterData();
        $this->preloadLockedSessions();

        $requirements = $this->buildRequirements();
        $requirements = $this->sortByDifficulty($requirements);

        foreach ($requirements as $req) {
            $placed = $this->placeOne($req);
            if (! $placed) {
                $this->failed[] = $req;
            }
        }

        $this->savePlaced();

        return [
            'placed' => count($this->placed),
            'failed' => count($this->failed),
            'failed_details' => array_map(fn ($r) => [
                'mata_kuliah' => $r['mk_nama'],
                'kelas'       => $r['kelas_kode'],
                'komponen'    => $r['komponen'],
                'pertemuan'   => $r['pertemuan_ke'],
            ], $this->failed),
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // DATA LOADING
    // ══════════════════════════════════════════════════════════════

    private function loadMasterData(): void
    {
        $blokId = $this->versi->blok_id;
        $psId   = $this->versi->program_studi_id; // null = global 5 prodi

        // Aturan waktu per hari
        foreach (AturanWaktu::where('is_aktif', true)->get() as $aw) {
            $this->aturanWaktu[$aw->hari] = $aw;
        }

        // Blokir waktu
        foreach (BlokirWaktu::all() as $bw) {
            $this->blokirWaktu[] = [
                'hari'     => $bw->hari,
                'mulai_m'  => $this->t2m($bw->jam_mulai),
                'selesai_m'=> $this->t2m($bw->jam_selesai),
            ];
        }

        // Aturan durasi per tipe
        foreach (AturanDurasi::all() as $ad) {
            $this->aturanDurasi[$ad->tipe] = $ad;
        }

        // Dosen aktif + kompetensi + ketidaktersediaan
        $this->dosens = Dosen::with(['mataKuliahs', 'ketidaktersediaan'])
            ->where('is_aktif', true)
            ->get()
            ->keyBy('id');

        // Ruangan aktif
        $this->ruangans = Ruangan::with(['laborans', 'programStudi'])
            ->where('is_aktif', true)
            ->get();

        // Laboran aktif + ruangan mereka + ketidaktersediaan
        $this->laborans = Laboran::with(['ruangans', 'ketidaktersediaan'])
            ->where('is_aktif', true)
            ->get()
            ->keyBy('id');

        // Mata kuliah blok + dosens (kompetensi)
        $this->mataKuliahs = MataKuliah::with(['dosens'])
            ->where('blok_id', $blokId)
            ->when($psId, fn ($q) => $q->where('program_studi_id', $psId))
            ->get()
            ->keyBy('id');

        // Kelas blok
        $this->kelass = Kelas::where('blok_id', $blokId)
            ->when($psId, fn ($q) => $q->where('program_studi_id', $psId))
            ->get()
            ->keyBy('id');

        // Init beban dosen
        foreach ($this->dosens as $d) {
            $this->dosenBeban[$d->id] = 0;
        }
    }

    private function preloadLockedSessions(): void
    {
        $locked = SesiJadwal::where('versi_jadwal_id', $this->versi->id)
            ->where('is_locked', true)
            ->get();

        foreach ($locked as $s) {
            $mulai = $this->t2m($s->jam_mulai);
            $akhir = $this->t2m($s->jam_selesai);
            $this->markOcc($s->dosen_id, $s->ruangan_id, $s->kelas_id, $s->laboran_id, $s->hari, $mulai, $akhir);

            if ($s->dosen_id && isset($this->dosens[$s->dosen_id])) {
                $sks = $this->mataKuliahs[$s->mata_kuliah_id]->sks ?? 0;
                $this->dosenBeban[$s->dosen_id] = ($this->dosenBeban[$s->dosen_id] ?? 0) + $sks;
            }

            $key = "{$s->mata_kuliah_id}_{$s->kelas_id}_{$s->komponen}";
            $this->sesiHari[$key][] = $s->hari;
        }
    }

    // ══════════════════════════════════════════════════════════════
    // BUILD SESSION REQUIREMENTS
    // ══════════════════════════════════════════════════════════════

    private function buildRequirements(): array
    {
        // Preload semua kombinasi locked (mkId_kelasId_komponen_pertemuanKe) dalam 1 query
        $lockedKeys = SesiJadwal::where('versi_jadwal_id', $this->versi->id)
            ->where('is_locked', true)
            ->get(['mata_kuliah_id', 'kelas_id', 'komponen', 'pertemuan_ke'])
            ->mapWithKeys(fn ($s) => [
                "{$s->mata_kuliah_id}_{$s->kelas_id}_{$s->komponen}_{$s->pertemuan_ke}" => true,
            ])
            ->all();

        $reqs = [];

        foreach ($this->mataKuliahs as $mk) {
            $eligibleDosens = $mk->dosens
                ->filter(fn ($d) => isset($this->dosens[$d->id]))
                ->sortBy('pivot.prioritas')
                ->values();

            $kelasProdi = $this->kelass->where('program_studi_id', $mk->program_studi_id);

            // ── TEORI (hanya jika tipe TEORI — bukan pure PRAKTIKUM) ──
            if ($mk->tipe === 'TEORI') {
                $durasi = $this->hitungDurasi($mk, 'TEORI');
                for ($p = 1; $p <= $mk->jumlah_pertemuan; $p++) {
                    foreach ($kelasProdi as $kelas) {
                        if (isset($lockedKeys["{$mk->id}_{$kelas->id}_TEORI_{$p}"])) continue;

                        $reqs[] = [
                            'mk_id'                  => $mk->id,
                            'mk_nama'                => $mk->nama,
                            'mk_tipe'                => $mk->tipe,
                            'kelas_id'               => $kelas->id,
                            'kelas_kode'             => $kelas->kode,
                            'jumlah_mahasiswa'       => $kelas->jumlah_mahasiswa,
                            'program_studi_id'       => $mk->program_studi_id,
                            'komponen'               => 'TEORI',
                            'pertemuan_ke'           => $p,
                            'durasi_m'               => $durasi,
                            'sks'                    => $mk->sks,
                            'butuh_lab_spesialisasi' => null,
                            'eligible_dosens'        => $eligibleDosens->all(),
                        ];
                    }
                }
            }

            // ── PRAKTIKUM (jika tipe PRAKTIKUM atau punya_komponen_praktikum) ──
            if ($mk->tipe === 'PRAKTIKUM' || $mk->punya_komponen_praktikum) {
                $durasi_p = $this->hitungDurasi($mk, 'PRAKTIKUM');
                for ($p = 1; $p <= $mk->jumlah_pertemuan; $p++) {
                    foreach ($kelasProdi as $kelas) {
                        if (isset($lockedKeys["{$mk->id}_{$kelas->id}_PRAKTIKUM_{$p}"])) continue;

                        $reqs[] = [
                            'mk_id'                  => $mk->id,
                            'mk_nama'                => $mk->nama,
                            'mk_tipe'                => $mk->tipe,
                            'kelas_id'               => $kelas->id,
                            'kelas_kode'             => $kelas->kode,
                            'jumlah_mahasiswa'       => $kelas->jumlah_mahasiswa,
                            'program_studi_id'       => $mk->program_studi_id,
                            'komponen'               => 'PRAKTIKUM',
                            'pertemuan_ke'           => $p,
                            'durasi_m'               => $durasi_p,
                            'sks'                    => $mk->sks,
                            'butuh_lab_spesialisasi' => $mk->butuh_lab_spesialisasi,
                            'eligible_dosens'        => $eligibleDosens->all(),
                        ];
                    }
                }
            }
        }

        return $reqs;
    }

    // ══════════════════════════════════════════════════════════════
    // SORT (most-constrained first)
    // ══════════════════════════════════════════════════════════════

    private function sortByDifficulty(array $reqs): array
    {
        usort($reqs, function ($a, $b) {
            // PRAKTIKUM dengan lab khusus paling sulit
            $scoreA = ($a['komponen'] === 'PRAKTIKUM' ? 2 : 0)
                    + ($a['butuh_lab_spesialisasi'] ? 2 : 0)
                    + (1 / (max(1, count($a['eligible_dosens']))));
            $scoreB = ($b['komponen'] === 'PRAKTIKUM' ? 2 : 0)
                    + ($b['butuh_lab_spesialisasi'] ? 2 : 0)
                    + (1 / (max(1, count($b['eligible_dosens']))));

            if ($scoreA !== $scoreB) return $scoreB <=> $scoreA;

            // Pertemuan_ke kecil dulu (HC-12)
            return $a['pertemuan_ke'] <=> $b['pertemuan_ke'];
        });

        return $reqs;
    }

    // ══════════════════════════════════════════════════════════════
    // PLACEMENT (greedy)
    // ══════════════════════════════════════════════════════════════

    private function placeOne(array $req): bool
    {
        $key = "{$req['mk_id']}_{$req['kelas_id']}_{$req['komponen']}";

        // SC-7: prioritaskan dosen dengan beban lebih rendah (secondary sort)
        $sortedDosens = collect($req['eligible_dosens'])
            ->sortBy([
                [fn ($d) => $d->pivot->prioritas ?? 99, 'asc'],
                [fn ($d) => $this->dosenBeban[$d->id] ?? 0, 'asc'],
            ])
            ->all();

        foreach (self::HARI_ORDER as $hari) {
            // HC-12: pertemuan > 1 harus hari yang belum dipakai
            if (in_array($hari, $this->sesiHari[$key] ?? [])) {
                continue;
            }

            if (! isset($this->aturanWaktu[$hari])) continue;

            $aw    = $this->aturanWaktu[$hari];
            $slots = $this->generateSlots($aw, $req['durasi_m']);

            foreach ($slots as [$mulai_m, $selesai_m]) {
                // HC-7 + HC-8
                if (! $this->isSlotValid($hari, $mulai_m, $selesai_m)) continue;

                // HC-3: kelas kosong
                if ($this->hasOcc($this->kelasOcc, $req['kelas_id'], $hari, $mulai_m, $selesai_m)) continue;

                // Coba tiap dosen yang kompeten (SC-7: beban rendah duluan)
                foreach ($sortedDosens as $dosen) {
                    // HC-1: dosen kosong
                    if ($this->hasOcc($this->dosenOcc, $dosen->id, $hari, $mulai_m, $selesai_m)) continue;

                    // HC-14: ketidaktersediaan dosen
                    if (! $this->isDosenAvailable($dosen, $hari, $mulai_m, $selesai_m)) continue;

                    // HC-10: beban maks
                    $bebanSekarang = $this->dosenBeban[$dosen->id] ?? 0;
                    if ($bebanSekarang + $req['sks'] > $dosen->beban_sks_maks) continue;

                    // Cari ruangan yang cocok
                    $ruangan = $this->findRuangan(
                        $req['komponen'],
                        $req['butuh_lab_spesialisasi'],
                        $req['jumlah_mahasiswa'],
                        $req['program_studi_id'],
                        $hari, $mulai_m, $selesai_m
                    );

                    if (! $ruangan) continue;

                    // Cari laboran untuk praktikum
                    $laboranId = null;
                    if ($req['komponen'] === 'PRAKTIKUM') {
                        $laboran = $this->findLaboran($ruangan, $hari, $mulai_m, $selesai_m);
                        if (! $laboran) continue;
                        $laboranId = $laboran->id;
                    }

                    // ── TEMPATKAN ─────────────────────────────
                    $this->markOcc($dosen->id, $ruangan->id, $req['kelas_id'], $laboranId, $hari, $mulai_m, $selesai_m);
                    $this->dosenBeban[$dosen->id] = ($this->dosenBeban[$dosen->id] ?? 0) + $req['sks'];
                    $this->sesiHari[$key][]        = $hari;

                    $this->placed[] = [
                        'versi_jadwal_id' => $this->versi->id,
                        'blok_id'         => $this->versi->blok_id,
                        'mata_kuliah_id'  => $req['mk_id'],
                        'komponen'        => $req['komponen'],
                        'kelas_id'        => $req['kelas_id'],
                        'dosen_id'        => $dosen->id,
                        'laboran_id'      => $laboranId,
                        'ruangan_id'      => $ruangan->id,
                        'hari'            => $hari,
                        'jam_mulai'       => $this->m2t($mulai_m),
                        'jam_selesai'     => $this->m2t($selesai_m),
                        'pertemuan_ke'    => $req['pertemuan_ke'],
                        'is_locked'       => false,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ];

                    return true;
                }
            }
        }

        return false;
    }

    // ══════════════════════════════════════════════════════════════
    // HELPER: ruangan & laboran
    // ══════════════════════════════════════════════════════════════

    private function findRuangan(string $komponen, ?string $labSpec, int $kapMin, int $psId, string $hari, int $mulai_m, int $selesai_m): ?Ruangan
    {
        foreach ($this->ruangans as $r) {
            // HC-5: tipe ruang cocok
            if ($komponen === 'TEORI' && $r->tipe !== 'KELAS') continue;
            if ($komponen === 'PRAKTIKUM' && $r->tipe !== 'LAB') continue;

            // HC-5: lab spesialisasi cocok
            if ($labSpec && $r->lab_spesialisasi !== $labSpec) continue;

            // HC-6: kapasitas
            if ($r->kapasitas < $kapMin) continue;

            // HC-15: eksklusif prodi
            if ($r->is_eksklusif && $r->program_studi_id && $r->program_studi_id !== $psId) continue;

            // HC-2: ruangan kosong
            if ($this->hasOcc($this->ruanganOcc, $r->id, $hari, $mulai_m, $selesai_m)) continue;

            return $r;
        }

        return null;
    }

    private function findLaboran(Ruangan $ruangan, string $hari, int $mulai_m, int $selesai_m): ?Laboran
    {
        foreach ($ruangan->laborans as $laboran) {
            if (! isset($this->laborans[$laboran->id])) continue;

            $l = $this->laborans[$laboran->id];

            // HC-4: laboran kosong
            if ($this->hasOcc($this->laboranOcc, $l->id, $hari, $mulai_m, $selesai_m)) continue;

            // HC-14: ketidaktersediaan laboran
            foreach ($l->ketidaktersediaan as $kt) {
                if ($kt->hari !== $hari) continue;
                $ktMulai  = $this->t2m($kt->jam_mulai);
                $ktAkhir  = $this->t2m($kt->jam_selesai);
                if ($this->overlap($mulai_m, $selesai_m, $ktMulai, $ktAkhir)) {
                    continue 2;
                }
            }

            return $l;
        }

        return null;
    }

    // ══════════════════════════════════════════════════════════════
    // HARD CONSTRAINT CHECKERS
    // ══════════════════════════════════════════════════════════════

    private function isSlotValid(string $hari, int $mulai_m, int $selesai_m): bool
    {
        $aw = $this->aturanWaktu[$hari] ?? null;
        if (! $aw) return false;

        // HC-7: dalam jam operasional
        if ($mulai_m < $this->t2m($aw->jam_buka)) return false;
        if ($selesai_m > $this->t2m($aw->jam_tutup)) return false;

        // HC-8: tidak menabrak blokir waktu
        foreach ($this->blokirWaktu as $bw) {
            if ($bw['hari'] !== $hari) continue;
            if ($this->overlap($mulai_m, $selesai_m, $bw['mulai_m'], $bw['selesai_m'])) return false;
        }

        return true;
    }

    private function isDosenAvailable(Dosen $dosen, string $hari, int $mulai_m, int $selesai_m): bool
    {
        foreach ($dosen->ketidaktersediaan as $kt) {
            if ($kt->hari !== $hari) continue;
            $ktM = $this->t2m($kt->jam_mulai);
            $ktA = $this->t2m($kt->jam_selesai);
            if ($this->overlap($mulai_m, $selesai_m, $ktM, $ktA)) return false;
        }
        return true;
    }

    // ══════════════════════════════════════════════════════════════
    // OCCUPATION INDEX
    // ══════════════════════════════════════════════════════════════

    private function markOcc(?int $dosenId, ?int $ruanganId, ?int $kelasId, ?int $laboranId, string $hari, int $mulai_m, int $selesai_m): void
    {
        $slot = [$mulai_m, $selesai_m];
        if ($dosenId)   $this->dosenOcc[$dosenId][$hari][]   = $slot;
        if ($ruanganId) $this->ruanganOcc[$ruanganId][$hari][] = $slot;
        if ($kelasId)   $this->kelasOcc[$kelasId][$hari][]   = $slot;
        if ($laboranId) $this->laboranOcc[$laboranId][$hari][] = $slot;
    }

    private function hasOcc(array &$occ, int $id, string $hari, int $mulai_m, int $selesai_m): bool
    {
        foreach ($occ[$id][$hari] ?? [] as [$a, $b]) {
            if ($this->overlap($mulai_m, $selesai_m, $a, $b)) return true;
        }
        return false;
    }

    // ══════════════════════════════════════════════════════════════
    // SLOT GENERATION
    // ══════════════════════════════════════════════════════════════

    private function generateSlots(AturanWaktu $aw, int $durasi_m): array
    {
        $gran   = $aw->granularitas_menit;
        $mulai  = $this->t2m($aw->jam_buka);
        $tutup  = $this->t2m($aw->jam_tutup);
        $slots  = [];

        for ($start = $mulai; $start + $durasi_m <= $tutup; $start += $gran) {
            $slots[] = [$start, $start + $durasi_m];
        }

        return $slots;
    }

    // ══════════════════════════════════════════════════════════════
    // DURASI (HC-9)
    // ══════════════════════════════════════════════════════════════

    private function hitungDurasi(MataKuliah $mk, string $komponen): int
    {
        // Override per matkul
        if ($mk->durasi_menit) {
            return (int) $mk->durasi_menit;
        }

        $tipe   = ($komponen === 'PRAKTIKUM') ? 'PRAKTIKUM' : 'TEORI';
        $aturan = $this->aturanDurasi[$tipe] ?? null;

        if (! $aturan) {
            return $mk->sks * ($komponen === 'PRAKTIKUM' ? 100 : 50);
        }

        $raw   = $mk->sks * $aturan->menit_per_sks;
        $gran  = $aturan->pembulatan_menit;

        return (int) ceil($raw / $gran) * $gran;
    }

    // ══════════════════════════════════════════════════════════════
    // SAVE TO DATABASE
    // ══════════════════════════════════════════════════════════════

    private function savePlaced(): void
    {
        // Hapus semua sesi yang tidak terkunci dulu
        SesiJadwal::where('versi_jadwal_id', $this->versi->id)
            ->where('is_locked', false)
            ->delete();

        // Insert batch
        foreach (array_chunk($this->placed, 100) as $chunk) {
            SesiJadwal::insert($chunk);
        }

        // Update skor (SC-1: hitung gap)
        $skor = $this->hitungSkor();
        $this->versi->update([
            'skor_jam_kosong'    => $skor,
            'generated_at'       => now(),
            'infeasible_details' => count($this->failed) > 0 ? array_map(fn ($r) => [
                'mata_kuliah' => $r['mk_nama'],
                'kelas'       => $r['kelas_kode'],
                'komponen'    => $r['komponen'],
                'pertemuan'   => $r['pertemuan_ke'],
            ], $this->failed) : null,
            'catatan'            => count($this->failed) === 0
                ? 'Generate berhasil: ' . count($this->placed) . ' sesi terjadwal.'
                : 'Generate selesai dengan ' . count($this->failed) . ' sesi gagal. Periksa matriks kompetensi dan ketersediaan ruangan/dosen.',
        ]);
    }

    private function hitungSkor(): float
    {
        if (empty($this->placed)) return 0.0;

        // SC-1: rata-rata gap per kelas per hari
        $gapTotal = 0;
        $count    = 0;

        $byKelasHari = [];
        foreach ($this->placed as $s) {
            $byKelasHari[$s['kelas_id']][$s['hari']][] = [$s['jam_mulai'], $s['jam_selesai']];
        }

        foreach ($byKelasHari as $kelasId => $hariMap) {
            foreach ($hariMap as $hari => $sesis) {
                usort($sesis, fn ($a, $b) => strcmp($a[0], $b[0]));
                for ($i = 1; $i < count($sesis); $i++) {
                    $gapMenit = $this->t2m($sesis[$i][0]) - $this->t2m($sesis[$i - 1][1]);
                    if ($gapMenit > 0) $gapTotal += $gapMenit;
                }
                $count++;
            }
        }

        return $count > 0 ? round($gapTotal / $count, 1) : 0.0;
    }

    // ══════════════════════════════════════════════════════════════
    // UTILITIES
    // ══════════════════════════════════════════════════════════════

    private function t2m(string $time): int
    {
        $parts = explode(':', $time);
        return (int)$parts[0] * 60 + (int)$parts[1];
    }

    private function m2t(int $minutes): string
    {
        return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
    }

    private function overlap(int $aStart, int $aEnd, int $bStart, int $bEnd): bool
    {
        return $aStart < $bEnd && $aEnd > $bStart;
    }
}
