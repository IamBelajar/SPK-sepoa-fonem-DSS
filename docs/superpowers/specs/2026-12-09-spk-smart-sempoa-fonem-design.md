# PRD & Dokumen Desain Sistem
**Judul Proyek:** Sistem Pendukung Keputusan (SPK) Rekrutmen Tenaga Pengajar Menggunakan Metode SMART pada Lembaga Kursus Sempoa Fonem  
**Tanggal:** 2026-12-09  
**Status:** Disetujui (Sedang dalam Eksekusi — Selesai sampai Task 2)

> [!NOTE]
> **Status Eksekusi Proyek (Per 2026-12-09):**
> Implementasi dihentikan sementara setelah **Task 2** selesai sesuai arahan user.
> - **[x] Task 1 — Scaffolding Laravel + Inertia React TypeScript + Tailwind + Vitest + Design System (`ui-ux-pro-max`):** Selesai & terverifikasi (`php artisan test`, `tsc --noEmit`, `npm run build` lolos).
> - **[x] Task 2 — Database Schema (`applicants`), Model `Applicant`, `AdminUserSeeder`, & `ApplicantSeeder` (20 Data Sampel Excel `A1`–`A20`):** Selesai & terverifikasi (`DatabaseSeederTest` dan seluruh suite 4 test lolos).
> - **[ ] Task 3 — Mesin Hitung SMART (`SmartParameters` & `SmartCalculatorService`):** Belum dieksekusi.
> - **[ ] Task 4 — Portal Pendaftaran Pelamar Publik (`/`) & Pop-up Berhasil:** Belum dieksekusi.
> - **[ ] Task 5 — Autentikasi Penyeleksi (`/login`, `/logout`, Proteksi Route `/admin/*`):** Belum dieksekusi.
> - **[ ] Task 6 — Dashboard Penyeleksi (`/admin/dashboard` — KPI, Grafik Top 5, Tabel Ranking):** Belum dieksekusi.
> - **[ ] Task 7 — Halaman Transparansi 5 Tahap SMART (`/admin/smart-analysis`):** Belum dieksekusi.
> - **[ ] Task 8 — Kelola Pelamar (`/admin/applicants` CRUD + Detail) & Export CSV / Cetak PDF:** Belum dieksekusi.
> - **[ ] Task 9 — Verifikasi Akhir & Dokumentasi (`README.md` + ADR):** Belum dieksekusi.
>
> *Catatan lingkungan lokal:* `.env` dikonfigurasi ke MySQL Laragon (`DB_DATABASE=spk_sempoa_fonem`), sedangkan test suite PHPUnit berjalan terisolasi menggunakan SQLite `:memory:`. Saat melanjutkan nanti, pastikan service MySQL di Laragon aktif dan database `spk_sempoa_fonem` dibuat lalu jalankan `php artisan migrate --seed`.

---

## 1. Ringkasan Eksekutif & Tujuan (Intent & Why)
Aplikasi web ini dikembangkan untuk memenuhi proyek mata kuliah *Decision Support System* (DSS) dengan studi kasus nyata rekrutmen tenaga pengajar di **Lembaga Kursus Sempoa Fonem**. Tujuannya adalah menggantikan proses seleksi manual di spreadsheet menjadi sistem web yang mudah digunakan oleh dua pihak:
1. **Pelamar (Publik):** Dapat mengisi formulir pendaftaran berdasarkan 5 kriteria penilaian yang jelas dan langsung mendapatkan umpan balik konfirmasi (pop-up berhasil).
2. **Penyeleksi — HRD / Admin / Pimpinan (1 Role):** Dapat memantau pelamar masuk, melihat hasil perhitungan metode **SMART (*Simple Multi-Attribute Rating Technique*)** secara transparan di setiap tahapannya (persis seperti model Excel acuan), melihat peringkat otomatis, dan mencetak/mengekspor laporan keputusan.

