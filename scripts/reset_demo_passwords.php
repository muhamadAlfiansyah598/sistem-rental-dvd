<?php
require_once __DIR__ . '/../inc/config.php';

$demo = [
    'admin' => 'admin123',
    'karyawan1' => 'karyawan123',
    'user1' => 'user123',
];

foreach ($demo as $u => $p) {
    $hash = password_hash($p, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE username = ?");
    mysqli_stmt_bind_param($stmt, 'ss', $hash, $u);
    if (mysqli_stmt_execute($stmt)) {
        echo "Updated $u\n";
    } else {
        echo "Failed to update $u: " . mysqli_error($conn) . "\n";
    }
}
