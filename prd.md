# PRD — Sistem Generator Jadwal Kuliah Otomatis
## Politeknik ATI Padang ("SIPENJAD")

| | |
|---|---|
| **Dokumen** | Product Requirements Document (PRD) |
| **Versi** | 4.0 — FINAL |
| **Tanggal** | Juni 2026 |
| **Status** | **Final — siap implementasi (DB & arsitektur terkunci)** |
| **Institusi** | Politeknik ATI Padang — Kementerian Perindustrian RI |
| **Stack** | Laravel 13 + Inertia.js + Vue 3 + MySQL (engine **pure PHP**) |
| **Arsitektur** | Clean Architecture + Domain-Driven Design (lihat Bab 11 & `ARSITEKTUR_DDD.md`) |
| **Cakupan** | 5 Program Studi, banyak kelas/prodi, model 4 blok per tahun akademik |
| **Lampiran teknis** | ERD (`erd_sipenjad_v2.mermaid`), Skema MySQL (`schema_mysql_v2.sql`), 26 migrasi Laravel, dokumen refactoring (`REFACTORING_DATABASE.md`), arsitektur (`ARSITEKTUR_DDD.md`) |

> **Versi 4.0 (Final)** menyatukan PRD dengan hasil **refactoring database v2** dan **arsitektur Clean Architecture + DDD**. Tidak ada pertanyaan terbuka (Bab 19). Model data (Bab 7) dan arsitektur (Bab 11) telah diselaraskan dengan skema final.
>
> Riwayat: **v3.0** menutup semua pertanyaan terbuka + lampiran ERD/skema awal • **v2.1** banyak kelas/prodi, durasi diatur Admin, engine pure PHP, ruang/gedung eksklusif • **v2.0** halaman publik, 3 role, stack ditetapkan, jam global, kop/TTD via form, Design System biru-putih.
>
> **Inti refactoring v2 yang masuk ke dokumen final:** tingkat/semester → numerik (mendukung >3 tingkat); ENUM yang tumbuh → tabel referensi (`jenjang`, `spesialisasi_lab`); `ketidaktersediaan` → dua tabel ber-FK; `pengaturan_dokumen` → singleton terkunci; User↔Prodi → many-to-many (`user_program_studi`); anti-bentrok berlapis (service + trigger DB + unique); `kelas.kode` unik per prodi+blok (bukan global).

---

## 1. Ringkasan Eksekutif

Politeknik ATI Padang menyusun jadwal kuliah secara manual untuk **5 program studi** yang **berbagi dosen dan ruangan**. Akibatnya muncul tiga masalah berulang: **bentrok** (dosen/ruang/kelas/laboran terjadwal ganda), **jadwal bolong** (jam kosong tak perlu di tengah hari), dan **tidak lengkap/konsisten** (matkul belum terjadwal, SKS tak terpenuhi, ruang tidak sesuai jenis).

**SIPENJAD** adalah aplikasi web (Laravel + Inertia + Vue, MySQL) yang mengelola data master akademik dan **men-generate jadwal otomatis** berbasis *constraint*. Sistem menjamin **nol bentrok**, **meminimalkan jam kosong**, **ikut menentukan penugasan dosen** (berdasarkan kompetensi & beban), menyediakan **halaman publik tanpa login** untuk melihat jadwal, dan mengekspor hasil ke **format resmi kampus** (PDF/Excel) yang kop & tanda tangannya dapat diatur lewat form.

---

## 2. Latar Belakang & Pernyataan Masalah

### 2.1 Lima Program Studi

| Kode | Program Studi |
|---|---|
| AK | Analisis Kimia |
| MLIA | Manajemen Logistik Industri Agro |
| TIA | Teknik Industri Agro |
| TKBN | Teknik Kimia Bahan Nabati |
| TRBET | Teknologi Rekayasa Bioproses Energi Terbarukan |

### 2.2 Struktur Waktu Akademik (Dikonfirmasi)

```
Tahun Akademik
 ├── Semester Ganjil → Blok I, Blok II
 └── Semester Genap  → Blok I, Blok II
```
→ **4 blok per tahun.** Penjadwalan dilakukan **per blok**. Setiap blok punya paket matkul, kelas aktif, dan jadwal mingguan sendiri.

### 2.3 Bukti Masalah dari Data Nyata (Analisis Lampiran MLIA)

- **Sumber daya berbagi:** dosen (mis. Edo Rantou Wijaya, Ari Pranata Primisa Purba) mengampu banyak kelas; ruang Lab. Log, Lab. Kom 1, A.103–A.106 dipakai bergiliran → titik rawan bentrok.
- **Tipe sesi:** teori (ruang A.xxx) vs praktikum/Pr./Prak. (lab spesifik + **laboran**, mis. Lab. Bahan Agro dengan Fadli Harpiyanto, A.Md).
- **Durasi bervariasi:** teori 2 SKS ≈ 2 jam; Matematika 3 SKS ≈ 3 jam; praktikum 2 SKS ≈ 3 jam 20 menit.
- **Pertemuan majemuk:** matkul "(2x Pertemuan)" butuh 2 sesi terpisah.
- **Komponen ganda:** satu matkul (mis. *Packaging and Material Handling Technology*) muncul sebagai sesi **teori** (di A.xxx) **dan** sesi **praktikum** (Pr., di Tefa/Lab. Log) — harus dimodelkan sebagai dua komponen terjadwal.
- **Jeda terstruktur:** jeda siang & pola hari Jumat (waktu salat Jumat).

