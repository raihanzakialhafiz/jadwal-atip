<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $this->truncateAll();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $now = Carbon::now();

        // =====================================================================
        // 1. PROGRAM STUDI
        // =====================================================================
        $prodiIds = [];
        $prodiData = [
            ['kode' => 'AK',    'nama' => 'Analisis Kimia',                                         'jenjang' => 'D3'],
            ['kode' => 'MLIA',  'nama' => 'Manajemen Logistik Industri Agro',                       'jenjang' => 'D3'],
            ['kode' => 'TIA',   'nama' => 'Teknik Industri Agro',                                   'jenjang' => 'D3'],
            ['kode' => 'TKBN',  'nama' => 'Teknik Kimia Bahan Nabati',                              'jenjang' => 'D3'],
            ['kode' => 'TRBET', 'nama' => 'Teknologi Rekayasa Bioproses Energi Terbarukan',         'jenjang' => 'D4'],
        ];
        foreach ($prodiData as $p) {
            $prodiIds[$p['kode']] = DB::table('program_studi')->insertGetId(
                array_merge($p, ['created_at' => $now, 'updated_at' => $now])
            );
        }
        $this->command->info('✔ Program Studi (5)');

        // =====================================================================
        // 2. USERS
        // =====================================================================
        DB::table('users')->insert([
            [
                'name'              => 'Admin Sistem',
                'email'             => 'admin@sipenjad.ac.id',
                'email_verified_at' => $now,
                'password'          => Hash::make('password123'),
                'role'              => 'admin',
                'program_studi_id'  => null,
                'created_at'        => $now, 'updated_at' => $now,
            ],
            [
                'name'              => 'Kaprodi MLIA',
                'email'             => 'kaprodi.mlia@sipenjad.ac.id',
                'email_verified_at' => $now,
                'password'          => Hash::make('password123'),
                'role'              => 'kaprodi',
                'program_studi_id'  => $prodiIds['MLIA'],
                'created_at'        => $now, 'updated_at' => $now,
            ],
            [
                'name'              => 'Kaprodi TIA',
                'email'             => 'kaprodi.tia@sipenjad.ac.id',
                'email_verified_at' => $now,
                'password'          => Hash::make('password123'),
                'role'              => 'kaprodi',
                'program_studi_id'  => $prodiIds['TIA'],
                'created_at'        => $now, 'updated_at' => $now,
            ],
            [
                'name'              => 'Validator Jadwal',
                'email'             => 'validator@sipenjad.ac.id',
                'email_verified_at' => $now,
                'password'          => Hash::make('password123'),
                'role'              => 'validator',
                'program_studi_id'  => null,
                'created_at'        => $now, 'updated_at' => $now,
            ],
        ]);
        // Ambil ID kaprodi MLIA (untuk relasi versi_jadwal)
        $kapMLIA = DB::table('users')->where('email', 'kaprodi.mlia@sipenjad.ac.id')->value('id');
        $kapTIA  = DB::table('users')->where('email', 'kaprodi.tia@sipenjad.ac.id')->value('id');
        $this->command->info('✔ Users (4)');

        // =====================================================================
        // 3. TAHUN AKADEMIK → SEMESTER → BLOK
        // =====================================================================
        $ta = DB::table('tahun_akademik')->insertGetId([
            'tahun' => '2025/2026', 'is_aktif' => true,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $semGanjil = DB::table('semester')->insertGetId([
            'tahun_akademik_id' => $ta, 'jenis' => 'GANJIL',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('semester')->insertGetId([
            'tahun_akademik_id' => $ta, 'jenis' => 'GENAP',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $blok1 = DB::table('blok')->insertGetId([
            'semester_id' => $semGanjil, 'nomor' => 1,
            'tgl_mulai' => '2025-09-01', 'tgl_selesai' => '2025-10-31', 'is_aktif' => true,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('blok')->insertGetId([
            'semester_id' => $semGanjil, 'nomor' => 2,
            'tgl_mulai' => '2025-11-03', 'tgl_selesai' => '2025-12-31', 'is_aktif' => false,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->command->info('✔ Tahun Akademik / Semester / Blok');

        // =====================================================================
        // 4. GEDUNG & RUANGAN
        // =====================================================================
        $gdA   = DB::table('gedung')->insertGetId(['kode' => 'GD-A',   'nama' => 'Gedung A (Kelas Utama)',  'program_studi_id' => null, 'is_eksklusif' => false, 'created_at' => $now, 'updated_at' => $now]);
        $gdB   = DB::table('gedung')->insertGetId(['kode' => 'GD-B',   'nama' => 'Gedung B (Kelas Teori)',  'program_studi_id' => null, 'is_eksklusif' => false, 'created_at' => $now, 'updated_at' => $now]);
        $gdLab = DB::table('gedung')->insertGetId(['kode' => 'GD-LAB', 'nama' => 'Gedung Laboratorium',     'program_studi_id' => null, 'is_eksklusif' => false, 'created_at' => $now, 'updated_at' => $now]);

        $ruanganIds = [];
        foreach (['A.101','A.102','A.103','A.104','A.105','A.106'] as $k) {
            $ruanganIds[$k] = DB::table('ruangan')->insertGetId(['kode' => $k, 'gedung_id' => $gdA, 'tipe' => 'KELAS', 'kapasitas' => 40, 'lab_spesialisasi' => null, 'program_studi_id' => null, 'is_eksklusif' => false, 'is_aktif' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        foreach (['A.201','A.202','A.203','A.204'] as $k) {
            $ruanganIds[$k] = DB::table('ruangan')->insertGetId(['kode' => $k, 'gedung_id' => $gdB, 'tipe' => 'KELAS', 'kapasitas' => 40, 'lab_spesialisasi' => null, 'program_studi_id' => null, 'is_eksklusif' => false, 'is_aktif' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        $labs = [
            'Lab.Kom.1'       => 'KOMPUTER',
            'Lab.Kom.2'       => 'KOMPUTER',
            'Lab.Bahan Agro'  => 'BAHAN_AGRO',
            'Lab.Log'         => 'LOGISTIK',
            'Lab.Tefa'        => 'TEFA',
            'Lab.Kimia'       => 'KIMIA',
        ];
        foreach ($labs as $k => $spes) {
            $ruanganIds[$k] = DB::table('ruangan')->insertGetId(['kode' => $k, 'gedung_id' => $gdLab, 'tipe' => 'LAB', 'kapasitas' => 25, 'lab_spesialisasi' => $spes, 'program_studi_id' => null, 'is_eksklusif' => false, 'is_aktif' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        $this->command->info('✔ Gedung (3) & Ruangan (' . count($ruanganIds) . ')');

        // =====================================================================
        // 5. DOSEN (15 dosen lintas prodi)
        // =====================================================================
        $D = [];
        foreach ([
            'miratul'   => ['0001012345', 'Miratul Hasni',           'S.H., M.Pd.',       'MLIA'],
            'lisa'      => ['0002023456', 'Lisa Nesti',               'Dr., M.Si.',        'MLIA'],
            'ridha'     => ['0003034567', 'Ridha Luthvina',           'M.T.',              'MLIA'],
            'roza'      => ['0004045678', 'Roza Marmay',              'M.Kom.',            'MLIA'],
            'edo'       => ['0005056789', 'Edo Rantou Wijaya',        'S.T., M.T.',        'MLIA'],
            'ari'       => ['0006067890', 'Ari Pranata Primisa Purba','M.T.',              'MLIA'],
            'iqbal'     => ['0007078901', 'Muhammad Iqbal',           'M.Pd.',             'MLIA'],
            'ahmad'     => ['0008089012', 'Ahmad Fauzan',             'Dr., M.Si.',        'TIA'],
            'yeni'      => ['0009090123', 'Yeni Marlina',             'M.T.',              'TIA'],
            'hendra'    => ['0010101234', 'Hendra Kusuma',            'Prof. Dr., M.Eng.', 'TIA'],
            'harmiwati' => ['0011112345', 'Harmiwati NH',             'Dr., S.T., M.T.',   'AK'],
            'fadliazmi' => ['0012123456', 'Fadli Azmi',               'M.Si.',             'AK'],
            'bambang'   => ['0013134567', 'Bambang Supriyanto',       'Ir., M.T.',         'TKBN'],
            'sari'      => ['0014145678', 'Sari Permata',             'Dr., M.T.',         'TKBN'],
            'nurhayati' => ['0015156789', 'Nurhayati',                'Dra., M.Si.',       'TRBET'],
        ] as $key => [$nidn, $nama, $gelar, $prodi]) {
            $D[$key] = DB::table('dosen')->insertGetId([
                'nidn' => $nidn, 'nama' => $nama, 'gelar' => $gelar,
                'program_studi_id' => $prodiIds[$prodi],
                'beban_sks_maks' => 12, 'is_aktif' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $this->command->info('✔ Dosen (15)');

        // =====================================================================
        // 6. LABORAN & LABORAN_RUANGAN
        // =====================================================================
        $L = [];
        foreach (['fadli' => 'Fadli Harpiyanto, A.Md.', 'siti' => 'Siti Rahmawati, A.Md.', 'budi' => 'Budi Prasetyo, A.Md.'] as $k => $nama) {
            $L[$k] = DB::table('laboran')->insertGetId(['nama' => $nama, 'is_aktif' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        foreach ([
            'fadli' => ['Lab.Bahan Agro'],
            'siti'  => ['Lab.Kom.1', 'Lab.Kom.2'],
            'budi'  => ['Lab.Log', 'Lab.Tefa'],
        ] as $lk => $ruangans) {
            foreach ($ruangans as $rk) {
                DB::table('laboran_ruangan')->insert(['laboran_id' => $L[$lk], 'ruangan_id' => $ruanganIds[$rk], 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $this->command->info('✔ Laboran (3)');

        // =====================================================================
        // 7. MATA KULIAH
        // =====================================================================
        $M = [];
        $mkuliah = [
            // MLIA Tingkat I
            'MLIA-101' => [$prodiIds['MLIA'], 'Pendidikan Pancasila',                          'I',   2, 'TEORI',    false, 1, null],
            'MLIA-102' => [$prodiIds['MLIA'], 'Matematika Industri',                           'I',   3, 'TEORI',    false, 1, null],
            'MLIA-103' => [$prodiIds['MLIA'], 'Bahasa Indonesia',                              'I',   2, 'TEORI',    false, 1, null],
            'MLIA-104' => [$prodiIds['MLIA'], 'Prak. Penanganan Bahan & Produk Industri Agro', 'I',   2, 'PRAKTIKUM',false, 1, 'BAHAN_AGRO'],
            'MLIA-105' => [$prodiIds['MLIA'], 'Pr. Bahasa Pemrograman Dasar',                  'I',   2, 'PRAKTIKUM',false, 1, 'KOMPUTER'],
            'MLIA-106' => [$prodiIds['MLIA'], 'K3 dan Lingkungan Industri',                    'I',   2, 'TEORI',    false, 2, null],
            // MLIA Tingkat II
            'MLIA-201' => [$prodiIds['MLIA'], 'Manajemen Logistik',                            'II',  3, 'TEORI',    false, 1, null],
            'MLIA-202' => [$prodiIds['MLIA'], 'Supply Chain Management',                       'II',  2, 'TEORI',    false, 1, null],
            'MLIA-203' => [$prodiIds['MLIA'], 'Packaging and Material Handling Technology',    'II',  2, 'TEORI',    true,  1, null],
            'MLIA-204' => [$prodiIds['MLIA'], 'Manajemen Pergudangan',                         'II',  2, 'TEORI',    false, 1, null],
            'MLIA-205' => [$prodiIds['MLIA'], 'Pr. Manajemen Pergudangan',                     'II',  2, 'PRAKTIKUM',false, 1, 'LOGISTIK'],
            'MLIA-206' => [$prodiIds['MLIA'], 'Sistem Informasi Logistik',                     'II',  2, 'TEORI',    false, 1, null],
            // MLIA Tingkat III
            'MLIA-301' => [$prodiIds['MLIA'], 'Distribusi dan Transportasi',                   'III', 3, 'TEORI',    false, 1, null],
            'MLIA-302' => [$prodiIds['MLIA'], 'Manajemen Rantai Pasok Agro',                   'III', 2, 'TEORI',    false, 1, null],
            // TIA Tingkat I
            'TIA-101'  => [$prodiIds['TIA'],  'Pendidikan Pancasila',                          'I',   2, 'TEORI',    false, 1, null],
            'TIA-102'  => [$prodiIds['TIA'],  'Matematika Terapan',                            'I',   3, 'TEORI',    false, 1, null],
            'TIA-103'  => [$prodiIds['TIA'],  'Pengantar Teknik Industri Agro',                'I',   2, 'TEORI',    false, 1, null],
            'TIA-104'  => [$prodiIds['TIA'],  'Pr. Penanganan Bahan Agro',                     'I',   2, 'PRAKTIKUM',false, 1, 'BAHAN_AGRO'],
            'TIA-105'  => [$prodiIds['TIA'],  'Pemrograman Komputer',                          'I',   2, 'PRAKTIKUM',false, 1, 'KOMPUTER'],
            // TIA Tingkat II
            'TIA-201'  => [$prodiIds['TIA'],  'Perencanaan & Pengendalian Produksi',           'II',  3, 'TEORI',    false, 1, null],
            'TIA-202'  => [$prodiIds['TIA'],  'Teknik Tata Cara Kerja',                        'II',  2, 'TEORI',    false, 1, null],
        ];
        foreach ($mkuliah as $kode => [$psId, $nama, $tkt, $sks, $tipe, $komp, $ptm, $spes]) {
            $M[$kode] = DB::table('mata_kuliah')->insertGetId([
                'kode' => $kode, 'nama' => $nama,
                'program_studi_id' => $psId, 'blok_id' => $blok1,
                'semester_tingkat' => $tkt, 'sks' => $sks, 'tipe' => $tipe,
                'punya_komponen_praktikum' => $komp, 'jumlah_pertemuan' => $ptm,
                'butuh_lab_spesialisasi' => $spes, 'durasi_menit' => null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $this->command->info('✔ Mata Kuliah (' . count($M) . ')');

        // =====================================================================
        // 8. KELAS / ROMBEL
        // =====================================================================
        $K = [];
        $kelasData = [
            // MLIA
            'MLIA_IA'   => [$prodiIds['MLIA'], 'I',   'A', 'IA',   32],
            'MLIA_IB'   => [$prodiIds['MLIA'], 'I',   'B', 'IB',   30],
            'MLIA_IC'   => [$prodiIds['MLIA'], 'I',   'C', 'IC',   28],
            'MLIA_ID'   => [$prodiIds['MLIA'], 'I',   'D', 'ID',   30],
            'MLIA_IIA'  => [$prodiIds['MLIA'], 'II',  'A', 'IIA',  30],
            'MLIA_IIB'  => [$prodiIds['MLIA'], 'II',  'B', 'IIB',  29],
            'MLIA_IIC'  => [$prodiIds['MLIA'], 'II',  'C', 'IIC',  31],
            'MLIA_IID'  => [$prodiIds['MLIA'], 'II',  'D', 'IID',  30],
            'MLIA_IIE'  => [$prodiIds['MLIA'], 'II',  'E', 'IIE',  27],
            'MLIA_IIIA' => [$prodiIds['MLIA'], 'III', 'A', 'IIIA', 25],
            'MLIA_IIIB' => [$prodiIds['MLIA'], 'III', 'B', 'IIIB', 26],
            // TIA
            'TIA_IA'    => [$prodiIds['TIA'],  'I',   'A', 'IA',   32],
            'TIA_IB'    => [$prodiIds['TIA'],  'I',   'B', 'IB',   30],
            'TIA_IC'    => [$prodiIds['TIA'],  'I',   'C', 'IC',   28],
            'TIA_IIA'   => [$prodiIds['TIA'],  'II',  'A', 'IIA',  30],
            'TIA_IIB'   => [$prodiIds['TIA'],  'II',  'B', 'IIB',  29],
        ];
        foreach ($kelasData as $key => [$psId, $tkt, $par, $kode, $jml]) {
            $K[$key] = DB::table('kelas')->insertGetId([
                'program_studi_id' => $psId, 'blok_id' => $blok1,
                'tingkat' => $tkt, 'paralel' => $par, 'kode' => $kode,
                'jumlah_mahasiswa' => $jml,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $this->command->info('✔ Kelas (' . count($K) . ')');

        // =====================================================================
        // 9. MATRIKS KOMPETENSI
        // =====================================================================
        $komps = [
            [$D['miratul'], $M['MLIA-101'], 1], [$D['miratul'], $M['TIA-101'],  1],
            [$D['lisa'],    $M['MLIA-102'], 1], [$D['lisa'],    $M['TIA-102'],  1],
            [$D['ridha'],   $M['MLIA-104'], 1], [$D['ridha'],   $M['MLIA-203'], 2], [$D['ridha'], $M['MLIA-205'], 1], [$D['ridha'], $M['TIA-104'], 1],
            [$D['roza'],    $M['MLIA-105'], 1], [$D['roza'],    $M['MLIA-206'], 1], [$D['roza'],  $M['TIA-105'],  1],
            [$D['edo'],     $M['MLIA-103'], 1], [$D['edo'],     $M['MLIA-201'], 1],
            [$D['ari'],     $M['MLIA-106'], 1], [$D['ari'],     $M['MLIA-202'], 1], [$D['ari'],   $M['MLIA-204'], 1],
            [$D['iqbal'],   $M['MLIA-106'], 2],
            [$D['ahmad'],   $M['TIA-103'],  1],
            [$D['hendra'],  $M['TIA-201'],  1],
            [$D['yeni'],    $M['TIA-202'],  1],
        ];
        foreach ($komps as [$dId, $mId, $pri]) {
            DB::table('matriks_kompetensi')->insert(['dosen_id' => $dId, 'mata_kuliah_id' => $mId, 'prioritas' => $pri, 'created_at' => $now, 'updated_at' => $now]);
        }
        $this->command->info('✔ Matriks Kompetensi (' . count($komps) . ')');

        // =====================================================================
        // 10. ATURAN WAKTU + BLOKIR + DURASI
        // =====================================================================
        foreach (['SENIN','SELASA','RABU','KAMIS','JUMAT'] as $h) {
            DB::table('aturan_waktu')->insert(['hari' => $h, 'jam_buka' => '07:00:00', 'jam_tutup' => '17:50:00', 'granularitas_menit' => 10, 'is_aktif' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        DB::table('blokir_waktu')->insert([
            ['hari' => 'SENIN',  'jam_mulai' => '12:00:00', 'jam_selesai' => '13:00:00', 'keterangan' => 'Istirahat siang', 'created_at' => $now, 'updated_at' => $now],
            ['hari' => 'SELASA', 'jam_mulai' => '12:00:00', 'jam_selesai' => '13:00:00', 'keterangan' => 'Istirahat siang', 'created_at' => $now, 'updated_at' => $now],
            ['hari' => 'RABU',   'jam_mulai' => '12:00:00', 'jam_selesai' => '13:00:00', 'keterangan' => 'Istirahat siang', 'created_at' => $now, 'updated_at' => $now],
            ['hari' => 'KAMIS',  'jam_mulai' => '12:00:00', 'jam_selesai' => '13:00:00', 'keterangan' => 'Istirahat siang', 'created_at' => $now, 'updated_at' => $now],
            ['hari' => 'JUMAT',  'jam_mulai' => '11:30:00', 'jam_selesai' => '13:30:00', 'keterangan' => 'Salat Jumat',     'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('aturan_durasi')->insert([
            ['tipe' => 'TEORI',    'menit_per_sks' => 50,  'pembulatan_menit' => 10, 'created_at' => $now, 'updated_at' => $now],
            ['tipe' => 'PRAKTIKUM','menit_per_sks' => 100, 'pembulatan_menit' => 10, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $this->command->info('✔ Aturan Waktu / Blokir / Durasi');

        // =====================================================================
        // 11. PENGATURAN DOKUMEN & BOBOT
        // =====================================================================
        DB::table('pengaturan_dokumen')->insert([
            'baris_kop'      => json_encode(['KEMENTERIAN PERINDUSTRIAN REPUBLIK INDONESIA', 'BADAN PENGEMBANGAN SUMBER DAYA MANUSIA INDUSTRI', 'POLITEKNIK ATI PADANG', 'Jl. Bungo Pasang, Tabing, Padang 25171']),
            'path_logo'      => null,
            'template_judul' => 'Jadwal Kuliah Blok {blok} Semester {semester} TA {tahun} — Program Studi {prodi}',
            'jabatan_ttd'    => 'Pembantu Direktur I',
            'nama_ttd'       => 'Dr. Harmiwati NH, S.T., M.T.',
            'nip_ttd'        => '197001012000032001',
            'kota'           => 'Padang',
            'tanggal_teks'   => 'September 2025',
            'created_at'     => $now, 'updated_at' => $now,
        ]);
        foreach ([
            ['SC1_JAM_KOSONG',   'Minimasi jam kosong antar sesi (SC-1)',        5, true],
            ['SC2_RATA_HARIAN',  'Pemerataan beban harian (SC-2)',               3, true],
            ['SC3_MAX_JAM_URUT', 'Hindari >4 jam berturut tanpa jeda (SC-3)',    2, true],
            ['SC4_PREF_DOSEN',   'Hormati preferensi waktu dosen (SC-4)',        1, false],
            ['SC5_RUANG_DEKAT',  'Hindari perpindahan ruang berjauhan (SC-5)',   1, true],
            ['SC6_HARI_BEBAS',   'Sediakan hari bebas jika memungkinkan (SC-6)', 2, false],
            ['SC7_RATA_DOSEN',   'Pemerataan beban antar dosen (SC-7)',          2, true],
        ] as [$kode, $label, $bobot, $aktif]) {
            DB::table('pengaturan_bobot')->insert(['kode_constraint' => $kode, 'label' => $label, 'bobot' => $bobot, 'aktif' => $aktif, 'created_at' => $now, 'updated_at' => $now]);
        }
        $this->command->info('✔ Pengaturan Dokumen & Bobot Constraint');

        // =====================================================================
        // 12. KETIDAKTERSEDIAAN  (v1 schema: jenis + referensi_id)
        // =====================================================================
        DB::table('ketidaktersediaan')->insert([
            ['jenis' => 'DOSEN', 'referensi_id' => $D['miratul'], 'hari' => 'JUMAT',  'jam_mulai' => '13:00:00', 'jam_selesai' => '17:50:00', 'keterangan' => 'Kegiatan rutin sore Jumat', 'created_at' => $now, 'updated_at' => $now],
            ['jenis' => 'DOSEN', 'referensi_id' => $D['lisa'],    'hari' => 'SENIN',  'jam_mulai' => '15:00:00', 'jam_selesai' => '17:50:00', 'keterangan' => 'Rapat jurusan',             'created_at' => $now, 'updated_at' => $now],
        ]);
        $this->command->info('✔ Ketidaktersediaan');

        // =====================================================================
        // 13. VERSI JADWAL
        // =====================================================================
        $R = $ruanganIds;

        $versiTerbit = DB::table('versi_jadwal')->insertGetId([
            'blok_id' => $blok1, 'program_studi_id' => $prodiIds['MLIA'],
            'nama'    => 'Jadwal MLIA Blok I — Ganjil 2025/2026',
            'status'  => 'TERBIT', 'generated_at' => $now, 'dibuat_oleh' => $kapMLIA,
            'skor_jam_kosong' => 12, 'catatan' => 'Jadwal final telah diverifikasi dan diterbitkan.',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('versi_jadwal')->insertGetId([
            'blok_id' => $blok1, 'program_studi_id' => $prodiIds['TIA'],
            'nama'    => 'Jadwal TIA Blok I — Draft Awal',
            'status'  => 'DRAFT', 'generated_at' => null, 'dibuat_oleh' => $kapTIA,
            'skor_jam_kosong' => null, 'catatan' => null,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // ── Helper closure ────────────────────────────────────────────────
        $ins = function($mk, $komp, $kelas, $dosen, $laboran, $ruangan, $hari, $jam1, $jam2, $ptm = 1, $locked = false) use ($blok1, $versiTerbit, $now) {
            DB::table('sesi_jadwal')->insert([
                'versi_jadwal_id' => $versiTerbit,
                'blok_id'         => $blok1,
                'mata_kuliah_id'  => $mk,
                'komponen'        => $komp,
                'kelas_id'        => $kelas,
                'dosen_id'        => $dosen,
                'laboran_id'      => $laboran,
                'ruangan_id'      => $ruangan,
                'hari'            => $hari,
                'jam_mulai'       => $jam1,
                'jam_selesai'     => $jam2,
                'pertemuan_ke'    => $ptm,
                'is_locked'       => $locked,
                'created_at'      => $now, 'updated_at' => $now,
            ]);
        };

        // ── SENIN ─────────────────────────────────────────────────────────
        $ins($M['MLIA-101'],'TEORI',    $K['MLIA_IA'],  $D['miratul'],$L['fadli'], $R['A.103'],         'SENIN','07:30:00','09:30:00');
        $ins($M['MLIA-102'],'TEORI',    $K['MLIA_IB'],  $D['lisa'],   null,        $R['A.105'],         'SENIN','07:00:00','10:00:00');
        $ins($M['MLIA-104'],'PRAKTIKUM',$K['MLIA_IC'],  $D['ridha'],  $L['fadli'], $R['Lab.Bahan Agro'],'SENIN','07:00:00','10:20:00');
        $ins($M['MLIA-105'],'PRAKTIKUM',$K['MLIA_IIA'], $D['roza'],   $L['siti'],  $R['Lab.Kom.1'],     'SENIN','07:00:00','10:20:00');
        $ins($M['MLIA-103'],'TEORI',    $K['MLIA_IA'],  $D['edo'],    null,        $R['A.103'],         'SENIN','10:30:00','12:30:00');
        $ins($M['MLIA-106'],'TEORI',    $K['MLIA_IB'],  $D['ari'],    null,        $R['A.104'],         'SENIN','10:10:00','12:10:00', 1);
        $ins($M['MLIA-201'],'TEORI',    $K['MLIA_ID'],  $D['edo'],    null,        $R['A.201'],         'SENIN','13:00:00','15:30:00');
        $ins($M['MLIA-205'],'PRAKTIKUM',$K['MLIA_IIB'], $D['ridha'],  $L['budi'],  $R['Lab.Log'],       'SENIN','13:00:00','16:20:00');
        $ins($M['MLIA-206'],'TEORI',    $K['MLIA_IIC'], $D['roza'],   null,        $R['A.106'],         'SENIN','13:00:00','15:00:00');

        // ── SELASA ────────────────────────────────────────────────────────
        $ins($M['MLIA-101'],'TEORI',    $K['MLIA_IC'],  $D['miratul'],null,        $R['A.103'],         'SELASA','07:30:00','09:30:00');
        $ins($M['MLIA-102'],'TEORI',    $K['MLIA_ID'],  $D['lisa'],   null,        $R['A.105'],         'SELASA','07:00:00','10:00:00');
        $ins($M['MLIA-104'],'PRAKTIKUM',$K['MLIA_IIA'], $D['ridha'],  $L['fadli'], $R['Lab.Bahan Agro'],'SELASA','07:00:00','10:20:00');
        $ins($M['MLIA-105'],'PRAKTIKUM',$K['MLIA_IIB'], $D['roza'],   $L['siti'],  $R['Lab.Kom.1'],     'SELASA','07:00:00','10:20:00');
        $ins($M['MLIA-201'],'TEORI',    $K['MLIA_IIA'], $D['edo'],    null,        $R['A.201'],         'SELASA','10:30:00','13:00:00');
        $ins($M['MLIA-103'],'TEORI',    $K['MLIA_IC'],  $D['edo'],    null,        $R['A.104'],         'SELASA','13:30:00','15:30:00');

        // ── RABU ──────────────────────────────────────────────────────────
        $ins($M['MLIA-101'],'TEORI',    $K['MLIA_ID'],  $D['miratul'],null,        $R['A.103'],         'RABU','07:30:00','09:30:00');
        $ins($M['MLIA-102'],'TEORI',    $K['MLIA_IC'],  $D['lisa'],   null,        $R['A.105'],         'RABU','07:00:00','10:00:00');
        $ins($M['MLIA-104'],'PRAKTIKUM',$K['MLIA_IIB'], $D['ridha'],  $L['fadli'], $R['Lab.Bahan Agro'],'RABU','07:00:00','10:20:00');
        $ins($M['MLIA-105'],'PRAKTIKUM',$K['MLIA_IIC'], $D['roza'],   $L['siti'],  $R['Lab.Kom.1'],     'RABU','07:00:00','10:20:00');
        $ins($M['MLIA-202'],'TEORI',    $K['MLIA_IIA'], $D['ari'],    null,        $R['A.201'],         'RABU','10:30:00','12:30:00');
        $ins($M['MLIA-203'],'TEORI',    $K['MLIA_IIC'], $D['ridha'],  null,        $R['A.102'],         'RABU','10:30:00','13:00:00');

        // ── KAMIS ─────────────────────────────────────────────────────────
        $ins($M['MLIA-104'],'PRAKTIKUM',$K['MLIA_IA'],  $D['ridha'],  $L['fadli'], $R['Lab.Bahan Agro'],'KAMIS','07:00:00','10:20:00');
        $ins($M['MLIA-105'],'PRAKTIKUM',$K['MLIA_IID'], $D['roza'],   $L['siti'],  $R['Lab.Kom.1'],     'KAMIS','07:00:00','10:20:00');
        $ins($M['MLIA-106'],'TEORI',    $K['MLIA_IB'],  $D['ari'],    null,        $R['A.104'],         'KAMIS','07:30:00','09:30:00', 2); // pertemuan ke-2
        $ins($M['MLIA-202'],'TEORI',    $K['MLIA_IIB'], $D['ari'],    null,        $R['A.202'],         'KAMIS','10:30:00','12:30:00');
        $ins($M['MLIA-101'],'TEORI',    $K['MLIA_IIA'], $D['iqbal'],  null,        $R['A.101'],         'KAMIS','13:00:00','15:00:00');
        $ins($M['MLIA-204'],'TEORI',    $K['MLIA_IIIA'],$D['ari'],    null,        $R['A.203'],         'KAMIS','13:30:00','15:30:00', 1, true); // locked

        // ── JUMAT (selesai sebelum 11:30) ─────────────────────────────────
        $ins($M['MLIA-102'],'TEORI',    $K['MLIA_IA'],  $D['lisa'],   null,        $R['A.105'],         'JUMAT','07:00:00','10:00:00');
        $ins($M['MLIA-104'],'PRAKTIKUM',$K['MLIA_IIC'], $D['ridha'],  $L['fadli'], $R['Lab.Bahan Agro'],'JUMAT','07:00:00','10:20:00');
        $ins($M['MLIA-105'],'PRAKTIKUM',$K['MLIA_IIE'], $D['roza'],   $L['siti'],  $R['Lab.Kom.2'],     'JUMAT','07:00:00','10:20:00');
        $ins($M['MLIA-204'],'TEORI',    $K['MLIA_IIA'], $D['ari'],    null,        $R['A.201'],         'JUMAT','07:00:00','09:00:00');

        $this->command->info('✔ Versi Jadwal (2) & Sesi Jadwal (31 sesi MLIA Blok I TERBIT)');

        // ── Ringkasan ─────────────────────────────────────────────────────
        $this->command->newLine();
        $this->command->line('  ╔══════════════════════════════════════════════════╗');
        $this->command->line('  ║          AKUN DUMMY SIPENJAD                   ║');
        $this->command->line('  ╠══════════════════════════════════════════════════╣');
        $this->command->line('  ║  Role          Email                  Password  ║');
        $this->command->line('  ║──────────────────────────────────────────────────║');
        $this->command->line('  ║  Admin         admin@sipenjad.ac.id   password123║');
        $this->command->line('  ║  Kaprodi MLIA  kaprodi.mlia@...       password123║');
        $this->command->line('  ║  Kaprodi TIA   kaprodi.tia@...        password123║');
        $this->command->line('  ║  Validator     validator@sipenjad.ac.id pass123 ║');
        $this->command->line('  ╠══════════════════════════════════════════════════╣');
        $this->command->line('  ║  Generate Jadwal: login → Jadwal → Generate     ║');
        $this->command->line('  ║  URL: /jadwal-kuliah/generate                   ║');
        $this->command->line('  ╚══════════════════════════════════════════════════╝');
    }

    private function truncateAll(): void
    {
        foreach ([
            'sesi_jadwal','versi_jadwal','ketidaktersediaan',
            'matriks_kompetensi','kelas','mata_kuliah',
            'laboran_ruangan','laboran','dosen',
            'ruangan','gedung','blok','semester','tahun_akademik',
            'pengaturan_bobot','pengaturan_dokumen',
            'aturan_durasi','blokir_waktu','aturan_waktu',
            'users','program_studi',
            'password_reset_tokens','sessions','jobs','cache','cache_locks',
        ] as $t) {
            DB::table($t)->truncate();
        }
    }
}
