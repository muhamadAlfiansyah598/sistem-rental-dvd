# Sistem Rental DVD — Import & Demo Users

Singkat: file `users.sql` telah disiapkan agar bisa di-import langsung. File menonaktifkan pengecekan foreign key sementara, menjatuhkan tabel yang ada, lalu mengembalikan pengaturan saat selesai.

## Cara import (direkomendasikan)

1. Pastikan MySQL berjalan (XAMPP: Start MySQL).
2. Dari command prompt / PowerShell jalankan:

   mysql -u root -p < "C:\xampp\htdocs\sistem_rental_dvd\users.sql"

3. Atau, masuk ke mysql dan gunakan SOURCE:

   mysql -u root -p
   USE rental_dvd;
   SOURCE C:/xampp/htdocs/sistem_rental_dvd/users.sql;

## Alternatif: phpMyAdmin

- Buka phpMyAdmin → Import → pilih file `users.sql` → Go

## Seed script (recommended untuk demo user)

- Jika Anda ingin (re)buat demo users menggunakan PHP `password_hash()` dengan cara yang aman, jalankan:

  php scripts/seed_users.php

  Atau buka di browser (jika XAMPP/Apache aktif):

  http://localhost/sistem_rental_dvd/scripts/seed_users.php

## Verifikasi

- Di MySQL:

  mysql -u root -p -e "USE rental_dvd; SELECT id, username, email, role, created_at FROM users;"

- Pastikan ada user `admin`, `karyawan1`, `user1`.
- Password disimpan sebagai hash (bcrypt). Coba login melalui aplikasi untuk verifikasi.

## Menghapus akun demo (opsional)

Jika ingin menghapus akun demo setelah testing, jalankan:

```sql
DELETE FROM users WHERE username IN ('admin','karyawan1','user1');
```

## Catatan keamanan

- Jangan menaruh password-plain di file SQL; gunakan seed script ketika memungkinkan.
- Setelah deployment ke lingkungan produksi, hapus/ubah demo accounts.

---

Jika Anda mau, saya bisa menambahkan perintah npm/Windows batch atau skrip PowerShell untuk meng-automate import ini.