---

## 3. Tujuan & Metrik Keberhasilan

### 3.1 Tujuan

| ID | Tujuan |
|---|---|
| G-1 | Generate jadwal 5 prodi per blok **tanpa bentrok**. |
| G-2 | Minimalkan **jam kosong** & ratakan beban harian. |
| G-3 | Jamin **kelengkapan**: semua matkul blok terjadwal & SKS terpenuhi. |
| G-4 | Bantu **penugasan dosen** adil (kompetensi + beban maks). |
| G-5 | **Halaman publik** tanpa login untuk lihat jadwal (filter prodi/tahun/semester/blok). |
| G-6 | Ekspor ke **format resmi** (PDF/Excel) dengan kop & TTD yang dapat diatur. |
| G-7 | **Deteksi konflik real-time** saat edit manual. |

### 3.2 KPI

| Metrik | Target |
|---|---|
| Hard-conflict pada jadwal final | **0** |
| Rata-rata jam kosong/kelas/minggu | turun ≥ 70% vs manual |
| Matkul blok berhasil dijadwalkan | 100% (atau laporan infeasibility jelas) |
| Waktu generate 1 blok (5 prodi) | < 2 menit |
| Edit manual pasca-generate | < 10% sesi |

---

## 4. Ruang Lingkup

**In-Scope (v1):** manajemen master data; matriks kompetensi dosen↔matkul + beban maks; mesin penjadwalan (dosen + waktu + ruang + laboran); deteksi konflik (otomatis & manual); tampilan jadwal per kelas/dosen/ruangan/prodi; **halaman publik tanpa login**; kunci sesi & regenerasi sebagian; **form pengaturan kop & tanda tangan**; ekspor PDF/Excel; manajemen pengguna 3 peran.

**Out-of-Scope (v1):** integrasi SIAKAD/Feeder PDDikti; penjadwalan ujian; aplikasi mobile native; absensi/IoT.

---

## 5. Pengguna & Peran (3 Role + Publik)

| Peran | Deskripsi | Hak Utama |
|---|---|---|
| **Admin Sistem** | UPT TIK/BAAK | Kelola seluruh master data (termasuk **banyak kelas/prodi**, **gedung & ruang eksklusif**, **aturan durasi**), pengguna, tahun akademik, **pengaturan kop & TTD**, jam operasional global. |
| **Kaprodi** | PJ jadwal prodi | Atur paket matkul blok, matriks kompetensi, jalankan generate, kunci/edit sesi, ajukan untuk validasi. |
| **Validator** | Pembantu Direktur I | Review & **sahkan** jadwal final, lihat dampak lintas prodi, terbitkan. |
| **Publik (tanpa login)** | Mahasiswa, dosen, umum | **Lihat jadwal read-only** via filter prodi/tahun/semester/blok; cetak/unduh. |

> Peran Dosen, Laboran, dan Mahasiswa **tidak lagi memerlukan akun**; kebutuhan mereka (melihat jadwal) terpenuhi lewat **Halaman Publik**.

---

## 6. User Stories Utama

- **US-1 (Publik):** "Tanpa login, saya memilih Prodi MLIA → 2025/2026 → Ganjil → Blok II, lalu jadwal langsung tampil dan bisa saya cetak."
- **US-2 (Kaprodi):** "Saya pilih blok aktif lalu tekan *Generate* agar seluruh jadwal prodi tersusun tanpa bentrok."
- **US-3 (Kaprodi):** "Saya kunci 1 sesi praktikum, lalu sistem menyusun ulang sisanya tanpa mengubah sesi terkunci."
- **US-4 (Kaprodi/Admin):** "Saat saya memindahkan sesi ke ruang yang sudah dipakai prodi lain, sistem menandai konflik secara real-time."
- **US-5 (Validator):** "Saya lihat tampilan per-ruangan & per-dosen lintas 5 prodi sebelum mengesahkan."
- **US-6 (Admin):** "Saya mengubah teks kop, logo, nama & NIP penanda tangan lewat form, lalu hasil ekspor mengikuti perubahan itu."

---

## 7. Model Data (Entitas Inti — selaras skema final v2)

> 23 tabel. Tanda `*` = relevan langsung untuk engine. Detail tipe & constraint ada di `schema_mysql_v2.sql` dan 26 migrasi Laravel; alasan desain di `REFACTORING_DATABASE.md`.

**Tabel referensi (master yang dapat tumbuh):**
**Jenjang** — id, kode (D3/D4/…), nama, urutan. *(Menggantikan ENUM jenjang.)*
**SpesialisasiLab** — id, kode, nama (KOMPUTER/BAHAN_AGRO/LOGISTIK/TEFA/KIMIA/…). *(Menggantikan ENUM spesialisasi lab.)*

**Identitas & akses:**
**User** — id, name, email, password, **role ENUM(admin/kaprodi/validator)**. *Tidak* lagi punya `program_studi_id`.
**UserProgramStudi (pivot)** — user_id, program_studi_id, UNIQUE(user_id, program_studi_id). *(Satu user dapat mengelola banyak prodi; admin mengelola semua.)*

