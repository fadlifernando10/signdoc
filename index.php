<?php
// index.php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_URL . '/dashboard.php');
} else {
    header('Location: ' . APP_URL . '/login.php');
}
exit;
