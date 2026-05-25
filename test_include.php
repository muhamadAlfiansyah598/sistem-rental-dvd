<?php
require_once __DIR__ . '/inc/mail_config.php';
echo "After include\n";
var_dump(function_exists('sendEmailNotification'));
var_dump(get_defined_functions()['user']);
