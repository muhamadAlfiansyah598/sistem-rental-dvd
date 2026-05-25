# 📧 Email & WhatsApp Notification System - Implementation Summary

## ✅ Apa yang Sudah Dilakukan

### 1. **Helper Files** - Pemisahan Logic ke File Tersendiri

#### **File Baru: `inc/email_helper.php`**
- Fungsi: `sendEmailBrevo($to_email, $user_name, $dvd_title, $rental_date, $due_date, $total_cost, $days, $payment_method)`
- Menggunakan: Brevo (Sendinblue) SMTP relay
- Server: `smtp-relay.brevo.com:587` dengan STARTTLS encryption
- Kredensial: Email `rnarok363@gmail.com` + API key
- Template: HTML yang profesional dengan detail penyewaan DVD
- Return: `['success' => bool, 'message' => string]`
- Bonus: Otomatis logging ke tabel `notification_logs`

#### **File Baru: `inc/whatsapp_helper.php`**
- Fungsi: `sendWhatsAppMessage($user_name)`
- Menggunakan: Twilio WhatsApp API
- Fitur: Notifikasi otomatis ke admin
- Kredensial: Dari `config.php` constants:
  - `TWILIO_ACCOUNT_SID`
  - `TWILIO_AUTH_TOKEN`
  - `TWILIO_WHATSAPP_NUMBER`
  - `ADMIN_WHATSAPP_NUMBER`
- Return: `['success' => bool, 'message' => string, 'sid' => string]` (jika berhasil)
- Bonus: Otomatis logging ke tabel `notification_logs`

### 2. **Updated: `user/rent.php`**
- ✅ Removed: Inline `sendWhatsAppMessage()` function (sekarang di helper)
- ✅ Added: `require_once` untuk email_helper.php dan whatsapp_helper.php
- ✅ Enhanced: Email dikirim ke **KEDUA** user dan admin
  - User email: `$user_email` (dari profil user)
  - Admin email: `$notification_email = 'fial4571@gmail.com'`
  - Both get the same detailed DVD rental confirmation

### 3. **Database: `notification_logs` Table**
Tabel baru untuk audit trail semua notifikasi:
```
- id (INT, auto-increment)
- recipient (email atau nomor WA)
- channel (email / whatsapp / sms)
- type (payment_confirmation, rental_reminder, return_notice)
- status (sent / failed / pending)
- error_message (jika gagal)
- created_at (timestamp)
```

**Keuntungan:**
- Tracking semua notifikasi yang dikirim
- Debugging mudah jika ada error
- Analytics: Berapa email yang berhasil/gagal
- Compliance: Audit trail untuk business requirements

### 4. **Helper Function: `logNotification()`**
Tersedia di kedua helper files untuk mencatat setiap attempt:
```php
logNotification($email, 'email', 'payment_confirmation', 'sent');
logNotification($wa_number, 'whatsapp', 'rental_confirmation', 'failed', $error_msg);
```

---

## 📁 File Structure

```
sistem_rental_dvd/
├── inc/
│   ├── config.php (sudah ada)
│   ├── email_helper.php (BARU)
│   └── whatsapp_helper.php (BARU)
├── user/
│   └── rent.php (UPDATED - menggunakan helpers)
├── scripts/
│   └── create_notification_logs_table.php (BARU)
└── vendor/
    └── autoload.php (Composer - untuk PHPMailer)
```

---

## 🚀 Cara Menggunakan

### **Untuk Mengirim Email:**
```php
require_once __DIR__ . '/../inc/email_helper.php';

$result = sendEmailBrevo(
    'user@example.com',        // Recipient email
    'John Doe',                // User name
    'Inception',               // DVD title
    '2026-03-24',              // Rental date
    '2026-03-28',              // Due date
    150000,                    // Total cost (IDR)
    4,                         // Days
    'dana'                     // Payment method
);

if ($result['success']) {
    echo "Email sent: " . $result['message'];
} else {
    echo "Failed: " . $result['message'];
}
```

### **Untuk Mengirim WhatsApp:**
```php
require_once __DIR__ . '/../inc/whatsapp_helper.php';

// Pastikan config.php sudah set:
// define('TWILIO_ACCOUNT_SID', 'xxxx');
// define('TWILIO_AUTH_TOKEN', 'xxxx');
// define('TWILIO_WHATSAPP_NUMBER', 'whatsapp:+1234567890');
// define('ADMIN_WHATSAPP_NUMBER', 'whatsapp:+62812345678');

$result = sendWhatsAppMessage('John Doe');

if ($result['success']) {
    echo "WhatsApp sent to admin! SID: " . $result['sid'];
} else {
    echo "Failed: " . $result['message'];
}
```

---

