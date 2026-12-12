# ADMISTRA — Administrative Smart Service Transformation

Sistem pelayanan administrasi desa berbasis smart kios yang memungkinkan warga mengurus dan mencetak surat secara mandiri menggunakan NIK atau e-KTP serta verifikasi wajah, terhubung dengan aplikasi Android dan website admin dalam satu database.

**Demo:** https://admis.my.id

Project PJBL — Tim Triple Ge, Program Studi Teknologi Rekayasa Perangkat Lunak, Politeknik Negeri Lampung.

## Fitur

| Bagian | Pengguna | Fungsi utama |
|---|---|---|
| Smart kios (web `/kios`) | Masyarakat | Masukkan NIK / tempel e-KTP, verifikasi wajah, pilih layanan, cetak surat, cek bantuan sosial |
| Panel web (`/panel`) | Sekretaris Desa | Cetak surat manual, kelola template, riwayat surat, data warga, laporan |
| Panel web (`/panel`) | Kepala Desa | Pantau layanan, surat dicetak, kios dan petugas, laporan statistik |
| Panel web (`/panel`) | Admin kabupaten | Kelola desa, penduduk, wajah dan e-KTP, bansos, kios, akun, jejak audit |
| API (`/api`) | Aplikasi Android | Satu server untuk aplikasi Petugas dan Kios |

## Teknologi

- PHP 8.1+ (dengan `mysqlnd`) dan MySQL / MariaDB
- HTML, CSS, JavaScript (panel web dan PWA)
- FPDF untuk cetak surat PDF
- Aplikasi Android: Kotlin, Jetpack Compose, CameraX, ML Kit (repositori terpisah)

## Struktur folder

```
api/        API untuk panel web dan aplikasi Android (api/index.php?r=...)
panel/      Panel web Sekdes, Kades, Admin
kios/       Web smart kios untuk warga
includes/   Fungsi bersama (surat, grafik, laporan, NFC)
config/     Pengaturan database dan akun demo
database/   File SQL skema dan pembaruan
libs/fpdf/  Library PDF
unduh/      Tempat file APK (tidak ikut di repo, lihat Releases)
uploads/    Foto wajah, profil, template, kop (tidak ikut di repo)
docs/       Panduan hosting
```

## Cara menjalankan (XAMPP)

1. Salin folder ini ke `htdocs/admistra`.
2. Buat database `admistra`, lalu impor lewat phpMyAdmin secara berurutan:
   `database/admistra_mobile.sql` → `database/update_multi_desa.sql` → file `update_*.sql` lainnya → `database/akun_demo.sql` (opsional, untuk akun demo).
3. Salin `config/database.example.php` menjadi `config/database.php`, lalu isi user dan kata sandi database.
4. Buka `http://localhost/admistra/`.

Aplikasi Android diarahkan ke alamat server yang berakhiran `/admistra/`, misalnya `http://10.0.2.2/admistra/` dari emulator.

## Akun demo

Jika `database/akun_demo.sql` diimpor: `demo.sekdes`, `demo.kades`, `demo.admin` dengan kata sandi `Demo@2026`. Akun ini hanya untuk demonstrasi.

## Aplikasi Android

File APK (Petugas dan Kios) tersedia di halaman **Releases** repositori ini.

## Tim

Tim Triple Ge — Politeknik Negeri Lampung, 2026.