### Goals
- Mengimplementasikan logika perhitungan SMART dari `SPK_Rekrutmen_Tenaga_Pengajar_SMART_Sempoa_Fonem.xlsx` dengan akurasi 100% (hingga pembulatan 4 desimal dan aturan batas skor).
- Menyediakan portal pendaftaran pelamar yang sederhana, tervalidasi, dan menampilkan pop-up konfirmasi setelah pengiriman berhasil.
- Menyediakan dashboard penyeleksi dengan ringkasan KPI, grafik kontribusi Top 5 kandidat, tabel peringkat otomatis, rincian perhitungan per tahap SMART, pengelolaan data pelamar, dan fitur cetak/export laporan.
- Mengisi database awal (*seeder*) dengan 20 data pelamar sampel (`A1`–`A20`) dari Excel agar sistem siap didemokan dan diverifikasi sejak awal.

### Non-Goals & Anti-Goals
- **Non-Goal:** Pengubahan bobot, rubrik skor, atau ambang keputusan lewat UI admin (disepakati bersifat **statis** sesuai Excel).
- **Non-Goal:** Multi-role approval bertingkat antara HRD dan Pimpinan, manajemen jadwal wawancara/psikotes lanjutan, atau pengiriman email/WhatsApp otomatis.
- **Non-Goal:** Containerisasi Docker (berjalan lokal di Laragon Windows).
- **Anti-Goal:** Perhitungan nilai akhir di sistem web yang menyimpang dari hasil rumus Excel pada dataset sampel, atau pembagian nol (`DivisionByZeroError`) ketika pelamar hanya berjumlah 1 orang atau memiliki skor identik pada suatu kriteria.

---

## 2. Keputusan Arsitektur & Pendekatan yang Dipilih

Tiga opsi pendekatan telah dievaluasi:
1. **Opsi 1 — Laravel REST API + React SPA (Terpisah):** Pemisahan `backend/` dan `frontend/` dengan komunikasi JSON + Sanctum token + CORS. Bagus jika butuh kontrak REST API eksplisit atau multi-klien, tetapi menambah kompleksitas konfigurasi CORS, token, dan menjalankan dua server secara terpisah.
2. **Opsi 2 — Laravel + Inertia.js (React + TypeScript + Tailwind) + MySQL *(Dipilih)*:** Satu codebase terpadu (*monolith*) di Laragon. Laravel menangani routing, validasi, session/CSRF auth, database, dan mesin hitung SMART, lalu mengirim props langsung ke komponen React TypeScript via Inertia. Tidak memerlukan setup CORS maupun manajemen token manual, namun tetap memakai UI modern React + Tailwind.
3. **Opsi 3 — Full-Stack TypeScript (Next.js / Express + React):** Satu bahasa TypeScript, tetapi tidak memanfaatkan preset skill utama `laravel-react-mysql-*` yang telah disiapkan di `.agents-for-antigravity` maupun lingkungan Laragon (PHP 8.2 + MySQL 8.4) yang sudah terpasang.

---

## 3. Tools, Tech Stack & Aturan Penggunaan Skill

### Tools & Environment Pengembangan
- **Runtime Lokal:** Laragon (Windows) — PHP 8.2, MySQL 8.4, Composer, Node.js & npm.
- **Backend Framework:** Laravel 11/12 (PHP 8.2+) + Inertia.js Laravel Adapter.
- **Frontend Stack:** React 18+, TypeScript, Vite, Tailwind CSS, Lucide Icons, dan library grafik ringan (Recharts) untuk visualisasi kontribusi bobot × utility Top 5.
- **Export / Laporan:** Cetak laporan terformat (`window.print()` dengan stylesheet `@media print` yang rapi untuk PDF) serta export data ranking ke CSV (dapat dibuka langsung di Excel).
- **Testing:** PHPUnit / Pest (unit test mesin SMART & feature test HTTP/Inertia), serta TypeScript typecheck (`tsc --noEmit`) & Vite build check.

