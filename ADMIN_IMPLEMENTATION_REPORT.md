# Laporan Implementasi Dashboard Admin

## 1. Fitur yang dibuat

- Dashboard dengan jumlah layanan, berita, edukasi, album, FAQ, dan pengguna; berita serta log aktivitas terbaru.
- CRUD layanan, berita, edukasi, album dokumentasi, FAQ, dan kategori.
- Kontak langsung tiga petugas KUA melalui kartu WhatsApp pada halaman Kontak dan FAQ & Kontak, dengan pesan otomatis dan pembukaan tab aman.
- Hero Beranda menggunakan foto gedung KUA asli sebagai background full width dengan gradasi hijau, judul Portal Gateway KUA Cigeulis, tombol, dan statistik yang tetap responsif.
- Menu Admin **Pengaturan Tampilan Beranda** mendukung preview lokal, upload JPG/JPEG/PNG/WEBP, penyimpanan dengan nama unik, dan reset ke foto gedung KUA asli.
- Upload logo layanan, thumbnail konten, logo portal, foto gedung/kantor KUA pada halaman Profil, foto khusus untuk hero Beranda, serta banyak foto per album; edit caption/urutan dan hapus foto.
- Pengaturan informasi portal dan akun administrator/editor; role admin dibatasi untuk kategori, pengaturan, akun, dan log.
- Riwayat aktivitas dan login gagal.
- Layout responsif dengan sidebar desktop, drawer mobile, topbar, serta konfirmasi penghapusan.
- Draft konten tetap tersembunyi dari controller publik; konten published menggunakan controller dan model publik yang sama.

## 2. Struktur file utama

- `admin/includes/`: bootstrap admin, header, sidebar, navbar, footer, dan renderer CRUD bersama.
- `admin/assets/`: CSS dashboard dan JavaScript vanilla untuk sidebar, konfirmasi, serta toggle password.
- `admin/{services,news,education,documentation,faqs}/index.php`: UI manajemen konten.
- `admin/categories/index.php`, `admin/settings/index.php`, `admin/users/index.php`, `admin/activity/index.php`.
- `admin/login.php`, `admin/logout.php`, `admin/dashboard.php`.
- `tests/backend_smoke.php`: smoke test backend dan rendering halaman admin.

## 3. Integrasi database

`database/schema.sql` dan `database/portal_kua_cigeulis.sql` ditinjau sebagai acuan; keduanya mendefinisikan tabel yang digunakan tanpa perubahan database. UI memakai model/controller modular untuk nama kolom aktual, termasuk `services.logo/url/status`, `news.thumbnail/summary/author_id`, `documentation_photos.filename`, dan `activity_logs.activity`. Model/controller kompatibilitas lama juga diselaraskan ke kolom schema tersebut. Tidak ada tabel duplikat, migrasi, atau penghapusan data.

Koneksi MySQL aktual tidak tersedia selama implementasi: tool database tidak menemukan koneksi dan localhost:3306 tidak merespons. Karena itu kompatibilitas runtime MySQL belum diklaim lulus.

## 4. Keamanan

- Session strict mode, cookie HttpOnly/SameSite, pemeriksaan akun aktif dan regenerasi ID saat login.
- Token CSRF untuk login, logout, dan semua aksi perubahan data.
- Pembatasan lima login gagal per IP selama 15 menit; percobaan gagal dicatat di `activity_logs`.
- Prepared statements, validasi input/controller, escape output, role-based access, dan pencegahan nonaktifkan administrator aktif terakhir.
- Upload memakai validasi ukuran, MIME, ekstensi, pemeriksaan gambar dan nama acak dari `Portal\Core\Upload`; file PHP di folder upload ditolak.
- Proteksi konfirmasi hapus; folder include admin ditolak akses langsung melalui Apache.

## 5. Hasil pengujian

- **PASS** — `php -l` untuk seluruh file PHP proyek.
- **PASS** — `tests/backend_smoke.php` dengan SQLite sementara/in-memory: CRUD controller, auth/session/CSRF, relasi, kebijakan publikasi, role/status akun, render dashboard/modul admin, halaman login gagal, dan throttling login.
- **PASS** — Tautan WhatsApp untuk ketiga petugas diperiksa: tiga nomor, pesan otomatis, `target="_blank"`, dan `rel="noopener noreferrer"` tersedia pada halaman Kontak dan FAQ & Kontak.
- **PASS** — Tampilan kartu WhatsApp diverifikasi responsif pada lebar 390 px; tiga kartu memiliki lebar penuh dan tidak meluber.
- **PASS** — Menu **Pengaturan Tampilan Beranda** tampil pada sidebar admin, meliputi foto saat ini, preview unggahan, simpan, dan reset default.
- **PASS** — Upload foto melalui HTTP berhasil menyimpan file baru dan langsung mengubah preview/current image.
- **PASS** — Tombol reset berhasil mengembalikan `home_hero_image` ke foto gedung KUA asli dan menghapus file pengganti lama.
- **PASS** — File PHP tidak valid ditolak HTTP dengan pesan format foto; foto aktif tetap tidak berubah.
- **BELUM DIUJI** — CRUD dan upload melalui request browser terhadap MySQL aktual, login/logout dengan akun database nyata, serta tampilan desktop/tablet/smartphone di browser.
- Tool koneksi database tidak menemukan koneksi dan layanan MySQL lokal tidak aktif. Tidak ada pengujian yang menulis ke database pengguna.

## 6. Masalah yang masih ditemukan

- Uji integrasi terhadap MySQL/MariaDB aktual dan pengujian visual browser perlu dilakukan setelah MySQL aktif pada XAMPP.
- Upload multipart HTTP dan alur autentikasi penuh perlu diuji dengan akun administrator khusus lingkungan pengujian.
- Tidak ada administrator default; ini disengaja untuk menghindari kredensial bawaan.

## 7. Membuat akun dan login dengan aman

Setelah schema tersedia, gunakan script CLI satu-kali `scripts/create_admin.php` sesuai langkah PowerShell pada bagian **Membuat admin pertama (CLI)** di `README.md`. Script meminta nama, username, email, password tersembunyi, dan konfirmasi melalui environment proses; password harus minimal 12 karakter dengan huruf kecil, huruf besar, serta angka. Script berhenti jika akun sudah ada. Kemudian buka `/portal-kua-cigeulis/admin/` dan masuk dengan username/email serta password yang dibuat.

## 8. Menjalankan melalui XAMPP

1. Letakkan folder proyek di `C:\xampp\htdocs\portal-kua-cigeulis`.
2. Nyalakan Apache dan MySQL; aktifkan `pdo_mysql` serta `fileinfo`.
3. Impor `database/schema.sql` atau `database/portal_kua_cigeulis.sql` ke database baru `portal_kua_cigeulis`. Untuk database berisi data, backup dan tinjau terlebih dahulu; jangan mengimpor sebagai migrasi.
4. Verifikasi konfigurasi di `config/database.php` (default XAMPP: `root`, password kosong) atau set environment variables database.
5. Buat akun admin melalui script CLI sesuai `README.md`.
6. Buka `http://localhost/portal-kua-cigeulis/admin/`.
