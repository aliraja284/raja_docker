<?php
session_start();
$host='mysql'; $db='rajadb'; $user='root'; $pass='raja123';
$dsn = "mysql:host=$host;dbname=$db";
$pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$msg = '';
if(isset($_POST['send'])){
    $email = $_POST['email'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
    $stmt->execute([$email]);

    if($stmt->rowCount() > 0){
        $token = bin2hex(random_bytes(50)); // random 100 character token
        $expire = date("Y-m-d H:i:s", strtotime('+1 hour')); // 1 ghante baad expire
        
        $stmt = $pdo->prepare("UPDATE users SET reset_token=?, reset_expire=? WHERE email=?");
        $stmt->execute([$token, $expire, $email]);

        $link ="http://localhost:8000/reset.php?token=$token";
        $msg = "Copy Reset Link: <a href='$link'>$link</a> <br> Note: this Link will Expire within 1 Hour";
    } else {
        $msg = "Error: This Email Can't Exist!";
    }
}
?>
<!DOCTYPE html>
<html><head><title>Forgot Password</title>
<style>
body{background:#050505; color:white; font-family:Arial; display:flex; justify-content:center; align-items:center; height:100vh;}
.box{padding:30px; background:#0a0a0a; border:2px solid #00e5ff; box-shadow:0 0 25px #00e5ff; border-radius:10px; width:350px;}
input,button{padding:12px; margin:10px 0; width:92%; background:#111; border:1px solid #00e5ff; color:white; border-radius:5px;}
button{background:#00e5ff; color:#000; font-weight:bold; cursor:pointer;}
.msg{color:#00e5ff; margin-top:10px; word-break:break-all; font-size:14px;}
</style>
</head><body>
<div class="box">
<h2>Forgot Password</h2>
<?php if($msg != ''){ echo "<div class='msg'>$msg</div>"; } ?>
<form method="post">
Email: <input type="email" name="email" required>
<button name="send" type="submit">Send Reset Link</button>
</form>
</div></body></html>