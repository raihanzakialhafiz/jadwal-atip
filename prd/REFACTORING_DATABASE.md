# Refactoring & Optimasi Skema Database SIPENJAD (v2)

Dokumen ini menjelaskan keputusan dan alasan di balik refactoring skema database SIPENJAD agar lebih fleksibel, maintainable, scalable, dan sesuai best practice Laravel + desain database enterprise. Setiap poin permintaan dijawab beserta dampaknya pada migrasi.

---

## 1. ENUM tingkat/semester → TINYINT UNSIGNED

| Kolom | Sebelum | Sesudah |
|---|---|---|
| `mata_kuliah.semester_tingkat` | `ENUM('I','II','III')` | `TINYINT UNSIGNED` |
| `kelas.tingkat` | `ENUM('I','II','III')` | `TINYINT UNSIGNED` |

**Alasan.** ENUM ordinal seperti I/II/III bersifat *terbatas* — menambah tingkat ke-4/5/6 berarti `ALTER TABLE` (operasi mahal, mengubah struktur). Dengan `TINYINT UNSIGNED` (rentang 0–255), sistem mendukung jumlah tingkat/semester berapa pun **tanpa perubahan struktur**. Label romawi/angka ("1A", "IIB") cukup dibentuk di lapisan aplikasi (helper/Value Object), bukan disimpan sebagai tipe.

**Catatan turunan.** Karena `tingkat` kini numerik, `kelas.kode` (label tampilan) dibentuk aplikasi dari `tingkat + paralel`.

---

## 2. Evaluasi ENUM secara keseluruhan

Prinsip yang dipakai:
- **Pertahankan ENUM** bila domainnya *kecil, stabil, dan mengendalikan logika program* (mis. percabangan if/switch). ENUM di sini justru memberi kejelasan & validasi murah.
- **Pindahkan ke tabel referensi** bila nilainya *berpotensi bertambah* atau perlu atribut tambahan (nama tampilan, urutan, relasi).
- **Ubah ke numerik** bila bersifat ordinal tak terbatas (lihat poin 1).

| Kolom | Keputusan | Alasan |
|---|---|---|
| `users.role` (admin/kaprodi/validator) | **Pertahankan ENUM** | Set kecil, stabil, dipakai untuk otorisasi (gate/policy). |
| `mata_kuliah.tipe`, `aturan_durasi.tipe`, `sesi_jadwal.komponen` (TEORI/PRAKTIKUM) | **Pertahankan ENUM** | Biner, mengendalikan hard-constraint (pencocokan ruang, durasi). |
| `ruangan.tipe` (KELAS/LAB) | **Pertahankan ENUM** | Biner, mengendalikan logika pencocokan ruang. |
| `versi_jadwal.status` (DRAFT/TERVALIDASI/TERBIT) | **Pertahankan ENUM** | Vocabulary state-machine; logikanya memang hardcoded di aplikasi. |
| `semester.jenis` | **Pertahankan ENUM, +`ANTARA`** | Stabil; ditambah semester pendek/antara. |
| `*.hari` (aturan_waktu, blokir_waktu, ketidaktersediaan, sesi_jadwal) | **Pertahankan ENUM, diperluas 7 hari** | Domain alami terbatas (maks 7). Diperluas SENIN–MINGGU agar kelas Sabtu tak perlu ubah struktur. |
| `ruangan.lab_spesialisasi` | **→ tabel `spesialisasi_lab`** | Pasti berkembang (5 prodi, banyak jenis lab). |
| `mata_kuliah.butuh_lab_spesialisasi` | **→ FK `spesialisasi_lab`** | Konsisten dengan ruangan; menghapus duplikasi daftar. |
| `program_studi.jenjang` (D3/D4) | **→ tabel `jenjang`** | Berpotensi tumbuh (D2, S2 Terapan); butuh urutan & nama. |
| `blok.nomor` (I/II) | **→ TINYINT UNSIGNED** | Konsistensi + fleksibilitas bila ada >2 blok. |

