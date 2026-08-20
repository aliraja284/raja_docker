<?php
session_start();
$host='mysql'; $db='rajadb'; $user='raja'; $pass='raja123';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("DB Connection Failed: " . $e->getMessage());
}

$message = "";
$status = "error";

if(isset($_GET['token']) && !empty($_GET['token'])){
    $token = $_GET['token'];
    
    // Pehle check karo token exist karta hai ya nahi
    $stmt = $pdo->prepare("SELECT id, is_verified FROM users WHERE verify_token=?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if($user){
        if($user['is_verified'] == 1){
            $message = "Ye account pehle se verify hai ✅ Ab login kar sakte ho.";
            $status = "success";
        } else {
            // Verify kar do aur token ko null kar do taake dobara use na ho
            $stmt = $pdo->prepare("UPDATE users SET is_verified=1, verify_token=NULL WHERE verify_token=?");
            $stmt->execute([$token]);
            
            $message = "Email Successfully Verified! ✅ Ab aap login kar sakte hain.";
            $status = "success";
        }
    } else {
        $message = "Invalid ya Expired Verify Link ❌";
        $status = "error";
    }
} else {
    $message = "Verify token nahi mila ❌";
}

// ============ HTML DESIGN ============
?>
<!DOCTYPE html>
<html>
<head>
<title>Email Verification</title>
<style>
body{background:#050505; color:white; font-family:Arial; display:flex; justify-content:center; align-items:center; height:100vh; margin:0;}
.box{padding:40px; border:2px solid #00e5ff; box-shadow:0 0 25px #00e5ff; border-radius:10px; text-align:center; background:#0a0a0a;}
.success{color:#00ff88;}
.error{color:#ff0044;}
a{color:#00e5ff; text-decoration:none; font-weight:bold;}
a:hover{text-decoration:underline;}
</style>
</head>
<body>
<div class="box">
<h2 class="<?= $status ?>"><?= $message ?></h2>
<br>
<a href="/login.php">Login Page Pe Jao →</a>
</div>
</body>
</html>