**Struktur akademik:**
**TahunAkademik** — id, tahun, is_aktif.
**Semester** — id, tahun_akademik_id, **jenis ENUM(GANJIL/GENAP/ANTARA)**.
**Blok** — id, semester_id, **nomor TINYINT** (numerik, mendukung >2 blok), tgl_mulai, tgl_selesai, is_aktif.
**ProgramStudi** — id, kode, nama, **jenjang_id (FK)**.

**Sumber daya:**
**Dosen** — id, nidn, nama, gelar, program_studi_id (asal), *beban_sks_maks (default 12), is_aktif.
**Laboran** — id, nama, is_aktif.
**LaboranRuangan (pivot)** — laboran_id, ruangan_id, UNIQUE. *(Lab yang dikuasai laboran.)*
**Gedung** — id, kode, nama, **program_studi_id (nullable)**, **is_eksklusif**. *(Diatur Admin.)*
**Ruangan** — id, kode, gedung_id, *tipe ENUM(KELAS/LAB), *kapasitas, ***spesialisasi_lab_id (FK, nullable)**, program_studi_id (nullable), is_eksklusif, is_aktif.
**KetidaktersediaanDosen** — id, **dosen_id (FK)**, hari, jam_mulai, jam_selesai, keterangan. *(Refactor: FK tegas, bukan pola jenis+referensi_id.)*
**KetidaktersediaanLaboran** — id, **laboran_id (FK)**, hari, jam_mulai, jam_selesai, keterangan.

**Kurikulum:**
**MataKuliah** — id, kode, nama, program_studi_id, blok_id, **semester_tingkat TINYINT** (numerik), *sks, *tipe ENUM(TEORI/PRAKTIKUM), *punya_komponen_praktikum, *jumlah_pertemuan, ***butuh_lab_spesialisasi_id (FK, nullable)**, *durasi_menit (override; default dari AturanDurasi).
**Kelas (Rombel)** — id, program_studi_id, blok_id, **tingkat TINYINT** (numerik), paralel (A/B/C…), kode (label, mis. "1A"), *jumlah_mahasiswa (default 30). **UNIQUE(prodi, blok, kode)** dan **UNIQUE(prodi, blok, tingkat, paralel)** — `kode` *tidak* unik global. **Setiap prodi punya banyak kelas**; engine menjadwalkan semuanya tanpa bentrok antar-kelas (HC-3).
**MatriksKompetensi (pivot)** — dosen_id, mata_kuliah_id, prioritas, UNIQUE. *(Daftar dosen yang boleh mengampu tiap matkul.)*

**Pengaturan:**
**AturanWaktu** — hari ENUM(SENIN–MINGGU, diperluas 7 hari), jam_buka, jam_tutup, granularitas_menit, is_aktif. **(Global, diatur Admin.)**
**BlokirWaktu** — hari, jam_mulai, jam_selesai, keterangan (mis. salat Jumat).
**AturanDurasi** — tipe ENUM(TEORI/PRAKTIKUM), menit_per_sks, pembulatan_menit. **(Sumber default durasi matkul.)**
**PengaturanDokumen (singleton)** — **lock_singleton CHAR(1) UNIQUE + CHECK = 'X'** (dijamin 1 baris), baris_kop (JSON), path_logo, template_judul, jabatan_ttd, nama_ttd, nip_ttd, kota, tanggal_teks. **(Diisi via form untuk ekspor.)**
**PengaturanBobot** — kode_constraint, label, bobot, aktif. *(Bobot soft constraint, konfigurabel.)*

**Output penjadwalan:**
**VersiJadwal** — id, blok_id, **program_studi_id (nullable = global 5 prodi)**, nama, **status ENUM(DRAFT/TERVALIDASI/TERBIT)**, generated_at, dibuat_oleh (FK users), skor_jam_kosong, catatan. *(Riwayat & state penerbitan.)*
**SesiJadwal (output)** — id, versi_jadwal_id, blok_id, mata_kuliah_id, komponen ENUM(TEORI/PRAKTIKUM), kelas_id, *dosen_id, *laboran_id (nullable), *ruangan_id, *hari, *jam_mulai, *jam_selesai, pertemuan_ke, is_locked. **UNIQUE(versi, kelas, matkul, komponen, pertemuan_ke)** + index anti-bentrok per sumber daya.

```
Jenjang 1─* ProgramStudi 1─* MataKuliah *─* Dosen (via MatriksKompetensi)
User *─* ProgramStudi (via UserProgramStudi)   ; ProgramStudi 1─* Kelas (banyak rombel)
SpesialisasiLab 1─* Ruangan ; SpesialisasiLab 1─* MataKuliah ; Gedung 1─* Ruangan
Dosen 1─* KetidaktersediaanDosen ; Laboran 1─* KetidaktersediaanLaboran
TahunAkademik 1─* Semester 1─* Blok 1─* VersiJadwal 1─* SesiJadwal
SesiJadwal *─1 MataKuliah/Kelas/Dosen/Ruangan/(Laboran)
```

---

