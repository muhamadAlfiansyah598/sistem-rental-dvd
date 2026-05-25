<?php
require_once 'inc/config.php';

// Ensure this endpoint is only used via POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

// Basic input validation
$username = isset($_POST['username']) ? sanitize($_POST['username']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

if (empty($username) || empty($password)) {
    redirect('login.php?msg=' . urlencode('Isi username dan password'));
}

// Prepare and execute query
$sql = "SELECT * FROM users WHERE username = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    // Log DB error and redirect with a generic message
    error_log('DB prepare failed: ' . mysqli_error($conn));
    redirect('login.php?msg=' . urlencode('Terjadi kesalahan database'));
}

mysqli_stmt_bind_param($stmt, 's', $username);
if (!mysqli_stmt_execute($stmt)) {
    error_log('DB execute failed: ' . mysqli_error($conn));
    redirect('login.php?msg=' . urlencode('Terjadi kesalahan database'));
}

$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    error_log('DB get_result failed: ' . mysqli_error($conn));
    redirect('login.php?msg=' . urlencode('Terjadi kesalahan database'));
}

$user = mysqli_fetch_assoc($result);
if (!$user) {
    redirect('login.php?msg=' . urlencode('Username tidak ditemukan'));
}

$stored = $user['password'];
$verified = false;

// Support hashed passwords (recommended) and fall back to plaintext comparison if needed
if (strlen($stored) >= 60 && password_verify($password, $stored)) {
    $verified = true;
} elseif ($stored === $password) {
    $verified = true; // fallback (not recommended) if plaintext stored
}

if (!$verified) {
    redirect('login.php?msg=' . urlencode('Password salah'));
}

// Authentication successful: set session and redirect by role
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role'] = $user['role'];
$_SESSION['email'] = $user['email'];

switch ($user['role']) {
    case 'admin':
        redirect('admin/dashboard.php');
        break;
    case 'karyawan':
        redirect('karyawan/dashboard.php');
        break;
    case 'user':
        redirect('user/dashboard.php');
        break;
    default:
        // Unknown role: log and redirect to login
        error_log('Unknown role for user ' . $username . ': ' . $user['role']);
        redirect('login.php?msg=' . urlencode('Role tidak valid'));
}

?>