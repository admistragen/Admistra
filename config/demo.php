<?php
/* =====================================================================
   ADMISTRA — Pengaturan MODE DEMO (untuk juri / presentasi)
   ---------------------------------------------------------------------
   - 'aktif' => true   : kotak "Coba demo" tampil di halaman depan.
   - 'aktif' => false  : kotak demo hilang, hanya form masuk resmi.
   Akun demo harus ADA di database. Impor database/akun_demo.sql sekali
   lewat phpMyAdmin (setelah web pernah dibuka sekali agar tabel dibuat).
   SETELAH PENILAIAN SELESAI: ubah 'aktif' ke false dan nonaktifkan
   akun demo dari panel Admin Kabupaten.
===================================================================== */
return [
    'aktif' => true,

    'akun' => [
        'sekdes' => ['username' => 'demo.sekdes', 'password' => 'Demo@2026'],
        'kades'  => ['username' => 'demo.kades',  'password' => 'Demo@2026'],
        'pusat'  => ['username' => 'demo.admin',  'password' => 'Demo@2026'],
    ],

    // NIK warga contoh untuk mencoba kios web (ada di akun_demo.sql)
    'nik_kios' => '1810999901010001',
];
