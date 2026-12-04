# MEDIORA

Smart hospital queue and doctor booking. Laravel 12, Blade.

## Run it

Needs PHP 8.2+, Composer and an internet connection.

    composer run setup
    php artisan serve

Open http://localhost:8000

If `composer run setup` fails, run these one by one:

    composer install
    cp .env.example .env      (Windows: copy .env.example .env)
    php artisan key:generate

## Pages

| URL | Screen | View |
| --- | --- | --- |
| / | Landing, doctor directory, booking | resources/views/pages/landing.blade.php |
| /my-queue | Patient live queue | resources/views/pages/queue.blade.php |
| /doctor | Doctor queue console | resources/views/pages/doctor.blade.php |
| /admin | Admin dashboard | resources/views/pages/admin.blade.php |

Styles are in public/css, scripts in public/js. No npm build step.

## Limits

- Front end only: no database or login. Queue, booking and dashboard data are simulated in the browser and reset on reload.
- /doctor and /admin are open to anyone. Add authentication before putting this online.
- Tailwind, fonts and images load from external servers. The images use Google-hosted links from the original design that may stop working; replace them with files in public/images.
