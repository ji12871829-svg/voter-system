<?php
require_once __DIR__.'/includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nid = trim($_POST['nid'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $msg = "<div class='error'>Please provide valid voter details.</div>";
    } else {
        $s = $conn->prepare("UPDATE voters SET full_name=?,email=?,nid=?,dob=?,gender=?,address=?,phone=? WHERE id=?");
        $s->bind_param('sssssssi', $fullName, $email, $nid, $dob, $gender, $address, $phone, $id);
        try {
            $s->execute();
            log_action($conn, "Edited voter #$id");
            header('Location: voters.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            $msg = "<div class='error'>".($e->getCode() == 1062 ? 'Email or NID already belongs to another voter.' : 'Update failed.')."</div>";
        }
    }
}

$s = $conn->prepare("SELECT * FROM voters WHERE id=?");
$s->bind_param('i', $id);
$s->execute();
$v = $s->get_result()->fetch_assoc();

if (!$v) {
    http_response_code(404);
    die('Not found.');
}

$pageTitle = 'Edit';
include __DIR__.'/includes/header.php';
?>
<h2>Edit Voter</h2>
<?= $msg ?>
<form method="POST" style="max-width:500px">
<?= csrf_field() ?>
<input name="full_name" value="<?= e($v['full_name']) ?>" required>
<input type="email" name="email" value="<?= e($v['email']) ?>" required>
<input name="nid" value="<?= e($v['nid']) ?>" required>
<input type="date" name="dob" value="<?= e($v['dob']) ?>" required>
<select name="gender">
<?php foreach (['Male', 'Female', 'Other'] as $x): ?>
  <option value="<?= e($x) ?>" <?= $v['gender'] === $x ? 'selected' : '' ?>><?= e($x) ?></option>
<?php endforeach; ?>
</select>
<textarea name="address" required><?= e($v['address']) ?></textarea>
<input name="phone" value="<?= e($v['phone']) ?>" required>
<button class="btn btn-success">Update</button>
<a class="btn btn-secondary" href="voters.php">Cancel</a>
</form>
</div>
</body>
</html>
