<?php
require_once __DIR__.'/includes/auth.php';

function export_cell($value) {
    $value = (string)$value;
    return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
}

$q = trim($_GET['q'] ?? '');
$g = $_GET['gender'] ?? '';
$v = $_GET['verified'] ?? '';
$f = $_GET['format'] ?? 'csv';
$f = $f === 'excel' ? 'excel' : 'csv';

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
$sql = "SELECT voter_id,full_name,email,nid,dob,gender,phone,address,verified,registered_at FROM voters $ws ORDER BY id DESC";

if ($p) {
    $s = $conn->prepare($sql);
    $s->bind_param($t, ...$p);
    $s->execute();
    $r = $s->get_result();
} else {
    $r = $conn->query($sql);
}

$fn = 'voters_'.date('Ymd_His');
log_action($conn, "Exported voters ($f)");

if ($f === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$fn.xls\"");
    echo "<table border='1'><tr style='background:#28a745;color:#fff'><th>Voter ID</th><th>Name</th><th>Email</th><th>NID</th><th>DOB</th><th>Gender</th><th>Phone</th><th>Address</th><th>Verified</th><th>Registered</th></tr>";
    while ($x = $r->fetch_assoc()) {
        echo '<tr>';
        foreach ($x as $c) {
            echo '<td>'.e(export_cell($c)).'</td>';
        }
        echo '</tr>';
    }
    echo '</table>';
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"$fn.csv\"");
$o = fopen('php://output', 'w');
fprintf($o, chr(0xEF).chr(0xBB).chr(0xBF));
fputcsv($o, ['Voter ID', 'Name', 'Email', 'NID', 'DOB', 'Gender', 'Phone', 'Address', 'Verified', 'Registered']);
while ($x = $r->fetch_assoc()) {
    fputcsv($o, array_map('export_cell', $x));
}
fclose($o);
exit;
