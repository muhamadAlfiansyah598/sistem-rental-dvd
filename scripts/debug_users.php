<?php
require_once __DIR__ . '/../inc/config.php';

header('Content-Type: text/plain');
$res = mysqli_query($conn, "SELECT id, username, password, role FROM users");
if (!$res) {
    echo "DB error: " . mysqli_error($conn) . "\n";
    exit;
}

while ($r = mysqli_fetch_assoc($res)) {
    $matches_admin_password = password_verify('admin123', $r['password']) ? 'YES' : 'NO';
    echo "id={$r['id']} username={$r['username']} role={$r['role']} matches_admin123={$matches_admin_password}\n";
}
