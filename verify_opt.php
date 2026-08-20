<?php
session_start();
include 'config.php'; // $pdo

if(!isset($_SESSION['otp_user_id'])){ header("Location: login.php"); exit; }

$error = '';
if(isset($_POST['verify'])){
    $otp = $_POST['otp'];
    if($otp == $_SESSION['otp_code_db']){
        $stmt = $pdo->prepare("UPDATE users SET status=1, otp_code=NULL WHERE id=?");
        $stmt->execute([$_SESSION['otp_user_id']]);
        
        $stmt2 = $pdo->prepare("SELECT * FROM users WHERE id=?");
        $stmt2->execute([$_SESSION['otp_user_id']]);
        $row = $stmt2->fetch();

        $_SESSION['admin_id'] = $row['id'];
        $_SESSION['admin'] = $row['name'];
        $_SESSION['role'] = $row['role'];
        unset($_SESSION['otp_user_id'], $_SESSION['otp_code_db']);
        
        header("Location: /index.php");
        exit;
    } else {
        $error = "Wrong OTP!";
    }
}
?>
<form method="post">
<h2>Enter OTP</h2>
<input type="text" name="otp" placeholder="6 Digit OTP" required>
<button name="verify">Verify</button>
<?= $error ?>
</form>