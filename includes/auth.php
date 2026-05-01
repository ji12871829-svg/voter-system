<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/csrf.php';

if (empty($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

function is_super() {
    return ($_SESSION['role'] ?? '') === 'super';
}

function log_action($conn, $action) {
    $u = $_SESSION['admin'] ?? 'system';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $stmt = $conn->prepare("INSERT INTO logs (username, action, ip) VALUES (?,?,?)");
    $stmt->bind_param('sss', $u, $action, $ip);
    $stmt->execute();
}
