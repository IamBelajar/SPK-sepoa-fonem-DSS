# SPK Rekrutmen Tenaga Pengajar Sempoa Fonem

Aplikasi Laravel 12 + Inertia React TypeScript untuk seleksi tenaga pengajar menggunakan metode SMART per periode rekrutmen.

## Setup Laragon

1. Buat database MySQL `spk_sempoa_fonem`.
2. Atur `.env` database sesuai MySQL Laragon (dan atur `ADMIN_SEED_PASSWORD` jika ingin mengganti kata sandi admin awal).
3. Jalankan `composer install` dan `npm install`.
4. Jalankan `php artisan migrate --seed`.
5. Jalankan `npm run dev` dan `php artisan serve`.

## Akun demo

- Email: `admin@sempoafonem.test`
- Password: nilai `ADMIN_SEED_PASSWORD` di `.env` (default lokal: `password`; ganti sebelum dipakai di lingkungan produksi).

## Struktur Data (`applicants` + `applications`)

- `applicants`: menyimpan identitas pelamar secara permanen (`code` unik `A1`, `A2`, dst., `name`, `email` unik lowercase/trim, `phone`). Satu orang memiliki satu kode selamanya.
- `applications`: menyimpan lamaran per periode (`applicant_id`, `period_id`, `criteria_values` JSON, unik per `applicant_id` + `period_id`). Menghapus pelamar otomatis menghapus seluruh lamarannya (*cascade*).
- `periods`: menyimpan daftar periode rekrutmen, aturan kriteria/bobot/rubrik skor SMART, dan ambang keputusan (`threshold_high`, `threshold_mid`).

## Alur

- **Publik (`/`):** Pelamar mengisi email, nama, no. WhatsApp, dan kriteria periode aktif. Jika email sudah terdaftar, nama dan no. WhatsApp terisi otomatis lewat `GET /applicants/lookup?email=` (kriteria tetap diisi ulang tiap periode; no. WhatsApp baru menimpa nomor lama; pendaftaran ganda di periode yang sama ditolak).
- **Admin:** `/login`, `/admin/dashboard` (ringkasan & peringkat per periode), `/admin/smart-analysis` (5 tab transparansi SMART, editor aturan periode, serta tambah/edit/hapus lamaran di tab **Data Pelamar**), `/admin/applicants` (daftar identitas lintas periode + detail riwayat lamaran di `/admin/applicants/{id}`).
- **Laporan:** `/admin/reports/print` dan `/admin/reports/export` (CSV UTF-8). Halaman dashboard, analisis SMART, dan laporan mendukung pemilihan periode (`?period=`).

## Aturan SMART per periode

- HRD mengatur kriteria, bobot, rubrik skor, dan ambang keputusan di **Analisis SMART > Parameter & Bobot**.
- Aturan bisa diubah selama periode belum memiliki lamaran. Setelah ada lamaran, klik **Periode baru** (aturan disalin) lalu ubah aturannya di periode baru.
- **Jadikan aktif** menentukan periode yang dipakai form pendaftaran publik. Hanya satu periode aktif pada satu waktu.
- Periode pertama "Rekrutmen Desember 2026" memakai aturan workbook `SPK_Rekrutmen_Tenaga_Pengajar_SMART_Sempoa_Fonem.xlsx`. Detail keputusan: `docs/adr/0002-smart-rules-per-recruitment-period.md` dan `docs/superpowers/specs/2026-12-17-pelamar-dan-lamaran-design.md`.

## Limitasi yang diketahui
- Pelamar lama dikenali lewat email tanpa verifikasi kepemilikan. Siapa pun yang tahu email orang lain bisa melamar memakai email itu, sehingga nama dan no. WA pemiliknya tertimpa dan ia tertolak di periode itu ("Email ini sudah melamar di periode ini.").
- Pengaman yang ada: lookup hanya mengembalikan nama dan no. WA yang disamarkan (`0812****0001`), dibatasi `throttle:20,1`, dan hanya aktif saat ada periode terbuka.
- Untuk produksi: tambahkan verifikasi email (tautan atau OTP) sebelum lamaran diterima.

## Verifikasi

```text
php artisan test
npx vitest run
npx tsc --noEmit
npm run build
```

## Struktur Folder Utama

```text
app/
├── Http/Controllers/      # PublicApplicationController, Auth, dan Admin/*
├── Http/Requests/         # StoreApplicationRequest (validasi dinamis per periode)
├── Models/                # Applicant (identitas), Application (lamaran), Period, User
└── Services/Smart/        # SmartCalculatorService & SmartParameters (mesin hitung SMART)
database/
├── migrations/            # Skema users, periods, applicants, applications
└── seeders/               # AdminUserSeeder & ApplicantSeeder (20 sampel Excel)
docs/
├── adr/                   # Catatan keputusan arsitektur (ADR)
├── design-system/         # MASTER.md (token warna & tipografi)
└── superpowers/           # PRD/spesifikasi & rencana implementasi
lang/id/                   # Pesan validasi bahasa Indonesia
resources/js/
├── Components/            # Komponen UI reusable (tabel, chart, modal, editor aturan)
├── Layouts/               # AdminLayout
├── Pages/                 # Halaman Public/Apply, Auth/Login, dan Admin/*
├── __tests__/             # Unit/component test frontend (Vitest)
└── types/                 # Kontrak tipe TypeScript (smart.ts)
routes/web.php             # Daftar route publik, auth, dan admin
tests/                     # Unit & Feature test backend (PHPUnit)
```
