<?php
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/csrf.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM admins WHERE username=?");
    $stmt->bind_param('s', $u);
    $stmt->execute();
    $a = $stmt->get_result()->fetch_assoc();

    if ($a && password_verify($p, $a['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $a['username'];
        $_SESSION['role'] = $a['role'];
        $_SESSION['admin_id'] = (int)$a['id'];
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Invalid credentials.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{font-family:Arial;background:#1e7e34;margin:0}
.box{width:360px;max-width:calc(100% - 24px);margin:90px auto;background:#fff;padding:30px;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.2)}
h2{text-align:center;color:#28a745}
input{width:100%;padding:10px;margin:8px 0;border:1px solid #ccc;border-radius:5px;box-sizing:border-box}
button{width:100%;padding:10px;background:#28a745;color:#fff;border:0;border-radius:5px;cursor:pointer;font-size:15px}
.err{background:#f8d7da;color:#721c24;padding:8px;border-radius:5px}
a{display:block;text-align:center;margin-top:12px;color:#28a745}
</style>
</head>
<body>
<div class="box">
<h2>Admin Login</h2>
<?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
<form method="POST">
<?= csrf_field() ?>
<input name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required>
<button>Login</button>
</form>
<a href="index.php">Back to Voter Registration</a>
</div>
</body>
</html>
