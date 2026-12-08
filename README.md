# GeoOrder - Warkop Ketua

GeoOrder merupakan sistem pemesanan makanan dan minuman berbasis web yang memanfaatkan teknologi geospasial untuk melakukan pengecekan jangkauan lokasi pelanggan dalam proses pemesanan di Warkop Ketua.

## Prasyarat

- PHP
- MySQL
- Laragon
- phpMyAdmin
- Web Browser
- Visual Studio Code (untuk pengembangan)

## Fitur Utama

- Menampilkan daftar menu makanan dan minuman.
- Menambahkan menu ke keranjang belanja.
- Melakukan checkout pemesanan.
- Pengecekan jangkauan lokasi pelanggan.
- Penyimpanan data pesanan ke database.
- Pengelolaan pesanan melalui halaman admin.

## Teknologi yang Digunakan

- HTML
- CSS
- JavaScript
- PHP
- MySQL
- Teknologi Geospasial
- Git dan GitHub

## Menyiapkan Database

File database GeoOrder tersedia pada repository:

[geoorder.sql](geoorder.sql)

Langkah instalasi database:

1. Jalankan Laragon.
2. Aktifkan Apache dan MySQL.
3. Buka http://localhost/phpmyadmin
4. Buat database baru dengan nama `geoorder`.
5. Pilih database `geoorder`.
6. Klik menu Import.
7. Pilih file `geoorder.sql`.
8. Klik Import untuk memasukkan database.
9. Sesuaikan konfigurasi koneksi PHP dengan MySQL.

Database GeoOrder terdiri dari tujuh tabel:

- admin
- detail_pesanan
- lokasi_pesanan
- menu
- pelanggan
- pesanan
- warkop

Catatan: Impor database dilakukan pada instalasi baru.
Jangan mengimpor ulang pada database yang sudah berjalan
tanpa melakukan backup terlebih dahulu.

## Menjalankan Website

Clone repository menggunakan perintah berikut:

```bash
git clone https://github.com/adan-cloud/geoorder.git
```

Letakkan folder proyek pada direktori:

```text
C:\laragon\www\geoorder
```

Jalankan Apache dan MySQL melalui Laragon, kemudian buka browser dan akses:

```text
http://localhost/geoorder/
```

## Struktur Proyek

```text
geoorder/
├── admin/
├── assets/
├── .gitignore
├── cek_jangkauan.php
├── checkout.php
├── index.php
├── keranjang.php
├── simpan_pesanan.php
└── README.md
```

## Tujuan Pengembangan

GeoOrder dikembangkan untuk mempermudah proses pemesanan makanan dan minuman serta menerapkan pemanfaatan data spasial dalam pengecekan jangkauan lokasi pelanggan pada sistem pemesanan berbasis web.

## Pengembang

Adan Cloud

## Repository

https://github.com/adan-cloud/geoorder
