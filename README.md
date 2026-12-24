# Portal Gateway KUA Cigeulis

Portal PHP Native 8.2+ dengan PDO/MySQL. Backend modular berada di namespace `Portal\Backend\...` dan mengembalikan response `success`, `message`, `data`, dan `meta`. Frontend publik menggunakan Bootstrap 5, Bootstrap Icons, CSS, dan JavaScript vanilla; data dibaca dari controller backend dan konten draft tidak ditampilkan.

## Database dan konfigurasi

1. Letakkan folder proyek di `C:\xampp\htdocs\`, lalu nyalakan Apache dan MySQL di XAMPP.
2. Pilih Import di phpMyAdmin dan impor [`database/portal_kua_cigeulis.sql`](./database/portal_kua_cigeulis.sql). File tersebut kompatibel dengan model dan controller modular; [`database/schema.sql`](./database/schema.sql) adalah sumber skema yang sama.
3. Default XAMPP ada di [`config/database.php`](./config/database.php): host `localhost`, port `3306`, database `portal_kua_cigeulis`, user `root`, password kosong, timezone database `+07:00`. Override dengan environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, dan `DB_TIMEZONE_OFFSET` saat dipindahkan ke hosting.
4. Aktifkan ekstensi PHP `pdo_mysql` dan `fileinfo`.

Skema tidak memasukkan akun/password admin. URL layanan contoh menggunakan `https://example.com`, berstatus nonaktif, dan ditandai belum diverifikasi; ganti serta verifikasi URL sebelum mengaktifkan layanan. Email kontak resmi diisi sebagai `kuacigeulispdg@gmail.com`; alamat kantor, telepon, dan jam pelayanan dibiarkan kosong sampai admin mengisinya. Skema lama dipertahankan sebagai [`database/portal_kua_cigeulis_legacy.sql`](./database/portal_kua_cigeulis_legacy.sql), tetapi tidak kompatibel dengan backend modular dan tidak boleh diimpor untuk instalasi ini. Sebelum mengimpor ke database yang sudah berisi data, buat backup dan tinjau perbedaan; `CREATE TABLE IF NOT EXISTS` bukan migrasi struktur.

### Tabel dan relasi

- `users`: akun `admin`/`editor`, `password` berisi hash, status memakai `is_active`.
- `categories`: kategori bertipe `service`, `news`, `education`, atau `documentation`.
- `services`: `category_id`, `logo`, `url`, status `active`/`inactive`, dan urutan.
- `news` dan `education`: kategori/penulis, `thumbnail`, `summary`, status draft/published/archived, dan tanggal publikasi.
- `documentation_albums` dan `documentation_photos`: album berkategori serta foto berurutan.
- `staff_members`: profil petugas dengan foto, status aktif/nonaktif, dan urutan tampilan.
- `faqs`, `settings`, dan `activity_logs`: FAQ aktif, pengaturan key-value, serta audit aktivitas admin.
- Relasi kategori layanan memakai RESTRICT; kategori berita/edukasi/album dan penulis memakai SET NULL; foto album memakai CASCADE; log pengguna memakai SET NULL.

Nama kolom di atas sengaja mengikuti model dan controller yang sudah ada—misalnya `is_active`, `category_id`, `logo`/`url`, serta `thumbnail`/`summary`—bukan skema draft lama yang tidak kompatibel.

Dashboard admin sekarang menggunakan controller modular (`backend/auth/`, `backend/services/`, `backend/news/`, dan seterusnya) serta model yang mengikuti kolom pada schema ini. Modul Data Petugas hanya dapat dikelola admin; foto disimpan di `frontend/assets/images/petugas/` dan halaman publik menampilkan maksimal 12 petugas aktif. Controller kompatibilitas lama di `backend/controllers/` tidak digunakan oleh UI admin.

Untuk database portal yang sudah berjalan, jalankan migration idempoten [`database/migrations/20261224_create_staff_members.sql`](./database/migrations/20261224_create_staff_members.sql) satu kali. Migration hanya membuat tabel baru jika belum tersedia dan tidak menghapus data lama. Instalasi baru mendapatkan tabel tersebut dari file schema utama.

## Dashboard admin

Buka `http://localhost/portal-kua-cigeulis/admin/`. Admin dapat mengelola layanan, berita, edukasi, album/foto dokumentasi, Data Petugas, FAQ, kategori, pengaturan portal, akun pengguna, serta log aktivitas. Pengelolaan Data Petugas, kategori, pengaturan, akun, dan log dibatasi untuk `admin`; role `editor` hanya memperoleh menu pengelolaan konten yang diizinkan.

Login menerima username atau email. Tidak ada akun/password bawaan. Buat akun pertama lewat prosedur CLI di bawah; halaman login memiliki CSRF, regenerasi session, validasi status akun, dan pembatasan lima percobaan gagal per IP dalam 15 menit. Semua operasi perubahan dilakukan melalui POST dengan token CSRF. Draft berita, edukasi, dan album tidak ditampilkan oleh controller publik.

## Frontend publik

