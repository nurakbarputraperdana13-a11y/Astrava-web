# ASTRAVA

ASTRAVA adalah aplikasi web untuk membantu pengguna mencatat kebiasaan sehat, memantau indikator kesehatan pribadi, dan mengelola jadwal minum obat. Aplikasi dibuat menggunakan PHP dan MySQL dengan antarmuka berbahasa Indonesia.

> ASTRAVA ditujukan untuk pelacakan dan edukasi. Informasi BMI dan indikator kesehatan di aplikasi bukan pengganti diagnosis, saran, atau perawatan dari tenaga kesehatan profesional.

## Identitas Kelompok

- **Nama kelompok:** [Nama Kelompok]
- **Anggota 1:** Nur Akbar Putra Perdana — 2507071011
- **Anggota 2:** Valentino Raffael — 2507071020
- **Anggota 3:** Intan Mauli Febrianti — 2557071009
- **Anggota 4:** Lidya Maitara — 2507071028

## Fitur

### Pengguna

- **Dashboard kesehatan:** ringkasan aktivitas fisik, tidur, nutrisi, asupan air, jadwal obat, BMI, dan skor kebugaran.
- **Kesadaran kesehatan:** menghitung BMI dari tinggi dan berat badan, mencatat lingkar pinggang, serta melihat profil kesehatan dasar seperti golongan darah, tekanan darah, dan alergi.
- **Catatan kebiasaan:** menambah, mengubah, dan menghapus catatan aktivitas fisik, tidur, dan nutrisi.
- **Pelacakan air minum:** mencatat asupan air per tanggal.
- **Grafik konsistensi tujuh hari:** membandingkan capaian aktivitas, tidur, dan nutrisi terhadap target harian; rata-rata mencakup tujuh hari, termasuk hari tanpa catatan.
- **Pengelolaan obat:** menambah dan mengubah jadwal obat, menandai dosis yang sudah diminum, melihat riwayat, dan mengembalikan catatan riwayat ke jadwal.
- **Filter tanggal dan pencarian:** membantu melihat catatan kebiasaan dan obat pada tanggal tertentu.
- **Akun:** pendaftaran, login, dan logout.

### Administrator

- Melihat ringkasan jumlah akun dan akun terbaru.
- Mencari, memfilter, dan mengurutkan akun.
- Membuat akun pengguna, mengubah role dan status akun, serta menghapus akun secara permanen.
- Melihat audit log tindakan administrator.
- Membuat backup database dari dashboard admin.

Penghapusan permanen akun menghapus data terkait yang terhubung melalui relasi database. Aplikasi mencegah administrator menghapus akunnya sendiri atau menghapus administrator aktif terakhir.

## Teknologi

- PHP dengan ekstensi `mysqli`
- MySQL
- HTML, CSS, dan JavaScript
- Apache; Laragon dapat digunakan untuk pengembangan lokal di Windows

## Persyaratan

- PHP 8 atau lebih baru dengan ekstensi `mysqli` aktif.
- MySQL 8 direkomendasikan untuk menjalankan skema dan data contoh yang disediakan.
- Server web Apache atau lingkungan lokal seperti Laragon.
- Untuk fitur backup melalui dashboard admin: `proc_open` harus diaktifkan, `mysqldump` harus tersedia, dan folder `config/backup` harus dapat ditulis oleh PHP.

## Menjalankan Secara Lokal dengan Laragon

1. Salin atau clone proyek ke folder web Laragon, misalnya `C:\laragon\www\Ambarawa`.
2. Jalankan Apache dan MySQL dari Laragon.
3. Buat database dan tabel dengan mengimpor `config/database.sql` melalui phpMyAdmin atau MySQL CLI. Skrip ini membuat database `astrava_db` dan memasukkan data contoh.
4. Periksa konfigurasi koneksi di `config/koneksi.php`. Secara default, aplikasi memakai host `127.0.0.1`, user `root`, password kosong, dan database `astrava_db`.
5. Jika konfigurasi lokal berbeda, salin `config/db.local.example.php` menjadi `config/db.local.php`, lalu sesuaikan nilai `host`, `user`, `pass`, dan `name`. Jangan masukkan file `db.local.php` berisi kredensial asli ke Git.
6. Buka `http://localhost/Ambarawa/auth/login.php`.

### Akun contoh

Basis data yang disediakan berisi akun demo berikut untuk penggunaan lokal:

- **Email:** `nadia@astrava.id`
- **Password:** `password`

Kredensial tersebut hanya untuk data demo. Ganti atau hapus akun dan password demo sebelum aplikasi digunakan dengan data sungguhan atau dipasang secara publik.

## Menyiapkan Administrator

Pendaftaran biasa menghasilkan akun dengan role `user`. Untuk membuat administrator pertama pada lingkungan lokal, daftarkan akun terlebih dahulu, kemudian jalankan dari terminal pada direktori proyek:

```bash
php tools/promote_admin.php email-anda@example.com
```

Skrip hanya dapat dijalankan melalui CLI dan hanya memberikan role administrator jika belum ada administrator aktif. Untuk hosting yang tidak menyediakan CLI, administrator awal dapat ditetapkan melalui panel database menggunakan akun yang Anda buat sendiri:

