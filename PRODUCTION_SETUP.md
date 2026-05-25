# Production Hosting Setup Guide

## Langkah-Langkah Deployment untuk Hosting

### 1. Persiapan Database

#### Di cPanel/Hosting Panel:
```bash
# Buat database dan user baru
Database Name: rental_dvd
Database User: rental_user
Password: (gunakan password yang kuat)

# atau melalui command line:
mysql -u root -p
CREATE DATABASE rental_dvd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'rental_user'@'localhost' IDENTIFIED BY 'strong_password_here';
GRANT ALL PRIVILEGES ON rental_dvd.* TO 'rental_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

#### Import database structure:
```bash
mysql -u rental_user -p rental_dvd < users.sql
```

### 2. Update Konfigurasi .env

Edit file `.env` di root project dan sesuaikan dengan pengaturan hosting Anda:

```ini
# Database Configuration
DB_HOST=localhost
DB_USER=rental_user
DB_PASS=your_strong_password
DB_NAME=rental_dvd

# Base URL - SANGAT PENTING!
# Sesuaikan dengan domain Anda
BASE_URL=https://yourdomain.com/sistem_rental_dvd/
# atau jika di subfolder:
BASE_URL=https://yourdomain.com/public_html/sistem_rental_dvd/

# Production Mode
APP_ENV=production
DEBUG=false

# Email Configuration
BREVO_SMTP_HOST=smtp.gmail.com
BREVO_SMTP_PORT=587
BREVO_SMTP_USER=your-email@gmail.com
BREVO_SMTP_PASSWORD=your-app-password
BREVO_FROM_EMAIL=your-email@gmail.com
BREVO_FROM_NAME=DVD Rental System

# Session Configuration
SESSION_LIFETIME=3600
```

### 3. Struktur Folder Hosting

```
/public_html/
├── sistem_rental_dvd/
│   ├── .env                 (JANGAN commit ke Git!)
│   ├── .env.example         (Template untuk reference)
│   ├── .htaccess            (Security & optimization)
│   ├── index.php
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│   ├── check_login.php
│   ├── profile.php
│   ├── admin/
│   ├── user/
│   ├── karyawan/
│   ├── inc/
│   ├── assets/
│   │   ├── uploads/
│   │   │   ├── avatars/     (chmod 755)
│   │   │   ├── wallpapers/  (chmod 755)
│   │   ├── covers/          (chmod 755)
│   │   ├── css/
│   │   └── js/
│   ├── logs/                (chmod 777 - untuk file logging)
│   ├── scripts/
│   ├── vendor/
│   └── README.md
```

### 4. Pengaturan File & Folder Permissions

Di terminal hosting (SSH):

```bash
# Set permission untuk upload directories
chmod 755 /home/username/public_html/sistem_rental_dvd/assets/uploads
chmod 755 /home/username/public_html/sistem_rental_dvd/assets/covers
chmod 755 /home/username/public_html/sistem_rental_dvd/logs

# Set permission untuk writable files
chmod 644 /home/username/public_html/sistem_rental_dvd/.htaccess
chmod 644 /home/username/public_html/sistem_rental_dvd/.env

# Protect .env file
chmod 600 /home/username/public_html/sistem_rental_dvd/.env
```

### 5. Enable HTTPS/SSL

- Gunakan Let's Encrypt SSL Certificate (biasanya gratis di hosting)
- Update BASE_URL di .env menggunakan HTTPS:
  ```ini
  BASE_URL=https://yourdomain.com/sistem_rental_dvd/
  ```

### 6. PHP Configuration

Hubungi support hosting atau edit php.ini untuk:

```ini
; Upload size
upload_max_filesize = 20M
post_max_size = 20M

; PHP Version: Minimum PHP 7.4, recommended PHP 8.0+
; Enable extensions:
  - mysqli
  - pdo_mysql
  - gd (untuk gambar)
  - curl (untuk email)
  - fileinfo

; Session
session.save_path = "/tmp"
session.gc_maxlifetime = 3600

; Error logging
error_log = /home/username/logs/php-error.log
log_errors = On
display_errors = Off
```

### 7. Database Backup & Restore

#### Membuat Backup:
```bash
mysqldump -u rental_user -p rental_dvd > rental_dvd_backup.sql
```

#### Restore dari Backup:
```bash
mysql -u rental_user -p rental_dvd < rental_dvd_backup.sql
```

### 8. Seed Data Awal

Buat user admin pertama kali. Run melalui browser:
```
https://yourdomain.com/sistem_rental_dvd/scripts/seed_users.php
```

Atau via SSH:
```bash
php /home/username/public_html/sistem_rental_dvd/scripts/seed_users.php
```

### 9. Troubleshooting

#### Error: "Connection failed"
- Cek DB_HOST, DB_USER, DB_PASS di .env
- Verify database user permissions

#### Error: "Cannot modify header"
- Pastikan tidak ada whitespace sebelum `<?php` di file pertama
- Hapus BOM (Byte Order Mark) dari UTF-8 files

#### Error: "Permission denied" pada upload
- Set folder permission ke 755
- Set .env permission ke 600

#### Blank page
- Set DEBUG=true sementara di .env
- Cek file `/logs/php-error.log`

### 10. Security Best Practices

1. **Jangan expose .env file:**
   - .htaccess sudah mencegah akses langsung
   - Jangan push .env ke Git

2. **Update dependencies:**
   ```bash
   composer update
   ```

3. **Regular backups:**
   - Backup database setiap hari
   - Backup files setiap minggu

4. **Monitor logs:**
   - Cek `/logs/php-error.log` secara berkala
   - Setup log rotation

5. **Keep credentials secure:**
   - Jangan share password database
   - Gunakan strong passwords
   - Rotate passwords secara berkala

### 11. Contoh Konfigurasi untuk Provider Umum

#### Hostinger / Niagahoster
```ini
DB_HOST=localhost
DB_USER=rental_user
BASE_URL=https://yourdomain.com/sistem_rental_dvd/
APP_ENV=production
DEBUG=false
```

#### InMotion Hosting
```ini
DB_HOST=localhost
DB_USER=rental_user
BASE_URL=https://yourdomain.com/sistem_rental_dvd/
```

#### AWS / DigitalOcean / VPS
```ini
DB_HOST=localhost (or your DB server IP)
DB_USER=rental_user
BREVO_SMTP_HOST=smtp.gmail.com
BREVO_SMTP_PORT=587
BASE_URL=https://yourdomain.com/sistem_rental_dvd/
APP_ENV=production
DEBUG=false
```

### 12. Testing Production Setup

1. Test login dengan user admin
2. Test upload file (avatar, cover DVD)
3. Test email sending (profile page)
4. Test database connection
5. Check logs untuk errors

---

**Support**: Jika ada masalah, cek:
- File `.env` sudah sesuai? 
- Database sudah di-import?
- Folder permissions sudah benar?
- PHP version >= 7.4?
- Required extensions sudah enable?
