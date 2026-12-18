# Laporan Audit Portal Gateway KUA Cigeulis

**Tanggal audit:** 4 Desember 2026
**Lokasi proyek:** `D:\Achmad choiruddin\aplikasi portal\portal-kua-cigeulis`
**Jenis audit:** Pemeriksaan statis dan pengujian lokal non-destruktif
**Perubahan selama audit:** Source code dan database tidak diubah. File sementara yang dibuat smoke test telah dibersihkan. Laporan ini adalah deliverable audit.

## Ringkasan eksekutif

- **Komponen:** 109 file diinventarisasi; 88 file PHP diperiksa sintaksnya; 10 definisi tabel dan 8 foreign key diperiksa; 11 halaman frontend dan entry point root diperiksa.
- **Pengujian:** 24 skenario.
- **PASS:** 6.
- **FAIL:** 0.
- **BLOCKED:** 17.
- **NOT TESTED:** 1.
- **Temuan CRITICAL:** 0.
- **Temuan HIGH:** 1.
- **Temuan MEDIUM:** 3.
- **Temuan LOW:** 1.
- **Kesimpulan:** Belum siap untuk operasional/produksi. Implementasi modular lolos smoke test SQLite, tetapi halaman admin yang tersedia masih memakai implementasi legacy yang tidak cocok dengan skema aktif. Pengujian MySQL, HTTP, dan tampilan visual tidak dapat diulang karena MySQL dan Apache tidak menerima koneksi saat audit.

Hasil PASS hanya berlaku pada pengujian yang disebutkan secara eksplisit di laporan ini. Catatan pengujian historis di README tidak dihitung sebagai hasil live audit ini.

## 1. Identitas dan tujuan audit

Audit dilakukan pada proyek Portal Gateway KUA Cigeulis untuk menilai struktur, backend, frontend, skema database, keamanan, integrasi, dan bukti pengujian yang tersedia. Audit tidak melakukan eksploitasi, akses sistem eksternal, penulisan ke database, atau perubahan source.

## 2. Ruang lingkup dan metode

Pemeriksaan mencakup seluruh inventaris file, source PHP, struktur SQL, komponen frontend, entry point admin, konfigurasi, dan dokumentasi. Metode yang dijalankan:

1. Inventaris file dan direktori; identifikasi file kosong dan struktur legacy.
2. `php -l` terhadap 88 file PHP dengan PHP XAMPP lokal.
3. Smoke test backend menggunakan SQLite in-memory, bukan database MySQL proyek.
4. Eksekusi CLI 12 entry point PHP publik dalam kondisi database tidak tersedia.
5. Pemeriksaan sintaks `frontend/assets/js/main.js`.
6. Pemeriksaan kesamaan file SQL canonical dan file impor.
7. Pemeriksaan konektivitas lokal port 80 dan 3306.
8. Review statis kontrol akses, validasi, escaping, upload, query, dan kesesuaian nama kolom.

Tidak dilakukan uji browser visual pada desktop/tablet/mobile, uji HTTP live, impor MySQL, pengujian URL eksternal, atau pengujian CRUD melalui UI. Port lokal 80 dan 3306 sama-sama tidak merespons.

## 3. Teknologi dan struktur proyek

Teknologi yang tampak pada proyek: PHP Native 8.2 dengan PDO; MySQL/MariaDB; Bootstrap 5.3.3 dan Bootstrap Icons 1.11.3 dari CDN; HTML, CSS, dan JavaScript vanilla; XAMPP.

Struktur aktual yang relevan:

```text
portal-kua-cigeulis/
├── admin/
│   ├── documentation/
│   ├── education/
│   ├── faqs/
│   ├── news/
│   ├── services/
│   └── settings/
├── backend/
│   ├── auth/ categories/ config/ controllers/
│   ├── documentation/ education/ faqs/ helpers/ middleware/ models/
│   ├── news/ services/ settings/ uploads/ views/
├── config/
├── core/
├── database/
├── frontend/
│   ├── assets/ (css, images, js)
│   ├── includes/
│   └── pages/
├── helpers/
├── models/
├── scripts/
├── tests/
├── uploads/
├── .htaccess
├── bootstrap.php
├── index.php
└── README.md
```

