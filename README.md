# Lumiere Spa & Salon Management System (ERP)

A complete, production-ready Salon & Spa Management ERP built with **Laravel 12**, **Vue.js 3 (Composition API)**, **Bootstrap 5**, **Pinia**, **Sanctum**, **Spatie Permission**, **Chart.js**, **DomPDF**, and **Laravel Excel**.

## Quick Start (Local XAMPP)

1. Copy `.env.example` to `.env` and configure your MySQL/MariaDB credentials.
2. Run `composer install` and `npm install`.
3. Run `php artisan key:generate`.
4. Run `php artisan migrate --seed`.
5. Run `npm run build` (or `npm run dev` for development).
6. Access via `http://localhost/spa/public` or `php artisan serve`.

## Documentation

- [Installation Guide](docs/INSTALLATION.md)
- [Deployment Guide](docs/DEPLOYMENT.md)
- [Backup & Restore Guide](docs/BACKUP_AND_RESTORE.md)
- [API Documentation](docs/API_DOCUMENTATION.md)
