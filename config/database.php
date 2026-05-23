<?php
// ============================================================
// config/database.php - MySQLi Connection (Singleton)
// ============================================================

require_once __DIR__ . '/config.php';

function getDB(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        if ($conn->connect_errno) {
            error_log('DB connect error: ' . $conn->connect_error);
            die(json_encode(['error' => 'Database connection failed.']));
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