### Aturan Pengembangan dengan `.agents-for-antigravity`
Skill proyek dipasang ke `<project>/.agents/skills/` menggunakan preset `laravel-react-mysql-full` ditambah 4 skill tambahan (`javascript-testing-patterns`, `database-architect`, `typescript-advanced-types`, `documentation-and-adrs`) melalui perintah:
```powershell
.\.agents-for-antigravity\scripts\apply-skills.cmd -TargetProject "." -Preset laravel-react-mysql-full -Skills "javascript-testing-patterns,database-architect,typescript-advanced-types,documentation-and-adrs"
```
Total **41 skill aktif**, dengan penekanan khusus sesuai aturan proyek pada:
- **Workflow & Disiplin Kode:** `writing-plans`, `test-driven-development`, `karpathy-guidelines`, `systematic-debugging`, `verification-before-completion`.
- **Desain UI/UX & Frontend:** `ui-ux-pro-max`, `design-system`, `tailwind-design-system`, `ui-styling`, `typescript-pro`, `typescript-advanced-types`, `javascript-testing-patterns`, `e2e-testing-patterns`.
- **Backend, Auth & Database:** `php-pro`, `auth-implementation-patterns`, `backend-security-coder`, `database-architect`, `database-migration`, `sql-pro`, `sql-optimization-patterns`.
- **Dokumentasi:** `documentation-and-adrs`.

---

## 4. Alur Sistem (System Flow)

```mermaid
flowchart LR
    P["Pelamar (Publik)"] -->|"1. Buka / (Form Pendaftaran)"| F["Isi Identitas + C1..C5"]
    F -->|"2. Submit POST /applicants"| V{"Validasi Backend"}
    V -->|"Gagal"| F
    V -->|"Lolos"| DB[("MySQL: applicants")]
    DB -->|"3. Redirect + Flash Success"| POP["Pop-up Berhasil + Kode Pelamar"]

    A["Penyeleksi (HRD/Admin/Pimpinan)"] -->|"Login /login"| AUTH{"Session Auth"}
    AUTH -->|"Valid"| DASH["/admin/dashboard"]
    DB -->|"Ambil Semua Pelamar"| SMART["SmartCalculatorService"]
    SMART -->|"Skor -> Cmin/Cmax -> Utility -> u(ai) -> Rank"| DASH
    DASH --> DETAIL["/admin/smart-analysis & /admin/applicants"]
    DASH --> EXPORT["Export CSV / Cetak PDF"]
```

### Alur 1: Pendaftaran Pelamar (Publik)
1. Pelamar membuka halaman utama (`/`). Halaman menampilkan informasi singkat lowongan tenaga pengajar Lembaga Kursus Sempoa Fonem serta formulir pendaftaran.
2. Pelamar mengisi:
   - **Identitas & Kontak (usulan default):** Nama Lengkap, Email, No. WhatsApp.
   - **5 Kriteria SMART:**
     - `C1` Pengalaman Mengajar (tahun, angka desimal $\ge 0$, misal `1.5`).
     - `C2` Jenjang & Jurusan Pendidikan (*dropdown* berisi tepat 19 opsi sesuai tabel lookup Excel).
     - `C3` Usia (tahun, bilangan bulat, misal `17`–`65`).
     - `C4` Keterampilan Tambahan / Jumlah Sertifikat (bilangan bulat $\ge 0$).
     - `C5` Ketersediaan Jadwal Mengajar (hari/minggu, bilangan bulat `1`–`7`).
3. Saat tombol **Kirim Lamaran** ditekan, Inertia mengirim `POST /applicants`.
4. Backend memvalidasi input, men-generate kode pelamar berurutan berikutnya (misal `A21` setelah 20 data seeder `A1`–`A20`), menyimpan ke MySQL, dan mengembalikan response redirect dengan flash data sukses (`code`, `name`).
5. Frontend menangkap flash data sukses dan langsung menampilkan **Modal Pop-up Berhasil** berisi kode pendaftaran pelamar dan pesan bahwa data telah masuk ke tim penyeleksi.

