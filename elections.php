<?php
require_once __DIR__.'/includes/auth.php';

$msg = '';
$statuses = ['upcoming', 'active', 'closed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['add'])) {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start = str_replace('T', ' ', trim($_POST['start_date'] ?? ''));
        $end = str_replace('T', ' ', trim($_POST['end_date'] ?? ''));
        $status = trim($_POST['status'] ?? 'upcoming');

        if ($title === '' || !in_array($status, $statuses, true) || strtotime($start) === false || strtotime($end) === false || strtotime($start) >= strtotime($end)) {
            $msg = "<div class='error'>Please enter valid election details. End date must be after start date.</div>";
        } else {
            $s = $conn->prepare("INSERT INTO elections (title,description,start_date,end_date,status) VALUES (?,?,?,?,?)");
            $s->bind_param('sssss', $title, $description, $start, $end, $status);
            $s->execute();
            log_action($conn, "Created election $title");
            header('Location: elections.php');
            exit;
        }
    } elseif (isset($_POST['delete'])) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $s = $conn->prepare("DELETE FROM elections WHERE id=?");
            $s->bind_param('i', $id);
            $s->execute();
            log_action($conn, "Deleted election #$id");
        }
        header('Location: elections.php');
        exit;
    }
}

$all = $conn->query("SELECT e.*,(SELECT COUNT(*) FROM candidates WHERE election_id=e.id) cands,(SELECT COUNT(*) FROM votes WHERE election_id=e.id) vcount FROM elections e ORDER BY id DESC");
$pageTitle = 'Elections';
include __DIR__.'/includes/header.php';
?>
<h2>Elections</h2>
<?= $msg ?>
<form method="POST" style="background:#fff;padding:15px;border-radius:8px;margin-bottom:20px;max-width:700px;box-shadow:0 2px 6px rgba(0,0,0,.06)">
<?= csrf_field() ?>
<input name="title" placeholder="Election Title" required>
<textarea name="description" placeholder="Description"></textarea>
<label>Start:</label><input type="datetime-local" name="start_date" required>
<label>End:</label><input type="datetime-local" name="end_date" required>
<select name="status">
<?php foreach ($statuses as $status): ?>
  <option value="<?= e($status) ?>"><?= e($status) ?></option>
<?php endforeach; ?>
</select>
<button class="btn btn-success" name="add">Create Election</button>
</form>
<table>
<tr><th>#</th><th>Title</th><th>Start</th><th>End</th><th>Status</th><th>Candidates</th><th>Votes</th><th>Actions</th></tr>
<?php $i = 1; while ($election = $all->fetch_assoc()): ?>
<tr>
<td><?= $i++ ?></td>
<td><?= e($election['title']) ?></td>
<td><?= e($election['start_date']) ?></td>
<td><?= e($election['end_date']) ?></td>
<td><b style="color:<?= $election['status'] === 'active' ? 'green' : ($election['status'] === 'closed' ? 'red' : 'orange') ?>"><?= e($election['status']) ?></b></td>
<td><?= (int)$election['cands'] ?></td>
<td><?= (int)$election['vcount'] ?></td>
<td>
 <a class="btn btn-primary" href="candidates.php?election=<?= (int)$election['id'] ?>">Candidates</a>
 <a class="btn btn-info" href="vote.php?election=<?= (int)$election['id'] ?>">Voting Link</a>
 <a class="btn btn-warning" href="results.php?election=<?= (int)$election['id'] ?>">Results</a>
 <form method="POST" style="display:inline" onsubmit="return confirm('Delete?')">
 <?= csrf_field() ?>
 <input type="hidden" name="id" value="<?= (int)$election['id'] ?>">
 <button class="btn btn-danger" name="delete">Delete</button>
 </form>
</td>
</tr>
<?php endwhile; ?>
</table>
</div>
</body>
</html>
