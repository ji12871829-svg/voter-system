<?php
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/csrf.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM voters WHERE id=? AND verified=1");
$stmt->bind_param('i', $id);
$stmt->execute();
$v = $stmt->get_result()->fetch_assoc();

if (!$v) {
    http_response_code(404);
    die('Voter card not found.');
}

$photo = $v['photo'] ?: 'https://via.placeholder.com/120';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Voter Card</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{font-family:Arial;background:#eee;padding:30px}
.card{width:420px;max-width:100%;margin:auto;background:#fff;border:2px solid #28a745;border-radius:10px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,.15)}
.h{background:#28a745;color:#fff;text-align:center;padding:10px}.h h3{margin:0}
.b{display:flex;padding:15px}.ph img{width:110px;height:130px;object-fit:cover;border:1px solid #ccc}
.d{margin-left:15px;font-size:14px}.d p{margin:4px 0}.d b{display:inline-block;width:85px}
.f{background:#f1f1f1;text-align:center;padding:8px;font-size:12px}
.btns{text-align:center;margin-top:15px}button{padding:8px 16px;background:#007bff;color:#fff;border:0;border-radius:4px;cursor:pointer;margin:3px}
@media print{.btns{display:none}body{background:#fff}}
</style>
</head>
<body>
<div class="card">
<div class="h"><h3>OFFICIAL VOTER ID CARD</h3><small>Election Commission</small></div>
<div class="b">
<div class="ph"><img src="<?= e($photo) ?>" alt="Voter photo"></div>
<div class="d">
<p><b>Voter ID:</b> <?= e($v['voter_id']) ?></p>
<p><b>Name:</b> <?= e($v['full_name']) ?></p>
<p><b>DOB:</b> <?= e($v['dob']) ?></p>
<p><b>Gender:</b> <?= e($v['gender']) ?></p>
<p><b>NID:</b> <?= e($v['nid']) ?></p>
<p><b>Phone:</b> <?= e($v['phone']) ?></p>
</div>
</div>
<div class="f">Address: <?= e($v['address']) ?><br>Issued: <?= e(date('d M Y', strtotime($v['registered_at']))) ?></div>
</div>
<div class="btns">
<button onclick="window.print()">Print / PDF</button>
<button onclick="window.close()">Close</button>
</div>
</body>
</html>