## 8. Spesifikasi Mesin Penjadwalan (Inti Produk)

### 8.1 Hard Constraints (wajib)

| ID | Constraint | Mengatasi |
|---|---|---|
| HC-1 | Satu **dosen** tak boleh di dua sesi beririsan. | Bentrok dosen |
| HC-2 | Satu **ruangan** tak boleh dipakai dua sesi beririsan. | Bentrok ruang |
| HC-3 | Satu **kelas** tak boleh ikut dua sesi beririsan. | Bentrok kelas |
| HC-4 | Satu **laboran** tak boleh tangani dua praktikum beririsan. | Bentrok laboran |
| HC-5 | **Tipe & spesialisasi ruang cocok** (TEORI→kelas; PRAKTIKUM→lab sesuai). | Salah ruang |
| HC-6 | **Kapasitas** ruang ≥ jumlah mahasiswa kelas. | Ruang sempit |
| HC-7 | Sesi dalam **jam operasional global**. | Di luar jam |
| HC-8 | Tidak menabrak **waktu terblokir** (istirahat, salat Jumat). | Jeda wajib |
| HC-9 | **Durasi = aturan SKS×tipe**. | Durasi salah |
| HC-10 | Hanya dosen pada **MatriksKompetensi**; **beban ≤ beban_maks**. | Tak kompeten/overload |
| HC-11 | **Semua** matkul wajib & seluruh pertemuannya terjadwal. | Matkul hilang |
| HC-12 | Matkul "(Nx Pertemuan)" → **N sesi di hari berbeda**. | Pertemuan majemuk |
| HC-13 | Sesi **terkunci** tak dipindah saat regenerasi. | Override aman |
| HC-14 | Hormati **ketersediaan** dosen/laboran. | Konflik personal |
| **HC-15** | **Ruang/Gedung eksklusif** hanya boleh dipakai prodi pemiliknya (sesuai pengaturan Admin). | Ruang/gedung milik 1 prodi |
| HC-16 | Matkul berkomponen ganda → sesi teori & praktikum **terpisah**, boleh hari sama/berbeda. | Teori+praktikum |

### 8.2 Soft Constraints (dioptimalkan, berbobot konfigurabel)

| ID | Constraint | Tujuan |
|---|---|---|
| SC-1 | Minimalkan **jam kosong** antar sesi/hari per kelas. | **Anti-bolong** |
| SC-2 | Ratakan beban harian. | Pemerataan |
| SC-3 | Hindari > N jam berturut tanpa jeda. | Kenyamanan |
| SC-4 | Hormati preferensi waktu dosen. | Kepuasan |
| SC-5 | Hindari perpindahan ruang berjauhan berurutan. | Mobilitas |
| SC-6 | Sediakan hari bebas jika mungkin. | Beban belajar |
| SC-7 | Ratakan beban antar dosen. | Keadilan |

### 8.3 Model Durasi (diatur Admin)

Durasi default ditetapkan **Admin** lewat tabel `AturanDurasi` (menit per SKS untuk tiap tipe), lalu menurunkan `durasi_menit` tiap matkul. Admin tetap dapat **meng-override** durasi per matkul bila perlu.

| Tipe | Default (dapat diubah Admin) | Contoh |
|---|---|---|
| Teori | ~50 mnt/SKS dibulatkan ke blok jam | 2 SKS→2 jam; 3 SKS→3 jam |
| Praktikum | ~170 mnt/SKS dibulatkan | 2 SKS→±3 jam 20 mnt |
| (2x Pertemuan) | dipecah 2 sesi di hari berbeda | mis. K3 dan Lingkungan |

### 8.4 Penanganan Lintas Prodi

Karena 5 prodi berbagi sumber daya, mesin memakai **kolam sumber daya global** per blok. **Mode A (global):** susun 5 prodi sekaligus (optimal, dianjurkan). **Mode B (bertahap):** prodi terbit mengunci sumber dayanya; prodi berikutnya menjadwal di sisa.

### 8.5 Infeasibility

Jika tak ada solusi: (1) laporkan constraint penyebab; (2) sarankan relaksasi (tambah ruang/ubah beban/geser hari); (3) tawarkan solusi parsial + daftar sesi gagal.

### 8.6 Algoritma — Engine Pure PHP (Ditetapkan)

Engine **ditulis penuh dalam PHP** dan dijalankan via **Laravel Queue + Job** (asinkron, agar UI tidak menunggu). Pendekatan bertingkat:

1. **Penempatan (feasibility)** — algoritma **greedy + backtracking**: tempatkan sesi satu per satu (didahulukan yang paling "sulit": butuh lab khusus, banyak pertemuan, dosen langka), cek seluruh hard constraint (HC-1…HC-16); jika buntu, mundur (backtrack) dan coba slot/ruang/dosen lain.
2. **Penghalusan (optimasi soft constraint)** — **local search** (mis. hill-climbing / simulated annealing ringan): tukar/geser sesi untuk **menurunkan penalti jam kosong** (SC-1) dan meratakan beban (SC-2, SC-7), selama tidak melanggar hard constraint.

