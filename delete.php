<?php
require_once __DIR__.'/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method not allowed.');
}

csrf_check();

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM voters WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    log_action($conn, "Deleted voter #$id");
}

header('Location: voters.php');
exit;
