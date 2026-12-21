# Mediora

Aplikasi antrean rumah sakit dan pemesanan dokter untuk proyek kelas. Dibangun dengan Laravel 12, Blade, Tailwind CSS, dan SQLite. Gunakan data fiktif selama pengembangan.

## Mulai dari nol

Gunakan **branch `pandu`** untuk mengikuti versi yang memuat fitur WhatsApp, worker otomatis, dan tampilan terbaru. Buat branch sendiri sebelum mengubah kode.

Siapkan Git, Composer 2, dan **PHP 8.5** dengan ekstensi SQLite (`pdo_sqlite`), XML/DOM, dan Mbstring. Versi minimum berdasarkan `composer.lock` adalah PHP 8.4.1. Cek terminal yang akan digunakan dengan `php -v` dan `composer --version`. Jika memakai WSL, jalankan semua perintah di terminal Ubuntu yang sama.

### 1. Clone dan buat branch

Jalankan dari folder tempat kamu menyimpan proyek. Ganti `fitur/pencarian-dokter` dengan nama branch untuk perubahanmu.

```bash
git clone --branch pandu https://github.com/Keiixx22/Mediora-Project.git
cd Mediora-Project
git switch -c fitur/pencarian-dokter
```

Jika repositori privat, minta akses GitHub dari pemilik proyek dan terima undangannya terlebih dahulu.

```dotenv
DB_CONNECTION=sqlite
# DB_DATABASE=  (kosongkan, atau isi path absolut ke database.sqlite)
```

`composer setup` memasang dependensi, menyalin `.env.example` ke `.env` jika belum ada, membuat `APP_KEY`, menyiapkan `database/database.sqlite`, dan menjalankan migrasi. `db:seed` menambahkan akun demo serta jadwal dokter.

**Jalankan `composer setup` hanya untuk instalasi baru.** Perintah itu membuat ulang `APP_KEY`. Untuk proyek yang sudah terpasang, ikuti bagian [memperbarui proyek](#memperbarui-proyek).

Buka dua terminal di folder project.

Terminal 1, server:

```bash
php artisan serve
```

Dengan konfigurasi bawaan, worker antrean email dan WhatsApp ikut berjalan. Tekan **Ctrl+C** untuk menghentikan server dan worker. Jika memakai server lain, jalankan `php artisan queue:work` di terminal terpisah.

Terminal 2, antrean email (wajib, supaya email terkirim):

```bash
php artisan queue:work
```

Periksa file yang berubah dan jalankan tes. Pilih file yang ingin disertakan, misalnya `README.md` untuk perubahan dokumentasi. Sesuaikan nama file dan pesan commit dengan pekerjaanmu.

```bash
git status
git diff
php vendor/bin/phpunit
git add README.md
git diff --cached
git commit -m "Perjelas panduan instalasi"
git push -u origin HEAD
```

Email belum dikirim ke luar. Isinya ditulis ke `storage/logs/laravel.log`. Ubah `MAIL_MAILER` jika ingin memakai SMTP atau Mailpit.

## Mengubah tampilan

CSS siap pakai sudah ada di `public/css/app.min.css`. Node.js hanya diperlukan untuk membangun ulang Tailwind, misalnya setelah menambah kelas di Blade. Gunakan Node.js 22 dan jalankan `npm ci` saat pertama kali memasang dependensi frontend.

```bash
npm ci
npm run build:css
```

Sertakan hasil build yang berubah dalam commit. Edit sumber di `resources/css/app.css` atau konfigurasi Tailwind untuk mengubah CSS hasil build.

## Layanan opsional

Setelah mengubah `.env`, hentikan server, jalankan `php artisan config:clear`, lalu jalankan kembali `php artisan serve`.

### Mailpit untuk melihat email OTP

Jika Mailpit berjalan di sistem yang sama dengan PHP, jalankan Mailpit dan ubah pengaturan berikut di `.env`.

```dotenv
MEDIORA_OTP_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

Buka [inbox Mailpit](http://127.0.0.1:8025). Ubah juga `MAIL_MAILER=smtp` jika ingin melihat email antrean di sana.

**Ubuntu WSL (NAT) dengan Mailpit di Laragon Windows** — Jalankan `ip -4 route show default` di Ubuntu. Isi `MAIL_HOST` dengan alamat setelah `default via`. Untuk gateway 172.16.x.x hingga 172.31.x.x, `php artisan serve` menjalankan `scripts/start-mailpit.ps1` secara otomatis, memperbarui alamat gateway, dan memakai ulang Mailpit jika sudah aktif. Mailpit tetap berjalan setelah Ctrl+C.

### WhatsApp melalui Fonnte

- `.env` dan `database/database.sqlite` tidak ikut di Git. Setiap device punya database sendiri.
- Setelah `git pull`, jalankan `php artisan migrate` jika ada migrasi baru.
