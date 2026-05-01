<?php
require_once __DIR__.'/includes/auth.php';

$msg = '';
$id = (int)($_SESSION['admin_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $old = $_POST['old'] ?? '';
    $new = $_POST['new'] ?? '';

    $s = $conn->prepare("SELECT * FROM admins WHERE id=?");
    $s->bind_param('i', $id);
    $s->execute();
    $a = $s->get_result()->fetch_assoc();

    if (!$a || !password_verify($old, $a['password'])) {
        $msg = "<div class='error'>Wrong current password.</div>";
    } elseif (strlen($new) < 8) {
        $msg = "<div class='error'>New password must be at least 8 characters.</div>";
    } else {
        $h = password_hash($new, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE admins SET password=? WHERE id=?");
        $update->bind_param('si', $h, $id);
        $update->execute();
        log_action($conn, 'Changed password');
        $msg = "<div class='success'>Password updated.</div>";
    }
}

$pageTitle = 'Profile';
include __DIR__.'/includes/header.php';
?>
<h2>Profile - <?= e($_SESSION['admin']) ?></h2>
<p>Role: <b><?= e($_SESSION['role'] ?? '') ?></b></p>
<?= $msg ?>
<form method="POST" style="max-width:400px;background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.06)">
<?= csrf_field() ?>
<input type="password" name="old" placeholder="Current Password" required>
<input type="password" name="new" placeholder="New Password (min 8)" required>
<button class="btn btn-success">Change Password</button>
</form>
</div>
</body>
</html>
