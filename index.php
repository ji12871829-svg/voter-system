<?php
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/csrf.php';
require_once __DIR__.'/includes/mailer.php';
require_once __DIR__.'/includes/upload.php';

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
    $allowedGenders = ['Male', 'Female', 'Other'];

    $dobObj = DateTime::createFromFormat('Y-m-d', $dob);
    $dobValid = $dobObj && $dobObj->format('Y-m-d') === $dob;
    $age = $dobValid ? $dobObj->diff(new DateTime('today'))->y : 0;

    if ($fullName === '' || $nid === '' || $address === '' || $phone === '') {
        $msg = "<div class='error'>Please fill in all required fields.</div>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "<div class='error'>Please enter a valid email address.</div>";
    } elseif (!$dobValid || $age < 18) {
        $msg = "<div class='error'>You must be 18 or older to register.</div>";
    } elseif (!in_array($gender, $allowedGenders, true)) {
        $msg = "<div class='error'>Please select a valid gender.</div>";
    } else {
        $uploadError = '';
        $photo = save_image_upload('photo', 'voter', $uploadError);

        if ($photo === false) {
            $msg = "<div class='error'>".e($uploadError)."</div>";
        } else {
            $vid = 'V'.date('Y').strtoupper(bin2hex(random_bytes(3)));
            $otp = (string)random_int(100000, 999999);
            $otpHash = password_hash($otp, PASSWORD_DEFAULT);
            $exp = date('Y-m-d H:i:s', strtotime('+15 minutes'));

            $stmt = $conn->prepare("INSERT INTO voters (voter_id,full_name,email,nid,dob,gender,address,phone,photo,otp,otp_expires) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('sssssssssss', $vid, $fullName, $email, $nid, $dob, $gender, $address, $phone, $photo, $otpHash, $exp);

            try {
                $stmt->execute();
                // Fixed: now passing 4 arguments - email, name, subject, html body
                send_mail(
                    $email,
                    $fullName,
                    'Voter OTP Verification',
                    '<h3>Welcome '.e($fullName).'</h3><p>Your Voter ID: <b>'.e($vid).'</b></p><p>OTP: <b>'.$otp.'</b></p><p><small>Expires in 15 minutes.</small></p>'
                );
                $_SESSION['pending_email'] = $email;
                header('Location: verify_otp.php');
                exit;
            } catch (mysqli_sql_exception $e) {
                $msg = "<div class='error'>".($e->getCode() == 1062 ? 'Email or NID already registered.' : 'Registration failed. Please try again.')."</div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Voter Registration</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
*{
  margin:0;
  padding:0;
  box-sizing:border-box;
  font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body{
  background-color:#111;
  background-image:url('Voter.jpeg');
  background-position:center center;
  background-repeat:no-repeat;
  background-size:contain;
  background-attachment:fixed;
  display:flex;
  align-items:center;
  justify-content:center;
  min-height:100vh;
}

/* Card Container */
.box{
  width:520px;
  max-width:95%;
  background:#fff;
  padding:35px;
  border-radius:12px;
  box-shadow:0 10px 30px rgba(0,0,0,0.15);
  animation:fadeIn 0.6s ease-in-out;
}

h2{
  text-align:center;
  color:#28a745;
  margin-bottom:20px;
  font-weight:600;
}

/* Inputs */
input, select, textarea{
  width:100%;
  padding:12px;
  margin:8px 0;
  border:1px solid #ccc;
  border-radius:6px;
  transition:all 0.3s ease;
  font-size:14px;
}

input:focus, select:focus, textarea:focus{
  border-color:#28a745;
  box-shadow:0 0 5px rgba(40,167,69,0.3);
  outline:none;
}

/* File input styling */
input[type="file"]{
  padding:8px;
  background:#f9f9f9;
  cursor:pointer;
}

/* Button */
button{
  width:100%;
  padding:14px;
  margin-top:10px;
  background:linear-gradient(135deg,#28a745,#218838);
  color:#fff;
  border:none;
  border-radius:6px;
  font-size:16px;
  cursor:pointer;
  transition:all 0.3s ease;
}

button:hover{
  transform:translateY(-2px);
  box-shadow:0 5px 15px rgba(0,0,0,0.2);
}

/* Error message */
.error{
  background:#f8d7da;
  color:#721c24;
  padding:12px;
  border-radius:6px;
  margin-bottom:15px;
  font-size:14px;
}

/* Link */
a{
  display:block;
  text-align:center;
  margin-top:15px;
  color:#28a745;
  text-decoration:none;
  font-weight:500;
}

a:hover{
  text-decoration:underline;
}

/* Animation */
@keyframes fadeIn{
  from{
    opacity:0;
    transform:translateY(20px);
  }
  to{
    opacity:1;
    transform:translateY(0);
  }
}
</style>
</head>
<body>
<div class="box">
<h2>Voter Registration</h2>
<?= $msg ?>
<form method="POST" enctype="multipart/form-data">
<?= csrf_field() ?>
<input name="full_name" placeholder="Full Name" required>
<input type="email" name="email" placeholder="Email (OTP will be sent)" required>
<input name="nid" placeholder="National ID" required>
<input type="date" name="dob" required>
<select name="gender" required>
  <option value="">Gender</option>
  <option>Male</option>
  <option>Female</option>
  <option>Other</option>
</select>
<textarea name="address" placeholder="Address" required></textarea>
<input name="phone" placeholder="Phone" required>
<label>Photo (JPG or PNG, max 2MB):</label>
<input type="file" name="photo" accept="image/jpeg,image/png">
<button>Register & Send OTP</button>
</form>
<a href="login.php">Admin Login</a>
</div>
</body>
</html>