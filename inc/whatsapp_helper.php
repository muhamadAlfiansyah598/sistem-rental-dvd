<?php
/**
 * WhatsApp Helper untuk notifikasi admin
 * Menggunakan Twilio WhatsApp API
 */

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Kirim notifikasi WhatsApp ke admin
 */
function sendWhatsAppMessage($user_name) {
    // Ambil konfigurasi dari config.php
    $twilioAccountSid = TWILIO_ACCOUNT_SID ?? null;
    $twilioAuthToken = TWILIO_AUTH_TOKEN ?? null;
    $whatsappNumber = TWILIO_WHATSAPP_NUMBER ?? null;
    $adminNumber = ADMIN_WHATSAPP_NUMBER ?? null;
    
    // Validasi konfigurasi
    if (!$twilioAccountSid || !$twilioAuthToken || !$whatsappNumber || !$adminNumber) {
        logNotification(
            $adminNumber ?? 'admin',
            'whatsapp',
            'rental_confirmation',
            'failed',
            'Twilio credentials tidak lengkap di config.php'
        );
        return [
            'success' => false, 
            'message' => 'Konfigurasi WhatsApp belum lengkap'
        ];
    }
    
    try {
        $message = "✅ Penyewaan DVD Baru!\n\nPelanggan: $user_name\nStatus: Pembayaran Terconfirmasi\nTanggal: " . date('d M Y H:i');
        
        // Twilio API endpoint
        $url = "https://api.twilio.com/2010-04-01/Accounts/$twilioAccountSid/Messages.json";
        
        // Prepare data
        $postData = http_build_query([
            'From' => $whatsappNumber,
            'To' => $adminNumber,
            'Body' => $message
        ]);
        
        // Setup HTTP context dengan Basic Auth
        $auth = base64_encode("$twilioAccountSid:$twilioAuthToken");
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Authorization: Basic $auth\r\nContent-Type: application/x-www-form-urlencoded\r\n",
                'content' => $postData,
                'timeout' => 10
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true
            ]
        ]);
        
        // Send request
        set_error_handler(function() { return true; });
        $response = file_get_contents($url, false, $context);
        restore_error_handler();
        
        // Parse response
        $result = json_decode($response, true);
        
        if (isset($result['sid'])) {
            logNotification($adminNumber, 'whatsapp', 'rental_confirmation', 'sent');
            return [
                'success' => true,
                'message' => 'Notifikasi WhatsApp terkirim ke admin',
                'sid' => $result['sid']
            ];
        } else {
            $error = $result['message'] ?? 'Unknown error';
            logNotification($adminNumber, 'whatsapp', 'rental_confirmation', 'failed', $error);
            return [
                'success' => false,
                'message' => "WhatsApp gagal dikirim: $error"
            ];
        }
    } catch (Exception $e) {
        logNotification($adminNumber ?? 'admin', 'whatsapp', 'rental_confirmation', 'failed', $e->getMessage());
        return [
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}

?>