> Ringkas: ENUM dipakai untuk **kontrol logika & status**, tabel referensi untuk **data master yang tumbuh**, numerik untuk **ordinal tak terbatas**.

---

## 3. Refactor tabel `ketidaktersediaan`

**Masalah pola lama.** Kolom `jenis` + `referensi_id` adalah *polymorphic tanpa FK* — database tidak bisa menjamin `referensi_id` benar-benar menunjuk dosen/laboran yang ada. Integritas referensial hilang.

**Solusi yang dipilih: dua tabel terpisah dengan FK tegas.**
- `ketidaktersediaan_dosen` → `dosen_id` FK `dosen` `ON DELETE CASCADE`.
- `ketidaktersediaan_laboran` → `laboran_id` FK `laboran` `ON DELETE CASCADE`.

**Mengapa bukan polymorphic Laravel (`morphTo`)?** Justru karena permintaan menuntut integritas referensial. Relasi polymorphic Laravel **tidak membuat foreign key** di level DB (kolom `*_type`/`*_id` tidak ter-constraint), sehingga persoalan yang sama akan terulang. Dua tabel ber-FK adalah pilihan yang benar-benar menjaga integritas, sekaligus lebih sederhana di-query dan di-index. (Polymorphic baru sepadan bila tipe target sangat banyak/dinamis — di sini hanya 2.)

---

## 4. Tabel singleton `pengaturan_dokumen`

Hanya boleh ada **satu** baris. Diterapkan berlapis:

**Lapis DB (utama):**
- Kolom `lock_singleton CHAR(1) NOT NULL DEFAULT 'X' UNIQUE`. Insert baris kedua otomatis melanggar UNIQUE.
- `CHECK (lock_singleton = 'X')` (MySQL 8.0.16+) mencegah pengisian nilai lain untuk menyiasati UNIQUE.
- Baris awal di-seed saat migrasi.

**Lapis Laravel (kenyamanan & pengaman):**
- Trait `Singleton` (di `src/Shared/Infrastructure/Concern/Singleton.php`):
  - `instance()` → `firstOrCreate(['lock_singleton' => 'X'])`.
  - Hook `creating` menolak pembuatan baris kedua dari sisi aplikasi.
- Pemakaian: `PengaturanDokumen::instance()->update([...])`.

> Alternatif best-practice lain bila ingin lebih kaya: paket `spatie/laravel-settings`. Pendekatan di atas dipilih karena sesuai permintaan (tabel singleton) dan tanpa dependensi tambahan.

---

## 5. Relasi User ↔ Program Studi (many-to-many)

**Sebelum:** `users.program_studi_id` (satu user → satu prodi).
**Sesudah:** kolom dihapus; ditambah pivot **`user_program_studi`** (`user_id`, `program_studi_id`, `UNIQUE(user_id, program_studi_id)`).

- Eloquent: `User::programStudi()` = `belongsToMany(... 'user_program_studi' ...)`.
- Role tetap di `users.role` (admin/kaprodi/validator).
- Aturan akses: **admin** mengelola semua prodi (tanpa baris pivot); **kaprodi/validator** dibatasi pada prodi yang ada di pivot. Helper `dapatMengelolaProdi()` menegakkan ini.

---

## 6. Mencegah bentrok jadwal (dosen/ruangan/kelas/laboran)

Bentrok = beririsannya dua sesi pada **hari sama** untuk sumber daya sama, dengan aturan rentang:
`(mulai_baru < selesai_lama) AND (selesai_baru > mulai_lama)`.

**Keterbatasan constraint murni.** MySQL **tidak** punya *exclusion constraint* untuk rentang (fitur ini ada di PostgreSQL via `EXCLUDE USING gist`). `UNIQUE` hanya bisa mencegah duplikat **persis**, bukan **irisan** (07:00–09:00 vs 08:00–10:00 punya `jam_mulai` berbeda). `CHECK` tak bisa melihat baris lain.

