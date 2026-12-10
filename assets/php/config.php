<?php

$privateConfig = getenv('GABLE_PRIVATE_CONFIG');

if (!$privateConfig) {
    $privateConfig = dirname(__DIR__, 2) . '/gable-private/config.php';
}

if (!file_exists($privateConfig)) {
    die('Private configuration not found: ' . $privateConfig);
}

require_once $privateConfig;
require_once __DIR__ . '/auth_guard.php';
date_default_timezone_set('Asia/Manila');

 

function getConnection($withDb = true) {
    $conn = $withDb
        ? new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME)
        : new mysqli(DB_HOST, DB_USER, DB_PASS);
 
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
 
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone='+08:00'");
    if($withDb){auth_enforce($conn);require_once __DIR__.'/maintenance_service.php';maintenance_enforce($conn);}
    return $conn;
}

function require_admin(): int {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $id = (int)($_SESSION['admin'] ?? 0);
    if (!$id) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Admin session not found.']);
        exit;
    }
    return $id;
}

