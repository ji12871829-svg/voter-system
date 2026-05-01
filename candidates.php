<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/upload.php';

$eid = (int)($_GET['election'] ?? 0);
if (!$eid) {
    die("Pick election from <a href='elections.php'>Elections</a>.");
}

$s = $conn->prepare("SELECT * FROM elections WHERE id=?");
$s->bind_param('i', $eid);
$s->execute();
$el = $s->get_result()->fetch_assoc();

if (!$el) {
    http_response_code(404);
    die('Election not found.');
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['add'])) {
        $name = trim($_POST['name'] ?? '');
        $party = trim($_POST['party'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        if ($name === '') {
            $msg = "<div class='error'>Candidate name is required.</div>";
        } else {
            $uploadError = '';
            $sym = save_image_upload('symbol', 'candidate', $uploadError);

            if ($sym === false) {
                $msg = "<div class='error'>".e($uploadError)."</div>";
            } else {
                $s = $conn->prepare("INSERT INTO candidates (election_id,name,party,symbol,bio) VALUES (?,?,?,?,?)");
                $s->bind_param('issss', $eid, $name, $party, $sym, $bio);
                $s->execute();
                log_action($conn, "Added candidate $name");
                header("Location: candidates.php?election=$eid");
                exit;
            }
        }
    } elseif (isset($_POST['delete'])) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $s = $conn->prepare("DELETE FROM candidates WHERE id=? AND election_id=?");
            $s->bind_param('ii', $id, $eid);
            $s->execute();
            log_action($conn, "Deleted candidate #$id");
        }
        header("Location: candidates.php?election=$eid");
        exit;
    }
}

$s = $conn->prepare("SELECT * FROM candidates WHERE election_id=? ORDER BY id DESC");
$s->bind_param('i', $eid);
$s->execute();
$cs = $s->get_result();

$pageTitle = 'Candidates';
include __DIR__.'/includes/header.php';
?>
<h2>Candidates - <?= e($el['title']) ?></h2>
<?= $msg ?>
<form method="POST" enctype="multipart/form-data" style="background:#fff;padding:15px;border-radius:8px;margin-bottom:20px;max-width:700px;box-shadow:0 2px 6px rgba(0,0,0,.06)">
<?= csrf_field() ?>
<input name="name" placeholder="Candidate Name" required>
<input name="party" placeholder="Party">
<textarea name="bio" placeholder="Short Bio"></textarea>
<label>Symbol/Photo (JPG or PNG, max 2MB):</label>
<input type="file" name="symbol" accept="image/jpeg,image/png">
<button class="btn btn-success" name="add">Add Candidate</button>
</form>
<table>
<tr><th>#</th><th>Symbol</th><th>Name</th><th>Party</th><th>Bio</th><th>Actions</th></tr>
<?php $i = 1; while ($c = $cs->fetch_assoc()): $sy = $c['symbol'] ?: 'https://via.placeholder.com/40'; ?>
<tr>
<td><?= $i++ ?></td>
<td><img class="thumb" src="<?= e($sy) ?>" alt=""></td>
<td><?= e($c['name']) ?></td>
<td><?= e($c['party']) ?></td>
<td><?= e($c['bio']) ?></td>
<td>
<form method="POST" style="display:inline" onsubmit="return confirm('Delete?')">
<?= csrf_field() ?>
<input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
<button name="delete" class="btn btn-danger">Delete</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>
<a class="btn btn-secondary" href="elections.php">Back</a>
</div>
</body>
</html>