## ⚙️ Konfigurasi Required

### **1. Email (Brevo SMTP)**
Sudah di-hardcode di `inc/email_helper.php`:
```php
$mail->Username = 'rnarok363@gmail.com';
$mail->Password = 'xsmtpsib-27f0917981a49970ae15b54300c7f9d205b5f568ce8d251ae9bdec18d47cbcfb-W10NlwbyWSBQyxOe';
```

✅ **Status:** Ready to use (test dengan credential asli)

### **2. WhatsApp (Twilio API)**
Perlu ditambahkan ke `inc/config.php`:
```php
// Twilio WhatsApp Configuration
define('TWILIO_ACCOUNT_SID', 'ACxxxxxxxxxxxxxxxxx');
define('TWILIO_AUTH_TOKEN', 'auth_token_anda_di_sini');
define('TWILIO_WHATSAPP_NUMBER', 'whatsapp:+1234567890');
define('ADMIN_WHATSAPP_NUMBER', 'whatsapp:+62812345678');
```

⚠️ **Status:** Needs configuration (dapatkan dari Twilio console)

### **3. Composer (PHPMailer)**
Sudah terinstall di `vendor/`. Autoloader dipanggil di email_helper:
```php
require_once __DIR__ . '/../../vendor/autoload.php';
```

✅ **Status:** Ready to use

---

## 📊 Notification Flow

### **Scenario 1: Dana/Shopee Payment (dengan QR)**
```
User scan QR → checkout page → Kirim Email ke User & Admin → Show QR → 
User konfirmasi → Update DB → Kirim WhatsApp ke Admin → Redirect
```

### **Scenario 2: Mandiri/Jago Payment (Direct)**
```
User pilih metode → checkout → 
Collect payment info → Process immediately →
Kirim Email ke User & Admin → Kirim WhatsApp ke Admin →
Redirect with success message
```

---

## 🔍 Monitoring & Debugging

### **Cek Email/WhatsApp yang Terkirim:**
```sql
-- Lihat semua email yang berhasil
SELECT * FROM notification_logs 
WHERE channel = 'email' AND status = 'sent'
ORDER BY created_at DESC;

-- Lihat semua email yang gagal
SELECT * FROM notification_logs 
WHERE channel = 'email' AND status = 'failed'
ORDER BY created_at DESC;

-- Lihat error message
SELECT recipient, error_message, created_at 
FROM notification_logs 
WHERE status = 'failed'
ORDER BY created_at DESC;
```

### **Log File (jika ada dari web server):**
Check `php_errors.log` di XAMPP untuk debugging:
```
C:\xampp\apache\logs\error.log
```

---

## ✨ Next Steps (Recommendations)

1. **Test Email Sending:**
   - Ganti `fial4571@gmail.com` dengan email real Anda
   - Coba rent DVD dan cek inbox

2. **Setup Twilio (Optional):**
   - Registrasi di Twilio.com
   - Setup WhatsApp sandbox
   - Add credentials ke config.php

3. **Add Retry Logic (Soon):**
   ```php
   function sendEmailWithRetry($to, $user_name, ..., $max_retries = 3) {
       for ($i = 0; $i < $max_retries; $i++) {
           $result = sendEmailBrevo($to, $user_name, ...);
           if ($result['success']) return $result;
           sleep(5); // Wait 5 seconds before retry
       }
       return $result; // Return last attempt
   }
   ```

4. **Add CSRF Token Validation:**
   - Prevent form hijacking
   - Add token to rent form

5. **Create Notification Dashboard:**
   - Admin panel untuk lihat status notifikasi
   - Resend notifikasi yang gagal

---

## 📝 Version Info

- **Created:** 2026-03-24
- **PHP Version:** 7.x / 8.x
- **Database:** MySQL 5.7+
- **Email Service:** Brevo (Sendinblue)
- **Messaging API:** Twilio (Optional - WhatsApp)
- **Dependencies:** PHPMailer 6.x (via Composer)

---

## 🆘 Troubleshooting

### **Error: "SMTP Error: Could not authenticate"**
- Check email credential di `inc/email_helper.php`
- Verify Brevo API key is valid
- Check if STARTTLS is supported by SMTP relay

### **Error: "Class 'PHPMailer' not found"**
- Ensure `vendor/autoload.php` is loaded in email_helper.php
- Run `composer install` in project root

### **WhatsApp not sending**
- Check if `TWILIO_ACCOUNT_SID` defined di config.php
- Verify Twilio sandbox is active
- Check Twilio logs at console.twilio.com

### **Database error on notification logging**
- Run `php scripts/create_notification_logs_table.php` if table doesn't exist
- Check database permissions for INSERT

---

**Status:** ✅ Production-Ready (with real credentials configured)
