<?php
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/csrf.php';

$eid = (int)($_GET['election'] ?? 0);
$s = $conn->prepare("SELECT * FROM elections WHERE id=?");
$s->bind_param('i', $eid);
$s->execute();
$el = $s->get_result()->fetch_assoc();

if (!$el) {
    http_response_code(404);
    die('Election not found.');
}

$now = date('Y-m-d H:i:s');
$canVote = ($el['status'] === 'active' && $now >= $el['start_date'] && $now <= $el['end_date']);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $vid = trim($_POST['voter_id'] ?? '');
    $em = trim($_POST['email'] ?? '');
    $cid = (int)($_POST['candidate_id'] ?? 0);

    $s = $conn->prepare("SELECT * FROM voters WHERE voter_id=? AND email=? AND verified=1");
    $s->bind_param('ss', $vid, $em);
    $s->execute();
    $v = $s->get_result()->fetch_assoc();

    $candidateStmt = $conn->prepare("SELECT id FROM candidates WHERE id=? AND election_id=?");
    $candidateStmt->bind_param('ii', $cid, $eid);
    $candidateStmt->execute();
    $candidate = $candidateStmt->get_result()->fetch_assoc();

    if (!$v) {
        $msg = "<div class='error'>Invalid voter credentials or voter is not verified.</div>";
    } elseif (!$canVote) {
        $msg = "<div class='error'>Voting is not active.</div>";
    } elseif (!$candidate) {
        $msg = "<div class='error'>Please select a valid candidate.</div>";
    } else {
        $i = $conn->prepare("INSERT INTO votes (election_id,voter_id,candidate_id) VALUES (?,?,?)");
        $i->bind_param('iii', $eid, $v['id'], $cid);
        try {
            $i->execute();
            $msg = "<div class='success'>Your vote has been recorded. Thank you!</div>";
        } catch (mysqli_sql_exception $e) {
            $msg = "<div class='error'>You have already voted in this election.</div>";
        }
    }
}

$s = $conn->prepare("SELECT * FROM candidates WHERE election_id=? ORDER BY name");
$s->bind_param('i', $eid);
$s->execute();
$cs = $s->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Vote - <?= e($el['title']) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{font-family:Arial;background:#f0f2f5;margin:0;padding:20px}
.box{max-width:800px;margin:auto;background:#fff;padding:25px;border-radius:10px;box-shadow:0 4px 15px rgba(0,0,0,.1)}
h2{color:#28a745}.cand{display:flex;gap:15px;align-items:center;padding:12px;border:1px solid #ddd;margin:8px 0;border-radius:8px;cursor:pointer}
.cand:hover{background:#f9f9f9}input[type="radio"]{transform:scale(1.4)}img{width:60px;height:60px;object-fit:cover;border-radius:50%}
input[type=text],input[type=email]{width:100%;padding:10px;margin:6px 0;border:1px solid #ccc;border-radius:5px;box-sizing:border-box}
button{padding:12px 25px;background:#28a745;color:#fff;border:0;border-radius:6px;font-size:15px;cursor:pointer}
.error{background:#f8d7da;color:#721c24;padding:10px;border-radius:5px}.success{background:#d4edda;color:#155724;padding:10px;border-radius:5px}
</style>
</head>
<body>
<div class="box">
<h2><?= e($el['title']) ?></h2>
<p><?= nl2br(e($el['description'])) ?></p>
<p><b>Status:</b> <?= e($el['status']) ?> | <b>Ends:</b> <?= e($el['end_date']) ?></p>
<?= $msg ?>
<?php if ($canVote): ?>
<form method="POST">
<?= csrf_field() ?>
<input name="voter_id" placeholder="Your Voter ID" required>
<input type="email" name="email" placeholder="Registered Email" required>
<h3>Select Candidate:</h3>
<?php if ($cs->num_rows === 0): ?>
<div class="error">No candidates are available for this election.</div>
<?php endif; ?>
<?php while ($c = $cs->fetch_assoc()): $sy = $c['symbol'] ?: 'https://via.placeholder.com/60'; ?>
<label class="cand">
<input type="radio" name="candidate_id" value="<?= (int)$c['id'] ?>" required>
<img src="<?= e($sy) ?>" alt="">
<div><b><?= e($c['name']) ?></b><br><small><?= e($c['party']) ?></small></div>
</label>
<?php endwhile; ?>
<button type="submit">Submit Vote</button>
</form>
<?php else: ?>
<div class="error">Voting is not currently open for this election.</div>
<?php endif; ?>
</div>
</body>
</html>
