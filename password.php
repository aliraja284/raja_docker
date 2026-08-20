<?php
session_start();
if(!isset($_SESSION['admin'])){ 
    header("Location: /login.php"); 
    exit; 
}

$host='mysql'; 
$db='rajadb'; 
$user='raja'; 
$pass='raja123';
$pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$admin_id = $_SESSION['admin_id'];
$msg = '';

if(isset($_POST['change'])){
    $old_pass = $_POST['old_pass'];
    $new_pass = $_POST['new_pass'];
    $confirm_pass = $_POST['confirm_pass'];

    if($new_pass != $confirm_pass){
        $msg = "New password And Confirm password can't match  ❌";
    } else {
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id=?");
        $stmt->execute([$admin_id]);
        $user = $stmt->fetch();

        if($user && password_verify($old_pass, $user['password'])){
            $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->execute([$new_hash, $admin_id]);
            $msg = "Password Change Successful ✅";
        } else {
            $msg = "Old password Wrong ❌";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Change Password</title>
<style>
body{background:#050505; color:white; font-family:Arial; margin:0; padding:20px;}
.box{max-width:500px; margin:50px auto; background:#0a0a0a; padding:30px; border:2px solid #00e5ff; box-shadow:0 0 25px #00e5ff; border-radius:10px;}
h2{text-align:center; color:#00e5ff;}
input,button{width:100%; padding:12px; margin:10px 0; background:#111; border:1px solid #00e5ff; color:white; border-radius:5px; box-sizing:border-box;}
button{background:#00e5ff; color:#000; font-weight:bold; cursor:pointer;}
button:hover{box-shadow:0 0 15px #00e5ff;}
.msg{text-align:center; padding:10px; border-radius:5px; margin-bottom:15px; font-weight:bold;}
.success{background:#00ff88; color:#000;}
.error{background:#ff0044; color:#fff;}
a{color:#00e5ff; text-decoration:none; display:block; text-align:center; margin-top:15px;}
</style>
</head>
<body>
<div class="box">
<h2>Change Password</h2>

<?php if($msg != ''): ?>
<div class="msg <?= strpos($msg,'✅')!==false ? 'success' : 'error' ?>"><?= $msg ?></div>
<?php endif; ?>

<form method="post">
 <label>Old Password</label>
 <input type="password" name="old_pass" required>

 <label>New Password</label>
 <input type="password" name="new_pass" required>

 <label>Confirm New Password</label>
 <input type="password" name="confirm_pass" required>

 <button type="submit" name="change">Change Password</button>
</form>

<a href="/">← Back to Dashboard</a>
</div>
</body></html>