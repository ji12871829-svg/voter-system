<?php
$message = '';
$ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conn = new mysqli('localhost', 'root', '');
        $conn->set_charset('utf8mb4');
        $sql = file_get_contents(__DIR__.'/database.sql');

        if ($sql === false) {
            throw new RuntimeException('Could not read database.sql.');
        }

        $conn->multi_query($sql);
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());

        $ok = true;
        $message = 'Database installed. You can log in with admin / admin123, then change the password.';
    } catch (Throwable $e) {
        $message = 'Install failed: '.$e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Install Voter System</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{font-family:Arial;background:#f0f2f5;margin:0}
.box{width:520px;max-width:calc(100% - 24px);margin:70px auto;background:#fff;padding:28px;border-radius:10px;box-shadow:0 3px 15px rgba(0,0,0,.1)}
button{padding:12px 18px;background:#28a745;color:#fff;border:0;border-radius:5px;cursor:pointer}
.msg{padding:10px;border-radius:5px;margin:12px 0}.ok{background:#d4edda;color:#155724}.bad{background:#f8d7da;color:#721c24}
a{color:#28a745}
</style>
</head>
<body>
<div class="box">
<h2>Install Voter System</h2>
<p>This imports <code>database.sql</code> into MySQL using the default XAMPP root account.</p>
<?php if ($message): ?><div class="msg <?= $ok ? 'ok' : 'bad' ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if ($ok): ?>
<p><a href="login.php">Go to login</a></p>
<p>For security, delete this <code>install.php</code> file after setup.</p>
<?php else: ?>
<form method="POST"><button>Install Database</button></form>
<?php endif; ?>
</div>
</body>
</html>