Folder `frontend/pages/` memiliki `beranda.php`, `layanan.php`, `berita.php`, `detail-berita.php`, `edukasi.php`, `detail-edukasi.php`, `dokumentasi.php`, `profil.php`, `faq.php`, `kontak.php`, dan `content.php` untuk kompatibilitas/pengalihan. Root `index.php` memuat beranda baru. Terdapat 10 file nol-byte, semuanya `.gitkeep` pada direktori aset/upload, bukan file kode kosong.

Terdapat dua generasi implementasi yang berdampingan: backend modular di root `core/`, `helpers/`, `models/`, dan `backend/{auth,categories,services,news,education,documentation,faqs,settings}`; serta implementasi legacy di `admin/`, `backend/controllers/`, `backend/models/`, `backend/helpers/`, dan `backend/middleware/`. README telah memperingatkan bahwa UI/controller admin legacy tidak kompatibel dengan skema modular.

## 4. Hasil audit backend

### Temuan positif

- Konfigurasi PDO mengambil kredensial dari environment dengan fallback lokal XAMPP; PDO memakai exception mode, associative fetch, dan native prepared statements.
- Model modular mem-filter field yang boleh ditulis. Query pencarian memakai parameter; identifier dinamis yang ditemukan berasal dari daftar tetap dalam kode.
- Autentikasi modular memakai `password_verify()`, pembuatan akun pertama CLI memakai `password_hash()` melalui model, tidak ada akun/password default, dan sesi diregenerasi setelah login.
- Middleware modular membaca ulang akun dari database dan memeriksa status aktif serta role. Operasi admin memakai CSRF.
- Upload modular membatasi jenis gambar, ekstensi, MIME, ukuran, nama file acak, dan path penghapusan. `.htaccess` upload menolak eksekusi file PHP.
- CRUD controller modular memakai transaksi untuk perubahan database dan mencatat aktivitas. Smoke test SQLite mencakup layanan, berita, edukasi, dokumentasi, FAQ, settings, autentikasi, role, CSRF, dan pembersihan file album.

### Masalah integrasi admin

UI pada `admin/` memuat controller dan model legacy, bukan controller modular. Nama kolom legacy tidak sesuai dengan `database/schema.sql`. Contoh:

| Area | Legacy mengharapkan | Skema aktif |
|---|---|---|
| Log aktivitas | `activity_logs.action` | `activity_logs.activity` |
| Layanan | `title`, `image_path`, `is_published` | `name`, `logo`, `url`, `status` |
| Berita | `excerpt`, `featured_image`, `user_id` | `summary`, `thumbnail`, `author_id` |
| Edukasi | `description`, `image_path`, `is_published` | `summary`, `thumbnail`, `category_id`, `status` |
| Foto dokumentasi | `file_path` | `filename` |
| FAQ | `category`, `is_published` | `is_active` |

Akibat yang dapat disimpulkan dari kode dan DDL: login legacy menulis `action` setelah memasang session; dashboard membaca kolom `action`; logout menulis log sebelum membersihkan session; CRUD legacy menyimpan field yang tidak ada pada tabel aktif. Dengan demikian, UI admin saat ini tidak dapat dianggap berfungsi terhadap database canonical. Gejala live tidak dapat diuji karena MySQL mati.

Controller modular tersedia sebagai class PHP, tetapi tidak ditemukan UI admin yang menggunakannya atau routing HTTP/API admin lengkap. Pembuatan admin pertama disediakan melalui `scripts/create_admin.php` CLI.

## 5. Hasil audit frontend

- Seluruh halaman publik menggunakan helper dan controller/model modular untuk layanan, berita, edukasi, dokumentasi, FAQ, dan settings.
- Halaman memiliki empty state untuk data kosong atau koneksi gagal; detail konten hanya mengembalikan konten yang boleh tampil publik.
- Pencarian/filter kategori dan pagination tersedia pada layanan, berita, edukasi, serta album dokumentasi.
- Link layanan dibatasi ke HTTP/HTTPS, dibuka dengan `rel="noopener noreferrer"`. Output konten/settings di-escape. Kontak resmi hanya ditampilkan jika nilai tersedia di settings; tidak ditemukan alamat/nomor/email resmi yang dikarang.
- FAQ menggunakan accordion Bootstrap; dokumentasi memiliki modal lightbox; JavaScript menangani fallback gambar dan tombol kembali ke atas.
- Form kontak tidak tersedia dan halaman secara eksplisit menyatakan backend belum menyediakan endpoint pesan.
- CSS memiliki breakpoint tablet/mobile dan preferensi reduced motion. Namun tampilan visual serta interaksi browser tidak dapat diuji karena Apache tidak aktif.
- Asset Bootstrap/CDN tidak memakai Subresource Integrity (SRI); lihat temuan LOW.

