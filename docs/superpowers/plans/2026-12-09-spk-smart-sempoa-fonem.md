# SPK Rekrutmen Tenaga Pengajar (Metode SMART) — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun aplikasi web Sistem Pendukung Keputusan (SPK) Rekrutmen Tenaga Pengajar Lembaga Kursus Sempoa Fonem menggunakan metode SMART dengan portal pendaftaran pelamar publik dan dashboard penyeleksi terintegrasi.

**Architecture:** Aplikasi monolith Laravel (PHP 8.2) + Inertia.js + React TypeScript + Tailwind CSS + MySQL 8.4 berjalan lokal di Laragon. Seluruh parameter SMART bersifat statis sesuai workbook Excel acuan dan dihitung dinamis terhadap seluruh pelamar aktif melalui `SmartCalculatorService`, sehingga pelamar baru yang mendaftar lewat portal publik langsung ikut diperingkatkan di dashboard penyeleksi.

**Tech Stack:** PHP 8.2, Laravel 11/12, Inertia.js (`inertiajs/inertia-laravel` + `@inertiajs/react`), React 18+, TypeScript, Tailwind CSS, Lucide React, Recharts, MySQL 8.4, PHPUnit/Pest, Vitest + React Testing Library.

**Spec:** [2026-12-09-spk-smart-sempoa-fonem-design.md](file:///f:/Mercu%20Semester%207/DSS/Project%20DSS/docs/superpowers/specs/2026-12-09-spk-smart-sempoa-fonem-design.md)

## Global Constraints
- Berjalan lokal di Laragon Windows (PHP 8.2, MySQL 8.4, Node.js/npm) tanpa Docker.
- Wajib mengikuti skill aktif di `.agents/skills/` (41 skill: preset `laravel-react-mysql-full` + `javascript-testing-patterns`, `database-architect`, `typescript-advanced-types`, `documentation-and-adrs`), khususnya `ui-ux-pro-max`, `karpathy-guidelines`, `test-driven-development`, `systematic-debugging`, dan `verification-before-completion`.
- Parameter SMART (bobot $w'_i = [30, 15, 10, 20, 25]$, normalisasi $w_i$, rubrik skor $1\text{–}5$, 19 lookup `C2`, ambang `0.80` / `0.60`) bersifat **statis** sesuai `SPK_Rekrutmen_Tenaga_Pengajar_SMART_Sempoa_Fonem.xlsx`.
- Satu role akun penyeleksi terautentikasi (`/login` -> `/admin/*`); form pendaftaran pelamar (`/` -> `POST /applicants`) terbuka untuk publik tanpa login dan menampilkan pop-up berhasil setelah submit.
- Seluruh file penting (`SPK_Rekrutmen_Tenaga_Pengajar_SMART_Sempoa_Fonem.xlsx`, `.agents/`, `.agents-for-antigravity/`, `docs/`) harus tetap terjaga saat scaffolding Laravel.

## Review Focus
- **Populasi 0 atau 1 pelamar ($C_{\max} = C_{\min}$):** `SmartCalculatorService` tidak boleh melempar `DivisionByZeroError`; jika $C_{\max, j} == C_{\min, j}$, utility kriteria tersebut bernilai `0.0`, dan jika 0 pelamar, ringkasan KPI tetap terisi nilai aman (`0`, `'-'`, `0.0`).
- **Pembulatan batas kategori keputusan:** Nilai akhir `0.79996` dibulatkan 4 desimal (`round($u, 4) === 0.8`) dan diklasifikasikan sebagai `Sangat Direkomendasikan` sesuai rumus Excel `ROUND(H5, 4) >= 0.80`.
- **Peringkat sama (*tie-ranking*):** Dua pelamar dengan nilai akhir $u(a_i)$ persis sama mendapat nomor peringkat yang sama (`RANK(..., 0)`), bukan peringkat berurutan paksa, dengan urutan tampil sekunder berdasarkan `id` naik.
- **Generasi kode pelamar (`A1`, `A2`, ..., `A21`) setelah penghapusan:** Jika `A20` dihapus lalu pelamar baru mendaftar, generator kode tidak boleh menghasilkan `A20` lagi atau menabrak `A19` jika `COUNT` dipakai; harus mengambil angka maksimum kode yang ada (`max numeric suffix + 1`) dalam transaksi/lock.
- **Validasi input kriteria pelamar publik:** Pengalaman desimal negatif, usia di luar rentang wajar (`< 17` atau `> 65`), `C2` di luar 19 opsi lookup, atau jadwal `< 1` / `> 7` harus ditolak oleh `StoreApplicantRequest` dengan pesan validasi bahasa Indonesia per field tanpa crash.

---

### Task 1: Project Scaffolding & Konfigurasi Environment Laragon

**Files:**
- Create: `composer.json`, `package.json`, `vite.config.ts`, `tsconfig.json`, `tailwind.config.js`, `.env`, `vitest.config.ts`, `resources/js/app.tsx`, `resources/views/app.blade.php`
- Preserve: `.agents/`, `.agents-for-antigravity/`, `docs/`, `SPK_Rekrutmen_Tenaga_Pengajar_SMART_Sempoa_Fonem.xlsx`

**Interfaces:**
- Consumes: Laragon PHP 8.2, Composer, MySQL 8.4, Node.js/npm.
- Produces: Skeleton Laravel + Inertia React TypeScript + Tailwind + Recharts + Lucide + Vitest yang terhubung ke database MySQL `spk_sempoa_fonem` (dan SQLite/MySQL test DB untuk PHPUnit).

- [ ] **Step 1: Scaffold Laravel di subfolder sementara lalu pindahkan ke root project tanpa menimpa `.agents/`, `.agents-for-antigravity/`, `docs/`, dan `.xlsx`**
  Run: `composer create-project laravel/laravel _tmp_laravel` lalu pindahkan seluruh isi `_tmp_laravel` (termasuk dotfiles) ke root project dan hapus `_tmp_laravel`.
- [ ] **Step 2: Pasang paket backend & frontend yang dibutuhkan**
  Run: `composer require inertiajs/inertia-laravel` dan `npm install @inertiajs/react react react-dom lucide-react recharts` serta devDependencies `typescript @types/react @types/react-dom @vitejs/plugin-react tailwindcss @tailwindcss/vite vitest @testing-library/react @testing-library/jest-dom jsdom`
- [ ] **Step 3: Konfigurasi `.env` MySQL (`DB_DATABASE=spk_sempoa_fonem`), buat database di MySQL Laragon, dan set up `HandleInertiaRequests` middleware + `resources/views/app.blade.php` + `resources/js/app.tsx` + `tsconfig.json` + `vitest.config.ts`**
- [ ] **Step 4: Verifikasi baseline tooling berjalan bersih**
  Run: `php artisan --version`, `npx tsc --noEmit`, `npm run build`, dan `php artisan test`
  Expected: Semua command exit code 0.
- [ ] **Step 5: Commit**
  ```bash
  git init
  git add .
  git commit -m "chore: scaffold Laravel Inertia React TypeScript project"
  ```

---

### Task 2: Database Schema, Model `Applicant`, dan Seeder (Admin + 20 Data Sampel Excel)

**Files:**
- Create: `database/migrations/2026_12_09_000001_create_applicants_table.php`
- Create: `app/Models/Applicant.php`
- Create: `database/seeders/AdminUserSeeder.php`
- Create: `database/seeders/ApplicantSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/DatabaseSeederTest.php`

**Interfaces:**
- Consumes: Laravel Eloquent & Schema builder (ikuti skill `database-architect` & `database-migration`).
- Produces:
  - Tabel `applicants` (`id`, `code` unique, `name`, `email`, `phone`, `teaching_experience_years` decimal(4,1), `education_level` string(100), `age` unsignedTinyInteger, `certificate_count` unsignedTinyInteger, `schedule_days_per_week` unsignedTinyInteger, timestamps).
  - `Applicant::generateNextCode(): string` (menghasilkan `A1` bila kosong, atau `A` + (max numeric suffix + 1)).
  - `AdminUserSeeder` (`admin@sempoafonem.test` / `password`).
  - `ApplicantSeeder` (tepat 20 data `A1`..`A20` dari sheet `Data Pelamar` Excel).

- [ ] **Step 1: Write the failing test (`tests/Feature/DatabaseSeederTest.php`)**
  Uji bahwa `DatabaseSeeder` membuat 1 user admin (`admin@sempoafonem.test`), 20 pelamar `A1`–`A20` dengan nilai `A1` (`Fika Nuraini`, `1.5`, `S1 PGSD`, `24`, `2`, `4`) dan `A20` (`Rizal Firmansyah`, `3.0`, `S1 Sastra Inggris`, `29`, `3`, `4`), serta `Applicant::generateNextCode()` mengembalikan `'A21'`, dan jika `A19` dihapus saat `A20` masih ada, `generateNextCode()` tetap mengembalikan `'A21'`.
- [ ] **Step 2: Run test to verify it fails**
  Run: `php artisan test --filter=DatabaseSeederTest`
  Expected: FAIL (table/model/seeder not found).
- [ ] **Step 3: Implement migration, `Applicant` model (`$fillable`, `$casts`, `generateNextCode()`), `AdminUserSeeder`, `ApplicantSeeder`, dan daftarkan di `DatabaseSeeder`**
- [ ] **Step 4: Run migration + seeder + test to verify it passes**
  Run: `php artisan migrate:fresh --seed` dan `php artisan test --filter=DatabaseSeederTest`
  Expected: PASS.
- [ ] **Step 5: Commit**
  ```bash
  git add database app/Models/Applicant.php tests/Feature/DatabaseSeederTest.php
  git commit -m "feat: add applicants schema, model, and Excel sample seeders"
  ```

---

### Task 3: Mesin Hitung SMART (`SmartParameters` & `SmartCalculatorService`)

**Files:**
- Create: `app/Services/Smart/SmartParameters.php`
- Create: `app/Services/Smart/SmartCalculatorService.php`
- Test: `tests/Unit/SmartCalculatorServiceTest.php`

**Interfaces:**
- Consumes: `Illuminate\Support\Collection<int, App\Models\Applicant>`.
- Produces:
  - `SmartParameters::CRITERIA` (kode `C1`–`C5`, nama, satuan, tipe `Benefit`, `weight` `[30,15,10,20,25]`, `normalized_weight` `[0.30,0.15,0.10,0.20,0.25]`).
  - `SmartParameters::EDUCATION_SCORES` (array asosiatif tepat 19 opsi jurusan $\rightarrow$ skor `1..5` + label kategori).
  - `SmartParameters::scoreC1(float $years): int`, `scoreC2(string $education): int`, `scoreC3(int $age): int`, `scoreC4(int $certs): int`, `scoreC5(int $days): int`.
  - `SmartParameters::classify(float $finalScore): string` (memakai `round($finalScore, 4)`).
  - `SmartCalculatorService::evaluate(Collection $applicants): array` mengembalikan struktur terstandar:
    - `parameters`: kriteria, bobot, rubrik, lookup C2, ambang keputusan
    - `bounds`: `cmin` & `cmax` per kriteria `C1..C5`
    - `rows`: daftar pelamar terurut asli dengan `applicant`, `scores`, `utilities`, `weighted_utilities`, `final_score`, `rounded_score`, `rank`, `category`
    - `ranked`: `rows` terurut berdasarkan `rank` naik lalu `id` naik
    - `summary`: `total_applicants`, `top_applicant`, `highest_score`, `average_score`, `min_score`, `stdev_score`, `counts` (`Sangat Direkomendasikan`, `Dipertimbangkan`, `Belum Memenuhi`)

- [ ] **Step 1: Write the failing tests (`tests/Unit/SmartCalculatorServiceTest.php`)**
  Sertakan:
  1. `test_golden_dataset_20_applicants_matches_excel_exactly`: cek `cmin = [1,1,1,1,1]`, `cmax = [5,5,5,5,5]`, Rank #1 `A13 Fitria Handayani` (`0.95`, `Sangat Direkomendasikan`), Rank #2 `A7 Galuh Pramesti` (`0.9375`), Rank #3 `A3 Dwi Lestari` (`0.925`), Rank #4 `A6 Hesti Purwanti` (`0.8625`), Rank #5 `A16 Tika Wulansari` (`0.8375`), Rank #20 `A17 Feri Ramadhan` (`0.1125`, `Belum Memenuhi`), serta `counts = ['Sangat Direkomendasikan' => 7, 'Dipertimbangkan' => 7, 'Belum Memenuhi' => 6]`.
  2. `test_empty_collection_returns_safe_zero_summary`: 0 pelamar tidak error.
  3. `test_single_applicant_avoids_division_by_zero_and_returns_zero_utilities`: 1 pelamar ($C_{\max} = C_{\min}$) menghasilkan utility `0.0` dan `final_score = 0.0`.
  4. `test_tie_ranking_and_four_decimal_rounding_threshold`: dua pelamar identik mendapat `rank = 1` keduanya; nilai `0.79996` terklasifikasi `Sangat Direkomendasikan`.
- [ ] **Step 2: Run test to verify it fails**
  Run: `php artisan test --filter=SmartCalculatorServiceTest`
  Expected: FAIL (class not found).
- [ ] **Step 3: Implement `SmartParameters` and `SmartCalculatorService`**
- [ ] **Step 4: Run test to verify it passes**
  Run: `php artisan test --filter=SmartCalculatorServiceTest`
  Expected: PASS (all 4 test cases pass).
- [ ] **Step 5: Commit**
  ```bash
  git add app/Services/Smart tests/Unit/SmartCalculatorServiceTest.php
  git commit -m "feat: implement SMART parameters and calculator service with golden tests"
  ```

---

### Task 4: Portal Pendaftaran Pelamar Publik (`/`, `POST /applicants`) & Pop-up Berhasil

**Files:**
- Create: `app/Http/Requests/StoreApplicantRequest.php`
- Create: `app/Http/Controllers/PublicApplicationController.php`
- Create: `resources/js/types/smart.ts`
- Create: `resources/js/Layouts/PublicLayout.tsx`
- Create: `resources/js/Components/ApplicantForm.tsx`
- Create: `resources/js/Components/SubmissionSuccessModal.tsx`
- Create: `resources/js/Pages/Public/Apply.tsx`
- Modify: `app/Http/Middleware/HandleInertiaRequests.php`, `routes/web.php`
- Test: `tests/Feature/PublicApplicationTest.php`, `resources/js/Components/__tests__/SubmissionSuccessModal.test.tsx`

**Interfaces:**
- Consumes: `SmartParameters::EDUCATION_SCORES`, `Applicant::generateNextCode()`.
- Produces:
  - `GET /` merender `Public/Apply` dengan props `educationOptions: string[]`.
  - `POST /applicants` memvalidasi `name`, `email`, `phone`, `teaching_experience_years` (`numeric|min:0|max:50`), `education_level` (`Rule::in(...)` 19 opsi), `age` (`integer|min:17|max:65`), `certificate_count` (`integer|min:0|max:50`), `schedule_days_per_week` (`integer|min:1|max:7`), menyimpan record, dan redirect `/` dengan flash `submission_success: { code, name }`.
  - Desain UI portal publik mengikuti skill `ui-ux-pro-max` & `tailwind-design-system` (bersih, ramah pelamar, responsif, modal pop-up berhasil dengan kode pelamar jelas dan tombol tutup/daftar ulang).

- [ ] **Step 1: Write failing backend & frontend tests**
  - `PublicApplicationTest`: uji `GET /` status 200 & memuat 19 opsi `educationOptions`; uji `POST /applicants` valid menyimpan pelamar `A21` di DB dan set flash `submission_success`; uji input invalid (`age=15`, `education_level='S1 Fiktif'`, `teaching_experience_years=-1`, `schedule_days_per_week=8`) menghasilkan error validasi per field.
  - `SubmissionSuccessModal.test.tsx`: uji modal merender kode pelamar (`A21`), nama pelamar, dan memanggil `onClose` saat tombol tutup diklik.
- [ ] **Step 2: Run tests to verify they fail**
  Run: `php artisan test --filter=PublicApplicationTest` dan `npx vitest run`
  Expected: FAIL.
- [ ] **Step 3: Implement backend (`StoreApplicantRequest`, `PublicApplicationController`, `HandleInertiaRequests` flash sharing, `routes/web.php`) dan frontend (`smart.ts`, `PublicLayout`, `ApplicantForm`, `SubmissionSuccessModal`, `Public/Apply`)**
- [ ] **Step 4: Run tests and typecheck to verify pass**
  Run: `php artisan test --filter=PublicApplicationTest`, `npx vitest run`, `npx tsc --noEmit`
  Expected: PASS.
- [ ] **Step 5: Commit**
  ```bash
  git add app/Http database routes resources/js tests
  git commit -m "feat: add public applicant registration portal and success popup"
  ```

---

### Task 5: Autentikasi Penyeleksi (`/login`, `/logout`, Middleware Proteksi)

**Files:**
- Create: `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- Create: `resources/js/Pages/Auth/Login.tsx`
- Modify: `routes/web.php`, `bootstrap/app.php` (pastikan redirect guest ke `/login`)
- Test: `tests/Feature/AdminAuthTest.php`

**Interfaces:**
- Consumes: `User` model + Laravel session auth (`auth-implementation-patterns`).
- Produces: Route `/login` (GET/POST) dan `/logout` (POST), redirect terautentikasi ke `/admin/dashboard`, serta proteksi seluruh route `/admin/*` dengan middleware `auth`.

- [ ] **Step 1: Write failing test (`tests/Feature/AdminAuthTest.php`)**
  Uji tamu mengakses `/admin/dashboard` diarahkan ke `/login`; login kredensial valid mengarah ke `/admin/dashboard`; login salah kembali dengan error validasi; logout mengakhiri sesi.
- [ ] **Step 2: Run test to verify it fails**
  Run: `php artisan test --filter=AdminAuthTest`
  Expected: FAIL.
- [ ] **Step 3: Implement `AuthenticatedSessionController`, `Auth/Login.tsx`, dan route auth**
- [ ] **Step 4: Run test to verify it passes**
  Run: `php artisan test --filter=AdminAuthTest`
  Expected: PASS.
- [ ] **Step 5: Commit**
  ```bash
  git add app/Http/Controllers/Auth resources/js/Pages/Auth routes/web.php tests/Feature/AdminAuthTest.php
  git commit -m "feat: add selector authentication and admin route protection"
  ```

---

### Task 6: Dashboard Penyeleksi (`/admin/dashboard`) — KPI, Grafik Top 5 & Tabel Peringkat

**Files:**
- Create: `app/Http/Controllers/Admin/DashboardController.php`
- Create: `resources/js/Layouts/AdminLayout.tsx`
- Create: `resources/js/Components/DecisionBadge.tsx`
- Create: `resources/js/Components/TopFiveContributionChart.tsx`
- Create: `resources/js/Pages/Admin/Dashboard.tsx`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminDashboardTest.php`, `resources/js/Pages/Admin/__tests__/DashboardFilter.test.tsx`

**Interfaces:**
- Consumes: `SmartCalculatorService::evaluate()`.
- Produces:
  - `GET /admin/dashboard` merender `Admin/Dashboard` dengan props `summary`, `ranked` (seluruh baris terurut), dan `topFive` (5 teratas untuk grafik stacked bar kontribusi $w_1 u_1 \dots w_5 u_5$).
  - Filter pencarian nama/kode dan filter kategori (`Semua`, `Sangat Direkomendasikan`, `Dipertimbangkan`, `Belum Memenuhi`) di sisi klien secara instan.

- [ ] **Step 1: Write failing tests**
  - `AdminDashboardTest`: pastikan `/admin/dashboard` mengembalikan `summary.total_applicants === 20`, `summary.top_applicant === 'Fitria Handayani'`, `ranked` terurut mulai dari `A13` (`0.95`).
  - `DashboardFilter.test.tsx`: pastikan filter kategori & pencarian nama memfilter baris tabel peringkat dengan benar.
- [ ] **Step 2: Run tests to verify they fail**
  Run: `php artisan test --filter=AdminDashboardTest` dan `npx vitest run`
  Expected: FAIL.
- [ ] **Step 3: Implement `DashboardController`, `AdminLayout`, `DecisionBadge`, `TopFiveContributionChart`, dan `Admin/Dashboard.tsx` (menggunakan prinsip visual `ui-ux-pro-max` & `tailwind-design-system`)**
- [ ] **Step 4: Run tests + typecheck to verify pass**
  Run: `php artisan test --filter=AdminDashboardTest`, `npx vitest run`, `npx tsc --noEmit`
  Expected: PASS.
- [ ] **Step 5: Commit**
  ```bash
  git add app/Http/Controllers/Admin/DashboardController.php resources/js routes/web.php tests
  git commit -m "feat: add admin dashboard with SMART KPIs, top 5 chart, and ranking table"
  ```

---

### Task 7: Halaman Transparansi Perhitungan 5 Tahap SMART (`/admin/smart-analysis`)

**Files:**
- Create: `app/Http/Controllers/Admin/SmartAnalysisController.php`
- Create: `resources/js/Pages/Admin/SmartAnalysis.tsx`
- Modify: `routes/web.php`
- Test: `tests/Feature/SmartAnalysisPageTest.php`

**Interfaces:**
- Consumes: `SmartCalculatorService::evaluate()`.
- Produces: `GET /admin/smart-analysis` merender `Admin/SmartAnalysis` dengan 5 tab interaktif persis struktur Excel (`Parameter & Bobot`, `Data Pelamar`, `Matriks Skor & Cmin/Cmax`, `Nilai Utility`, `Nilai Akhir & Klasifikasi`).

- [ ] **Step 1: Write failing test (`tests/Feature/SmartAnalysisPageTest.php`)**
  Uji `/admin/smart-analysis` mengirim lengkap `parameters`, `bounds` (`cmin`/`cmax`), `rows`, dan `statistics` (mean, min, max, stdev).
- [ ] **Step 2: Run test to verify it fails**
  Run: `php artisan test --filter=SmartAnalysisPageTest`
  Expected: FAIL.
- [ ] **Step 3: Implement `SmartAnalysisController` dan `Admin/SmartAnalysis.tsx` dengan navigasi 5 tab**
- [ ] **Step 4: Run test + typecheck**
  Run: `php artisan test --filter=SmartAnalysisPageTest` dan `npx tsc --noEmit`
  Expected: PASS.
- [ ] **Step 5: Commit**
  ```bash
  git add app/Http/Controllers/Admin/SmartAnalysisController.php resources/js/Pages/Admin/SmartAnalysis.tsx routes/web.php tests/Feature/SmartAnalysisPageTest.php
  git commit -m "feat: add 5-stage SMART calculation transparency view"
  ```

---

### Task 8: Kelola Data Pelamar (CRUD + Detail) & Export CSV / Cetak PDF Laporan

**Files:**
- Create: `app/Http/Controllers/Admin/ApplicantController.php`
- Create: `app/Http/Controllers/Admin/ReportController.php`
- Create: `resources/js/Pages/Admin/Applicants/Index.tsx`
- Create: `resources/js/Pages/Admin/Applicants/Show.tsx`
- Create: `resources/js/Pages/Admin/Reports/Print.tsx`
- Modify: `routes/web.php`, `app/Http/Requests/StoreApplicantRequest.php` (atau reuse untuk update)
- Test: `tests/Feature/AdminApplicantCrudTest.php`, `tests/Feature/ReportExportTest.php`

**Interfaces:**
- Consumes: `Applicant` model, `StoreApplicantRequest`, `SmartCalculatorService`.
- Produces:
  - CRUD pelamar di `/admin/applicants` (index, store manual, update, destroy) dan detail individu `/admin/applicants/{applicant}` (profil + breakdown skor/utility/kontribusi SMART-nya).
  - `/admin/reports/print` (tampilan laporan resmi Sempoa Fonem siap `window.print()`).
  - `/admin/reports/export` (streaming download CSV UTF-8 dengan BOM agar rapi saat dibuka di Microsoft Excel).

- [ ] **Step 1: Write failing tests (`AdminApplicantCrudTest` dan `ReportExportTest`)**
  Uji admin dapat tambah, edit, hapus pelamar, melihat halaman detail pelamar, mengakses halaman print, dan mengunduh CSV ber-header `Rank,Kode,Nama Pelamar,Email,No. WhatsApp,C1 Pengalaman,C2 Pendidikan,C3 Usia,C4 Sertifikat,C5 Jadwal,Nilai Akhir,Kategori Keputusan`.
- [ ] **Step 2: Run tests to verify they fail**
  Run: `php artisan test --filter="AdminApplicantCrudTest|ReportExportTest"`
  Expected: FAIL.
- [ ] **Step 3: Implement `ApplicantController`, `ReportController`, dan halaman `Applicants/Index`, `Applicants/Show`, `Reports/Print`**
- [ ] **Step 4: Run tests + typecheck**
  Run: `php artisan test --filter="AdminApplicantCrudTest|ReportExportTest"` dan `npx tsc --noEmit`
  Expected: PASS.
- [ ] **Step 5: Commit**
  ```bash
  git add app/Http/Controllers/Admin resources/js/Pages/Admin routes/web.php tests
  git commit -m "feat: add admin applicant CRUD, detail view, print report, and CSV export"
  ```

---

### Task 9: Verifikasi Akhir & Dokumentasi Menyeluruh

**Files:**
- Create: `README.md` (panduan setup Laragon, akun demo admin, alur penggunaan, & referensi Excel)
- Modify: `docs/adr/0001-smart-monolith-inertia-architecture.md` (ADR singkat menggunakan skill `documentation-and-adrs`)

**Interfaces:**
- Consumes: Seluruh aplikasi & test suite.
- Produces: Bukti verifikasi menyeluruh (`verification-before-completion`).

- [ ] **Step 1: Jalankan seluruh automated test suite & build**
  Run: `php artisan test`, `npx vitest run`, `npx tsc --noEmit`, `npm run build`
  Expected: 100% PASS tanpa warning/error fatal.
- [ ] **Step 2: Jalankan uji end-to-end lokal di Laragon / `php artisan serve`**
  Verifikasi alur nyata: buka `/` $\rightarrow$ daftar pelamar baru $\rightarrow$ pop-up berhasil muncul dengan kode `A21` $\rightarrow$ login ke `/login` $\rightarrow$ cek `A21` otomatis masuk ke `/admin/dashboard` & `/admin/smart-analysis` dengan ranking terhitung ulang $\rightarrow$ test export CSV & print view.
- [ ] **Step 3: Tulis `README.md` & ADR singkat, lalu commit**
  ```bash
  git add README.md docs/adr
  git commit -m "docs: add setup guide and architecture decision record"
  ```
