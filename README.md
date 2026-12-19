# MEDIORA

Sistem antrean dan booking dokter rumah sakit. Dibuat dengan Laravel 12, Blade, dan SQLite.
Proyek kelas. Jangan simpan data pasien asli.

## Kebutuhan

- PHP 8.2 atau lebih baru, dengan ekstensi `pdo_sqlite`
- Composer
- Git
- Laragon (Windows) atau Lerd (Linux), atau cukup `php artisan serve`

## Instalasi

```bash
git clone https://github.com/Keiixx22/Mediora-Project
cd Mediora-Project
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
touch database/database.sqlite   # Windows: type nul > database\database.sqlite
php artisan migrate --seed
```

Di `.env`, pastikan:

```dotenv
DB_CONNECTION=sqlite    
# DB_DATABASE=  (kosongkan, atau isi path absolut ke database.sqlite)
```

## Menjalankan

Buka dua terminal di folder project.

Terminal 1, server:

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000`.

Terminal 2, antrean email (wajib, supaya email terkirim):

```bash
php artisan queue:work
```

Dengan Laragon, cukup Start All lalu buka `http://mediora-project.test`. Dengan Lerd, jalankan `lerd link` lalu buka `https://mediora-project.test`.

## Email

Email belum dikirim ke luar. Isinya ditulis ke `storage/logs/laravel.log`. Ubah `MAIL_MAILER` jika ingin memakai SMTP atau Mailpit.

## Akun demo

Akun dibuat oleh `database/seeders/DatabaseSeeder.php`. Lihat file itu untuk email dan password-nya.

| Peran | Keterangan |
| --- | --- |
| Admin | Kelola dokter, poli, jadwal, dan pasien |
| Staff | Front desk: walk-in dan pembayaran tunai |
| Dokter | Panggil antrean dan tandai selesai |
| Pasien | Daftar, booking, lihat antrean |

## Halaman

| URL | Keterangan |
| --- | --- |
| `/` | Landing, daftar dokter, login dan register |
| `/my-queue` | Antrean pasien (pasien) |
| `/doctor` | Konsol dokter |
| `/desk` | Front desk (staff dan admin) |
| `/admin` | Kelola data (admin) |

## Tes

```bash
php artisan test
```

## Belum dibuat

- Pembayaran sungguhan, sementara pembayaran hanya simulasi
- Notifikasi WhatsApp
- Verifikasi email dan reset password
- Pengingat H-1 dan kwitansi PDF
- Pindah jadwal massal

## Catatan

- `.env` dan `database/database.sqlite` tidak ikut di Git. Setiap device punya database sendiri.
- Setelah `git pull`, jalankan `php artisan migrate` jika ada migrasi baru.