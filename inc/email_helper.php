<?php
/**
 * Email Helper untuk notifikasi transaksi
 * Menggunakan Brevo (Sendinblue) SMTP
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

/**
 * Kirim email notifikasi pembayaran ke customer
 */
function sendEmailBrevo($to_email, $user_name, $dvd_title, $rental_date, $due_date, $total_cost, $days, $payment_method) {
    $subject = "Konfirmasi Sewa DVD - $dvd_title";
    
    // Template HTML email
    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #0d6efd; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background-color: #f8f9fa; padding: 30px; border: 1px solid #dee2e6; }
            .footer { background-color: #e9ecef; padding: 15px; text-align: center; font-size: 12px; color: #6c757d; border-radius: 0 0 10px 10px; }
            .details { background-color: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
            .detail-row { margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #dee2e6; }
            .label { font-weight: bold; color: #495057; }
            .value { color: #0d6efd; font-weight: bold; }
            .total { font-size: 18px; color: #198754; }
            .success-msg { background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Konfirmasi Sewa DVD Berhasil!</h2>
            </div>
            <div class='content'>
                <p>Halo <strong>$user_name</strong>,</p>
                <p>Terima kasih telah melakukan penyewaan DVD di sistem kami.</p>
                
                <div class='success-msg'>
                    <strong>Pembayaran Telah Berhasil!</strong><br>
                    Status transaksi Anda sudah diproses dan dikonfirmasi.
                </div>
                
                <p><strong>Detail Penyewaan:</strong></p>
                <div class='details'>
                    <div class='detail-row'>
                        <span class='label'>Judul DVD:</span> 
                        <span class='value'>$dvd_title</span>
                    </div>
                    <div class='detail-row'>
                        <span class='label'>Tanggal Sewa:</span> 
                        <span class='value'>" . date('d M Y', strtotime($rental_date)) . "</span>
                    </div>
                    <div class='detail-row'>
                        <span class='label'>Jatuh Tempo:</span> 
                        <span class='value'>" . date('d M Y', strtotime($due_date)) . "</span>
                    </div>
                    <div class='detail-row'>
                        <span class='label'>Durasi:</span> 
                        <span class='value'>$days hari</span>
                    </div>
                    <div class='detail-row'>
                        <span class='label'>Metode Pembayaran:</span> 
                        <span class='value'>" . ucfirst($payment_method) . "</span>
                    </div>
                    <div class='detail-row'>
                        <span class='label'>Total Biaya:</span> 
                        <span class='value total'>Rp " . number_format($total_cost, 0, ',', '.') . "</span>
                    </div>
                </div>
                
                <div class='success-msg'>
                    <p><strong>Informasi Penting:</strong></p>
                    <ul>
                        <li>DVD siap diambil di toko kami</li>
                        <li>Harap kembalikan sebelum tanggal jatuh tempo untuk menghindari denda</li>
                        <li>Anda dapat melihat status penyewaan di menu <strong>My Rentals</strong> di aplikasi</li>
                        <li>Hubungi customer service jika ada pertanyaan</li>
                    </ul>
                </div>
                
                <p style='margin-top: 25px;'>Terima kasih dan selamat menikmati filmnya!</p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " DVD Rental System. All rights reserved.</p>
                <p>Email ini dikirim secara otomatis, mohon tidak membalas email ini.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // TEST MODE: Jika enabled, log email ke file tanpa mengirim
    if (defined('EMAIL_TEST_MODE') && EMAIL_TEST_MODE) {
        $test_log = "[" . date('Y-m-d H:i:s') . "] EMAIL TEST MODE\n";
        $test_log .= "To: $to_email\n";
        $test_log .= "Subject: $subject\n";
        $test_log .= "Body: " . substr(strip_tags($body), 0, 100) . "...\n\n";
        @file_put_contents(EMAIL_TEST_LOG, $test_log, FILE_APPEND);
        
        logNotification($to_email, 'email', 'payment_confirmation', 'sent', 'TEST_MODE');
        return ['success' => true, 'message' => 'Email logged to test file (test mode aktif)'];
    }
    
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Server settings - BREVO (SENDINBLUE)
        $mail->isSMTP();
        $mail->Host       = BREVO_SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = BREVO_SMTP_USER;
        $mail->Password   = BREVO_SMTP_PASSWORD;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = BREVO_SMTP_PORT;
        $mail->Timeout    = 10;
        $mail->SMTPDebug  = 0;
        
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Recipients
        $mail->setFrom(BREVO_FROM_EMAIL, BREVO_FROM_NAME);
        $mail->addAddress($to_email);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);
        
        $mail->send();
        logNotification($to_email, 'email', 'payment_confirmation', 'sent');
        return ['success' => true, 'message' => 'Email terkirim'];
        
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        $error_msg = $mail->ErrorInfo ?? $e->getMessage();
        logNotification($to_email, 'email', 'payment_confirmation', 'failed', $error_msg);
        return ['success' => false, 'message' => "Email tidak dapat dikirim. Error: {$error_msg}"];
        
    } catch (Exception $e) {
        logNotification($to_email, 'email', 'payment_confirmation', 'failed', $e->getMessage());
        return ['success' => false, 'message' => "Email error: " . $e->getMessage()];
    }
}

/**
 * Log notifikasi ke database (opsional)
 */
function logNotification($recipient, $channel, $type, $status, $error_msg = null) {
    global $conn;
    
    if (!$conn) return false;
    
    try {
        $log = mysqli_prepare($conn, "
            INSERT INTO notification_logs (recipient, channel, type, status, error_message, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        if ($log) {
            mysqli_stmt_bind_param($log, 'sssss', $recipient, $channel, $type, $status, $error_msg);
            mysqli_stmt_execute($log);
            mysqli_stmt_close($log);
        }
    } catch (Exception $e) {
        // silently fail - jangan interrupt main flow
    }
}

?>