Skala 5 prodi tergolong moderat dan **realistis ditangani PHP**. Agar tetap rapi: pisahkan engine sebagai **Service class** dengan **kontrak antarmuka jelas** (kontrak `Scheduler` di lapisan Domain) sehingga implementasinya bisa diganti/ditingkatkan di masa depan tanpa membongkar aplikasi. Beri **batas waktu** eksekusi + simpan **solusi terbaik sejauh ini** bila waktu habis.

---

## 9. Kebutuhan Fungsional

| ID | Fitur |
|---|---|
| FR-1 | CRUD master data (prodi, dosen, laboran, **gedung**, ruangan, matkul, **kelas/rombel**, aturan waktu). |
| FR-2 | Kelola tahun akademik → semester → blok + penanda aktif. |
| FR-3 | Input matriks kompetensi dosen–matkul & beban maks. |
| FR-4 | Input ketersediaan/preferensi dosen-laboran. |
| FR-5 | Tombol **Generate** (per blok; mode global/bertahap) via queue. |
| FR-6 | Tampilan kalender mingguan: filter per kelas/dosen/ruangan/prodi. |
| FR-7 | Edit manual drag-and-drop + **validasi konflik real-time**. |
| FR-8 | Kunci/buka sesi + **regenerasi sebagian**. |
| FR-9 | Laporan infeasibility + saran. |
| FR-10 | Konfigurasi bobot soft constraint & **aturan waktu global** (jam operasional, blokir Jumat). |
| **FR-11** | **Halaman Publik tanpa login**: filter Prodi → Tahun Ajaran → Semester → Blok, tampil jadwal read-only, tombol cetak/unduh. |
| **FR-12** | **Form Pengaturan Dokumen**: ubah baris kop, unggah logo, judul, jabatan/nama/NIP penanda tangan, kota & tanggal — dipakai saat ekspor. |
| **FR-13** | **Admin: kelola banyak kelas/rombel per prodi** (mis. tambah IA–ID, IIA–IIE), termasuk jumlah mahasiswa tiap kelas; bisa duplikasi cepat antar tingkat. |
| **FR-14** | **Admin: atur AturanDurasi** (menit per SKS tiap tipe) + override durasi per matkul. |
| **FR-15** | **Admin: atur ruang & gedung eksklusif** — tandai gedung/ruang milik prodi tertentu (dipatuhi HC-15). |
| FR-16 | Ekspor **PDF berkop** + **Excel** per prodi/blok. |
| FR-17 | Riwayat versi & status (Draft → Tervalidasi → Terbit). |
| FR-18 | Manajemen pengguna & 3 peran. |

---

## 10. Kebutuhan Non-Fungsional

- **Kinerja:** generate 1 blok (5 prodi) < 2 menit; UI < 2 detik/aksi; engine async via queue.
- **Skalabilitas:** ≥ 5 prodi, puluhan ruang, ratusan sesi/blok.
- **Keandalan:** autosave + versi; aman saat generate gagal.
- **Keamanan:** auth + RBAC 3 peran; halaman publik read-only; audit log.
- **Usability:** Bahasa Indonesia; istilah kampus; responsif (desktop & mobile).
- **Auditabilitas & backup** berkala.

---

## 11. Arsitektur & Teknologi (Ditetapkan)

```
[Browser]
   │  Inertia.js (Vue 3 SPA, tanpa REST manual)
[Laravel] ── Controllers/Inertia (tipis) ── MySQL 8
   │
   ├── Halaman Publik (route tanpa auth)
   ├── Area Terproteksi (auth + RBAC 3 peran)
   └── Engine Penjadwalan PURE PHP (Scheduler) ── dijalankan via Queue/Job
```

| Komponen | Teknologi |
|---|---|
| Web app | **Laravel 11** (PHP 8.2+) |
| Frontend | **Inertia.js + Vue 3** (+ Vite) |
| Styling | **Tailwind CSS** (token warna lihat Bab 12) |
| Database | **MySQL 8** (InnoDB, utf8mb4) |
| Engine | **Pure PHP** (greedy+backtracking → local search), kontrak `Scheduler`, via Laravel Queue |
| Ekspor | PDF (DomPDF/Snappy) + Excel (Laravel Excel) |
| Auth | Laravel auth + middleware peran |

### 11.1 Clean Architecture + Domain-Driven Design

Kode bisnis dipisah dari framework dan diorganisir per *bounded context* (detail di `ARSITEKTUR_DDD.md`). Aturan ketergantungan: **Presentation → Application → Domain ← Infrastructure** (Domain tidak bergantung pada apa pun).

| Lapisan | Isi |
|---|---|
| **Domain** | Entity, Value Object (`Hari`, `RentangWaktu`), Domain Service (`PendeteksiBentrok`), interface (`Scheduler`, Repository). Murni PHP, tanpa Laravel. |
| **Application** | Use case (Command/Query + Handler), mis. `GenerateJadwalHandler`. Bergantung hanya pada interface Domain. |
| **Infrastructure** | Eloquent model, implementasi Repository, `GreedyBacktrackScheduler`, HTTP. |
| **Binding** | `DomainServiceProvider` mengikat kontrak → implementasi (Dependency Inversion). |

**Bounded context:** `Shared`, `Identitas`, `Akademik`, `Kurikulum`, `SumberDaya`, `Pengaturan`, `Penjadwalan`. PSR-4 `Sipenjad\\` → `src/`.