## 6. Hasil audit database

Pemeriksaan statis `database/schema.sql` menemukan 10 tabel InnoDB dengan `utf8mb4_unicode_ci`: `users`, `categories`, `services`, `news`, `education`, `documentation_albums`, `documentation_photos`, `faqs`, `settings`, dan `activity_logs`. DDL mendefinisikan 8 foreign key, unique key untuk identitas/slug/setting key yang relevan, dan index untuk filter/pencarian.

Relasi yang didefinisikan:

- `categories` ke `services`: RESTRICT.
- `categories` ke berita, edukasi, dan album: SET NULL.
- `users` ke berita, edukasi, dan activity log: SET NULL.
- Album ke foto: CASCADE.
- Pembaruan key relasi menggunakan CASCADE.

`database/portal_kua_cigeulis.sql` identik byte-for-byte dengan `database/schema.sql` pada pemeriksaan SHA-256. SQL menyediakan kategori, settings, FAQ umum, dan satu layanan contoh nonaktif dengan URL `https://example.com`; tidak ada kredensial admin di seed. `database/portal_kua_cigeulis_legacy.sql` adalah skema berbeda dan README memperingatkan agar tidak digunakan untuk instalasi modular.

**Status live:** koneksi TCP ke `127.0.0.1:3306` gagal. Audit tidak dapat membaca tabel/row database aktual, memeriksa jumlah data terkini, menguji koneksi PDO ke MySQL, atau melakukan impor phpMyAdmin. SQLite smoke test memvalidasi logika controller terhadap schema SQLite buatan test; ini bukan pengganti pengujian MySQL.

## 7. Hasil audit keamanan

### Kontrol yang ditemukan

Prepared statements, validasi input, escaping output, CSRF, hashing password, pemeriksaan role/status pada middleware modular, regenerasi session ID, cookie `HttpOnly`/`SameSite=Lax`, pembatasan upload, dan perlindungan file sensitif/upload berbasis `.htaccess` tersedia pada stack modular.

Tidak ditemukan bukti SQL injection atau stored XSS pada jalur frontend/modular yang diperiksa. Kesimpulan ini berasal dari review source dan bukan hasil penetration test. Tidak dilakukan pengujian eksploitasi atau akses eksternal.

### Temuan risiko

#### F-01 — HIGH: UI admin legacy tidak kompatibel dengan skema aktif

- **File terkait:** `admin/`, `backend/controllers/`, `backend/models/`, `backend/helpers/functions.php`, `database/schema.sql`.
- **Penyebab:** implementasi legacy menggunakan kolom yang tidak ada pada skema modular, termasuk kolom log `action` alih-alih `activity` dan field CRUD lama.
- **Dampak:** login/dashboard/CRUD dapat berakhir dengan error SQL; logout legacy dapat gagal sebelum session dihapus karena penulisan log dilakukan sebelum penghancuran session. Administrasi konten tidak dapat diandalkan.
- **Rekomendasi:** migrasikan UI agar memakai controller modular dan tambahkan uji HTTP MySQL end-to-end. Sampai selesai, nonaktifkan/beri peringatan pada entry point admin legacy agar tidak digunakan.

#### F-02 — MEDIUM: Middleware admin legacy hanya mempercayai session

- **File terkait:** `backend/middleware/AuthMiddleware.php`.
- **Penyebab:** `require_admin()` memeriksa data session dan role yang tersimpan, tetapi tidak membaca ulang status/role user dari database pada setiap request.
- **Dampak:** session yang telah terbit berpotensi tetap memiliki akses setelah akun dinonaktifkan atau role berubah. Logout legacy juga terdampak mismatch log pada F-01.
- **Rekomendasi:** gunakan pemeriksaan database dari middleware modular atau lakukan validasi ulang status/role dan invalidasi seluruh session ketika akun dinonaktifkan.

#### F-03 — MEDIUM: Tidak terlihat pembatasan percobaan login