```sql
UPDATE users
SET role = 'admin'
WHERE email = 'email-anda@example.com'
  AND account_status = 'active';
```

Setelah administrator pertama dibuat, gunakan halaman Manajemen User untuk memberikan role admin kepada akun lain.

## Instalasi di Hosting

1. Buat database MySQL dari control panel hosting.
2. Impor `config/database.hosting.sql` ke database tersebut. File ini tidak menjalankan `CREATE DATABASE` atau `USE`, karena hosting biasanya sudah menyediakan database.
3. Buat `config/db.local.php` berdasarkan `config/db.local.example.php`, lalu isi kredensial database dari control panel.
4. Unggah file aplikasi ke document root hosting dan pastikan konfigurasi Apache/LiteSpeed mendukung `.htaccess`.
5. Buat akun melalui halaman pendaftaran, lalu tetapkan administrator awal melalui CLI atau panel database sesuai fasilitas hosting.

Pada hosting yang tidak mengizinkan stored function, aplikasi menghitung BMI di PHP sebagai alternatif.

## Backup Database

Administrator dapat menekan **Backup sekarang** pada halaman Ringkasan Admin. File SQL disimpan di `config/backup` dengan nama bertanggal. Fitur ini memakai koneksi database aktif aplikasi dan menjalankan `mysqldump`; kredensial tidak perlu ditulis ke skrip batch.

Jika `mysqldump` tidak tersedia pada `PATH`, tentukan lokasi executable melalui environment variable `MYSQLDUMP_PATH`. Contoh pada Windows:

```text
MYSQLDUMP_PATH=C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe
```

Pastikan folder backup dapat ditulis oleh proses PHP. Folder `config` dibatasi dari akses langsung melalui aturan `.htaccess`; tetap simpan backup dan kredensial dengan aman, batasi akses server, dan jangan unggah dump database ke repositori publik.

## Struktur Proyek

```text
Astrava/
├── actions/                  # Proses perubahan profil, kebiasaan, dan obat
├── admin/
│   ├── actions/              # Proses akun admin dan backup database
│   ├── includes/             # Header dan footer panel admin
│   └── pages/                # Dashboard, manajemen user, dan audit log
├── assets/
│   ├── css/                  # Gaya aplikasi dan panel admin
│   ├── images/               # Aset gambar
│   └── js/                   # Interaksi antarmuka
├── auth/                     # Pendaftaran, login, dan logout
├── config/
│   ├── backup/               # Lokasi file backup database
│   ├── migrations/           # Migrasi skema untuk versi sebelumnya
│   ├── database.sql          # Skema dan data contoh lokal
│   ├── database.hosting.sql  # Skema untuk database hosting yang sudah dibuat
│   └── koneksi.php           # Koneksi database dan helper aplikasi
├── includes/                 # Pemeriksaan autentikasi dan layout pengguna
├── pages/                    # Halaman dashboard dan fitur pengguna
├── tools/                    # Utilitas CLI, termasuk setup admin awal
└── index.php                 # Entry point aplikasi pengguna
```

## Skema Data

Beberapa tabel utama:

- `users`: email, hash password, role, status akun, dan waktu aktivitas.
- `user_profiles`: nama dan usia pengguna.
- `health_profiles`: golongan darah, tekanan darah, alergi, tinggi, berat, dan lingkar pinggang.
- `habits` dan `water_logs`: catatan kebiasaan serta asupan air berdasarkan tanggal.
- `medications`, `medication_logs`, dan `medication_history`: jadwal, status dosis harian, dan riwayat obat.
- `admin_audit_logs`: catatan tindakan administrator.

Data profil akun dan kesehatan dipisahkan dari tabel `users`. Untuk instalasi baru, gunakan skrip database yang sesuai pada bagian instalasi. File di `config/migrations` disediakan untuk peningkatan skema dari versi terdahulu; tinjau dan buat backup sebelum menjalankannya pada database yang sudah berisi data.

## Keamanan dan Data

- Password akun disimpan menggunakan `password_hash`, bukan sebagai teks biasa.
- Formulir yang mengubah data memakai token CSRF dan query database menggunakan prepared statements.
- Halaman admin memeriksa autentikasi dan role di sisi server.
- File konfigurasi privat dan folder konfigurasi dibatasi dari akses web melalui `.htaccess`.
- Data kesehatan bersifat sensitif. Gunakan kredensial database yang kuat, HTTPS pada hosting, batasi akses administrator, dan lindungi file backup.

## Catatan

- Target yang dipakai dalam beberapa ringkasan harian adalah 45 menit aktivitas, 8 jam tidur, 8 gelas air, dan 2.000 kkal nutrisi.
- Grafik konsistensi mingguan menghitung aktivitas, tidur, dan nutrisi terhadap targetnya; asupan air tidak termasuk dalam persentase grafik tersebut.
- Fitur ini tidak memberikan pengingat otomatis berbasis notifikasi perangkat dan tidak menggantikan konsultasi medis.
