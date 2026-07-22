# Arsitektur SIPENJAD — Clean Architecture + DDD (Laravel)

Struktur project memisahkan **kode bisnis (domain)** dari **framework (Laravel/Eloquent)**, diorganisir per *bounded context* (Domain-Driven Design) dengan tiga lapisan (Clean Architecture).

## Aturan Ketergantungan (Dependency Rule)

```
Presentation/HTTP ─► Application ─► Domain ◄─ Infrastructure
                                     ▲
        (Domain TIDAK bergantung pada apa pun di luar dirinya)
```

- **Domain** — inti bisnis murni PHP: Entity, Value Object, Domain Service, dan **interface** Repository/Contract. Tidak mengenal Laravel/Eloquent.
- **Application** — use case (Command/Query + Handler) yang mengorkestrasi domain. Tidak mengenal Eloquent; hanya bergantung pada interface Domain.
- **Infrastructure** — implementasi teknis: Eloquent model, implementasi Repository, engine penjadwalan, HTTP. Boleh bergantung pada Domain & framework.
- **Pengikatan** interface→implementasi dilakukan di `app/Providers/DomainServiceProvider.php`.

## Bounded Context

| Context | Tanggung jawab | Entitas utama |
|---|---|---|
| `Shared` | Kernel bersama (Value Object: `Hari`, `RentangWaktu`; trait `Singleton`) | — |
| `Identitas` | Pengguna & akses 3 peran, user↔prodi | User |
| `Akademik` | Struktur waktu & prodi | ProgramStudi, TahunAkademik, Semester, Blok |
| `Kurikulum` | Penawaran & kelas | MataKuliah, Kelas, MatriksKompetensi |
| `SumberDaya` | Sumber daya fisik & manusia | Dosen, Laboran, Gedung, Ruangan, SpesialisasiLab |
| `Pengaturan` | Konfigurasi | AturanWaktu, AturanDurasi, PengaturanDokumen, PengaturanBobot |
| `Penjadwalan` | Mesin & hasil jadwal | Scheduler, VersiJadwal, SesiJadwal, PendeteksiBentrok |

## Pohon Folder

```
sipenjad/
├── app/                                  # Lapisan framework (tipis)
│   ├── Http/Controllers/                 # controller tipis -> panggil Application
│   ├── Providers/DomainServiceProvider   # binding kontrak -> implementasi
│   └── Console/
├── src/                                  # PSR-4 "Sipenjad\\": kode domain
│   ├── Shared/
│   │   ├── Domain/ValueObject/           # Hari.php, RentangWaktu.php
│   │   └── Infrastructure/Concern/       # Singleton.php
│   ├── Identitas/
│   │   └── Infrastructure/Persistence/Eloquent/User.php   # belongsToMany prodi
│   ├── Akademik/Infrastructure/Persistence/Eloquent/      # ProgramStudi, Blok, ...
│   ├── Kurikulum/Infrastructure/Persistence/Eloquent/     # MataKuliah, Kelas
│   ├── SumberDaya/Infrastructure/Persistence/Eloquent/    # Dosen, Ruangan, ...
│   ├── Pengaturan/Infrastructure/Persistence/Eloquent/    # PengaturanDokumen (singleton)
│   └── Penjadwalan/
│       ├── Domain/
│       │   ├── Contract/                 # Scheduler, HasilPenjadwalan
│       │   ├── Service/                  # PendeteksiBentrok (aturan bentrok murni)
│       │   ├── Repository/               # SesiJadwalRepository (interface)
│       │   ├── Entity/  Exception/
│       ├── Application/
│       │   └── Command/GenerateJadwal/   # Command + Handler (use case)
│       └── Infrastructure/
│           ├── Scheduler/                # GreedyBacktrackScheduler (pure PHP)
│           ├── Persistence/Eloquent/     # SesiJadwal + RepositoryEloquent
│           └── Http/
├── database/migrations/                  # 26 migrasi v2
├── resources/js/Pages/                   # Inertia + Vue 3
├── routes/  tests/  composer.json
```

## Cara kerja alur "Generate Jadwal"

1. Controller (HTTP) menerima request → membuat `GenerateJadwalCommand`.
2. `GenerateJadwalHandler` (Application) memanggil `Scheduler` (interface Domain).
3. Implementasi `GreedyBacktrackScheduler` (Infrastructure, pure PHP) menyusun jadwal, memakai `PendeteksiBentrok` (Domain) untuk menolak irisan.
4. Hasil disimpan via `SesiJadwalRepository` (interface) → `SesiJadwalRepositoryEloquent`.
5. Dijalankan asinkron melalui Laravel Queue/Job.

## Pemasangan

1. `composer.json` sudah memetakan PSR-4 `Sipenjad\\` → `src/`. Jalankan `composer dump-autoload`.
2. Daftarkan `App\Providers\DomainServiceProvider` (lihat `app/Providers/README.txt`).
3. `php artisan migrate` untuk membuat seluruh tabel.

> Catatan: Eloquent model sengaja diletakkan di lapisan **Infrastructure** (bukan `app/Models`) agar Domain tetap bebas framework. Untuk tim yang baru mengenal DDD, pendekatan ini bisa diadopsi bertahap—mulai dari memisahkan `Penjadwalan` lebih dulu karena paling kaya logika.
