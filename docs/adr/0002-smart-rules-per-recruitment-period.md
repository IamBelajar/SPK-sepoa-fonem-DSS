# ADR 0002: Aturan SMART Diatur HRD per Periode Rekrutmen

Status: Accepted (menggantikan bagian "parameter statis" pada ADR 0001 dan Non-Goal PRD 2026-12-09)

## Context

Aplikasi akan dipakai HRD yang tidak bisa mengubah kode. Dengan parameter statis di `SmartParameters`, setiap perubahan bobot, rubrik, ambang, atau kriteria harus lewat programmer. Pelamar yang sudah dinilai tidak boleh berubah ranking karena aturan diganti di tengah rekrutmen.

## Decision

- Tabel `periods` menyimpan aturan satu periode rekrutmen: daftar kriteria (JSON: kode, nama, tipe benefit/cost, bobot, jenis isian angka/pilihan, batas isian, rubrik skor 1–5) dan dua ambang keputusan.
- Pelamar terikat ke satu periode (`applicants.period_id`); nilai kriterianya disimpan di `applicants.criteria_values` (JSON, kunci = kode kriteria).
- Aturan periode bisa diedit di menu Analisis SMART selama periode belum punya pelamar. Begitu ada pelamar, aturan terkunci; HRD membuat periode baru (menyalin aturan periode sumber) untuk memakai aturan lain.
- Hanya satu periode aktif; form publik dibangun dari kriteria periode aktif. Tanpa periode aktif, pendaftaran ditutup.
- Rubrik angka memakai batas bawah inklusif (skor = baris dengan batas bawah terbesar yang ≤ nilai); nilai angka dibatasi satu desimal.
- Aturan workbook Excel tetap menjadi aturan periode pertama (`SmartParameters::excelCriteria()`), dan golden test tetap memverifikasinya.

## Consequences

Positive: HRD mengatur kriteria tanpa kode; hasil periode lama tidak pernah berubah; JSON menghindari tabel nilai per kriteria dan join.

Tradeoff: integritas isi JSON dijaga oleh validasi aplikasi, bukan oleh database. Kriteria yang dinilai HRD setelah wawancara (bukan diisi pelamar) belum didukung. Periode tidak bisa dihapus dari UI.
