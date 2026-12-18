# Installation Guide

## Requirements
- PHP 8.2+ (with `pdo_mysql`, `mbstring`, `gd`, `zip`, `intl`, `bcmath`, `fileinfo`)
- Composer 2.x
- Node.js 20+ & npm
- MySQL 8.0+ or MariaDB 10.4+

## Steps (Windows XAMPP)
1. Place project in `D:\xampp\htdocs\spa`.
2. Create database `spa_erp` in phpMyAdmin or MySQL CLI:
   ```sql
   CREATE DATABASE spa_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Configure `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=spa_erp
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Install dependencies & build frontend:
   ```bash
   composer install --no-interaction
   npm install
   npm run build
   ```
5. Run migrations & seeders:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

## Default Seeded Accounts
Default password for all seeded accounts (override with `SEED_ADMIN_PASSWORD` in `.env` before seeding): `SpaAdmin@2026!`
- **Super Admin**: `admin@lumierespa.local`
- **Branch Manager**: `manager@lumierespa.local`
- **Receptionist**: `reception@lumierespa.local`
- **Spa Therapist**: `therapist@lumierespa.local`
- **Hair Stylist**: `stylist@lumierespa.local`
- **Beautician**: `beautician@lumierespa.local`
- **Customer Portal**: `customer@lumierespa.local`

> **Security Note**: Change all default passwords immediately in production and never commit `.env`.