- **File terkait:** `backend/controllers/AuthController.php` dan `backend/auth/AuthController.php`.
- **Penyebab:** tidak ditemukan rate limit, jeda progresif, atau lockout untuk login gagal.
- **Dampak:** akun yang sudah dibuat dapat menjadi sasaran tebakan password berulang jika login dipublikasikan.
- **Rekomendasi:** tambahkan pembatasan percobaan yang aman terhadap shared IP, pencatatan kegagalan tanpa menyimpan password, dan pengujian untuk menghindari lockout yang mudah disalahgunakan.

#### F-04 — MEDIUM, bersyarat: konfigurasi database fallback memakai `root` tanpa password

- **File terkait:** `config/database.php`.
- **Penyebab:** ketika environment tidak disetel, konfigurasi memakai user `root` dan password kosong, sesuai default XAMPP lokal.
- **Dampak:** deployment yang lupa menetapkan environment dapat memakai kredensial dengan hak berlebih atau gagal memenuhi kebijakan keamanan produksi.
- **Rekomendasi:** pertahankan hanya untuk development lokal; pada production wajibkan kredensial environment dan user database dengan hak minimum. Jangan membuka MySQL ke jaringan publik.

#### F-05 — LOW: Asset pihak ketiga tanpa SRI

- **File terkait:** `frontend/includes/header.php`, `frontend/includes/footer.php`, `backend/views/admin_header.php`, `backend/views/admin_footer.php`.
- **Penyebab:** Bootstrap/Bootstrap Icons diambil dari CDN tanpa atribut integrity.
- **Dampak:** ketergantungan pada ketersediaan dan integritas pihak ketiga; dampaknya terbatas tetapi meningkatkan risiko supply-chain dan privasi request browser.
- **Rekomendasi:** self-host versi yang dipin atau tambahkan SRI dan `crossorigin` yang sesuai.

## 8. Hasil audit integrasi

- Frontend publik memuat root `bootstrap.php`, lalu menggunakan controller/model modular dan tabel dari skema canonical.
- Skema/model modular sejalan pada nama kolom utama; SQLite smoke test berhasil pada jalur controller yang diuji.
- Admin lama tetap terhubung ke backend legacy dan tidak sejalan dengan skema aktif. Ini adalah masalah integrasi utama.
- Detail kontak tidak diisi dengan data rekaan. Endpoint/formulir pesan belum tersedia.
- Link resmi eksternal tidak dapat diverifikasi: seed layanan memakai domain contoh dan status nonaktif.
- Pemeriksaan include dan eksekusi CLI pada 12 entry point publik tidak menghasilkan warning/fatal. Ini bukan uji HTTP.

## 9. Hasil pengujian fungsional

