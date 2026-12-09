# `.agents-for-antigravity` — Gudang Skill Pribadi untuk Antigravity

Gudang skill pribadi yang sudah dikurasi untuk pengembangan website & aplikasi dengan workflow inti **Superpowers** dan dukungan stack **Laravel, React, MySQL, Ubuntu/CI**, plus kategori cadangan untuk eksplorasi tech stack lainnya.

---

## Konsep Sederhana (Cara Kerja)

Bayangkan folder ini seperti **Lemari Perkakas Utama**, sedangkan project baru Anda adalah **Meja Kerja Baru**:

* **AI tidak langsung membaca isi folder `F:\.agents-for-antigravity`**.
* AI hanya membaca skill yang ada di folder **`.agents\skills\`** di dalam project baru Anda (format: `.agents/skills/<nama-skill>/SKILL.md`, 1 level di bawah `skills/`).
* Jadi setiap kali membuat project baru, Anda cukup **menyalin paket skill yang dibutuhkan** dari lemari ini ke project baru tersebut memakai skrip yang sudah disediakan.

---

## Panduan Langkah demi Langkah untuk Project Baru

### Langkah 1: Bikin Folder Project Baru
Buat atau siapkan folder project baru Anda, misalnya `D:\Projects\web-toko` (boleh folder kosong, hasil `laravel new`, `npm create vite`, atau `git clone`).

### Langkah 2: Buka Terminal di `F:\.agents-for-antigravity`
Pastikan terminal berada di folder ini:
```text
PS F:\.agents-for-antigravity>
```
> Di Windows, jalankan skrip menggunakan `.\scripts\apply-skills.cmd` (otomatis melewati batasan ExecutionPolicy PowerShell).

### Langkah 3: Jalankan 1 Perintah untuk Menyalin Skill
Ganti alamat project dengan folder project baru Anda:

```powershell
.\scripts\apply-skills.cmd -TargetProject "D:\Projects\web-toko" -Preset laravel-react-mysql-lean
```

**Pilihan Preset yang Tersedia:**
* `laravel-react-mysql-lean` (**Disarankan untuk harian**, 25 skill): Superpowers + Karpathy guidelines + React + PHP/SQL + keamanan + GitLab CI.
* `laravel-react-mysql-full` (37 skill): Paket lengkap termasuk UI/UX Pro Max, design system, dan E2E testing.
* `react-frontend` (25 skill): Khusus project frontend React SPA / Web UI.
* `core-superpowers` (14 skill): Hanya alur kerja inti Superpowers + Karpathy guidelines.

**Mau tambah skill dari tech stack lain?**
Tambahkan `-Skills` di belakangnya (dipisah koma). Contoh saat eksplorasi Next.js + PostgreSQL:
```powershell
.\scripts\apply-skills.cmd -TargetProject "D:\Projects\eksperimen" -Preset core-superpowers -Skills "nextjs-app-router-patterns,postgresql,stripe-integration"
```

### Langkah 4: Buka Project Baru di Antigravity & Langsung Ngobrol
1. Buka folder `D:\Projects\web-toko` di Antigravity.
2. Di dalamnya otomatis sudah tersedia folder `.agents\skills\`. **Tidak perlu setting apa-apa lagi.**
3. Tinggal ajak ngobrol AI seperti biasa, misalnya:
   * *"Saya mau bikin fitur login dan register, ayo kita rancang dulu."* → Superpowers akan mengajak diskusi rencana sebelum menulis kode.
   * *"Halaman ini error saat submit form, tolong cari penyebabnya."* → AI otomatis melakukan debugging sistematis sebelum mengubah kode.
   * *"Buatkan tampilan dashboard yang rapi dan responsif pakai React."* → AI otomatis memakai panduan UI/UX & React yang terpasang.

### Langkah 5: Push ke GitLab / GitHub
Ikutkan folder `.agents\` saat `git add` dan `git push`. Dengan begitu, saat Anda membuka repo tersebut di komputer lain, Ubuntu, atau bersama tim, semua skill AI sudah langsung terbawa dan aktif otomatis.

---

## Perintah Bantuan Lainnya

```powershell
# Lihat semua preset dan daftar lengkap 69 skill di catalog
.\scripts\apply-skills.cmd -List

# Simulasi tanpa menyalin file (cek dulu skill apa saja yang akan dicopy)
.\scripts\apply-skills.cmd -TargetProject "D:\Projects\web-toko" -Preset laravel-react-mysql-lean -DryRun

# Timpa skill yang sudah ada di project target jika ada pembaruan
.\scripts\apply-skills.cmd -TargetProject "D:\Projects\web-toko" -Preset laravel-react-mysql-lean -Force
```

---

## Struktur Folder

```text
.agents-for-antigravity/
├── catalog/
│   ├── 01-superpowers/       # Workflow inti Superpowers (13) + karpathy-guidelines (1)
│   ├── 02-engineering/       # Engineering domain (UI, a11y, API, security, perf, CI/CD, observability)
│   ├── 03-frontend-ui/       # UI/UX Pro Max, design-system, ui-styling, React, Tailwind, TS, testing
│   ├── 04-backend-db/        # PHP, auth, backend security, API design, SQL & database migrations
│   ├── 05-infra-cicd/        # Bash, GitLab CI, GitHub Actions, deployment engineer
│   └── 06-explore-stacks/    # Cadangan eksplorasi stack (Node, Next.js, FastAPI, Django, Go, Rust, Flutter, PostgreSQL, SEO, dll.)
├── presets/                  # Daftar preset siap pakai (.txt)
│   ├── core-superpowers.txt
│   ├── laravel-react-mysql-lean.txt
│   ├── laravel-react-mysql-full.txt
│   └── react-frontend.txt
└── scripts/
    ├── apply-skills.cmd      # Launcher praktis (bypass ExecutionPolicy Windows)
    └── apply-skills.ps1      # Installer skill ke <project>\.agents\skills\
```

---

## Catatan Menambah Skill Baru di Masa Depan
1. Simpan folder skill di salah satu kategori `catalog/<kategori>/<nama-skill>/`.
2. Pastikan di dalamnya langsung terdapat file `SKILL.md` dengan frontmatter `name:` dan `description:` yang jelas.
3. Jika menambah preset baru, buat file `.txt` di `presets/` berisi daftar nama folder skill (satu per baris).
