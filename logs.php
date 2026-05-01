<?php
require_once __DIR__.'/includes/auth.php';

$r = $conn->query("SELECT * FROM logs ORDER BY id DESC LIMIT 200");
$pageTitle = 'Logs';
include __DIR__.'/includes/header.php';
?>
<h2>Activity Logs (last 200)</h2>
<table>
<tr><th>#</th><th>User</th><th>Action</th><th>IP</th><th>When</th></tr>
<?php $i = 1; while ($l = $r->fetch_assoc()): ?>
<tr>
<td><?= $i++ ?></td>
<td><?= e($l['username']) ?></td>
<td><?= e($l['action']) ?></td>
<td><?= e($l['ip']) ?></td>
<td><?= e($l['created_at']) ?></td>
</tr>
<?php endwhile; ?>
</table>
</div>
</body>
</html>
