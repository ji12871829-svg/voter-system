<?php
require_once __DIR__.'/includes/auth.php';

$total = $conn->query("SELECT COUNT(*) c FROM voters")->fetch_assoc()['c'];
$verified = $conn->query("SELECT COUNT(*) c FROM voters WHERE verified=1")->fetch_assoc()['c'];
$elections = $conn->query("SELECT COUNT(*) c FROM elections")->fetch_assoc()['c'];
$votes = $conn->query("SELECT COUNT(*) c FROM votes")->fetch_assoc()['c'];

$gRes = $conn->query("SELECT gender,COUNT(*) c FROM voters GROUP BY gender");
$gender = [];
while ($r = $gRes->fetch_assoc()) {
    $gender[$r['gender']] = (int)$r['c'];
}

$ages = ['18-25' => 0, '26-40' => 0, '41-60' => 0, '60+' => 0];
$ar = $conn->query("SELECT dob FROM voters");
while ($r = $ar->fetch_assoc()) {
    $a = date_diff(date_create($r['dob']), date_create('today'))->y;
    if ($a <= 25) {
        $ages['18-25']++;
    } elseif ($a <= 40) {
        $ages['26-40']++;
    } elseif ($a <= 60) {
        $ages['41-60']++;
    } else {
        $ages['60+']++;
    }
}

$trend = [];
$stmt = $conn->prepare("SELECT COUNT(*) c FROM voters WHERE DATE(registered_at)=?");
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $stmt->bind_param('s', $d);
    $stmt->execute();
    $c = $stmt->get_result()->fetch_assoc()['c'];
    $trend[date('M d', strtotime($d))] = (int)$c;
}

$pageTitle = 'Dashboard';
include __DIR__.'/includes/header.php';
?>
<h2>Dashboard</h2>
<div class="card-grid">
<div class="stat"><h3>Total Voters</h3><p><?= (int)$total ?></p></div>
<div class="stat"><h3>Verified</h3><p><?= (int)$verified ?></p></div>
<div class="stat"><h3>Elections</h3><p><?= (int)$elections ?></p></div>
<div class="stat"><h3>Total Votes</h3><p><?= (int)$votes ?></p></div>
</div>
<div class="chart-grid">
<div class="chart-box"><h3>Gender</h3><canvas id="genderChart"></canvas></div>
<div class="chart-box"><h3>Age Groups</h3><canvas id="ageChart"></canvas></div>
<div class="chart-box"><h3>7-Day Registrations</h3><canvas id="trendChart"></canvas></div>
</div>
<script>
new Chart(document.getElementById('genderChart'),{type:'doughnut',data:{labels:<?= json_encode(array_keys($gender)) ?>,datasets:[{data:<?= json_encode(array_values($gender)) ?>,backgroundColor:['#007bff','#e83e8c','#ffc107']}]}}); 
new Chart(document.getElementById('ageChart'),{type:'bar',data:{labels:<?= json_encode(array_keys($ages)) ?>,datasets:[{label:'Voters',data:<?= json_encode(array_values($ages)) ?>,backgroundColor:'#28a745'}]},options:{plugins:{legend:{display:false}}}});
new Chart(document.getElementById('trendChart'),{type:'line',data:{labels:<?= json_encode(array_keys($trend)) ?>,datasets:[{label:'Registrations',data:<?= json_encode(array_values($trend)) ?>,borderColor:'#28a745',backgroundColor:'rgba(40,167,69,.2)',fill:true,tension:.3}]}});
</script>
</div>
</body>
</html>