### 11.2 Strategi anti-bentrok (berlapis)

Karena MySQL tak punya *exclusion constraint* untuk rentang waktu, integritas dijaga tiga lapis:
1. **Service layer** (`PendeteksiBentrok`) — pengecekan irisan `(mulaiA < selesaiB) AND (selesaiA > mulaiB)` untuk dosen/ruangan/kelas/laboran; dipakai engine & edit manual.
2. **Trigger DB** (`BEFORE INSERT/UPDATE` pada `sesi_jadwal`) — `SIGNAL SQLSTATE '45000'` sebagai pertahanan terakhir, di-scope per `versi_jadwal_id`.
3. **Unique constraint** — cegah penempatan ganda (`versi, kelas, matkul, komponen, pertemuan_ke`).

---

## 12. Design System — Biru & Putih

### 12.1 Palet Warna (token Tailwind/CSS)

| Token | Hex | Penggunaan |
|---|---|---|
| `--biru-primary` | **#1565C0** | Warna utama: header, tombol primer, link aktif |
| `--biru-dark` | **#0D47A1** | Hover/teks pada area terang, judul |
| `--biru-600` | **#1976D2** | Aksen sekunder |
| `--biru-300` | **#64B5F6** | Garis/ikon sekunder |
| `--biru-tint` | **#E8F1FB** | Latar lembut, baris selang-seling tabel |
| `--biru-tint-2` | **#F4F8FD** | Latar kartu/panel |
| `--putih` | **#FFFFFF** | Latar utama |
| `--abu-teks` | **#1F2A37** | Teks utama |
| `--abu-sekunder` | **#5B6B7B** | Teks sekunder |
| `--garis` | **#D7E3F0** | Border |
| `--sukses` | **#2E7D32** | Status valid / tidak bentrok |
| `--peringatan` | **#ED6C02** | Peringatan beban |
| `--bahaya` | **#C62828** | **Tanda bentrok/konflik** |

**Aturan dominasi:** latar **putih**, aksen **biru**. Hindari warna lain kecuali untuk status (sukses/peringatan/bahaya).

### 12.2 Pewarnaan Hari pada Grid

Untuk membedakan hari namun tetap biru-putih: gunakan **gradasi tint biru** ringan pada header tiap hari (mis. Senin `--biru-tint`, Selasa `--biru-tint-2`, dst.) + baris selang-seling putih/`--biru-tint`. Badge tipe: **Teori** = biru (`--biru-primary`), **Praktikum** = biru tua (`--biru-dark`).

### 12.3 Tipografi

- Heading: **Plus Jakarta Sans** (atau Poppins) — Semibold/Bold.
- Body & tabel: **Inter** (atau system-ui) — Regular/Medium.
- Skala: H1 28px, H2 22px, H3 18px, body 14–16px, tabel 13–14px.

### 12.4 Komponen UI

- **Tombol primer:** isi `--biru-primary`, teks putih, radius 8px; hover `--biru-dark`.
- **Tombol sekunder:** garis biru, teks biru, latar putih.
- **Filter dropdown:** latar putih, border `--garis`, label biru.
- **Kartu/panel:** latar putih, border `--garis`, shadow halus.
- **Grid jadwal:** header biru solid + teks putih; sel bentrok ditandai latar/garis `--bahaya`.
- **Badge status:** Draft (abu), Tervalidasi (biru), Terbit (sukses), Bentrok (bahaya).

---

## 13. Spesifikasi Output (Berdasarkan PDF Anda)

### 13.1 Kolom Grid (mengikuti lampiran)

| HARI | JAM | MATA KULIAH | SKS | KELAS | DOSEN | LABORAN | RUANGAN |
|---|---|---|---|---|---|---|---|

Dikelompokkan per hari (Senin–Jumat), diurutkan jam. Kolom LABORAN kosong untuk teori, terisi untuk praktikum.

### 13.2 Empat Sudut Pandang + Publik

1. Per Kelas — 2. Per Dosen — 3. Per Ruangan (validasi) — 4. Per Prodi/Blok (dokumen resmi). **Halaman Publik** memakai tampilan Per Prodi/Blok dengan filter Prodi→Tahun→Semester→Blok.

### 13.3 Ekspor Resmi (kop & TTD dari form)

Header dokumen direplikasi dari **PengaturanDokumen** (FR-12): kop (Kementerian Perindustrian — BPSDMI — Politeknik ATI Padang + alamat/kontak), logo, judul ("Jadwal Kuliah Blok [I/II] Semester [Ganjil/Genap] TA [tahun] — Program Studi [nama]"), tabel berblok warna, footer TTD ("Padang, [tgl] — [jabatan] — [nama] — NIP [nip]").

### 13.4 Contoh Cuplikan Output (sudah bebas bentrok — gaya lampiran)

