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

### 2. Instal sekali di folder baru

Perintah berikut sama untuk PowerShell, WSL, Linux, dan macOS.

```bash
composer setup
php artisan db:seed
php artisan serve
```

`composer setup` memasang dependensi, menyalin `.env.example` ke `.env` jika belum ada, membuat `APP_KEY`, menyiapkan `database/database.sqlite`, dan menjalankan migrasi. `db:seed` menambahkan akun demo serta jadwal dokter.

**Jalankan `composer setup` hanya untuk instalasi baru.** Perintah itu membuat ulang `APP_KEY`. Untuk proyek yang sudah terpasang, ikuti bagian [memperbarui proyek](#memperbarui-proyek).

### 3. Coba login

Buka [Mediora](http://127.0.0.1:8000) atau alamat yang muncul di terminal. Klik **Login** dan gunakan salah satu akun berikut. Kata sandi semua akun demo adalah `password`.

| Peran | Email | Halaman |
| --- | --- | --- |
| Pasien | `patient@mediora.test` | `/my-queue` |
| Dokter | `arya@mediora.test` | `/doctor` |
| Staf | `staff@mediora.test` | `/desk` |
| Admin | `admin@mediora.test` | `/admin` |

**Di mana kode OTP?** Buka `storage/logs/laravel.log` di editor dan cari kemunculan terakhir `your verification code is`. Masukkan enam digit setelah teks tersebut dalam 10 menit. Gunakan kode terbaru untuk akunmu. Pengaturan awal menyimpan email di komputer sendiri sehingga kamu bisa langsung mencoba login tanpa akun layanan eksternal.

Untuk mencoba alur antrean, masuk sebagai pasien dan pesan jadwal Dr. Arya. Buka jendela privat, masuk sebagai dokter Arya, lalu panggil pasien jika jadwalnya hari ini.

## Menjalankan kembali

Dari folder `Mediora-Project`, cukup jalankan satu perintah setiap kali mulai bekerja.

```bash
php artisan serve
```

Dengan konfigurasi bawaan, worker antrean email dan WhatsApp ikut berjalan. Tekan **Ctrl+C** untuk menghentikan server dan worker. Jika memakai server lain, jalankan `php artisan queue:work` di terminal terpisah.

## Mengirim perubahan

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

`HEAD` mengacu ke branch yang sedang aktif. Pastikan `git status` menunjukkan branch milikmu. Buka GitHub dan buat **pull request** dengan `pandu` sebagai tujuan dan branch milikmu sebagai sumber. Jika tidak punya akses push, minta akses kolaborator atau gunakan fork.

Jangan commit `.env`, kunci aplikasi, token, log OTP, database lokal, atau data pasien. Bagikan pengaturan baru melalui `.env.example` dengan nilai contoh yang aman.

## Memperbarui proyek

Simpan perubahan lokal dalam commit terlebih dahulu. Dari branch milikmu, ambil perubahan terbaru dari `pandu`. Jika Git melaporkan konflik, selesaikan konflik sebelum melanjutkan.

```bash
git fetch origin
git merge origin/pandu
composer install
php artisan migrate
php artisan serve
```

Setiap komputer memiliki database sendiri. Jika ada variabel baru di `.env.example`, tambahkan yang diperlukan ke `.env` tanpa menimpa kunci dan kredensial lokal.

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

Biarkan `FONNTE_TOKEN` kosong untuk menonaktifkan WhatsApp. Untuk mengujinya, hubungkan nomor pengirim melalui [Device di Fonnte](https://docs.fonnte.com/device/) dan isi token perangkat hanya di `.env` lokal. Saat booking, gunakan nomor penerima milik sendiri dan centang opsi WhatsApp. Pesan sungguhan akan terkirim dan memakai kuota.

Persetujuan berlaku per booking. Pesan mencakup konfirmasi, pengingat satu jam sebelum sesi untuk booking yang dibuat cukup awal, pemberitahuan saat tersisa maksimal tiga pasien, giliran berikutnya, panggilan, dan pembatalan. OTP serta hasil konsultasi tetap lewat email.

## Jika ada kendala

| Gejala | Langkah pertama |
| --- | --- |
| `Repository not found` | Pastikan akun GitHub memiliki akses dan URL benar. |
| Composer menolak versi PHP atau ekstensi | Periksa `php -v`, `php --ini` dan `composer check-platform-reqs --lock` di terminal yang sama. |
| `could not find driver` | Aktifkan `pdo_sqlite` pada PHP CLI. |
| `no such table` | Jalankan `php artisan migrate`, lalu `php artisan db:seed` jika akun demo belum tersedia. |
| OTP tidak terlihat | Cek `MEDIORA_OTP_MAILER`. Gunakan `log` untuk file log atau `smtp` untuk Mailpit. |
| `419 Page Expired` | Pastikan migrasi sudah dijalankan. Gunakan satu alamat situs secara konsisten, muat ulang formulir dan coba lagi. |
| Notifikasi antrean gagal | Periksa terminal worker dan `php artisan queue:failed`. Cek riwayat Fonnte sebelum mengirim ulang. |
