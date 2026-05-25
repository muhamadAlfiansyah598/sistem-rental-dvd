<?php
require_once __DIR__ . '/../inc/config.php';
header('Content-Type: application/json');
echo json_encode(['session' => $_SESSION, 'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? null]);
