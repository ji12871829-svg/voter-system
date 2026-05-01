<?php
require_once __DIR__.'/includes/auth.php';

$eid = (int)($_GET['election'] ?? 0);

if (!$eid) {
    $els = $conn->query("SELECT * FROM elections ORDER BY id DESC");
    $pageTitle = 'Results';
    include __DIR__.'/includes/header.php';
    echo "<h2>Results - Pick Election</h2><ul>";
    while ($election = $els->fetch_assoc()) {
        echo "<li><a href='?election=".(int)$election['id']."'>".e($election['title'])."</a></li>";
    }
    echo "</ul></div></body></html>";
    exit;
}

$s = $conn->prepare("SELECT * FROM elections WHERE id=?");
$s->bind_param('i', $eid);
$s->execute();
$el = $s->get_result()->fetch_assoc();

if (!$el) {
    http_response_code(404);
    die('Election not found.');
}

$s = $conn->prepare("SELECT c.name,c.party,c.symbol,COUNT(v.id) votes FROM candidates c LEFT JOIN votes v ON v.candidate_id=c.id WHERE c.election_id=? GROUP BY c.id ORDER BY votes DESC");
$s->bind_param('i', $eid);
$s->execute();
$r = $s->get_result();

$labels = [];
$data = [];
$rows = [];
while ($x = $r->fetch_assoc()) {
    $labels[] = $x['name'];
    $data[] = (int)$x['votes'];
    $rows[] = $x;
}
$total = array_sum($data);

$pageTitle = 'Results';
include __DIR__.'/includes/header.php';
?>
<h2>Results - <?= e($el['title']) ?></h2>
<p>Total votes cast: <b><?= (int)$total ?></b></p>
<div class="chart-grid">
<div class="chart-box"><canvas id="bar"></canvas></div>
<div class="chart-box"><canvas id="pie"></canvas></div>
</div>
<table style="margin-top:20px">
<tr><th>#</th><th>Symbol</th><th>Candidate</th><th>Party</th><th>Votes</th><th>%</th></tr>
<?php $i = 1; foreach ($rows as $x): $pc = $total ? round($x['votes'] * 100 / $total, 2) : 0; $sy = $x['symbol'] ?: 'https://via.placeholder.com/40'; ?>
<tr>
<td><?= $i++ ?></td>
<td><img class="thumb" src="<?= e($sy) ?>" alt=""></td>
<td><?= e($x['name']) ?></td>
<td><?= e($x['party']) ?></td>
<td><b><?= (int)$x['votes'] ?></b></td>
<td><?= e($pc) ?>%</td>
</tr>
<?php endforeach; ?>
</table>
<a class="btn btn-secondary" href="elections.php">Back</a>
<script>
const L = <?= json_encode($labels) ?>, D = <?= json_encode($data) ?>;
new Chart(document.getElementById('bar'),{type:'bar',data:{labels:L,datasets:[{label:'Votes',data:D,backgroundColor:'#28a745'}]}});
new Chart(document.getElementById('pie'),{type:'pie',data:{labels:L,datasets:[{data:D,backgroundColor:['#28a745','#007bff','#ffc107','#dc3545','#17a2b8','#6f42c1']}]}});
</script>
</div>
</body>
</html>
