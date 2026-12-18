# Pelamar dan Lamaran Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pisahkan identitas pelamar (sekali per orang) dari lamaran (kriteria per periode), dengan pelamar lama dikenali lewat email.

**Architecture:** `applicants` tinggal identitas (email unik). Tabel baru `applications` menyimpan `period_id` dan `criteria_values`. Kalkulator SMART menerima lamaran dan tetap mengeluarkan baris `applicant` berisi identitas + `criteria_values`, sehingga dashboard, laporan, dan CSV tidak berubah bentuk.

**Tech Stack:** Laravel 12, Inertia v3, React 19, TypeScript, PHPUnit, Vitest.

**Spec:** `docs/superpowers/specs/2026-12-17-pelamar-dan-lamaran-design.md`

## Global Constraints

- Kriteria selalu diisi ulang per periode; form tidak pernah mengisi kriteria dari lamaran lama.
- Email adalah pengenal; nama dan No. WA dari form menimpa identitas.
- Satu lamaran per orang per periode. Pesan penolakan: "Email ini sudah melamar di periode ini."
- Kode pelamar melekat pada identitas (format `A<n>`, tetap dibuat oleh `Applicant::generateNextCode`).
- Aturan periode terkunci bila periode punya lamaran.
- Data lama: 21 baris di MySQL Laragon harus utuh setelah migrasi.

## Review Focus

- Email beda huruf besar/kecil (`Budi@x.test` vs `budi@x.test`): harus dianggap orang yang sama. Simpan email lowercase dan cari dengan lowercase.
- Email dengan spasi di depan/belakang: harus dipangkas sebelum dicari dan disimpan.
- Dua kiriman bersamaan dengan email baru yang sama: satu berhasil, satu ditolak dengan pesan, bukan error 500.
- Data lama dengan email kembar di periode yang sama: migrasi tidak boleh gagal diam-diam.
- Endpoint pencarian email dipanggil saat tidak ada periode aktif: tidak boleh membocorkan data.

---

### Task 1: Migrasi dan model

**Files:** Create `database/migrations/2026_12_17_000001_split_applicants_into_applications.php`, `app/Models/Application.php`. Modify `app/Models/Applicant.php`, `app/Models/Period.php`, `database/seeders/ApplicantSeeder.php`. Test `tests/Feature/ApplicationMigrationTest.php`, `tests/Feature/DatabaseSeederTest.php`.

**Interfaces (produces):**
- `Application` (fillable `applicant_id`, `period_id`, `criteria_values` array cast), `applicant(): BelongsTo`, `period(): BelongsTo`.
- `Applicant::applications(): HasMany`; `Applicant` fillable `code`, `name`, `email`, `phone`.
- `Period::applications(): HasMany` (ganti `applicants()`); `isLocked()` memakai `applications()`.
- `Application::submit(array $identity, Period $period, array $criteriaValues): Application` — transaksi: cari identitas dengan email lowercase+trim, buat (kode baru) atau perbarui nama/No. WA, lalu buat lamaran. Lamaran ganda atau tabrakan unik → `ValidationException` pada `email` dengan pesan di atas.

- [ ] Test migrasi: baris lama dengan `period_id`+`criteria_values` menjadi 1 identitas + 1 lamaran dengan kode dan nilai sama; dua baris lama dengan email sama di periode berbeda menjadi 1 identitas + 2 lamaran; `down()` mengembalikan bentuk lama.
- [ ] Test `submit`: pelamar baru dapat kode baru; email sama (beda huruf besar/spasi) di periode lain memakai identitas yang sama dan menimpa No. WA; email sama di periode sama ditolak.
- [ ] Implement, jalankan test, commit.

### Task 2: Kalkulator, request, controller

**Files:** Modify `SmartCalculatorService.php`, `StoreApplicantRequest.php`, `PublicApplicationController.php`, `Admin/ApplicantController.php`, Dashboard/SmartAnalysis/Report controllers, `routes/web.php`. Create `Admin/ApplicationController.php`.

**Interfaces:**
- `evaluate(Period, Collection<Application>)`; baris `applicant` = identitas + `application_id` + `criteria_values`. `id` tetap id identitas.
- Route publik `GET /applicants/lookup?email=` (throttle 20,1) → `{found: bool, name?: string, phone?: string}`; tanpa periode aktif selalu `{found: false}`.
- Admin identitas: `GET/POST /admin/applicants`, `PUT/DELETE /admin/applicants/{applicant}`, `GET /admin/applicants/{applicant}?period=`.
- Admin lamaran: `POST /admin/applications` (identitas + kriteria + `period_id`), `PUT/DELETE /admin/applications/{application}`.

- [ ] Sesuaikan test yang ada, tambah test lookup, test edit lamaran menolak nilai di luar rubrik, test hapus identitas menghapus lamarannya. Implement, commit.

### Task 3: Frontend

**Files:** `types/smart.ts`, `Pages/Public/Apply.tsx`, `Pages/Admin/Applicants/Index.tsx`, `Pages/Admin/Applicants/Show.tsx`, `Pages/Admin/SmartAnalysis.tsx`, `__tests__/DashboardFilter.test.tsx`.

- [ ] Apply: panggil lookup saat kolom email ditinggalkan; isi nama dan No. WA bila ditemukan; kriteria tidak disentuh.
- [ ] Data Pelamar: kolom Kode, Nama, Email, No. WA, Periode diikuti, Aksi; modal identitas saja; tanpa PeriodPicker.
- [ ] Analisis SMART tab 2: tombol Tambah Lamaran, Edit, Hapus per baris.
- [ ] Detail: identitas, riwayat lamaran, analisis periode terpilih.
- [ ] `tsc`, Vitest, build, cek browser, commit.