| HARI | JAM | MATA KULIAH | SKS | KELAS | DOSEN | LABORAN | RUANGAN |
|---|---|---|---|---|---|---|---|
| Senin | 07.30–09.30 | Pendidikan Pancasila | 2 | IA | Miratul Hasni, S.H., M.Pd. | — | A.103 |
| Senin | 07.00–10.00 | Matematika | 3 | IB | Dr. Lisa Nesti, M.Si. | — | A.105 |
| Senin | 07.00–10.20 | Prak. Penanganan Bahan & Produk Industri Agro | 2 | IC | Ridha Luthvina, M.T. | Fadli Harpiyanto, A.Md | Lab. Bahan Agro |
| Senin | 07.00–10.20 | Pr. Bahasa Pemrograman Dasar | 2 | IIA | Roza Marmay, M.Kom. | — | Lab. Kom 1 |

---

## 14. Verifikasi Terhadap Contoh PDF (Traceability)

Pengecekan apakah desain sistem sudah mampu mereproduksi seluruh elemen jadwal MLIA Blok II 2025/2026:

| Elemen pada PDF | Ditangani oleh | Status |
|---|---|---|
| Hari Senin–Jumat | AturanWaktuGlobal | ✅ |
| Rentang jam beragam (07.00–10.20 dst) | Model durasi 8.3 + slot | ✅ |
| Nama mata kuliah | MataKuliah | ✅ |
| SKS (1/2/3) | MataKuliah.sks → durasi | ✅ |
| Kelas IA–ID, IIA–IIE | Kelas (tingkat+paralel) | ✅ |
| Dosen tiap sesi | Engine + MatriksKompetensi (HC-10) | ✅ |
| Laboran hanya pada praktikum | SesiJadwal.laboran_id (HC-4) | ✅ |
| Ruang kelas A.103–A.204 | Ruangan tipe KELAS (HC-5/6) | ✅ |
| Lab khusus: Bahan Agro, Log, Kom 1/2, Tefa | Ruangan.lab_spesialisasi (HC-5) | ✅ |
| Teori vs Pr./Prak. | MataKuliah.tipe | ✅ |
| "(2x Pertemuan)" | jumlah_pertemuan (HC-12) | ✅ |
| Matkul beriskomponen teori **dan** praktikum (Packaging…) | punya_komponen_praktikum (HC-16) | ✅ (perlu diisi di master) |
| Pola Jumat (salat Jumat) | blokir_waktu (HC-8) | ✅ |
| Ruang yang dipakai 1 prodi saja | Ruangan.is_eksklusif (HC-15) | ✅ |
| Kop & TTD (Wadir I, Dr. Harmiwati NH, NIP) | PengaturanDokumen (FR-12) | ✅ |
| Blok warna per hari | Design System 12.2 | ✅ |
| Bebas bentrok dosen/ruang/kelas/laboran | HC-1..HC-4 | ✅ |

**Kesimpulan:** desain sistem **sudah mencakup seluruh elemen** pada contoh PDF dan mampu menghasilkan output dengan format yang sama (atau lebih rapi). **Satu hal yang perlu perhatian saat implementasi:** matkul yang memiliki **komponen teori + praktikum sekaligus** (mis. *Packaging and Material Handling Technology*, yang di PDF muncul sebagai sesi teori di A.xxx **dan** sesi Pr. di Tefa/Lab. Log) harus didefinisikan dengan benar di master data (flag `punya_komponen_praktikum`) agar engine menjadwalkan kedua komponennya secara terpisah — ini sudah diakomodasi HC-16.

---

## 15. Alur Kerja

```
Admin siapkan master + aturan waktu global + pengaturan dokumen
   → Kaprodi pilih Blok → atur matkul/kelas/kompetensi
   → Generate (queue) → cek 0 konflik + skor jam kosong
   → kunci sesi penting / edit manual (validasi real-time)
   → Validator sahkan → ekspor PDF/Excel → Terbit
   → tampil di Halaman Publik (filter prodi/tahun/semester/blok)
```

---

## 16. Edge Case Wajib

Lab khusus terbatas → antri waktu • dosen lintas prodi → kolam global • "(Nx Pertemuan)" → hari berbeda • Jumat → blokir salat • libur nasional → slot nonaktif • regenerasi setelah dikunci → sesi terkunci tetap • kelas melebihi semua ruang → infeasible + saran • rebutan ruang antar prodi → tolak/realokasi • ruang eksklusif → hanya prodi pemilik • beban dosen melebihi maks → distribusi ulang/peringatan • matkul teori+praktikum → dua komponen terjadwal.

---

## 17. Roadmap

| Fase | Fokus | Hasil |
|---|---|---|
| **0 — Fondasi** | Master data + tampilan + **deteksi konflik manual** + **Halaman Publik** | Berguna walau input manual. |
| **1 — MVP Auto (1 prodi)** | Generate PHP memenuhi hard constraint | Jadwal valid tanpa bentrok. |
| **2 — Optimasi & Multi-prodi** | Kolam global 5 prodi + soft constraint + penentuan dosen | Jadwal optimal lintas prodi. |
| **3 — Operasional** | Ekspor PDF/Excel (kop dari form), kunci & regenerasi parsial, infeasibility | Siap produksi. |
| **4 — Lanjutan** | Preferensi dosen, what-if, analitik utilisasi, peningkatan algoritma engine PHP, integrasi SIAKAD | Penyempurnaan. |

---

## 18. Risiko & Mitigasi

