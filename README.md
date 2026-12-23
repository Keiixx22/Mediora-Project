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

## Akun demo

Jalankan `php artisan db:seed` saat menyiapkan database baru. Semua akun berikut memakai kata sandi `password`.

| Peran | Email | Halaman |
| --- | --- | --- |
| Admin | `admin@mediora.test` | `/admin` |
| Staf (resepsionis) | `staff@mediora.test` | `/desk` |
| Pasien | `patient@mediora.test` | `/my-queue` |
| Dokter umum (Arya) | `arya@mediora.test` | `/doctor` |
| Dokter jantung (Nadia) | `nadia@mediora.test` | `/doctor` |
| Dokter anak (Hendrik) | `hendrik@mediora.test` | `/doctor` |
| Dokter kulit (Clarissa) | `clarissa@mediora.test` | `/doctor` |

Akun demo dapat langsung login dengan email dan kata sandi di lingkungan lokal (`APP_ENV=local`). Akun yang didaftarkan sendiri tetap memerlukan OTP. Ambil kode dari inbox Mailpit atau file `storage/logs/laravel.log` sesuai konfigurasi `MEDIORA_OTP_MAILER`.

## Fitur ruang tunggu

- **Check-in QR** – Pasien membuka QR dari My Queue atau tiket PDF. Staf membuka Scan QR ticket di Front Desk dan memindai dengan kamera, mengunggah gambar, atau memasukkan kode tiket. Kamera memerlukan localhost atau HTTPS.
- **Display antrean** – Buka Waiting-room display dari Front Desk atau alamat `/queue-display`. Tampilan menggunakan nomor antrean tanpa nama pasien, diperbarui setiap lima detik. Aktifkan voice dan full screen melalui tombol di halaman.
- **Analytics** – Admin membuka Analytics untuk melihat jumlah kunjungan, pendapatan tercatat, pembatalan, dan rata-rata tunggu pada rentang tanggal yang dipilih. Waktu tunggu hanya dihitung dari kedatangan dan panggilan yang tercatat.

Jika memperbarui dari versi sebelumnya, jalankan `composer install` dan `php artisan migrate` untuk menggunakan fitur ini.

Buka terminal di folder project:

```bash
php artisan serve
```

Dengan konfigurasi bawaan, worker email dan WhatsApp serta scheduler pengingat antrean ikut berjalan. Tekan **Ctrl+C** untuk menghentikan ketiganya. Jika memakai server lain, jalankan masing-masing perintah berikut di terminal terpisah.

```bash
php artisan queue:work
php artisan schedule:work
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

CSS dan tur 3D siap pakai sudah tersedia di `public/`. Untuk mengubah tampilan, gunakan Node.js 22 dan jalankan `npm ci` saat pertama kali memasang dependensi frontend.

```bash
npm ci
npm run build:css
npm run build:tour
```

Jalankan `npm run build:css` setelah mengubah kelas Tailwind atau `resources/css/app.css`. Untuk mengubah model rumah sakit, lobi, atau gerakan kamera, edit modul Three.js di `resources/js/hospital/`, lalu jalankan `npm run build:tour`. Sertakan hasil build yang berubah dalam commit.

Tata letak dan interaksi halaman utama ada di `public/css/landing.css` dan `public/js/landing.js`. Jika WebGL 2 tidak tersedia atau pengguna mengaktifkan pengurangan gerakan, halaman memakai gambar `mediora-campus.webp` dan `mediora-reception.webp` di `public/images/`. Kedua gambar ini terpisah dari proses build.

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
