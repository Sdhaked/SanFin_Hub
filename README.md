# SanFin Hub

Personal and multi-business finance management for Personal, San Drives, San Cakes, San Trains, and additional companies you create in the admin panel.

## Requirements

- PHP 8.4.1 or newer (Laravel 13 dependencies)
- MySQL 8+ or MariaDB 10.4+
- Composer 2

The local XAMPP installation must use PHP 8.4.1 or newer. Confirm the active runtime with `php -v` before running Artisan or Composer commands.

## Setup

1. Copy `.env.example` to `.env` and configure MySQL and SMTP.
2. Run `composer install`.
3. Run `php artisan key:generate`.
4. Run `php artisan migrate --seed`.
5. Run `php artisan storage:link`.
6. Run `php artisan serve` for local development, or configure Apache/Nginx with the Laravel `public` directory as its document root.

Set `SANFIN_ADMIN_NAME` and `SANFIN_ADMIN_EMAIL` in `.env` before seeding (the development fallback is `arun@sanfin.local`). The passwordless login sends a six-digit OTP through the configured mail driver. During local development with `MAIL_MAILER=log`, read the OTP from `storage/logs/laravel.log`.

Never expose the repository root through a web server. Only `public` may be web-accessible; `.env`, `.git`, `storage`, database backups and Composer files must remain private. Use HTTPS and set `SESSION_SECURE_COOKIE=true` before production deployment.

## Features

- Secure email OTP authentication with expiry, retry limit, resend cooldown and throttling
- Company management with automatic owner access and a default income account
- Entity-tagged customers, services, products, inventory and chart of accounts
- Income/sales with saved items, payment proof and entity-branded invoice PDF/email
- Expenses with mandatory bill/receipt proof
- Entity/date dashboard filtering and actionable notifications
- Consolidated reference-style monthly Excel report plus detailed Excel/PDF exports
- Responsive admin interface adapted from the BookMySeats admin visual foundation

Before production, set `APP_ENV=production`, `APP_DEBUG=false`, the correct `APP_URL` and `APP_TIMEZONE`, a real MySQL/MariaDB database, and working SMTP credentials in `.env`.
