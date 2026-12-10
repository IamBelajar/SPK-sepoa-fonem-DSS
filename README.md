# SPK Rekrutmen Tenaga Pengajar Sempoa Fonem

Aplikasi Laravel 12 + Inertia React TypeScript untuk seleksi tenaga pengajar menggunakan metode SMART.

## Setup Laragon

1. Buat database MySQL `spk_sempoa_fonem`.
2. Atur `.env` database sesuai MySQL Laragon.
3. Jalankan `composer install` dan `npm install`.
4. Jalankan `php artisan migrate --seed`.
5. Jalankan `npm run dev` dan `php artisan serve`.

## Akun demo

- Email: `admin@sempoafonem.test`
- Password: `password`

## Alur

- Publik: `/` untuk mendaftar.
- Admin: `/login`, `/admin/dashboard`, `/admin/smart-analysis`, `/admin/applicants`.
- Laporan: `/admin/reports/print` dan `/admin/reports/export`.

Bobot, rubrik skor, lookup pendidikan, utility, klasifikasi, dan ranking mengikuti workbook `SPK_Rekrutmen_Tenaga_Pengajar_SMART_Sempoa_Fonem.xlsx`.

## Verifikasi

```text
php artisan test
npx vitest run
npx tsc --noEmit
npm run build
```
