# Panduan Deployment Production — ERP Apotek Hutama

## 1. Prasyarat Server (Nginx + PHP-FPM + HTTPS)
- PHP 8.3 (`php8.3-fpm`) dengan ekstensi: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- MySQL 8.0+ / MariaDB dengan **user database non-root** (hanya hak akses pada schema `apotek_erp`, tidak menggunakan `root` di aplikasi).
- Nginx sebagai web server + HTTPS TLS (Let's Encrypt Certbot atau sertifikat TLS valid), paksa redirect HTTP ke HTTPS dan arahkan `root` ke `/var/www/apotek-hutama/public`.
- Salin `.env.production.example` menjadi `.env`, isi kredensial production, lalu generate key:
  ```bash
  cp .env.production.example .env
  php artisan key:generate
  ```
- Pastikan `.env` memiliki `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, dan `SESSION_ENCRYPT=true`.

## 2. Langkah Deploy & Build
```bash
git pull origin master
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build

php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```
> Pastikan permission folder `storage/` dan `bootstrap/cache/` dimiliki oleh user web server (`www-data`).

## 3. Queue Worker & Scheduler
### Supervisor (`/etc/supervisor/conf.d/apotek-worker.conf`)
```ini
[program:apotek-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/apotek-hutama/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/log/supervisor/apotek-worker.log
```
Aktifkan worker: `supervisorctl reread && supervisorctl update && supervisorctl start apotek-worker:*`

### Cron Scheduler (`crontab -u www-data -e`)
```cron
* * * * * cd /var/www/apotek-hutama && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Backup MySQL Harian & Uji Restore
### Backup Harian via Cron (`/etc/cron.d/apotek-backup`)
```cron
0 2 * * * backupuser mysqldump --single-transaction --routines --triggers -u backup_readonly -p'PASSWORD' apotek_erp | gzip > /var/backups/apotek/apotek_erp_$(date +\%F).sql.gz
```
Simpan retensi minimal 14–30 hari dan salin ke penyimpanan off-site/object storage.

### Uji Restore Berkala (Minimal Sebulan Sekali)
```bash
gunzip -c /var/backups/apotek/apotek_erp_YYYY-MM-DD.sql.gz | mysql -u root -p apotek_erp_restore_test
```
Verifikasi tabel inti (`sales`, `purchase_invoices`, `product_batches`, `journals`) dapat dibaca dan jumlah baris sesuai.

## 5. Prosedur Rollback via Git
Jika rilis baru bermasalah setelah deploy:
```bash
php artisan down
git log --oneline -n 5
git checkout <commit_aman_sebelumnya>
composer install --no-dev --optimize-autoloader --no-interaction
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
php artisan up
```
> Jika rollback melibatkan perubahan skema, lakukan `php artisan migrate:rollback --step=1 --force` hanya jika aman terhadap data transaksi baru, atau restore dari backup pra-deploy.
