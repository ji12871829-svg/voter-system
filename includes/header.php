<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= e($pageTitle ?? 'Admin') ?> - <?= e(SITE_NAME) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
*{box-sizing:border-box}
body{font-family:'Segoe UI',Arial,sans-serif;background:#f4f6f9;margin:0;color:#333}
.navbar{background:linear-gradient(90deg,#1e7e34,#28a745);color:#fff;padding:12px 25px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap}
.navbar a{color:#fff;text-decoration:none;margin-left:15px;font-size:14px}
.navbar a:hover{text-decoration:underline}
.container{padding:20px 30px;max-width:1300px;margin:auto}
.card-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:15px;margin-bottom:25px}
.stat{background:#fff;padding:18px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.06);text-align:center}
.stat h3{margin:0;font-size:13px;color:#666;text-transform:uppercase}
.stat p{font-size:28px;font-weight:700;color:#28a745;margin:8px 0 0}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.06)}
th,td{padding:10px;border-bottom:1px solid #eee;text-align:left;font-size:14px}
th{background:#28a745;color:#fff}
.btn{display:inline-block;padding:8px 14px;border-radius:6px;text-decoration:none;color:#fff;border:none;cursor:pointer;font-size:14px}
.btn-primary{background:#007bff}.btn-success{background:#28a745}.btn-danger{background:#dc3545}
.btn-info{background:#17a2b8}.btn-warning{background:#ffc107;color:#333}.btn-secondary{background:#6c757d}
input,select,textarea{width:100%;padding:9px;margin:6px 0;border:1px solid #ccc;border-radius:5px;font-size:14px}
form.inline{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:15px;align-items:center}
form.inline input,form.inline select{width:auto;margin:0}
.msg{padding:10px 14px;border-radius:6px;margin:10px 0}
.success{background:#d4edda;color:#155724}.error{background:#f8d7da;color:#721c24}
.pagination{text-align:center;margin:20px 0}
.pagination a,.pagination span{display:inline-block;padding:7px 12px;margin:2px;border-radius:5px;border:1px solid #ddd;background:#fff;text-decoration:none;color:#333}
.pagination .active{background:#28a745;color:#fff;border-color:#28a745}
.thumb{width:38px;height:38px;border-radius:50%;object-fit:cover}
h2{color:#222}
.chart-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px}
.chart-box{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.06)}
</style>
</head>
<body>
<?php if (isset($_SESSION['admin'])): ?>
<div class="navbar">
  <div><b><?= e(SITE_NAME) ?></b></div>
  <div>
    <a href="dashboard.php">Dashboard</a>
    <a href="voters.php">Voters</a>
    <a href="candidates.php">Candidates</a>
    <a href="elections.php">Elections</a>
    <a href="results.php">Results</a>
    <a href="logs.php">Logs</a>
    <a href="profile.php">Profile</a>
    <a href="logout.php">Logout</a>
  </div>
</div>
<?php endif; ?>
<div class="container">