### Alur 2: Seleksi oleh Penyeleksi (Authenticated — 1 Role)
1. HRD / Admin / Pimpinan membuka `/login` dan masuk dengan akun penyeleksi.
2. Masuk ke `/admin/dashboard`:
   - **6 Kartu KPI** (menyamai sheet `Ranking & Dashboard`): Total Pelamar, Peringkat #1 Terbaik, Nilai Akhir Tertinggi, Rata-rata Nilai Akhir, Jumlah *Sangat Direkomendasikan*, serta ringkasan jumlah *Dipertimbangkan* & *Belum Memenuhi*.
   - **Grafik Kontribusi Bobot × Utility (Top 5 Pelamar):** Stacked bar chart memperlihatkan kontribusi $w_1 u_1$ s.d. $w_5 u_5$ hingga membentuk nilai akhir $u(a_i)$.
   - **Tabel Peringkat Terurut Otomatis:** Menampilkan Rank, Kode, Nama, Pengalaman, Pendidikan, Usia, Nilai Akhir $u(a_i)$, dan Badge Kategori Keputusan. Dilengkapi pencarian nama/kode dan filter kategori keputusan.
3. Penyeleksi dapat membuka `/admin/smart-analysis` untuk melihat transparansi perhitungan SMART dalam 5 tab terstruktur (mengikuti sheet Excel):
   - Tab 1: **Parameter & Bobot** (daftar kriteria, bobot $w'_i$, normalisasi $w_i$, rubrik skor $1\text{–}5$, lookup 19 jurusan `C2`, ambang keputusan).
   - Tab 2: **Data Pelamar Mentah** (input asli + statistik min/max/rata-rata).
   - Tab 3: **Matriks Skor ($1\text{–}5$)** + baris $C_{\min}$ dan $C_{\max}$ per kriteria.
   - Tab 4: **Nilai Utility $u_j(a_i)$** + rata-rata utility.
   - Tab 5: **Nilai Akhir $u(a_i)$, Ranking & Kategori** + statistik mean, max, min, dan standar deviasi.
4. Penyeleksi dapat mengelola data pelamar di `/admin/applicants` (lihat detail profil + rincian skor individu, tambah pelamar secara manual oleh admin, edit data jika ada salah ketik pelamar, hapus pelamar), serta mencetak laporan (`/admin/reports/print`) atau mengunduh CSV (`/admin/reports/export`).

---

## 5. Spesifikasi Logika & Rumus Metode SMART (Statis Sesuai Excel)

Seluruh konstanta dan rumus di bawah diturunkan langsung dari [SPK_Rekrutmen_Tenaga_Pengajar_SMART_Sempoa_Fonem.xlsx](file:///f:/Mercu%20Semester%207/DSS/Project%20DSS/SPK_Rekrutmen_Tenaga_Pengajar_SMART_Sempoa_Fonem.xlsx).

### 5.1 Kriteria & Bobot (Tahap #1–#3)
Semua kriteria bertipe **Benefit**:

| Kode | Nama Kriteria | Satuan / Indikator | Tipe | Bobot $w'_i$ | Normalisasi $w_i = w'_i / \sum w'_j$ |
| :--- | :--- | :--- | :--- | :---: | :---: |
| `C1` | Pengalaman Mengajar | Tahun | Benefit | 30 | `0.30` |
| `C2` | Jenjang Pendidikan | Tingkat & Jurusan | Benefit | 15 | `0.15` |
| `C3` | Usia | Tahun (Skor Optimal) | Benefit | 10 | `0.10` |
| `C4` | Keterampilan Tambahan | Jumlah Sertifikat | Benefit | 20 | `0.20` |
| `C5` | Ketersediaan Jadwal Mengajar | Hari / Minggu | Benefit | 25 | `0.25` |
| **Total** | | | | **100** | **1.00** |

### 5.2 Aturan Konversi Input ke Skor $1\text{–}5$ (Tahap #4)
- **`C1` Pengalaman Mengajar (Tahun)** *(mengikuti kondisi batas persis di rumus Excel `=1+(C>0)+(C>=1)+(C>=2)+(C>3)`)*:
  - $x = 0$ $\rightarrow$ Skor **1** (*Sangat Kurang*)
  - $0 < x < 1$ $\rightarrow$ Skor **2** (*Kurang*)
  - $1 \le x < 2$ $\rightarrow$ Skor **3** (*Cukup*)
  - $2 \le x \le 3$ $\rightarrow$ Skor **4** (*Baik*)
  - $x > 3$ $\rightarrow$ Skor **5** (*Sangat Baik*)
- **`C2` Jenjang & Jurusan Pendidikan** *(exact lookup 19 opsi)*:
  - **Skor 5 (Sangat Baik):** `S1 PGSD`, `S1 PGPAUD`, `S1 Pendidikan Matematika`, `S1 Psikologi`, `D4 PGSD`
  - **Skor 4 (Baik):** `S1 Pendidikan Bahasa Indonesia`, `S1 Sastra Inggris`, `S1 Ilmu Komunikasi`, `S1 Manajemen`, `D4 Akuntansi`
  - **Skor 3 (Cukup):** `D3 Bahasa Inggris`, `D3 Administrasi Perkantoran`, `D3 Manajemen Informatika`
  - **Skor 2 (Kurang):** `SMK Otomatisasi Tata Kelola Perkantoran`, `SMK Layanan Sosial`, `SMK Komunikasi / Perkantoran Lainnya`
  - **Skor 1 (Sangat Kurang):** `SMK Teknik Komputer dan Jaringan`, `SMA IPS`, `SMA IPA`
- **`C3` Usia (Tahun — Rentang Optimal Non-Linear):**
  - $21 \le \text{usia} \le 26$ $\rightarrow$ Skor **5** (*Sangat Baik*)
  - $27 \le \text{usia} \le 30$ $\rightarrow$ Skor **4** (*Baik*)
  - $19 \le \text{usia} \le 20$ $\rightarrow$ Skor **3** (*Cukup*)
  - $31 \le \text{usia} \le 35$ $\rightarrow$ Skor **2** (*Kurang*)
  - $\text{usia} < 19$ atau $\text{usia} > 35$ $\rightarrow$ Skor **1** (*Sangat Kurang*)
- **`C4` Jumlah Sertifikat:**
  - $0$ $\rightarrow$ **1**, $1$ $\rightarrow$ **2**, $2$ $\rightarrow$ **3**, $3$ $\rightarrow$ **4**, $\ge 4$ $\rightarrow$ **5**
- **`C5` Ketersediaan Jadwal (Hari/Minggu):**
  - $\le 1$ $\rightarrow$ **1**, $2$ $\rightarrow$ **2**, $3$ $\rightarrow$ **3**, $4$ $\rightarrow$ **4**, $\ge 5$ $\rightarrow$ **5**

### 5.3 Penentuan $C_{\min}$, $C_{\max}$, Utility, Nilai Akhir & Keputusan (Tahap #5–#7)
1. Untuk tiap kriteria $j \in \{C1..C5\}$, hitung dari seluruh pelamar aktif:
   - $C_{\min, j} = \min_i (\text{Skor}_{i, j})$
   - $C_{\max, j} = \max_i (\text{Skor}_{i, j})$
2. **Nilai Utility (Kriteria Benefit):**
   $$u_j(a_i) = \begin{cases} \dfrac{\text{Skor}_{i,j} - C_{\min, j}}{C_{\max, j} - C_{\min, j}}, & \text{jika } C_{\max, j} > C_{\min, j} \\ 0, & \text{jika } C_{\max, j} = C_{\min, j} \end{cases}$$
   *(Penanganan kasus $C_{\max} = C_{\min}$ mencegah pembagian nol saat data masih 1 pelamar atau seluruh pelamar memiliki skor identik pada kriteria tersebut.)*
3. **Nilai Akhir:**
   $$u(a_i) = \sum_{j=1}^{5} w_j \cdot u_j(a_i)$$
4. **Pemeringkatan & Tie-Breaking:**
   - Diurutkan menurun berdasarkan $u(a_i)$. Jika terdapat nilai akhir yang persis sama (*tie*), gunakan nomor peringkat yang sama (perilaku fungsi `RANK(H5, $H$5:$H$24, 0)` di Excel), dengan urutan tampilan sekunder berdasarkan nomor urut pendaftaran (`id` / `code` naik).
5. **Klasifikasi Keputusan** (menggunakan pembulatan `round($u_ai, 4)` persis seperti `ROUND(H5, 4)` di Excel):
   - $\text{round}(u(a_i), 4) \ge 0.8000$ $\rightarrow$ **`Sangat Direkomendasikan`**
   - $0.6000 \le \text{round}(u(a_i), 4) < 0.8000$ $\rightarrow$ **`Dipertimbangkan`**
   - $\text{round}(u(a_i), 4) < 0.6000$ $\rightarrow$ **`Belum Memenuhi`**

---

## 6. Struktur Folder & Arsitektur Backend/Frontend

### 6.1 Struktur Folder Project (Laravel + Inertia React Monolith)
```text
Project DSS/
├── .agents/                          # Skill aktif (disalin dari .agents-for-antigravity)
├── .agents-for-antigravity/          # Gudang skill (referensi)
├── docs/
│   └── superpowers/specs/            # Dokumen PRD & desain ini
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── PublicApplicationController.php
│   │   │   ├── Auth/AuthenticatedSessionController.php
│   │   │   └── Admin/
│   │       ├── DashboardController.php
│   │       ├── SmartAnalysisController.php
│   │       ├── ApplicantController.php
│   │       └── ReportController.php
│   │   ├── Middleware/HandleInertiaRequests.php
│   │   └── Requests/StoreApplicantRequest.php
│   ├── Models/
│   │   ├── User.php
│   │   └── Applicant.php
│   └── Services/Smart/
│       ├── SmartParameters.php       # Konstanta bobot, rubrik skor, lookup C2, ambang
│       └── SmartCalculatorService.php # Mesin hitung skor -> utility -> nilai akhir -> rank
├── database/
│   ├── migrations/
│   │   └── xxxx_create_applicants_table.php
│   └── seeders/
│       ├── AdminUserSeeder.php       # 1 akun admin demo penyeleksi
│       └── ApplicantSeeder.php       # 20 data pelamar sampel (A1–A20) dari Excel
├── resources/js/
│   ├── app.tsx
│   ├── types/
│   │   └── smart.ts                  # Tipe TypeScript untuk Applicant & hasil SMART
│   ├── Layouts/
│   │   ├── PublicLayout.tsx
│   │   └── AdminLayout.tsx
│   ├── Components/
│   │   ├── ApplicantForm.tsx
│   │   ├── SubmissionSuccessModal.tsx
│   │   ├── DecisionBadge.tsx
│   │   ├── TopFiveContributionChart.tsx
│   │   └── SmartDataTable.tsx
│   └── Pages/
│       ├── Public/Apply.tsx
│       ├── Auth/Login.tsx
│       └── Admin/
│           ├── Dashboard.tsx
│           ├── SmartAnalysis.tsx
│           ├── Applicants/Index.tsx
│           ├── Applicants/Show.tsx
│           └── Reports/Print.tsx
├── routes/web.php
└── tests/
    ├── Unit/SmartCalculatorServiceTest.php
    └── Feature/ApplicantSubmissionTest.php
```

### 6.2 Skema Database MySQL
- **`users`** *(bawaan Laravel)*: `id`, `name`, `email`, `password`, `remember_token`, timestamps.
- **`applicants`**:
  - `id` (`BIGINT UNSIGNED` PK)
  - `code` (`VARCHAR(16)` UNIQUE — misal `A1`..`A20`, `A21` otomatis; untuk keamanan terhadap penghapusan data, generate kode memakai angka maksimum kode yang pernah ada + 1 atau `max(id)` agar tidak bentrok)
  - `name` (`VARCHAR(120)`)
  - `email` (`VARCHAR(120)`)
  - `phone` (`VARCHAR(30)`)
  - `teaching_experience_years` (`DECIMAL(4,1)` UNSIGNED) — `C1`
  - `education_level` (`VARCHAR(100)`) — `C2` (divalidasi `Rule::in(...)` dari 19 opsi lookup)
  - `age` (`TINYINT UNSIGNED`) — `C3`
  - `certificate_count` (`TINYINT UNSIGNED`) — `C4`
  - `schedule_days_per_week` (`TINYINT UNSIGNED`) — `C5`
  - `created_at`, `updated_at`

### 6.3 Daftar Route Utama (`routes/web.php`)
- **Publik:**
  - `GET /` $\rightarrow$ `PublicApplicationController@create` (tampilkan form pendaftaran + 19 opsi `C2`)
  - `POST /applicants` $\rightarrow$ `PublicApplicationController@store` (validasi & simpan, return redirect back with flash `submission_success`)
- **Autentikasi:**
  - `GET /login` & `POST /login`
  - `POST /logout` (auth)
- **Admin / Penyeleksi (middleware `auth`):**
  - `GET /admin/dashboard` $\rightarrow$ KPI cards, grafik Top 5, tabel peringkat terurut
  - `GET /admin/smart-analysis` $\rightarrow$ rincian 5 tab perhitungan SMART
  - `GET /admin/applicants` $\rightarrow$ daftar & kelola pelamar (termasuk tambah manual, edit, hapus)
  - `POST /admin/applicants`, `PUT /admin/applicants/{applicant}`, `DELETE /admin/applicants/{applicant}`
  - `GET /admin/applicants/{applicant}` $\rightarrow$ detail pelamar & breakdown kontribusi SMART-nya
  - `GET /admin/reports/print` $\rightarrow$ halaman siap cetak PDF
  - `GET /admin/reports/export` $\rightarrow$ download CSV hasil ranking

---

## 7. Keputusan Builder & Rencana Pengujian

### Hal yang Ditinggalkan ke Implementer (Builder)
- Pengaturan tampilan visual spesifik (palet warna profesional bertema pendidikan/Sempoa Fonem, tipografi, spasi responsif) mengikuti panduan skill `ui-ux-pro-max` & `tailwind-design-system`.
- Kredensial demo akun penyeleksi di `AdminUserSeeder` (misal `admin@sempoafonem.test` / `password` yang terdokumentasi di README) serta penyesuaian pagination/search di tabel dashboard.

### Strategi Verifikasi
1. **Golden Unit Test (`SmartCalculatorServiceTest`):** Memasukkan ke-20 data pelamar (`A1`–`A20`) dan membandingkan hasil skor, $C_{\min}/C_{\max}$, utility, nilai akhir $u(a_i)$, ranking, serta kategori keputusan terhadap nilai aktual rumus Excel.
2. **Edge-Case Test:** Menguji 0 pelamar (tampilan kosong tanpa error), 1 pelamar ($C_{\max} = C_{\min}$ menghasilkan utility `0.0` tanpa error bagi-nol), dan *tie* nilai akhir.
3. **Feature Test:** Uji submit form pelamar publik (valid & invalid), redirect flash pop-up sukses, login admin, proteksi middleware `/admin/*` bagi tamu, CRUD pelamar, dan unduh CSV.
