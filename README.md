# SanFin Hub

Personal and multi-business finance management for Personal, San Drives, San Cakes and San Trains.

## Requirements

- PHP 8.4.1 or newer (Laravel 13 dependencies)
- MySQL 8+ or MariaDB 10.4+
- Composer 2

This workspace uses a project-local PHP runtime under the ignored `tools/php85` directory. It is not included in Git; a fresh clone and production server must provide a supported PHP installation.

The current XAMPP PHP 8.2 runtime cannot boot this Laravel 13 dependency lock. For local verification in this workspace use `tools\php85\php.exe artisan serve`, or configure Apache/XAMPP with PHP 8.4.1+ and point the virtual host document root to `public`.

## Setup

1. Copy `.env.example` to `.env` and configure MySQL and SMTP.
2. Run `composer install`.
3. Run `php artisan key:generate`.
4. Run `php artisan migrate --seed`.
5. Run `php artisan storage:link`.
6. Serve the `public` directory through Apache/Nginx or run `php artisan serve`.

Set `SANFIN_ADMIN_NAME` and `SANFIN_ADMIN_EMAIL` in `.env` before seeding (the development fallback is `arun@sanfin.local`). The passwordless login sends a six-digit OTP through the configured mail driver. During local development with `MAIL_MAILER=log`, read the OTP from `storage/logs/laravel.log`.

## Features

- Secure email OTP authentication with expiry, retry limit, resend cooldown and throttling
- Entity-tagged customers, services, products, inventory and chart of accounts
- Income/sales with saved items, payment proof and entity-branded invoice PDF/email
- Expenses with mandatory bill/receipt proof
- Entity/date dashboard filtering and actionable notifications
- Consolidated reference-style monthly Excel report plus detailed Excel/PDF exports
- Responsive admin interface adapted from the BookMySeats admin visual foundation

Before production, set `APP_ENV=production`, `APP_DEBUG=false`, the correct `APP_URL` and `APP_TIMEZONE`, a real MySQL/MariaDB database, and working SMTP credentials in `.env`.
