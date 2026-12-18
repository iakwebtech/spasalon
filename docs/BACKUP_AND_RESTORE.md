# Backup & Restore Guide

## Database Backup
```bash
mysqldump -u root -p spa_erp > spa_erp_backup_$(date +%F).sql
```
On Windows XAMPP:
```powershell
D:\xampp\mysql\bin\mysqldump.exe -u root spa_erp > spa_erp_backup.sql
```

## Database Restore
```bash
mysql -u root -p spa_erp < spa_erp_backup.sql
```

## Uploaded Files Backup
Back up `storage/app/public` (receipts, photos) alongside your `.env` file in a secure encrypted vault.
