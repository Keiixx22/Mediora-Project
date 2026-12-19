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

Buka satu terminal di folder project dan jalankan:

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000`.

Dengan `APP_ENV=local` dan `QUEUE_CONNECTION=database`, worker email dan WhatsApp otomatis berjalan bersama server. Tekan Ctrl+C untuk menghentikan keduanya. Jika menggunakan server lain tanpa `php artisan serve`, jalankan `php artisan queue:work` di terminal terpisah.

Dengan Laragon, cukup Start All lalu buka `http://mediora-project.test`. Dengan Lerd, jalankan `lerd link` lalu buka `https://mediora-project.test`.

## Email

Saat menjalankan `php artisan serve` dari Ubuntu WSL (NAT) dengan Mailpit terpasang di Laragon, Mediora otomatis menjalankan Mailpit Windows atau memakai instance yang sudah aktif. Gunakan `MEDIORA_OTP_MAILER=smtp`, `MAIL_PORT=1025` dan `MAIL_HOST` berisi IP gateway WSL (172.16–31.x.x) di `.env`. Alamat gateway diperbarui saat server dimulai. Buka [inbox Mailpit](http://127.0.0.1:8025) untuk melihat OTP. Mailpit tetap aktif setelah Ctrl+C agar email masih bisa dibaca.

Untuk email selain OTP, `MAIL_MAILER=log` menulis pesan ke `storage/logs/laravel.log`. Gunakan `MAIL_MAILER=smtp` jika ingin menangkap email tersebut di Mailpit juga.

## WhatsApp via Fonnte (opsional)

1. Hubungkan nomor pengirim lewat [Device di Fonnte](https://docs.fonnte.com/device/) dengan memindai kode QR. Salin token perangkat.
2. Isi `FONNTE_TOKEN=` di `.env` lokal. Jangan simpan token di Git. Gunakan `QUEUE_CONNECTION=database`.
3. Jalankan `php artisan migrate` dan `php artisan config:clear`, lalu mulai ulang `php artisan serve`.
4. Untuk uji coba, gunakan akun demo dengan nomor WhatsApp penerima milik sendiri. Centang opsi WhatsApp saat booking. Periksa pesan di ponsel dan status di Fonnte.

Pilihan ini berlaku per booking dan hanya muncul jika token terisi. Mediora mengirim konfirmasi, pengingat satu jam sebelum awal sesi (jika booking lebih awal), pembaruan saat tersisa maksimal tiga pasien, pemberitahuan giliran berikutnya, panggilan, dan pembatalan. Jika nomor akun berubah, pengiriman untuk nomor lama dihentikan. OTP dan hasil konsultasi tetap melalui email.

Worker harus tetap berjalan. Periksa `php artisan queue:failed` jika ada kegagalan. Cek status pesan di Fonnte sebelum mencoba ulang agar pesan tidak terkirim dua kali.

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