| Risiko | Mitigasi |
|---|---|
| Data master tak lengkap | Validasi + wizard kelengkapan sebelum generate. |
| Sumber daya fisik kurang | Diagnostik infeasibility + saran kebijakan. |
| Engine PHP lambat di skala besar | Queue async + batas waktu + simpan solusi terbaik; optimasi algoritma & batasi ruang pencarian (urutkan sesi tersulit lebih dulu). |
| Resistensi pengguna | UI sederhana, edit manual + kunci sesi, pelatihan. |
| Aturan kampus berubah | Aturan & bobot konfigurabel, bukan hard-code. |

---

## 19. Ketetapan Default (Final — tidak ada pertanyaan terbuka)

Seluruh hal yang sebelumnya terbuka telah **ditetapkan** sebagai default berikut. Semua angka **dapat diubah Admin** lewat master data, sehingga tidak ada keputusan yang menggantung:

| Hal | Ketetapan default | Pengaturan |
|---|---|---|
| Jam operasional | Senin–Jumat **07.00–17.50**, sama semua prodi | `aturan_waktu` (Admin) |
| Blokir waktu | Istirahat siang + **Jumat 12.00–13.30** (salat Jumat) | `blokir_waktu` (Admin) |
| Durasi teori | **50 menit/SKS**, dibulatkan 10 menit | `aturan_durasi` (Admin) |
| Durasi praktikum | **170 menit/SKS**, dibulatkan 10 menit | `aturan_durasi` (Admin) |
| Beban dosen | **maks 12 SKS per blok** | `dosen.beban_sks_maks` (Admin) |
| Kuota mahasiswa/kelas | **default 30**, diisi per kelas | `kelas.jumlah_mahasiswa` (Admin) |
| Kelas aktif per blok | **ditentukan dari data** `kelas` per blok (banyak rombel) | `kelas` (Admin) |
| Ruang & gedung eksklusif | **diinput Admin** lewat flag `is_eksklusif` + pemilik | `gedung`/`ruangan` (Admin) |
| Mode generate | **Global (5 prodi sekaligus)** | parameter generate |
| Granularitas slot | **10 menit** | `aturan_waktu` (Admin) |

> Karena semua nilai bersumber dari master data yang dikelola Admin, perubahan kebijakan kampus cukup lewat UI tanpa mengubah kode.

---

## 20. Lampiran Teknis (ERD, Skema Database & Arsitektur)

PRD ini dilengkapi artefak teknis final yang konsisten satu sama lain (paket `sipenjad_v2`):

1. **`erd_sipenjad_v2.mermaid`** — ERD 23 tabel beserta relasi & atribut kunci.
2. **`schema_mysql_v2.sql`** — DDL MySQL lengkap (InnoDB, utf8mb4, FK, index anti-bentrok, trigger).
3. **26 migrasi Laravel** (`database/migrations/`) — siap `php artisan migrate`.
4. **`REFACTORING_DATABASE.md`** — keputusan & alasan refactoring (evaluasi ENUM, anti-bentrok, singleton, dll).
5. **`ARSITEKTUR_DDD.md`** + kerangka `src/` — Clean Architecture + DDD beserta stub kunci.

**Daftar tabel (23):** `jenjang`, `spesialisasi_lab`, `program_studi`, `users`, `user_program_studi`, `tahun_akademik`, `semester`, `blok`, `gedung`, `ruangan`, `dosen`, `laboran`, `laboran_ruangan`, `mata_kuliah`, `kelas`, `matriks_kompetensi`, `aturan_waktu`, `blokir_waktu`, `aturan_durasi`, `ketidaktersediaan_dosen`, `ketidaktersediaan_laboran`, `pengaturan_dokumen`, `pengaturan_bobot`, `versi_jadwal`, `sesi_jadwal`.

**Pemetaan model data (Bab 7) → tabel:** output engine → `sesi_jadwal`; versi & status terbit → `versi_jadwal`; matriks kompetensi → `matriks_kompetensi`; lab dikuasai laboran → pivot `laboran_ruangan`; ketidaktersediaan → `ketidaktersediaan_dosen` & `ketidaktersediaan_laboran` (FK tegas); user↔prodi → pivot `user_program_studi`; kop/TTD → singleton `pengaturan_dokumen`; bobot soft constraint → `pengaturan_bobot`; referensi → `jenjang` & `spesialisasi_lab`.

---

## 21. Glosarium

**Blok** sub-periode semester (default 1 semester = 2 blok) • **Rombel/Kelas** rombongan belajar • **Hard/Soft constraint** aturan wajib/preferensi • **Bentrok** dua sesi memakai sumber daya sama di waktu beririsan • **Jadwal bolong** jam kosong tak perlu • **Infeasible** tak ada jadwal valid • **Laboran** asisten lab • **Ruang/Gedung eksklusif** hanya boleh dipakai 1 prodi • **Bounded context** batas modul domain dalam DDD • **Value Object** objek nilai immutable tanpa identitas (mis. RentangWaktu) • **Singleton** tabel/objek berbaris tunggal.

---

*Akhir dokumen v4.0 (FINAL). PRD ini selaras dengan database v2 (`schema_mysql_v2.sql`, 26 migrasi) dan arsitektur Clean Architecture + DDD (`ARSITEKTUR_DDD.md`). Siap dijadikan dasar implementasi.*