<?php
require_once 'inc/config.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Database Check</h2>";

if ($conn) {
    echo "<p style=\"color:green\">Connected to database <strong>" . DB_NAME . "</strong></p>";
} else {
    echo "<p style=\"color:red\">Not connected: " . mysqli_connect_error() . "</p>";
    exit;
}

// Check users table
$res = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if (mysqli_num_rows($res) === 0) {
    echo "<p style=\"color:orange\">Table <strong>users</strong> does not exist.</p>";
    echo "<p>Run <code>scripts/seed_users.php</code> to create the table and demo accounts.</p>";
    exit;
}

$count = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users");
$row = mysqli_fetch_assoc($count);
$total = $row['cnt'];

echo "<p>Table <strong>users</strong> exists — total rows: <strong>$total</strong></p>";

// Show first 10 users
$result = mysqli_query($conn, "SELECT id, username, email, full_name, role, created_at FROM users ORDER BY id ASC LIMIT 10");
if ($result) {
    echo "<table border=1 cellpadding=6 cellspacing=0>
            <tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Role</th><th>Created</th></tr>";
    while ($r = mysqli_fetch_assoc($result)) {
        echo "<tr><td>" . $r['id'] . "</td><td>" . htmlspecialchars($r['username']) . "</td><td>" . htmlspecialchars($r['email']) . "</td><td>" . htmlspecialchars($r['full_name']) . "</td><td>" . htmlspecialchars($r['role']) . "</td><td>" . $r['created_at'] . "</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p>Could not read users: " . mysqli_error($conn) . "</p>";
}

?>