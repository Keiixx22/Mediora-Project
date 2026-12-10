# MEDIORA

Smart hospital queue and doctor booking. Laravel 12, Blade.
Hospital queue and doctor booking. Laravel 12, Blade, MySQL. Class project: do not store real patient data.

## Run it
## Run with Lerd

Needs PHP 8.2+, Composer and an internet connection.
    lerd service start mysql
    composer install
    cp .env.example .env
    php artisan key:generate
    lerd env                      # creates the database; check DB_* in .env afterwards
    php artisan migrate --seed
    lerd link

    composer run setup
    php artisan serve
Emails and alerts are queued. Keep this running in a second terminal:

Open http://localhost:8000
    php artisan queue:work

If `composer run setup` fails, run these one by one:
Emails are written to storage/logs/laravel.log. To see them in Mailpit instead, start Lerd's mailpit
service, set MAIL_MAILER=smtp in .env and open http://127.0.0.1:8025.

    composer install
    cp .env.example .env      (Windows: copy .env.example .env)
    php artisan key:generate
## Demo accounts (password: password)

| Role | Email |
| --- | --- |
| Admin | admin@mediora.test |
| Staff | staff@mediora.test |
| Patient | patient@mediora.test |
| Doctor | nadia@, hendrik@, clarissa@, arya@mediora.test |

## Pages
## Tests

| URL | Screen | View |
| --- | --- | --- |
| / | Landing, doctor directory, booking | resources/views/pages/landing.blade.php |
| /my-queue | Patient live queue | resources/views/pages/queue.blade.php |
| /doctor | Doctor queue console | resources/views/pages/doctor.blade.php |
| /admin | Admin dashboard | resources/views/pages/admin.blade.php |
    php artisan test

Styles are in public/css, scripts in public/js. No npm build step.
## Not built (from the PRD)

## Limits
WhatsApp alerts, real payment gateway and 15-minute payment hold (payment is simulated),
email verification, password reset, day-before reminder, PDF receipt, bulk reschedule,
alert threshold in the admin UI (set QUEUE_ALERT_THRESHOLD in .env).

- Front end only: no database or login. Queue, booking and dashboard data are simulated in the browser and reset on reload.
- /doctor and /admin are open to anyone. Add authentication before putting this online.
- Tailwind, fonts and images load from external servers. The images use Google-hosted links from the original design that may stop working; replace them with files in public/images.
Differences: timestamps are stored in WIB, not UTC. Stack is Laravel, not the PRD's suggested Next.js.