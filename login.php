<?php
session_start();
if(isset($_SESSION['admin'])){ header("Location: /index.php"); exit; }

// ====== DB CONNECTION DOCKER KE LIYE ======
$host='mysql'; $db='rajadb'; $user='raja'; $pass='raja123'; // root ki jaga raja kar diya
$dsn = "mysql:host=$host;dbname=$db";
$pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
// ===========================================

$error = '';
if(isset($_POST['login'])){
    $email = trim($_POST['email']); 
    $pass = $_POST['pass'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email=?"); 
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if($row){
        if(password_verify($pass, $row['Password'])){ 
            
            // ====== 1. BAN CHECK - SABSE PEHLE ======
            if($row['status'] == 2){ // status=2 hai = Banned
                $error = "Account Banned hai. Admin se rabta karo 🚫";
            }
            // ====== 2. OTP VERIFY CHECK ======
            else if($row['status'] == 0){ // status=0 hai = Non-Active
                $_SESSION['otp_user_id'] = $row['id'];
                $_SESSION['otp_email'] = $row['email']; // ye new line
                header("Location: /"); // index.php pe OTP box khul jayega
                exit;
                $_SESSION['toast'] = "Please verify your email with OTP first";
                header("Location: /"); // index.php pe OTP box khul jayega
                exit;
            }
            // ====== 3. AGAR STATUS=1 HAI TO LOGIN ======
            else if($row['status'] == 1){
                $_SESSION['admin_id'] = $row['id'];    
                $_SESSION['admin'] = $row['name']; // Name session me rakho Welcome ke liye
                $_SESSION['role'] = $row['role'];      

                header("Location: /index.php");
                exit;
            } else {
                $error = "Account Blocked hai. Admin se rabta karo ❌";
            }
            // ==========================================
            
        } else {
            $error = "Wrong Password!";
        }
    } else {
        $error = "Email not found or account not created!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Admin Login</title>
<style>
body{background:#050505; color:white; font-family:Arial; display:flex; justify-content:center; align-items:center; height:100vh; margin:0;}
.box{padding:30px; background:#0a0a0a; border:2px solid #00e5ff; box-shadow:0 0 25px #00e5ff; border-radius:10px; width:350px;}
.box h2{color:#00e5ff; margin-bottom:20px; text-align:center; text-shadow:0 0 10px #00e5ff;}
input{padding:12px; margin:10px 0; width:90%; background:#111; border:1px solid #00e5ff; color:white; border-radius:5px;}
input:focus{outline:none; box-shadow:0 0 10px #00e5ff;}
button{padding:12px; width:95%; background:#00e5ff; color:#000; font-weight:bold; border:none; border-radius:5px; cursor:pointer;}
button:hover{background:#00b8cc; box-shadow:0 0 15px #00e5ff;}
.error{color:#ff3333; margin-bottom:15px; font-weight:bold; text-align:center;}
.forgot-link{text-align:center; margin-top:15px;}
.forgot-link a{color:#00e5ff; text-decoration:none;}
.forgot-link a:hover{text-decoration:underline; text-shadow:0 0 5px #00e5ff;}
</style>
</head>
<body>
<div class="box">
<h2>Admin Login</h2>
<?php if($error != ''){ echo "<div class='error'>$error</div>"; } ?>
<form method="post">
Email: <input type="email" name="email" required>
Password: <input type="password" name="pass" required>
<button name="login" type="submit">Login</button>
</form>

<div class="forgot-link">
<a href="forget.php">Forgot Password?</a>  
</div>

</div>
</body>
</html>