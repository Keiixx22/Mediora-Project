# MEDIORA

Hospital queue and doctor booking. Laravel 12, Blade, MySQL. Class project: do not store real patient data.

## Run with Lerd

    lerd service start mysql
    composer install
    cp .env.example .env
    php artisan key:generate
    lerd env                      # creates the database; check DB_* in .env afterwards
    php artisan migrate --seed
    lerd link

Emails and alerts are queued. Keep this running in a second terminal:

    php artisan queue:work

Emails are written to storage/logs/laravel.log. To see them in Mailpit instead, start Lerd's mailpit
service, set MAIL_MAILER=smtp in .env and open http://127.0.0.1:8025.

## Demo accounts (password: password)

| Role | Email |
| --- | --- |
| Admin | admin@mediora.test |
| Staff | staff@mediora.test |
| Patient | patient@mediora.test |
| Doctor | nadia@, hendrik@, clarissa@, arya@mediora.test |

## Tests

    php artisan test

## Not built (from the PRD)

WhatsApp alerts, real payment gateway and 15-minute payment hold (payment is simulated),
email verification, password reset, day-before reminder, PDF receipt, bulk reschedule,
alert threshold in the admin UI (set QUEUE_ALERT_THRESHOLD in .env).

Differences: timestamps are stored in WIB, not UTC. Stack is Laravel, not the PRD's suggested Next.js.
