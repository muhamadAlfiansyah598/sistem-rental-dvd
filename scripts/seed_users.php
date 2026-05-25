<?php
require_once __DIR__ . '/../inc/config.php';

// Development helpers
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Seed Users Script</h2>";

// Create `users` table if not exists
$createTableSql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('admin','karyawan','user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($conn, $createTableSql)) {
    echo "Error creating table: " . mysqli_error($conn);
    exit;
}

$demoUsers = [
    ['username' => 'admin', 'password' => 'admin123', 'email' => 'admin@example.local', 'full_name' => 'Administrator', 'role' => 'admin'],
    ['username' => 'karyawan1', 'password' => 'karyawan123', 'email' => 'karyawan1@example.local', 'full_name' => 'Karyawan Satu', 'role' => 'karyawan'],
    ['username' => 'user1', 'password' => 'user123', 'email' => 'user1@example.local', 'full_name' => 'User Satu', 'role' => 'user'],
];

$insertSql = "INSERT INTO users (username, password, email, full_name, role) VALUES (?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $insertSql);
if (!$stmt) {
    echo "Prepare failed: " . mysqli_error($conn);
    exit;
}

$added = 0;
foreach ($demoUsers as $u) {
    // Skip if user exists
    $check = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? OR email = ?");
    mysqli_stmt_bind_param($check, "ss", $u['username'], $u['email']);
    mysqli_stmt_execute($check);
    $res = mysqli_stmt_get_result($check);
    if ($user = mysqli_fetch_assoc($res)) {
        echo "User <strong>{$u['username']}</strong> already exists (id={$user['id']}).<br>";
        continue;
    }

    $hash = password_hash($u['password'], PASSWORD_DEFAULT);
    mysqli_stmt_bind_param($stmt, "sssss", $u['username'], $hash, $u['email'], $u['full_name'], $u['role']);
    if (mysqli_stmt_execute($stmt)) {
        echo "Inserted user <strong>{$u['username']}</strong> with role <strong>{$u['role']}</strong>.<br>";
        $added++;
    } else {
        echo "Failed to insert {$u['username']}: " . mysqli_error($conn) . "<br>";
    }
}

if ($added > 0) {
    echo "<p style=\"color:green\">Finished: $added demo users added.</p>";
} else {
    echo "<p>No new demo users were added.</p>";
}

echo "<hr><p>Run <code>php scripts/seed_users.php</code> from project root (CLI) or open this file in browser: <a href=\"/sistem_rental_dvd/scripts/seed_users.php\">seed_users.php</a></p>";

?>