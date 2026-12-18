# Pisah data pelamar (identitas) dari lamaran (kriteria per periode)

Tanggal: 2026-12-17. Status: menunggu persetujuan.

## Maksud dan alasan

Masukan dosen: mahasiswa yang mengisi KRS semester berikutnya tidak mengisi ulang data pribadi. Hari ini pelamar yang mendaftar lagi di periode berikutnya harus mengetik ulang semuanya, dan sistem menganggapnya orang baru (kode baru, baris baru, tanpa riwayat).

Tujuan:

- Identitas (nama, email, No. WA) diisi sekali dan dipakai ulang.
- Kriteria (pengalaman, pendidikan, usia, sertifikat, jadwal) selalu diisi ulang per periode, karena nilainya berubah. Pelamar lama tidak boleh otomatis memakai nilai kriteria periode lalu.
- Menu Data Pelamar hanya berisi identitas. Kriteria hanya tampil di Analisis SMART, tab Data Pelamar.

Bukan tujuan: akun login untuk pelamar, verifikasi email, penggabungan otomatis dua data pelamar, riwayat perubahan nomor WA.

## Kondisi sekarang

Tabel `applicants` satu baris per pendaftaran: `code`, `name`, `email`, `phone`, `period_id`, `criteria_values` (JSON). `email` tidak unik. Tidak ada kolom alamat. Menu Data Pelamar menampilkan kolom C1–C5, jadi kriteria tampil di dua tempat.

## Pendekatan yang dipertimbangkan

Cara mengenali pelamar lama:

- A. Email + kode pelamar. Ditolak: pelamar bisa lupa kode setelah berbulan-bulan.
- B. Email saja. **Dipilih.**
- C. Akun login. Ditolak: terlalu berat untuk proyek ini.

Tampilan data pelamar lama setelah email diketik:

- Disamarkan dengan konfirmasi "Ini saya". Direkomendasikan, **tidak dipilih**.
- Terisi lengkap. **Dipilih.** Konsekuensi yang diketahui dan diterima: siapa pun yang menebak email seseorang bisa melihat nama dan No. WA orang itu di form, dan bisa mengirim lamaran atas nama orang tersebut.

Nomor WA yang berubah:

- Timpa data identitas dengan nomor baru. **Dipilih.** Konsekuensi yang diterima: laporan periode lama ikut menampilkan nomor baru, dan nomor korban bisa diganti oleh orang iseng.
- Simpan nomor per lamaran. Direkomendasikan, **tidak dipilih**.

## Rancangan

### Data

- `applicants` menjadi identitas, satu baris per orang: `id`, `code`, `name`, `email` (unik), `phone`. Kolom `period_id` dan `criteria_values` pindah.
- Tabel baru `applications` (lamaran): `id`, `applicant_id`, `period_id`, `criteria_values` (JSON), timestamps. Unik pada (`applicant_id`, `period_id`).
- Migrasi memindahkan data yang ada: tiap baris lama menjadi satu identitas dan satu lamaran. Kode lama (A1–A22) tetap. Bila dua baris lama memakai email yang sama, keduanya digabung ke satu identitas dengan dua lamaran bila periodenya beda, dan dilaporkan bila periodenya sama. `down()` mengembalikan bentuk lama.

### Form publik

1. Pelamar mengetik email. Setelah kolom email ditinggalkan, form memanggil endpoint pencarian.
2. Email sudah terdaftar: nama dan No. WA terisi otomatis dan tetap bisa diedit. Pelamar mengisi kriteria.
3. Email belum terdaftar: form kosong seperti sekarang.
4. Saat kirim: identitas dibuat atau diperbarui (nama dan No. WA ditimpa dengan nilai yang dikirim), lalu satu lamaran dibuat untuk periode aktif. Popup sukses menampilkan kode pelamar seperti sekarang.
5. Email yang sama mengirim lagi di periode yang sama: ditolak dengan pesan "Email ini sudah melamar di periode ini."

Endpoint pencarian dibatasi (`throttle`) agar tidak dipakai menebak email massal. Email yang tidak dikenal dan yang dikenal dibalas dengan bentuk respons yang sama kecuali isinya.

### Admin

- **Data Pelamar**: daftar semua orang (identitas, jumlah periode yang pernah diikuti). Tanpa kolom kriteria. Pencarian nama, kode, atau email. Tambah, edit, hapus identitas.
- **Analisis SMART**, tab Data Pelamar: kriteria per lamaran pada periode terpilih. Tambah dan edit lamaran (identitas + kriteria) dilakukan di sini.
- **Detail pelamar**: identitas, riwayat lamaran per periode, dan perhitungan SMART untuk lamaran periode terpilih.
- Perhitungan SMART, dashboard, laporan cetak, dan export CSV membaca `applications` per periode. Hasilnya tidak berubah untuk data yang sudah ada.
- Aturan terkunci tetap: periode terkunci bila punya lamaran (bukan bila punya pelamar).
- Menghapus identitas menghapus semua lamarannya (cascade). Menghapus lamaran saja tidak menghapus identitas.

## Keputusan saya (belum Anda konfirmasi)

1. Kode pelamar melekat pada identitas, bukan pada lamaran. Satu orang satu kode selamanya.
2. Satu lamaran per orang per periode.
3. Menu Data Pelamar tidak lagi dipisah per periode, karena identitas tidak terikat periode.
4. Tambah dan edit kriteria dipindah ke Analisis SMART. Menu Data Pelamar hanya mengelola identitas.

## Diserahkan ke pembangun

Struktur controller, nama route, tampilan halaman, dan urutan migrasi. Perilaku di atas yang menjadi acuan. Test yang ada perlu disesuaikan, ditambah test untuk: pelamar lama tidak mengisi ulang identitas, kriteria tidak terbawa dari periode lalu, nomor WA ditimpa, email ganda di periode sama ditolak, migrasi data lama, dan dua pengirim bersamaan dengan email yang sama.