| No. | Pengujian | Hasil | Bukti / batasan |
|---:|---|---|---|
| 1 | Sintaks seluruh file PHP | PASS | 88 file; 0 kesalahan `php -l`. |
| 2 | Backend smoke test | PASS | SQLite in-memory; controller CRUD, auth, role, CSRF, validasi, dan cleanup yang dicakup test lulus. |
| 3 | Eksekusi entry point publik | PASS | 12 file CLI, termasuk redirect kompatibilitas; tidak ada warning/fatal dalam mode database tidak tersedia. Bukan uji browser/HTTP. |
| 4 | Sintaks JavaScript | PASS | `node --check frontend/assets/js/main.js` exit 0. |
| 5 | Kesamaan SQL canonical dan impor | PASS | SHA-256 kedua file sama. |
| 6 | Definisi tabel dan relasi pada DDL | PASS | 10 tabel dan 8 foreign key terdefinisi secara statis. Belum diimpor ulang ke MySQL pada audit ini. |
| 7 | Koneksi MySQL lokal | BLOCKED | Port `127.0.0.1:3306` tidak menerima koneksi. |
| 8 | PDO `SELECT` ke database proyek | BLOCKED | MySQL tidak aktif; tidak ada query live. |
| 9 | Impor phpMyAdmin/MariaDB | BLOCKED | Layanan database tidak aktif. |
| 10 | HTTP beranda melalui Apache | BLOCKED | Port `127.0.0.1:80` tidak menerima koneksi. |
| 11 | Pembacaan data publik dari MySQL | BLOCKED | Tidak dapat memverifikasi layanan/berita/edukasi/album/FAQ live. |
| 12 | Login admin melalui UI | BLOCKED | Tidak dapat uji HTTP/database; review statis menemukan mismatch F-01. |
| 13 | Logout admin melalui UI | BLOCKED | Tidak dapat uji HTTP/database; review statis menunjukkan log sebelum destroy session dan mismatch F-01. |
| 14 | Dashboard admin | BLOCKED | Tidak dapat uji live; query legacy mengharapkan kolom log yang berbeda. |
| 15 | Tambah layanan melalui UI admin | BLOCKED | Tidak ada uji HTTP; implementasi legacy tidak kompatibel. |
| 16 | Edit layanan melalui UI admin | BLOCKED | Tidak ada uji HTTP; implementasi legacy tidak kompatibel. |
| 17 | Hapus layanan melalui UI admin | BLOCKED | Tidak ada uji HTTP; implementasi legacy tidak kompatibel. |
| 18 | Tambah berita melalui UI admin | BLOCKED | Tidak ada uji HTTP; implementasi legacy tidak kompatibel. |
| 19 | Edit berita melalui UI admin | BLOCKED | Tidak ada uji HTTP; implementasi legacy tidak kompatibel. |
| 20 | Upload gambar melalui HTTP | BLOCKED | Apache/MySQL tidak aktif; belum diuji multipart HTTP. |
| 21 | Tampilan dan navigasi desktop | BLOCKED | Tidak ada browser server lokal yang dapat diuji karena Apache mati. |
| 22 | Tampilan tablet | BLOCKED | Tidak ada pengujian visual browser. |
| 23 | Tampilan dan navigasi smartphone | BLOCKED | Tidak ada pengujian visual/interaksi browser. |
| 24 | Tautan tujuan eksternal | NOT TESTED | Satu URL contoh berstatus nonaktif; URL resmi belum disediakan. |

**Rekap:** PASS 6, FAIL 0, BLOCKED 17, NOT TESTED 1. Tidak ada skenario yang diberi PASS hanya berdasarkan asumsi.

## 10. Daftar prioritas perbaikan

1. **P0 / HIGH — Satukan jalur admin dengan skema aktif.** Migrasikan halaman CRUD/dashboard/login/logout agar memakai backend modular; selaraskan `activity_logs.activity`, nama field setiap tabel, serta upload foto. Jangan gunakan UI legacy sebelum integrasi selesai.
2. **P1 / MEDIUM — Perbaiki masa berlaku otorisasi.** Revalidasi user aktif dan role pada tiap request admin; pastikan logout selalu membersihkan session bahkan jika pencatatan audit gagal.
3. **P1 / MEDIUM — Perkuat login.** Tambahkan rate limiting dan uji login gagal/berhasil, regenerasi session, CSRF, role, dan logout dengan MySQL lokal.
4. **P1 / MEDIUM — Amankan deployment database.** Pastikan kredensial production diwajibkan melalui environment dan gunakan user database dengan hak minimum; dokumentasikan HTTPS wajib.
5. **P2 / LOW — Kurangi ketergantungan CDN.** Self-host asset atau tambahkan SRI; pertimbangkan header keamanan yang sesuai saat deployment.
6. **P0 sebelum rilis — Jalankan ulang uji live non-destruktif.** Aktifkan XAMPP secara lokal, gunakan database uji terpisah untuk CRUD/upload, verifikasi semua route, kemudian lakukan pemeriksaan visual desktop/tablet/mobile dan link resmi setelah URL disahkan.

## 11. Kesimpulan dan status kesiapan

Stack modular menunjukkan kontrol keamanan dasar yang baik dan lulus smoke test SQLite, lint PHP, render CLI fallback, serta pemeriksaan kesamaan SQL. Namun, pengujian tersebut tidak memverifikasi MySQL atau HTTP live.

**Status: BELUM SIAP untuk operasional/produksi.** Temuan HIGH pada admin legacy mencegah klaim bahwa pengelolaan konten berfungsi. Koneksi database, autentikasi UI, CRUD melalui UI, upload HTTP, dan responsivitas visual masih memerlukan validasi setelah layanan lokal tersedia. Audit ini tidak mengubah source maupun database dan tidak memperbaiki temuan; perubahan kode perlu persetujuan terpisah.