**Strategi berlapis yang diterapkan:**

1. **Service/Application layer (utama).** `PendeteksiBentrok` (domain service murni) memeriksa irisan untuk keempat sumber daya. Dipakai engine saat penempatan **dan** saat edit manual, memberi pesan jelas & pengecekan batch. Ditopang index komposit `(versi_jadwal_id, <sumber_daya>, hari)` agar query irisan cepat.
2. **Trigger DB (pertahanan terakhir).** Migrasi `..._add_conflict_triggers_to_sesi_jadwal` membuat trigger `BEFORE INSERT` & `BEFORE UPDATE` yang `SIGNAL SQLSTATE '45000'` bila terjadi irisan dosen/ruangan/kelas/laboran dalam **versi jadwal yang sama**. Ini menjaga integritas walau ada penulisan langsung ke DB di luar service.
3. **Unique penempatan.** `UNIQUE(versi_jadwal_id, kelas_id, mata_kuliah_id, komponen, pertemuan_ke)` mencegah satu pertemuan tergandakan.

**Catatan operasional.**
- Pengecekan di-*scope* per `versi_jadwal_id` karena tiap versi adalah kandidat jadwal independen (draft alternatif boleh "tumpang tindih" antar versi). Penguncian sumber daya antar-versi (Mode B / saat penerbitan) ditangani service layer.
- Saat *generate* massal, jika trigger menambah overhead signifikan, trigger dapat dinonaktifkan sementara di dalam transaksi dan validasi diandalkan ke service layer; trigger tetap aktif untuk edit manual.

---

## 7. Unique constraint tambahan

| Tabel | Unique | Alasan |
|---|---|---|
| `kelas` | **`(program_studi_id, blok_id, kode)`** | `kode` (mis. "1A") **berulang antar prodi**, jadi **tidak boleh** unique global; cukup unik dalam lingkup prodi+blok. |
| `kelas` | `(program_studi_id, blok_id, tingkat, paralel)` | Kombinasi struktural tetap unik. |
| `sesi_jadwal` | `(versi_jadwal_id, kelas_id, mata_kuliah_id, komponen, pertemuan_ke)` | Cegah penempatan ganda. |
| `user_program_studi` | `(user_id, program_studi_id)` | Cegah penugasan ganda. |
| `spesialisasi_lab.kode`, `jenjang.kode` | unik | Master referensi. |

**Jawaban eksplisit poin 7:** `kelas.kode` **tidak** dijadikan unique global, karena label kelas yang sama wajar muncul di prodi berbeda. Yang ditambahkan adalah **composite unique** `(program_studi_id, blok_id, kode)`.

---

## Ringkasan Perubahan Tabel (v1 → v2)

- **Baru:** `jenjang`, `spesialisasi_lab`, `user_program_studi`, `ketidaktersediaan_dosen`, `ketidaktersediaan_laboran`, trigger anti-bentrok.
- **Diubah:** `mata_kuliah.semester_tingkat` & `kelas.tingkat` → TINYINT; `blok.nomor` → TINYINT; `ruangan.lab_spesialisasi` & `mata_kuliah.butuh_lab_spesialisasi` → FK; `program_studi.jenjang` → FK; `*.hari` → 7 hari; `pengaturan_dokumen` → singleton; `kelas` & `sesi_jadwal` → unique baru.
- **Dihapus:** `users.program_studi_id`; tabel `ketidaktersediaan` (pola jenis+referensi_id).

> Jika database belum pernah di-deploy: pakai set migrasi v2 (folder `database/migrations`) langsung. Jika sudah ada data produksi: buat migrasi *alter* terpisah (ubah tipe kolom, backfill FK referensi, pindah data ketidaktersediaan ke dua tabel baru, drop kolom lama) — pola yang sama, dijalankan bertahap.
