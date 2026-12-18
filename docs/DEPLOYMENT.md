# Deployment Guide (Linux / cPanel / VPS)

## 1. Production Optimization
```bash
composer install --optimize-autoloader --no-dev
npm ci && npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

## 2. Web Server Root
Point your domain/subdomain document root to the `/public` directory.

## 3. Queue Worker & Scheduler
Add a cron job for Laravel Scheduler (runs daily reminders at 09:00):
```cron
* * * * * cd /path/to/spa && php artisan schedule:run >> /dev/null 2>&1
```
Run a Supervisor worker for background queues:
```bash
php artisan queue:work --sleep=3 --tries=3
```
