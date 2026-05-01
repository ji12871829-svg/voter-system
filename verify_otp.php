<?php
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/csrf.php';

if (empty($_SESSION['pending_email'])) {
    header('Location: index.php');
    exit;
}

$msg = '';
$email = $_SESSION['pending_email'];
$_SESSION['otp_attempts'][$email] = $_SESSION['otp_attempts'][$email] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $otp = trim($_POST['otp'] ?? '');

    if ($_SESSION['otp_attempts'][$email] >= 5) {
        $msg = "<div class='error'>Too many attempts. Please register again to receive a new OTP.</div>";
    } elseif (!preg_match('/^\d{6}$/', $otp)) {
        $_SESSION['otp_attempts'][$email]++;
        $msg = "<div class='error'>OTP must be 6 digits.</div>";
    } else {
        $stmt = $conn->prepare("SELECT * FROM voters WHERE email=? AND verified=0 AND otp_expires > NOW() ORDER BY id DESC LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $v = $stmt->get_result()->fetch_assoc();

        $validOtp = $v && (password_verify($otp, $v['otp']) || hash_equals((string)$v['otp'], $otp));

        if ($validOtp) {
            $update = $conn->prepare("UPDATE voters SET verified=1, otp=NULL, otp_expires=NULL WHERE id=?");
            $update->bind_param('i', $v['id']);
            $update->execute();
            unset($_SESSION['pending_email'], $_SESSION['otp_attempts'][$email]);
            $msg = "<div class='success'>Verified! Your Voter ID: <b>".e($v['voter_id'])."</b> - <a href='voter_card.php?id=".(int)$v['id']."' target='_blank'>Download Card</a></div>";
        } else {
            $_SESSION['otp_attempts'][$email]++;
            $msg = "<div class='error'>Invalid or expired OTP.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Verify OTP</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{font-family:Arial;background:#f0f2f5}.box{width:380px;max-width:calc(100% - 24px);margin:70px auto;background:#fff;padding:25px;border-radius:10px;box-shadow:0 3px 15px rgba(0,0,0,.1)}
h2{text-align:center;color:#28a745}input{width:100%;padding:10px;margin:6px 0;border:1px solid #ccc;border-radius:5px;box-sizing:border-box;font-size:18px;text-align:center;letter-spacing:5px}
button{width:100%;padding:11px;background:#28a745;color:#fff;border:0;border-radius:5px;cursor:pointer}
.error{background:#f8d7da;color:#721c24;padding:10px;border-radius:5px}.success{background:#d4edda;color:#155724;padding:10px;border-radius:5px}</style>
</head>
<body>
<div class="box">
<h2>OTP Verification</h2>
<p style="text-align:center">Check your email: <b><?= e($email) ?></b></p>
<?= $msg ?>
<form method="POST">
<?= csrf_field() ?>
<input name="otp" maxlength="6" placeholder="Enter OTP" required>
<button>Verify</button>
</form>
</div>
</body>
</html>
