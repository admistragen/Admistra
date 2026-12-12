# Panduan Hosting ADMISTRA

Struktur yang disarankan (penting untuk aplikasi Android):

```
https://domainanda.web.id/            → otomatis diarahkan ke /admistra/
https://domainanda.web.id/admistra/   → halaman depan ADMISTRA
```

Aplikasi Android meminta **Alamat server** yang berakhiran `/admistra/`,
jadi taruh proyek di folder `admistra` di dalam `public_html`.

Kebutuhan server: PHP 7.4 atau lebih baru (disarankan PHP 8.1+), MySQL/MariaDB,
ekstensi `mysqli` dan `mbstring`, dan sertifikat SSL (HTTPS).

---

## Pilihan A — Hosting cPanel (paling mudah)

1. **Beli hosting + domain** (mis. `.web.id`, `.my.id`, atau `.com`). Pilih paket yang mendukung PHP & MySQL.
2. **Buat database**: cPanel → *MySQL Databases*
   - Buat database, mis. `u123_admistra`
   - Buat user + kata sandi, lalu *Add User To Database* → centang **ALL PRIVILEGES**.
3. **Pindahkan data dari XAMPP**:
   - Di laptop: buka `http://localhost/phpmyadmin` → pilih database `admistra` → **Ekspor** → Kirim (dapat berkas `.sql`).
   - Di hosting: cPanel → *phpMyAdmin* → pilih database baru → **Impor** → pilih berkas `.sql` tadi.
4. **Unggah berkas**: cPanel → *File Manager* → `public_html` → buat folder `admistra`
   → unggah `admistra.zip` → klik kanan → **Extract**. Pastikan isinya langsung
   `public_html/admistra/index.php` (bukan `admistra/admistra/index.php`).
5. **Arahkan domain utama**: salin `hosting/index-root.php` ke `public_html/index.php`.
6. **Ubah koneksi database**: edit `admistra/config/database.php`:
   ```php
   $host = "localhost";
   $user = "u123_admistra_user";   // user database dari langkah 2
   $password = "kata_sandi_database";
   $database = "u123_admistra";
   ```
7. **Aktifkan HTTPS**: cPanel → *SSL/TLS Status* → *Run AutoSSL* (atau menu Let's Encrypt).
8. **Izin folder unggahan**: pastikan folder `admistra/uploads` beserta isinya bisa ditulis (permission `755`).
9. Buka `https://domainanda.web.id/admistra/panel/` sekali agar sistem melengkapi tabel otomatis.
10. **Akun demo juri**: phpMyAdmin → database → **Impor** → `admistra/database/akun_demo.sql`.

> Batas unggah File Manager biasanya cukup untuk zip ±80 MB. Bila gagal, unggah
> zip tanpa folder `unduh/`, lalu unggah kedua APK terpisah ke `admistra/unduh/`.

---

## Pilihan B — VPS Ubuntu (seperti Ubuntu Server di VirtualBox)

```bash
sudo apt update && sudo apt install -y apache2 mariadb-server php php-mysql php-mbstring php-gd unzip
sudo mysql -e "CREATE DATABASE admistra CHARACTER SET utf8mb4;
  CREATE USER 'admistra'@'localhost' IDENTIFIED BY 'GANTI_SANDI_KUAT';
  GRANT ALL ON admistra.* TO 'admistra'@'localhost'; FLUSH PRIVILEGES;"
sudo unzip admistra.zip -d /var/www/html/
sudo mysql admistra < hasil-ekspor-xampp.sql
sudo chown -R www-data:www-data /var/www/html/admistra/uploads
sudo a2enmod headers rewrite && sudo systemctl restart apache2
# HTTPS gratis (domain harus sudah diarahkan ke IP VPS lewat DNS A record)
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d domainanda.web.id
```
Lalu edit `config/database.php` (user `admistra`, sandi di atas) dan impor `database/akun_demo.sql`.

> Ubuntu Server di VirtualBox hanya bisa diakses dari jaringan lokal.
> Agar juri bisa membuka dari mana saja, gunakan hosting/VPS dengan IP publik.

---

## Setelah online

- **Aplikasi Android**: pasang APK → buka *Alamat server* → isi
  `https://domainanda.web.id/admistra/` (alamat ini juga tampil di halaman depan bagian Aplikasi).
- **Aplikasi Kios**: aktivasi dengan kode kios & PIN dari Admin Kabupaten (bawaan prototipe: `KIOS-01` / `123456`, segera ganti).
- **Mode demo**: atur di `config/demo.php`. Setelah penilaian selesai, ubah `'aktif' => false`
  dan nonaktifkan akun `demo.sekdes`, `demo.kades`, `demo.admin` dari panel Admin.
- **Ganti kata sandi bawaan** akun `pusat`, `sekdes`, `kades` bila masih memakai sandi prototipe.
