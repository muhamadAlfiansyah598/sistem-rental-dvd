<?php
/**
 * Script untuk membuat tabel notification_logs
 * Jalankan: php scripts/create_notification_logs_table.php
 */

require_once __DIR__ . '/../inc/config.php';

// SQL untuk membuat tabel notification_logs
$sql = "
CREATE TABLE IF NOT EXISTS notification_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient VARCHAR(255) NOT NULL COMMENT 'Email atau nomor yang menerima notifikasi',
    channel ENUM('email', 'whatsapp', 'sms') NOT NULL DEFAULT 'email' COMMENT 'Channel pengiriman',
    type VARCHAR(100) NOT NULL COMMENT 'Tipe notifikasi (payment_confirmation, rental_reminder, return_notice)',
    status ENUM('sent', 'failed', 'pending') NOT NULL DEFAULT 'pending' COMMENT 'Status pengiriman',
    error_message TEXT COMMENT 'Pesan error jika gagal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu dibuat',
    INDEX idx_recipient (recipient),
    INDEX idx_channel (channel),
    INDEX idx_type (type),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Log untuk semua notifikasi (email, WhatsApp, SMS)';
";

if (mysqli_query($conn, $sql)) {
    echo "✅ Tabel notification_logs berhasil dibuat!\n";
} else {
    $error = mysqli_error($conn);
    if (strpos($error, 'already exists') !== false) {
        echo "ℹ️  Tabel notification_logs sudah ada.\n";
    } else {
        echo "❌ Error: $error\n";
    }
}

mysqli_close($conn);
?>
