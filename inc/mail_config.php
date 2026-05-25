<?php
// configurasi email untuk notifikasi
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php'; // Sesuaikan dengan path composer autoload

function sendEmailNotification($to, $subject, $body) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // SMTP server
        $mail->SMTPAuth   = true;
        $mail->Username   = 'rnarok363@gmail.com'; // Ganti dengan email Anda
        $mail->Password   = 'Alfi12345?!;'; // Ganti dengan App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Recipients
        $mail->setFrom('rnarok363@gmail.com', 'DVD Rental System');
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);
        
        $mail->send();
        return ['success' => true, 'message' => 'Email terkirim'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => "Email tidak dapat dikirim. Error: {$mail->ErrorInfo}"];
    }
}
?>