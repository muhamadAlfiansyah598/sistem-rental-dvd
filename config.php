<?php
// Prevent multiple inclusions
if (defined('SISTEM_RENTAL_CONFIG_LOADED')) {
    return;
}
define('SISTEM_RENTAL_CONFIG_LOADED', true);

session_start();

// ============================================
// Environment Configuration
// ============================================
$appEnv = $_ENV['APP_ENV'] ?? 'development';
$debug = ($_ENV['DEBUG'] ?? 'true') === 'true';

if (!defined('APP_ENV')) define('APP_ENV', $appEnv);
if (!defined('DEBUG')) define('DEBUG', $debug);

if (DEBUG) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL);
}

// Error logging
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

ini_set('log_errors', 1);
ini_set('error_log', $logDir . '/php-error.log');

// ============================================
// Database Configuration
// ============================================
$dbHost = $_ENV['DB_HOST'] ?? 'localhost';
$dbUser = $_ENV['DB_USER'] ?? 'root';
$dbPass = $_ENV['DB_PASS'] ?? '';
$dbName = $_ENV['DB_NAME'] ?? 'rental_dvd';

if (!defined('DB_HOST')) define('DB_HOST', $dbHost);
if (!defined('DB_USER')) define('DB_USER', $dbUser);
if (!defined('DB_PASS')) define('DB_PASS', $dbPass);
if (!defined('DB_NAME')) define('DB_NAME', $dbName);

// ============================================
// Base URL Configuration
// ============================================
if (!defined('BASE_URL')) {
    $baseUrl = $_ENV['BASE_URL'] ?? null;
    
    if (!$baseUrl) {
        if (php_sapi_name() === 'cli') {
            $baseUrl = 'http://localhost/sistem_rental_dvd/';
        } else {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $baseUrl = rtrim($scheme . '://' . $host, '/') . '/sistem_rental_dvd/';
        }
    }
    
    define('BASE_URL', $baseUrl);
}

// ============================================
// Email Configuration
// ============================================
$smtpHost = $_ENV['BREVO_SMTP_HOST'] ?? 'smtp.gmail.com';
$smtpPort = $_ENV['BREVO_SMTP_PORT'] ?? 587;
$smtpUser = $_ENV['BREVO_SMTP_USER'] ?? 'your-email@gmail.com';
$smtpPassword = $_ENV['BREVO_SMTP_PASSWORD'] ?? '';
$fromEmail = $_ENV['BREVO_FROM_EMAIL'] ?? 'noreply@example.com';
$fromName = $_ENV['BREVO_FROM_NAME'] ?? 'DVD Rental System';

if (!defined('BREVO_SMTP_HOST')) define('BREVO_SMTP_HOST', $smtpHost);
if (!defined('BREVO_SMTP_PORT')) define('BREVO_SMTP_PORT', $smtpPort);
if (!defined('BREVO_SMTP_USER')) define('BREVO_SMTP_USER', $smtpUser);
if (!defined('BREVO_SMTP_PASSWORD')) define('BREVO_SMTP_PASSWORD', $smtpPassword);
if (!defined('BREVO_FROM_EMAIL')) define('BREVO_FROM_EMAIL', $fromEmail);
if (!defined('BREVO_FROM_NAME')) define('BREVO_FROM_NAME', $fromName);
if (!defined('EMAIL_TEST_MODE')) define('EMAIL_TEST_MODE', false);
if (!defined('EMAIL_TEST_LOG')) define('EMAIL_TEST_LOG', $logDir . '/email-test.log');

// ============================================
// Twilio Configuration
// ============================================
$twilioSid = $_ENV['TWILIO_ACCOUNT_SID'] ?? 'YOUR_TWILIO_ACCOUNT_SID';
$twilioToken = $_ENV['TWILIO_AUTH_TOKEN'] ?? 'YOUR_TWILIO_AUTH_TOKEN';
$twilioWhatsapp = $_ENV['TWILIO_WHATSAPP_NUMBER'] ?? 'whatsapp:+1234567890';
$adminWhatsapp = $_ENV['ADMIN_WHATSAPP_NUMBER'] ?? '+62851550302750';

if (!defined('TWILIO_ACCOUNT_SID')) define('TWILIO_ACCOUNT_SID', $twilioSid);
if (!defined('TWILIO_AUTH_TOKEN')) define('TWILIO_AUTH_TOKEN', $twilioToken);
if (!defined('TWILIO_WHATSAPP_NUMBER')) define('TWILIO_WHATSAPP_NUMBER', $twilioWhatsapp);
if (!defined('ADMIN_WHATSAPP_NUMBER')) define('ADMIN_WHATSAPP_NUMBER', $adminWhatsapp);

// ============================================
// Database Connection
// ============================================
$conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    $errorMsg = 'Database Connection Error: ' . mysqli_connect_error();
    if (DEBUG) {
        die($errorMsg);
    } else {
        error_log($errorMsg);
        die('Terjadi kesalahan koneksi database. Silakan hubungi administrator.');
    }
}

// Set charset to utf8mb4
mysqli_set_charset($conn, "utf8mb4");
mysqli_query($conn, "SET SESSION sql_mode='STRICT_TRANS_TABLES'");

// ============================================
// Helper Functions
// ============================================

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function checkRole($allowedRoles) {
    if (!isLoggedIn() || !in_array($_SESSION['role'] ?? '', $allowedRoles)) {
        header('Location: ' . BASE_URL . 'login.php?msg=Access denied');
        exit();
    }
}

function sanitize($input) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($input))));
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function redirect($url) {
    if (strpos($url, 'http') === 0 || strpos($url, '/') === 0) {
        header("Location: " . $url);
    } else {
        header("Location: " . BASE_URL . $url);
    }
    exit();
}

function getUserInfo() {
    if (isset($_SESSION['user_id'])) {
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'full_name' => $_SESSION['full_name'],
            'role' => $_SESSION['role'] ?? 'user'
        ];
    }
    return null;
}

// Safe HTML escaping helper
function escape($value, $flags = ENT_QUOTES, $encoding = 'UTF-8') {
    if ($value === null) {
        return '';
    }
    return htmlspecialchars((string)$value, $flags, $encoding);
}

// Get upload directory helper
function getUploadDir($subdir = '') {
    $uploadDir = __DIR__ . '/../assets/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    if ($subdir) {
        $fullDir = $uploadDir . '/' . $subdir;
        if (!is_dir($fullDir)) {
            mkdir($fullDir, 0755, true);
        }
        return $fullDir;
    }
    return $uploadDir;
}

// Logging helper
function logMessage($message, $level = 'info') {
    $logFile = __DIR__ . '/../logs/app.log';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$level] $message\n";
    error_log($logEntry, 3, $logFile);
}

?>