Beranda dimulai dari `index.php`; halaman publik tersedia di `frontend/pages/` untuk layanan, berita, edukasi, dokumentasi, profil, Data Petugas, FAQ, dan kontak. Jalankan Apache dan MySQL melalui XAMPP, impor schema, lalu buka `http://localhost/portal-kua-cigeulis/`. Jika nama folder atau lokasi proyek berbeda, atur `APP_BASE_URL` atau sesuaikan `config/app.php`. Informasi alamat, telepon, email, jam pelayanan, sejarah, visi, dan misi hanya ditampilkan jika nilai tersebut tersedia di tabel `settings`. Formulir kontak belum tersedia karena backend belum menyediakan endpoint pesan.

## Membuat admin pertama (CLI)

Setelah schema diimpor, jalankan PowerShell dari folder proyek. Password diminta secara tersembunyi dan hanya disimpan sementara sebagai environment variable proses:

```powershell
$env:PORTAL_ADMIN_NAME = Read-Host "Nama admin"
$env:PORTAL_ADMIN_USERNAME = Read-Host "Username unik"
$env:PORTAL_ADMIN_EMAIL = Read-Host "Email"
$securePassword = Read-Host "Password (minimal 12 karakter)" -AsSecureString
$env:PORTAL_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new("", $securePassword).Password
$secureConfirmation = Read-Host "Ulangi password" -AsSecureString
$env:PORTAL_ADMIN_PASSWORD_CONFIRM = [System.Net.NetworkCredential]::new("", $secureConfirmation).Password
C:\xampp\php\php.exe .\scripts\create_admin.php
Remove-Item Env:\PORTAL_ADMIN_NAME, Env:\PORTAL_ADMIN_USERNAME, Env:\PORTAL_ADMIN_EMAIL
Remove-Item Env:\PORTAL_ADMIN_PASSWORD, Env:\PORTAL_ADMIN_PASSWORD_CONFIRM
```

Script hanya bisa dijalankan melalui CLI, memerlukan password kuat, memakai `password_hash()`, menggunakan MySQL advisory lock agar setup satu kali tidak balapan, dan berhenti jika sudah ada akun. Tidak ada akun default.

## Pemakaian controller

```php
require __DIR__ . '/bootstrap.php';

$pdo = \Portal\Core\Database::connection();
$services = new \Portal\Backend\Services\ServiceController($pdo);
$response = $services->publicIndex(['page' => 1, 'limit' => 20]);
```

Metode admin memerlukan session dan CSRF token. Untuk menghasilkan JSON tanpa membocorkan stack trace, bungkus pemanggilan endpoint dengan `Portal\Core\Response::run(fn () => $response)`. Konten publik hanya mengembalikan layanan aktif, atau berita/edukasi terbit yang tanggal publikasinya sudah tiba.

## Keamanan dan upload

- Session cookie `HttpOnly`, `SameSite=Lax`, strict mode, dan ID session diperbarui saat login.
- CRUD admin memakai pemeriksaan role dan CSRF; query memakai prepared statements.
- URL layanan dan tautan sosial divalidasi sebagai HTTP/HTTPS.
- Upload menerima JPG, PNG, dan WEBP yang tervalidasi MIME/ekstensi/gambar, memakai nama acak, dan dibatasi ukuran. Folder [`uploads/`](./uploads) menolak eksekusi PHP.
- Foto petugas yang diunggah admin disimpan di `frontend/assets/images/petugas/`; folder tersebut menolak directory listing dan eksekusi file PHP.
- Direktori include admin tidak dapat diakses langsung melalui Apache; gambar yang disimpan di `uploads/` tetap dapat dibaca frontend publik.
- Penghapusan album menghapus relasi foto melalui foreign key dan menghapus file foto setelah transaksi database berhasil.
- Error database dicatat di error log server; response JSON tidak menyertakan kredensial atau stack trace.

## Validasi yang dijalankan

- Pemeriksaan sintaks seluruh PHP dan SQLite backend smoke test lulus. Smoke test juga merender dashboard dan halaman modul admin, serta memeriksa halaman login dan throttling percobaan gagal.
- Smoke tests SQLite memeriksa autentikasi/session/CSRF, CRUD konten dan petugas, status serta batas daftar petugas publik, role, validasi URL/upload, pagination, filter draft, relasi kategori, dan pembersihan file. Ini menguji kode aplikasi, bukan kompatibilitas skema MySQL.
- Tata letak Data Petugas telah diperiksa di browser pada desktop, tablet, dan smartphone. Impor schema/migration serta uji upload melalui HTTP dan login terhadap database MySQL nyata masih perlu diverifikasi di XAMPP.
- Jalankan pemeriksaan PHP dengan:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
```

Smoke test controller memakai SQLite tersedia di [`tests/backend_smoke.php`](./tests/backend_smoke.php):

```powershell
C:\xampp\php\php.exe .\tests\backend_smoke.php
```

Setelah database aktif dan schema diimpor, buat admin dengan langkah CLI di atas. Login ke dashboard dan lakukan uji integrasi MySQL/upload pada lingkungan XAMPP; jangan gunakan data produksi untuk tes CRUD.
