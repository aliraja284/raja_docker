<?php
session_start();
$host='mysql'; $db='rajadb'; $user='root'; $pass='raja123';
$dsn = "mysql:host=$host;dbname=$db";
$pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$msg = ''; 
$valid = false;
$user_id = 0;

// 1. URL se token check kar rahe hain
if(isset($_GET['token'])){
    $token = $_GET['token'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token=? AND reset_expire > NOW()");
    $stmt->execute([$token]);
    if($stmt->rowCount() > 0){ 
        $valid = true; 
        $row = $stmt->fetch(); 
        $user_id = $row['id'];
    }
    else{ 
        $msg = "❌Your Link is Expire or Invalid !"; 
    }
}

// 2. Form submit hone pe password update
if(isset($_POST['reset']) && $valid){
    $newpass = $_POST['newpass'];
    $cpass = $_POST['cpass'];

    if($newpass != $cpass){
        $msg = "❌ Both Passwords are not Match!";
    } else {
        $hash = password_hash($newpass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET Password=?, reset_token=NULL, reset_expire=NULL WHERE id=?");
        $stmt->execute([$hash, $user_id]);
        $msg = "✅ Password Change Successful! <a href='login.php'>Login Karo</a>";
        $valid = false;
    }
}
?>
<!DOCTYPE html>
<html><head><title>Reset Password</title>
<style>
body{background:#050505; color:white; font-family:Arial; display:flex; justify-content:center; align-items:center; height:100vh; margin:0;}
.box{padding:30px; background:#0a0a0a; border:2px solid #00e5ff; box-shadow:0 0 25px #00e5ff; border-radius:10px; width:350px;}
.box h2{color:#00e5ff; margin-bottom:20px; text-align:center; text-shadow:0 0 10px #00e5ff;}
input{padding:12px; margin:10px 0; width:90%; background:#111; border:1px solid #00e5ff; color:white; border-radius:5px;}
button{padding:12px; width:95%; background:#00e5ff; color:#000; font-weight:bold; border:none; border-radius:5px; cursor:pointer;}
button:hover{box-shadow:0 0 15px #00e5ff;}
.msg{color:#00e5ff; margin-top:10px; text-align:center;}
.msg a{color:#00e5ff; text-decoration:underline;}
</style>
</head><body>
<div class="box">
<h2>Reset Password</h2>
<?php if($msg != ''){ echo "<div class='msg'>$msg</div>"; } ?>

<?php if($valid){ ?>
<form method="post">
New Password: <input type="password" name="newpass" required>
Confirm Password: <input type="password" name="cpass" required>
<button name="reset" type="submit">Reset Password</button>
</form>
<?php } ?>

</div></body></html>