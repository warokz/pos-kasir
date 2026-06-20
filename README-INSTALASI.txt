PANDUAN INSTALASI POS KASIR WARKOP
==================================

Fitur utama:
1. Login multi-level:
   - Admin/Pemilik: akses dashboard, kasir, produk, kategori, user/karyawan, pengaturan printer, laporan.
   - Karyawan/Kasir: akses dashboard dan kasir/transaksi saja.
2. Kelola produk/menu, harga, stok, kategori.
3. Transaksi kasir dengan keranjang, diskon, metode Tunai/QRIS/Transfer.
4. Cetak struk otomatis.
5. Cetak struk thermal mode Bluetooth/USB/WiFi lewat dialog cetak browser.
6. Cetak langsung ke printer thermal jaringan WiFi/LAN berbasis ESC-POS via IP:PORT.
7. Laporan penjualan berdasarkan tanggal dan metode pembayaran.
8. Data transaksi tersimpan ke MySQL.

AKUN DEFAULT
============
Admin/Pemilik:
Email    : admin@warkop.test
Password : admin123

Karyawan/Kasir:
Email    : kasir@warkop.test
Password : kasir123

PENTING: Setelah berhasil login, segera ganti email dan password dari menu User/Karyawan.

CARA INSTAL DI XAMPP/LOCALHOST
==============================
1. Copy folder pos-warkop ke htdocs.
2. Buka phpMyAdmin.
3. Buat database baru bernama pos_warkop.
4. Import file database.sql.
5. Buka file config/database.php.
6. Sesuaikan:
   $host = 'localhost';
   $dbname = 'pos_warkop';
   $username = 'root';
   $password = '';
7. Buka browser: http://localhost/pos-warkop

CARA INSTAL DI CPANEL/HOSTING
=============================
1. Upload semua isi folder pos-warkop ke public_html atau subfolder, misalnya public_html/pos.
2. Di cPanel, buka MySQL Databases.
3. Buat database, user database, dan password database.
4. Hubungkan user database ke database dengan hak akses ALL PRIVILEGES.
5. Buka phpMyAdmin dari cPanel.
6. Pilih database yang dibuat, lalu import file database.sql.
7. Edit file config/database.php:
   $host = 'localhost';
   $dbname = 'nama_database_cpanel';
   $username = 'username_database_cpanel';
   $password = 'password_database_cpanel';
8. Akses domain/subfolder Anda, contoh:
   https://domainanda.com/pos

UPDATE DARI VERSI SEBELUMNYA
============================
Jika sebelumnya sudah pernah menginstall POS ini dan database sudah ada:
1. Upload/timpa file aplikasi versi baru ini.
2. Buka phpMyAdmin.
3. Pilih database POS Anda.
4. Import file database_update_printer.sql.
5. Login sebagai admin.
6. Buka menu Printer.
7. Sesuaikan nama warkop, alamat, ukuran kertas, dan mode printer.

PENGATURAN PRINTER STRUK
========================
Masuk sebagai admin, buka menu Printer.

MODE 1: Bluetooth/USB/WiFi via dialog cetak browser
---------------------------------------------------
Gunakan mode ini jika printer kasir sudah dipasangkan ke perangkat kasir:
- Android: pasangkan printer Bluetooth dari pengaturan HP, lalu saat struk muncul pilih printer dari dialog cetak.
- Windows/Laptop: install/pair printer Bluetooth atau WiFi, lalu pilih printer dari dialog print browser.
- Cocok untuk hosting/cPanel karena proses cetak dilakukan dari perangkat kasir, bukan dari server hosting.

MODE 2: Printer jaringan nirkabel ESC-POS via IP
------------------------------------------------
Gunakan mode ini jika printer thermal punya IP sendiri, misalnya printer WiFi/LAN ESC-POS.
Contoh pengaturan:
- IP Printer   : 192.168.1.100
- Port Printer : 9100
- Kertas       : 58 mm atau 80 mm

Syarat penting:
- Komputer/server yang menjalankan PHP harus satu jaringan dengan printer.
- Sangat cocok untuk XAMPP/local server di warkop.
- Jika aplikasi berada di hosting/cPanel online, biasanya server hosting TIDAK satu WiFi dengan printer di warkop, jadi cetak langsung IP kemungkinan gagal. Untuk cPanel gunakan Mode 1, atau gunakan print bridge lokal.

TEST PRINTER
============
1. Login admin.
2. Masuk menu Printer.
3. Pilih mode Printer jaringan nirkabel ESC-POS via IP.
4. Isi IP dan port printer.
5. Klik Simpan Pengaturan.
6. Klik Test Printer Jaringan.

CATATAN PENTING
===============
- Jangan hapus folder config, includes, assets.
- Untuk keamanan, ubah password default setelah instalasi.
- Jika muncul error koneksi database, cek kembali nama database, username, password, dan hak akses user database.
- Jika halaman blank, aktifkan error reporting dari cPanel atau cek versi PHP. Disarankan PHP 8.0+.
- File ini tidak menggunakan framework, jadi ringan untuk hosting biasa.
