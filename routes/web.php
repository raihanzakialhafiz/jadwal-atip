<?php

use App\Http\Controllers\BlokController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\GedungController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KetidaktersediaanController;
use App\Models\KetidaktersediaanDosen;
use App\Models\KetidaktersediaanLaboran;
use App\Http\Controllers\LaboranController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\MatriksKompetensiController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\ProgramStudiController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\SesiJadwalController;
use App\Http\Controllers\TahunAkademikController;
use App\Http\Controllers\VersiJadwalController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ProfileController;
use App\Models\AturanDurasi;
use App\Models\AturanWaktu;
use App\Models\BlokirWaktu;
use App\Models\Blok;
use App\Models\Dosen;
use App\Models\Gedung;
use App\Models\Kelas;
use App\Models\Laboran;
use App\Models\MataKuliah;
use App\Models\PengaturanBobot;
use App\Models\PengaturanDokumen;
use App\Models\ProgramStudi;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\SesiJadwal;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Models\VersiJadwal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// ============================================================
// HALAMAN PUBLIK (tanpa auth) — FR-11
// ============================================================
Route::get('/', function () {
    return redirect()->route('jadwal.publik');
})->name('home');

Route::get('/jadwal', function () {
    $f = request()->only(['program_studi_id', 'tahun_akademik_id', 'semester_id', 'blok_id', 'semester_kelas']);

    $semesters = !empty($f['tahun_akademik_id'])
        ? Semester::where('tahun_akademik_id', $f['tahun_akademik_id'])->get()
        : collect();

    $bloks = !empty($f['semester_id'])
        ? Blok::where('semester_id', $f['semester_id'])->get()
        : collect();

    $jadwal = collect();
    if (!empty($f['blok_id'])) {
        $versi = VersiJadwal::where('blok_id', $f['blok_id'])
            ->where('status', 'TERBIT')
            ->when(!empty($f['program_studi_id']), fn ($q) => $q->where('program_studi_id', $f['program_studi_id']))
            ->first();

        if ($versi) {
            // Convert semester_kelas (1,3,5,7 / 2,4,6,8) → tingkat (I, II, III, IV)
            $tingkat = null;
            if (!empty($f['semester_kelas']) && !empty($f['semester_id'])) {
                $semJenis = Semester::find($f['semester_id'])?->jenis ?? 'GANJIL';
                $sk  = (int) $f['semester_kelas'];
                $idx = $semJenis === 'GANJIL' ? (int) (($sk - 1) / 2) : (int) ($sk / 2 - 1);
                $tingkat = ['I', 'II', 'III', 'IV'][$idx] ?? null;
            }

            $jadwal = SesiJadwal::with(['mataKuliah', 'kelas', 'dosen', 'laboran', 'ruangan'])
                ->where('versi_jadwal_id', $versi->id)
                ->when($tingkat, fn ($q) => $q->whereHas('kelas', fn ($q2) => $q2->where('tingkat', $tingkat)))
                ->orderBy('hari')->orderBy('jam_mulai')
                ->get();
        }
    }

    return Inertia::render('Public/Jadwal', [
        'programStudis'  => ProgramStudi::orderBy('kode')->get(),
        'tahunAkademiks' => TahunAkademik::orderByDesc('tahun')->get(),
        'semesters'      => $semesters,
        'bloks'          => $bloks,
        'jadwal'         => $jadwal,
        'filters'        => array_merge(
            ['program_studi_id' => '', 'tahun_akademik_id' => '', 'semester_id' => '', 'blok_id' => '', 'semester_kelas' => ''],
            $f
        ),
    ]);
})->name('jadwal.publik');

// ============================================================
// AUTH & PROFIL (Breeze)
// ============================================================
Route::get('/login-redirect', fn () => redirect()->route('login'))->name('login-redirect');

