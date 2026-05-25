<?php
session_start();
// simulate login to bypass checkRole
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'user';
// supply dummy DVD id to avoid redirect
$_GET['dvd'] = 1;
// require 'c:/xampp/htdocs/sistem_rental_dvd/user/rent.php'; // Commented out to avoid HTML output

// Load config and helpers directly
require 'c:/xampp/htdocs/sistem_rental_dvd/inc/config.php';
require 'c:/xampp/htdocs/sistem_rental_dvd/inc/email_helper.php';

// call the helper directly (rent.php outputs a lot, ignore)
var_dump(function_exists('sendEmailBrevo'));
try {
    $res = sendEmailBrevo('test@example.com','User','Title','2026-03-12','2026-03-15',1000,3,'dana');
    var_dump($res);
} catch (Throwable $e) {
    echo get_class($e) . ': ' . $e->getMessage() . "\n";
}
