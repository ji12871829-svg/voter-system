<?php
require_once __DIR__.'/includes/auth.php';

$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$off = ($page - 1) * $perPage;
$q = trim($_GET['q'] ?? '');
$g = $_GET['gender'] ?? '';
$v = $_GET['verified'] ?? '';

$w = [];
$p = [];
$t = '';

if ($q !== '') {
    $w[] = "(full_name LIKE ? OR email LIKE ? OR nid LIKE ? OR voter_id LIKE ? OR phone LIKE ?)";
    $l = "%$q%";
    array_push($p, $l, $l, $l, $l, $l);
    $t .= 'sssss';
}
if (in_array($g, ['Male', 'Female', 'Other'], true)) {
    $w[] = "gender=?";
    $p[] = $g;
    $t .= 's';
}
if ($v === '0' || $v === '1') {
    $w[] = "verified=?";
    $p[] = (int)$v;
    $t .= 'i';
}

$ws = $w ? "WHERE ".implode(' AND ', $w) : '';
$cs = "SELECT COUNT(*) c FROM voters $ws";

if ($p) {
    $s = $conn->prepare($cs);
    $s->bind_param($t, ...$p);
    $s->execute();
    $total = $s->get_result()->fetch_assoc()['c'];
} else {
    $total = $conn->query($cs)->fetch_assoc()['c'];
}

$pages = max(1, (int)ceil($total / $perPage));
$sq = "SELECT * FROM voters $ws ORDER BY id DESC LIMIT ? OFFSET ?";
$s = $conn->prepare($sq);

if ($p) {
    $params = array_merge($p, [$perPage, $off]);
    $s->bind_param($t.'ii', ...$params);
} else {
    $s->bind_param('ii', $perPage, $off);
}

$s->execute();
$res = $s->get_result();

$pageTitle = 'Voters';
include __DIR__.'/includes/header.php';
?>
<h2>Voters (<?= (int)$total ?>)</h2>
<form method="GET" class="inline">
<input name="q" placeholder="Search..." value="<?= e($q) ?>">
<select name="gender">
  <option value="">All Genders</option>
  <?php foreach (['Male', 'Female', 'Other'] as $x): ?>
    <option value="<?= e($x) ?>" <?= $g === $x ? 'selected' : '' ?>><?= e($x) ?></option>
  <?php endforeach; ?>
</select>
<select name="verified">
  <option value="">All</option>
  <option value="1" <?= $v === '1' ? 'selected' : '' ?>>Verified</option>
  <option value="0" <?= $v === '0' ? 'selected' : '' ?>>Unverified</option>
</select>
<button class="btn btn-primary">Search</button>
<a class="btn btn-secondary" href="voters.php">Reset</a>
<a class="btn btn-info" href="export.php?format=csv&<?= e(http_build_query(['q' => $q, 'gender' => $g, 'verified' => $v])) ?>">CSV</a>
<a class="btn btn-info" href="export.php?format=excel&<?= e(http_build_query(['q' => $q, 'gender' => $g, 'verified' => $v])) ?>">Excel</a>
</form>
<table>
<tr><th>#</th><th>Photo</th><th>Voter ID</th><th>Name</th><th>Email</th><th>NID</th><th>Gender</th><th>Phone</th><th>Verified</th><th>Actions</th></tr>
<?php
$i = $off + 1;
if ($res->num_rows === 0) {
    echo "<tr><td colspan='10' style='text-align:center'>No voters.</td></tr>";
}
while ($r = $res->fetch_assoc()):
    $ph = $r['photo'] ?: 'https://via.placeholder.com/38';
?>
<tr>
<td><?= $i++ ?></td>
<td><img class="thumb" src="<?= e($ph) ?>" alt=""></td>
<td><?= e($r['voter_id']) ?></td>
<td><?= e($r['full_name']) ?></td>
<td><?= e($r['email']) ?></td>
<td><?= e($r['nid']) ?></td>
<td><?= e($r['gender']) ?></td>
<td><?= e($r['phone']) ?></td>
<td><?= $r['verified'] ? 'Yes' : 'No' ?></td>
<td>
<a href="voter_card.php?id=<?= (int)$r['id'] ?>" target="_blank">Card</a>
<a href="edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
<form method="POST" action="delete.php" style="display:inline" onsubmit="return confirm('Delete?')">
<?= csrf_field() ?>
<input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<button class="btn btn-danger" style="padding:4px 8px">Delete</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>
<div class="pagination">
<?php
$qs = http_build_query(['q' => $q, 'gender' => $g, 'verified' => $v]);
if ($page > 1) {
    echo "<a href='?".e($qs)."&page=".($page - 1)."'>Prev</a>";
}
for ($x = max(1, $page - 2); $x <= min($pages, $page + 2); $x++) {
    echo $x === $page ? "<span class='active'>$x</span>" : "<a href='?".e($qs)."&page=$x'>$x</a>";
}
if ($page < $pages) {
    echo "<a href='?".e($qs)."&page=".($page + 1)."'>Next</a>";
}
?>
</div>
</div>
</body>
</html>