Route::get('/dashboard', function () {
    $user = auth()->user()->load('programStudi');
    $role = $user->role;

    if ($role === 'admin') {
        $stats = [
            'jumlah_prodi'   => ProgramStudi::count(),
            'jumlah_dosen'   => Dosen::where('is_aktif', true)->count(),
            'jumlah_ruangan' => Ruangan::where('is_aktif', true)->count(),
            'jumlah_kelas'   => Kelas::count(),
        ];
    } elseif ($role === 'kaprodi') {
        $psId  = $user->program_studi_id;
        $blokAktifId = Blok::where('is_aktif', true)->value('id');
        $stats = [
            'jumlah_matkul'  => MataKuliah::where('program_studi_id', $psId)->count(),
            'jumlah_kelas'   => Kelas::where('program_studi_id', $psId)->count(),
            'jumlah_sesi'    => $blokAktifId
                ? SesiJadwal::whereHas('versiJadwal', fn ($q) => $q->where('program_studi_id', $psId))->count()
                : 0,
            'jumlah_konflik' => 0,
        ];
    } else {
        $stats = [
            'draft'       => VersiJadwal::where('status', 'DRAFT')->count(),
            'tervalidasi' => VersiJadwal::where('status', 'TERVALIDASI')->count(),
            'terbit'      => VersiJadwal::where('status', 'TERBIT')->count(),
            'total'       => VersiJadwal::count(),
        ];
    }

    return Inertia::render('Dashboard', [
        'stats'        => $stats,
        'recentJadwal' => VersiJadwal::with(['blok.semester.tahunAkademik', 'programStudi'])
            ->latest()->take(5)->get(),
        'blokAktif'    => Blok::where('is_aktif', true)->with('semester.tahunAkademik')->first(),
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ============================================================
// AREA TERPROTEKSI SIPENJAD
// ============================================================
Route::middleware(['auth', 'verified'])->group(function () {

    // ── PROGRAM STUDI ─────────────────────────────────────────────
    Route::get('/program-studi', function () {
        return Inertia::render('MasterData/ProgramStudi/Index', [
            'programStudis' => ProgramStudi::withCount('kelas')->get(),
            'jenjangList'   => [],
        ]);
    })->name('program-studi.index');
    Route::post('/program-studi', [ProgramStudiController::class, 'store'])->name('program-studi.store');
    Route::put('/program-studi/{id}', [ProgramStudiController::class, 'update'])->name('program-studi.update');
    Route::delete('/program-studi/{id}', [ProgramStudiController::class, 'destroy'])->name('program-studi.destroy');

    // ── DOSEN ─────────────────────────────────────────────────────
    Route::get('/dosen', function () {
        $user   = auth()->user();
        $psId   = $user->role === 'kaprodi' ? $user->program_studi_id : null;

        $dosens = Dosen::with(['programStudi', 'mataKuliahs.programStudi'])
            ->when($psId, fn ($q) => $q->where('program_studi_id', $psId))
            ->orderBy('nama')->get();

        $ktMap = KetidaktersediaanDosen::whereIn('dosen_id', $dosens->pluck('id'))
            ->orderBy('hari')->orderBy('jam_mulai')
            ->get()
            ->groupBy('dosen_id');

        $dosens = $dosens->map(fn ($d) => array_merge($d->toArray(), [
            'ketidaktersediaan' => $ktMap->get($d->id, collect())->values(),
            'mata_kuliahs'      => $d->mataKuliahs->map(fn ($mk) => [
                'id'            => $mk->id,
                'kode'          => $mk->kode,
                'nama'          => $mk->nama,
                'sks'           => $mk->sks,
                'program_studi' => $mk->programStudi ? ['kode' => $mk->programStudi->kode] : null,
                'pivot'         => ['prioritas' => $mk->pivot->prioritas ?? 1],
            ])->values(),
        ]));

        return Inertia::render('MasterData/Dosen/Index', [
            'dosens'            => $dosens,
            'programStudis'     => $psId
                ? ProgramStudi::where('id', $psId)->get()
                : ProgramStudi::orderBy('kode')->get(),
            'mataKuliahOptions' => MataKuliah::with('programStudi')
                ->when($psId, fn ($q) => $q->where('program_studi_id', $psId))
                ->orderBy('nama')
                ->get(['id', 'kode', 'nama', 'sks', 'program_studi_id']),
            'isKaprodi'         => $user->role === 'kaprodi',
            'myProdiId'         => $psId,
        ]);
    })->name('dosen.index');
    Route::post('/dosen', [DosenController::class, 'store'])->name('dosen.store');
    Route::put('/dosen/{id}', [DosenController::class, 'update'])->name('dosen.update');
    Route::delete('/dosen/{id}', [DosenController::class, 'destroy'])->name('dosen.destroy');
    Route::get('/dosen/{id}/kompetensi', fn () => redirect()->route('matriks-kompetensi.index'))->name('dosen.kompetensi');

    // ── LABORAN ───────────────────────────────────────────────────
    Route::get('/laboran', function () {
        $laborans = Laboran::with('ruangans')->orderBy('nama')->get();
        $ktMap    = KetidaktersediaanLaboran::whereIn('laboran_id', $laborans->pluck('id'))
            ->orderBy('hari')->orderBy('jam_mulai')
            ->get()
            ->groupBy('laboran_id');
        $laborans = $laborans->map(fn ($l) => array_merge($l->toArray(), [
            'ketidaktersediaan' => $ktMap->get($l->id, collect())->values(),
        ]));
        return Inertia::render('MasterData/Laboran/Index', [
            'laborans' => $laborans,
        ]);
    })->name('laboran.index');
    Route::post('/laboran', [LaboranController::class, 'store'])->name('laboran.store');
    Route::put('/laboran/{id}', [LaboranController::class, 'update'])->name('laboran.update');
    Route::delete('/laboran/{id}', [LaboranController::class, 'destroy'])->name('laboran.destroy');

    // ── KETIDAKTERSEDIAAN ─────────────────────────────────────────
    Route::post('/ketidaktersediaan', [KetidaktersediaanController::class, 'store'])->name('ketidaktersediaan.store');
    Route::delete('/ketidaktersediaan-dosen/{id}',   [KetidaktersediaanController::class, 'destroyDosen'])->name('ketidaktersediaan-dosen.destroy');
    Route::delete('/ketidaktersediaan-laboran/{id}', [KetidaktersediaanController::class, 'destroyLaboran'])->name('ketidaktersediaan-laboran.destroy');

    // ── GEDUNG ────────────────────────────────────────────────────
    Route::get('/gedung', function () {
        return Inertia::render('MasterData/Gedung/Index', [
            'gedungs'       => Gedung::with('programStudi')->withCount('ruangan')->orderBy('kode')->get(),
            'programStudis' => ProgramStudi::orderBy('kode')->get(),
        ]);
    })->name('gedung.index');
    Route::post('/gedung', [GedungController::class, 'store'])->name('gedung.store');
    Route::put('/gedung/{id}', [GedungController::class, 'update'])->name('gedung.update');
    Route::delete('/gedung/{id}', [GedungController::class, 'destroy'])->name('gedung.destroy');

    // ── RUANGAN ───────────────────────────────────────────────────
    Route::get('/ruangan', function () {
        return Inertia::render('MasterData/Ruangan/Index', [
            'ruangans'         => Ruangan::with(['gedung', 'programStudi'])->orderBy('kode')->get(),
            'gedungs'          => Gedung::orderBy('kode')->get(),
            'programStudis'    => ProgramStudi::orderBy('kode')->get(),
            'spesialisasiLabs' => [],
        ]);
    })->name('ruangan.index');
    Route::post('/ruangan', [RuanganController::class, 'store'])->name('ruangan.store');
    Route::put('/ruangan/{id}', [RuanganController::class, 'update'])->name('ruangan.update');
    Route::delete('/ruangan/{id}', [RuanganController::class, 'destroy'])->name('ruangan.destroy');

    // ── MATA KULIAH ───────────────────────────────────────────────
    Route::get('/mata-kuliah', function () {
        return Inertia::render('MasterData/MataKuliah/Index', [
            'mataKuliahs'     => MataKuliah::with(['programStudi', 'blok.semester.tahunAkademik'])
                ->orderBy('kode')->get(),
            'programStudis'   => ProgramStudi::orderBy('kode')->get(),
            'bloks'           => Blok::with('semester.tahunAkademik')->get(),
            'spesialisasiLabs'=> [],
        ]);
    })->name('mata-kuliah.index');
    Route::post('/mata-kuliah', [MataKuliahController::class, 'store'])->name('mata-kuliah.store');
    Route::put('/mata-kuliah/{id}', [MataKuliahController::class, 'update'])->name('mata-kuliah.update');
    Route::delete('/mata-kuliah/{id}', [MataKuliahController::class, 'destroy'])->name('mata-kuliah.destroy');

    // ── KELAS / ROMBEL ────────────────────────────────────────────
    Route::get('/kelas', function () {
        return Inertia::render('MasterData/Kelas/Index', [
            'kelass'        => Kelas::with(['programStudi', 'blok.semester.tahunAkademik'])
                ->orderBy('program_studi_id')->orderBy('tingkat')->orderBy('paralel')->get(),
            'programStudis' => ProgramStudi::orderBy('kode')->get(),
            'bloks'         => Blok::with('semester.tahunAkademik')->get(),
        ]);
    })->name('kelas.index');
    Route::post('/kelas', [KelasController::class, 'store'])->name('kelas.store');
    Route::post('/kelas/duplikasi', [KelasController::class, 'duplikasi'])->name('kelas.duplikasi');
    Route::put('/kelas/{id}', [KelasController::class, 'update'])->name('kelas.update');
    Route::delete('/kelas/{id}', [KelasController::class, 'destroy'])->name('kelas.destroy');

    // ── MATRIKS KOMPETENSI ────────────────────────────────────────
    Route::get('/matriks-kompetensi', function () {
        $f = request()->only(['program_studi_id']);
        return Inertia::render('MasterData/MatriksKompetensi/Index', [
            'mataKuliahs'   => MataKuliah::with(['programStudi', 'dosens.programStudi'])
                ->when(!empty($f['program_studi_id']), fn ($q) => $q->where('program_studi_id', $f['program_studi_id']))
                ->orderBy('program_studi_id')->orderBy('nama')->get(),
            'dosens'        => Dosen::with('programStudi')->where('is_aktif', true)->orderBy('nama')->get(),
            'programStudis' => ProgramStudi::orderBy('kode')->get(),
            'filters'       => array_merge(['program_studi_id' => ''], $f),
        ]);
    })->name('matriks-kompetensi.index');
    Route::post('/matriks-kompetensi', [MatriksKompetensiController::class, 'store'])->name('matriks-kompetensi.store');
    Route::delete('/matriks-kompetensi/{dosen}/{mata_kuliah}', [MatriksKompetensiController::class, 'destroy'])->name('matriks-kompetensi.destroy');

    // ── TAHUN AKADEMIK ────────────────────────────────────────────
    Route::get('/tahun-akademik', function () {
        return Inertia::render('Akademik/TahunAkademik/Index', [
            'tahunAkademiks' => TahunAkademik::withCount('semesters')->orderByDesc('tahun')->get(),
        ]);
    })->name('tahun-akademik.index');
    Route::post('/tahun-akademik', [TahunAkademikController::class, 'store'])->name('tahun-akademik.store');
    Route::put('/tahun-akademik/{id}', [TahunAkademikController::class, 'update'])->name('tahun-akademik.update');
    Route::delete('/tahun-akademik/{id}', [TahunAkademikController::class, 'destroy'])->name('tahun-akademik.destroy');
    Route::patch('/tahun-akademik/{id}/aktif', [TahunAkademikController::class, 'aktif'])->name('tahun-akademik.aktif');

    // ── SEMESTER & BLOK ───────────────────────────────────────────
    Route::get('/blok', function () {
        return Inertia::render('Akademik/Blok/Index', [
            'bloks'          => Blok::with('semester.tahunAkademik')
                ->orderByDesc('id')->get(),
            'tahunAkademiks' => TahunAkademik::orderByDesc('tahun')->get(),
            'semesters'      => Semester::with('tahunAkademik')->get(),
        ]);
    })->name('blok.index');
    Route::post('/blok', [BlokController::class, 'store'])->name('blok.store');
    Route::put('/blok/{id}', [BlokController::class, 'update'])->name('blok.update');
    Route::delete('/blok/{id}', [BlokController::class, 'destroy'])->name('blok.destroy');
    Route::patch('/blok/{id}/aktif', [BlokController::class, 'aktif'])->name('blok.aktif');

    // ── PENGATURAN — tiap sub-menu punya tab aktif sendiri ──────────
    $pengaturanData = fn (string $tab) => [
        'activeTab'         => $tab,
        'aturanWaktu'       => AturanWaktu::orderByRaw("FIELD(hari,'SENIN','SELASA','RABU','KAMIS','JUMAT')")->get(),
        'blokirWaktu'       => BlokirWaktu::orderBy('hari')->orderBy('jam_mulai')->get(),
        'aturanDurasi'      => AturanDurasi::all(),
        'pengaturanDokumen' => PengaturanDokumen::first(),
        'pengaturanBobot'   => PengaturanBobot::orderBy('kode_constraint')->get(),
    ];

    Route::get('/pengaturan',                    fn () => Inertia::render('Pengaturan/Index', $pengaturanData('aturan-waktu')))->name('aturan-waktu.index');
    Route::get('/pengaturan/aturan-durasi',      fn () => Inertia::render('Pengaturan/Index', $pengaturanData('aturan-durasi')))->name('aturan-durasi.index');
    Route::get('/pengaturan/pengaturan-dokumen', fn () => Inertia::render('Pengaturan/Index', $pengaturanData('pengaturan-dokumen')))->name('pengaturan-dokumen.index');
    Route::get('/pengaturan/pengaturan-bobot',   fn () => Inertia::render('Pengaturan/Index', $pengaturanData('pengaturan-bobot')))->name('pengaturan-bobot.index');

    Route::put('/aturan-waktu/{id}', [PengaturanController::class, 'updateAturanWaktu'])->name('aturan-waktu.update');
    Route::post('/blokir-waktu', [PengaturanController::class, 'storeBlokirWaktu'])->name('blokir-waktu.store');
    Route::delete('/blokir-waktu/{id}', [PengaturanController::class, 'destroyBlokirWaktu'])->name('blokir-waktu.destroy');
    Route::put('/aturan-durasi/{id}', [PengaturanController::class, 'updateAturanDurasi'])->name('aturan-durasi.update');
    Route::post('/pengaturan-dokumen', [PengaturanController::class, 'updateDokumen'])->name('pengaturan-dokumen.update');
    Route::put('/pengaturan-bobot/{id}', [PengaturanController::class, 'updateBobot'])->name('pengaturan-bobot.update');

    // ── JADWAL (Index + Generate) ─────────────────────────────────
    Route::get('/jadwal-kuliah', function () {
        $f = request()->only(['versi_jadwal_id', 'view', 'filter_id']);
        $f = array_merge(['versi_jadwal_id' => '', 'view' => 'kelas', 'filter_id' => ''], $f);

        $sesiJadwals = collect();
        if (!empty($f['versi_jadwal_id'])) {
            $sesiJadwals = SesiJadwal::with(['mataKuliah', 'kelas.programStudi', 'dosen', 'laboran', 'ruangan'])
                ->where('versi_jadwal_id', $f['versi_jadwal_id'])
                ->orderBy('hari')->orderBy('jam_mulai')
                ->get();
        }

        return Inertia::render('Jadwal/Index', [
            'versiJadwals'  => VersiJadwal::with(['blok.semester.tahunAkademik', 'programStudi'])
                ->orderByDesc('created_at')->get(),
            'bloks'         => Blok::with('semester.tahunAkademik')->get(),
            'programStudis' => ProgramStudi::orderBy('kode')->get(),
            'sesiJadwals'   => $sesiJadwals,
            'filters'       => $f,
            // Untuk edit modal FR-7
            'dosens'        => Dosen::with('mataKuliahs:id')->where('is_aktif', true)->orderBy('nama')->get(['id', 'nama', 'gelar']),
            'ruangans'      => Ruangan::where('is_aktif', true)->orderBy('kode')->get(['id', 'kode', 'tipe', 'kapasitas', 'lab_spesialisasi', 'program_studi_id', 'is_eksklusif']),
            'laborans'      => Laboran::with('ruangans:id')->where('is_aktif', true)->orderBy('nama')->get(['id', 'nama']),
        ]);
    })->name('jadwal.index');

    Route::get('/jadwal-kuliah/generate', function () {
        abort_unless(in_array(auth()->user()?->role, ['admin', 'kaprodi']), 403, 'Fitur Generate Jadwal hanya dapat diakses oleh Admin Sistem atau Kaprodi.');

        $blokAktif   = Blok::where('is_aktif', true)->with('semester.tahunAkademik')->first();
        $selectedId  = request()->query('blok_id') ?: $blokAktif?->id;
        $selectedBlok = $selectedId
            ? Blok::with('semester.tahunAkademik')->find($selectedId)
            : $blokAktif;

        $prereqs = [
            'jumlah_prodi'      => ProgramStudi::count(),
            'jumlah_dosen'      => Dosen::where('is_aktif', true)->count(),
            'jumlah_ruangan'    => Ruangan::where('is_aktif', true)->count(),
            'jumlah_matkul'     => $selectedId ? MataKuliah::where('blok_id', $selectedId)->count() : 0,
            'jumlah_kelas'      => $selectedId ? Kelas::where('blok_id', $selectedId)->count() : 0,
            'jumlah_kompetensi' => DB::table('matriks_kompetensi')->count(),
            'aturan_waktu_ok'   => AturanWaktu::where('is_aktif', true)->exists(),
            'aturan_durasi_ok'  => AturanDurasi::count() >= 2,
        ];

        $riwayat = VersiJadwal::with(['blok.semester.tahunAkademik', 'programStudi'])
            ->when($selectedId, fn ($q) => $q->where('blok_id', $selectedId))
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        return Inertia::render('Jadwal/Generate', [
            'bloks'         => Blok::with('semester.tahunAkademik')->orderByDesc('is_aktif')->orderBy('nomor')->get(),
            'programStudis' => ProgramStudi::orderBy('kode')->get(),
            'blokAktif'     => $blokAktif,
            'selectedBlok'  => $selectedBlok,
            'prereqs'       => $prereqs,
            'riwayat'       => $riwayat,
        ]);
    })->name('jadwal.generate');

    Route::post('/jadwal-kuliah', [VersiJadwalController::class, 'store'])->name('jadwal.store');
    Route::patch('/jadwal-kuliah/{id}/sahkan', [VersiJadwalController::class, 'sahkan'])->name('jadwal.sahkan');
    Route::patch('/jadwal-kuliah/{id}/terbitkan', [VersiJadwalController::class, 'terbitkan'])->name('jadwal.terbitkan');
    Route::patch('/jadwal-kuliah/{id}/regenerasi', [VersiJadwalController::class, 'regenerasi'])->name('jadwal.regenerasi');
    Route::delete('/jadwal-kuliah/{id}', [VersiJadwalController::class, 'destroy'])->name('jadwal.destroy');
    Route::post('/jadwal-kuliah/sesi/cek-konflik', [SesiJadwalController::class, 'cekKonflik'])->name('jadwal.sesi.cek-konflik');
    Route::patch('/jadwal-kuliah/sesi/{id}/lock', [SesiJadwalController::class, 'lock'])->name('jadwal.sesi.lock');
    Route::patch('/jadwal-kuliah/sesi/{id}/unlock', [SesiJadwalController::class, 'unlock'])->name('jadwal.sesi.unlock');
    Route::put('/jadwal-kuliah/sesi/{id}', [SesiJadwalController::class, 'update'])->name('jadwal.sesi.update');
    Route::get('/jadwal-kuliah/{id}/export/pdf',   [ExportController::class, 'jadwalPdf'])->name('jadwal.export.pdf');
    Route::get('/jadwal-kuliah/{id}/export/excel', [ExportController::class, 'jadwalExcel'])->name('jadwal.export.excel');

    // ── PENGGUNA ──────────────────────────────────────────────────
    Route::get('/pengguna', function () {
        $users = User::with('programStudi')->orderBy('role')->orderBy('name')->get()
            ->map(function ($u) {
                // Normalize ke bentuk array agar Vue page (program_studis plural) bekerja
                // di schema v1 (belongsTo) maupun v2 (belongsToMany)
                $ps = $u->programStudi;
                $u->program_studis = $ps ? [$ps] : [];
                return $u;
            });
        return Inertia::render('Pengguna/Index', [
            'users'         => $users,
            'programStudis' => ProgramStudi::orderBy('kode')->get(),
        ]);
    })->name('pengguna.index');
    Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
    Route::put('/pengguna/{id}', [PenggunaController::class, 'update'])->name('pengguna.update');
    Route::delete('/pengguna/{id}', [PenggunaController::class, 'destroy'])->name('pengguna.destroy');
});

require __DIR__.'/auth.php';
