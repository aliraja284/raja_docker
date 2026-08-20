<?php
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 0);
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");

// ========== PHPMAILER ==========
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';
// ====================================

// Naya: OTP user ko bhi access do
if(!isset($_SESSION['admin']) && !isset($_SESSION['otp_user_id'])){ 
    header("Location: /login.php"); 
    exit; 
}

$host='mysql'; $db='rajadb'; $user='raja'; $pass='raja123';
$pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function logActivity($pdo, $user_id, $action){
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, ip_address) VALUES (?,?,?)");
    $stmt->execute([$user_id, $action, $ip]);
}

// ===== FIX 1: USER DATA NIKALO =====
$current_user = null;
if(isset($_SESSION['otp_user_id']) && !isset($_SESSION['admin'])){
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$_SESSION['otp_user_id']]);
    $current_user = $stmt->fetch();
    $admin_id = $current_user['id'];
    $is_admin = false;
} else {
    $is_admin = ($_SESSION['role'] == 'admin'); 
    $admin_id = $_SESSION['admin_id']; 
}
// ======================================

if(isset($_GET['theme'])){
    $theme = $_GET['theme'] == 'light' ? 'light' : 'dark';
    $stmt = $pdo->prepare("UPDATE users SET theme=? WHERE id=?");
    $stmt->execute([$theme, $admin_id]);
    logActivity($pdo, $admin_id, "Changed theme to $theme");
    header("Location: /"); exit;
}

// ===== FIX 2: THEME NIKALO =====
if(isset($admin_id)){
    $stmt = $pdo->prepare("SELECT theme FROM users WHERE id=?");
    $stmt->execute([$admin_id]);
    $current_theme = $stmt->fetch()['theme'] ?? 'dark';
} else {
    $current_theme = 'dark';
}
// =================================

// ============ OTP VERIFY LOGIC - SIRF USER KE LIYE ============
if(isset($_POST['verify_otp'])){
 $email = $_POST['email'];
 $otp = $_POST['otp'];
 $stmt = $pdo->prepare("SELECT id FROM users WHERE email=? AND otp_code=? AND status=0");
 $stmt->execute([$email, $otp]);
 if($stmt->rowCount() > 0){
  $user = $stmt->fetch();
  $pdo->prepare("UPDATE users SET status=1, is_verified=1, otp_code=NULL WHERE id=?")->execute([$user['id']]);
  logActivity($pdo, $user['id'], "User Verified Own Email via OTP");
  unset($_SESSION['otp_user_id']); // OTP ke baad session clear
  $_SESSION['toast'] = "Email Verified & Account Activated ✅ Ab Login Karo";
  header("Location: /login.php"); exit;
 } else {
  $error = "Invalid Email ya OTP ❌";
 }
}
// =============================================================

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;
$search = isset($_GET['search']) ? $_GET['search'] : '';

$where = ""; $params = [];
if($search != ''){
    if(is_numeric($search)){
        $where = " WHERE id = ? OR name LIKE ? OR email LIKE ? ";
        $params[] = $search; $params[] = "%$search%"; $params[] = "%$search%"; 
    } else {
        $where = " WHERE name LIKE ? OR email LIKE ? ";
        $params[] = "%$search%"; $params[] = "%$search%"; 
    }
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users" . $where);
$stmt->execute($params); $total = $stmt->fetchColumn();
$total_pages = ceil($total / $limit);

// ===== FIX 3: OTP BOX CHECK =====
$show_otp_box = false;
if(!$is_admin && $current_user){
    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id=? AND status=0");
    $stmt_check->execute([$current_user['id']]);
    $show_otp_box = $stmt_check->fetchColumn() > 0;
}
// =================================

if(isset($_POST['update'])){
 $id = $_POST['id'];
 if(!$is_admin && $id != $admin_id){
  $_SESSION['toast'] = "You edit Only Own Profile ❌";
  header("Location: /?search=$search&page=$page"); exit;
 }
 $name = $_POST['name']; 
 $email = $_POST['email'];
 $role = $is_admin ? $_POST['role'] : $current_user['role'];

 $dp_sql = ""; $dp_params = [];
 if(isset($_FILES['dp']) && $_FILES['dp']['error'] == 0){
  if(!is_dir("uploads")) mkdir("uploads", 0777, true);
  $dp_path = "uploads/" . time() . '_' . basename($_FILES['dp']['name']);
  move_uploaded_file($_FILES['dp']['tmp_name'], $dp_path);
  $dp_sql = ", dp=?";
  $dp_params[] = $dp_path;
 }
 $sql = "UPDATE users SET name=?, email=?, role=? $dp_sql WHERE id=?";
 $stmt = $pdo->prepare($sql);
 $stmt->execute(array_merge([$name, $email, $role], $dp_params, [$id]));
 logActivity($pdo, $admin_id, "Updated user ID: $id");
 $_SESSION['toast'] = "User Update Successful ✅";
 header("Location: /?search=$search&page=$page"); exit;
}

// ADD - SIRF ADMIN - OTP EMAIL BHEJE GA
if(isset($_POST['add']) && $is_admin){
 $name = $_POST['name']; $email = $_POST['email']; 
 $role = $_POST['role']; 
 $pass = $_POST['pass'];
 $check = $pdo->prepare("SELECT id FROM users WHERE email=?");
 $check->execute([$email]);
 if($check->rowCount() > 0){
  $_SESSION['toast'] = "This Email Already exist ❌";
  header("Location: /?search=$search&page=$page"); exit;
 }
 $dp_path = '';
 if(isset($_FILES['dp']) && $_FILES['dp']['error'] == 0){
  if(!is_dir("uploads")) mkdir("uploads", 0777, true);
  $dp_path = "uploads/" . time() . '_' . basename($_FILES['dp']['name']);
  move_uploaded_file($_FILES['dp']['tmp_name'], $dp_path);
 }
 $hash = password_hash($pass, PASSWORD_DEFAULT);
 $otp = rand(100000, 999); // 6 DIGIT OTP
 
$stmt = $pdo->prepare("INSERT INTO users (name, email, Password, role, dp, status, verify_token, is_verified, otp_code, theme, reset_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
if($stmt->execute([$name, $email, $hash, $role, $dp_path, 0, '', 0, $otp, 'dark', NULL])){

  $mail = new PHPMailer(true);
  try {
      $mail->isSMTP();                                           
      $mail->Host       = 'smtp.gmail.com';                    
      $mail->SMTPAuth   = true;                                  
      $mail->Username   = 'raja.dashboard12@gmail.com';
      $mail->Password   = 'nixgrdfxzszldrfn';
      $mail->SMTPSecure = 'tls';            
      $mail->Port       = 587;                                    

      $mail->setFrom('raja.dashboard12@gmail.com', 'Raja Dashboard');
      $mail->addAddress($email, $name);     

      $mail->isHTML(true);                                  
      $mail->Subject = 'Your Verification Code - Raja Dashboard';
      $mail->Body    = "
      <h2>Welcome $name!</h2>
      <p>Admin ne apka account banaya hai.</p>
      <p>Account activate karne ke liye ye OTP use karo: <b style='font-size:24px;color:#00e5ff;'>$otp</b></p>
      <p>Verify page: <a href='http://localhost:8000/'>http://localhost:8000/</a></p>
      ";

      $mail->send();
      $_SESSION['toast'] = "User Created! OTP sent to $email. User khud verify karega"; 

  } catch (Exception $e) {
      $_SESSION['toast'] = "User Added! But Email Failed: {$mail->ErrorInfo}";
  }
  logActivity($pdo, $admin_id, "Added new user: $name - OTP Sent to $email");
  header("Location: /?search=$search&page=$page"); exit;
 }
}

if(isset($_GET['del'])){
 $del_id = $_GET['del'];
 if($is_admin || $del_id == $admin_id){
  $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
  $stmt->execute([$del_id]);
  logActivity($pdo, $admin_id, "Deleted user ID: $del_id");
  $_SESSION['toast'] = "User Delete  🗑️";
 } else {
  $_SESSION['toast'] = "Can't Permission You ❌";
 }
 header("Location: /?search=$search&page=$page"); exit;
}

$logs = $pdo->query("SELECT a.*, u.name FROM activity_logs a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.id DESC LIMIT 10")->fetchAll();

$sql = "SELECT * FROM users" . $where . " ORDER BY id DESC LIMIT ?, ?";
$stmt = $pdo->prepare($sql); $i = 1;
foreach($params as $p){ $stmt->bindValue($i++, $p); }
$stmt->bindValue($i++, (int)$start, PDO::PARAM_INT);
$stmt->bindValue($i++, (int)$limit, PDO::PARAM_INT);
$stmt->execute(); $users = $stmt->fetchAll();

$edit_user = null;
if(isset($_GET['edit'])){
 $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
 $stmt->execute([$_GET['edit']]); $edit_user = $stmt->fetch();
 if(!$is_admin && $edit_user['id'] != $admin_id){ header("Location: /"); exit; }
}
?>
<!DOCTYPE html>
<html data-theme="<?= $current_theme ?>">
<head>
<title>Raja Dashboard</title>
<style>
:root[data-theme="dark"] { --bg:#050505; --card:#0a0a0a; --text:white; --accent:#00e5ff; }
:root[data-theme="light"] { --bg:#f0f0f0; --card:white; --text:#000; --accent:#007bff; }
body{background:var(--bg); color:var(--text); font-family:Arial; margin:0; padding:20px;}
.box{background:var(--card); padding:20px; border:2px solid var(--accent); box-shadow:0 0 25px var(--accent); border-radius:10px; margin-bottom:20px;}
button{background:var(--accent); color:#000; font-weight:bold; cursor:pointer;}
th{background:var(--accent); color:#000;}
a{color:var(--accent);}
input,button,select{padding:10px; margin:5px; background:#111; border:1px solid var(--accent); color:var(--text); border-radius:5px;}
table{width:100%; border-collapse:collapse; margin-top:20px;}
th,td{border:1px solid var(--accent); padding:12px; text-align:center;}
img{border-radius:50%; border:2px solid var(--accent);}
a.del{color:red;} a.logout{float:right;}
.pagination{text-align:center; margin-top:20px;}
.pagination a{padding:8px 16px; border:1px solid var(--accent); margin:0 4px; border-radius:5px; display:inline-block;}
.pagination a.active{background:var(--accent); color:#000;}
.search-box{float:right;}
.badge{padding:4px 8px; border-radius:5px; font-size:12px; font-weight:bold;}
.badge.admin{background:#ff00ff; color:#000;}
.badge.editor{background:#00ff88; color:#000;}
.log-box{max-height:300px; overflow-y:auto; margin-top:20px; border:1px solid var(--accent); padding:10px;}
</style>
</head>
<body>

<?php if(isset($_SESSION['toast'])){ ?>
<div id="toast" style="position:fixed; top:20px; right:20px; background:#00ff88; color:#000; padding:15px 20px; border-radius:8px; font-weight:bold; z-index:999">
<?= $_SESSION['toast']; unset($_SESSION['toast']); ?>
</div>
<script>setTimeout(()=>document.getElementById('toast').remove(), 3000)</script>
<?php } ?>

<?php if(isset($error)){ ?>
<div id="toast" style="position:fixed; top:20px; right:20px; background:#ff0044; color:#fff; padding:15px 20px; border-radius:8px; font-weight:bold; z-index:999">
<?= $error; ?>
</div>
<script>setTimeout(()=>document.getElementById('toast').remove(), 3000)</script>
<?php } ?>

<!-- ========== USER OTP VERIFY BOX - SIRF USER KO DIKHE ========== -->
<?php if(!$is_admin && $show_otp_box): ?>
<div class="box" style="border-color:#00ff88; box-shadow:0 0 25px #00ff88;">
<h3>Your Account is Pending. Verify with OTP</h3>
<form method="post">
Email: <input type="email" name="email" value="<?= $current_user['email'] ?>" readonly>
OTP Code: <input type="text" name="otp" maxlength="6" required placeholder="6 Digit Code">
<button name="verify_otp" type="submit">Verify & Activate</button>
</form>
</div>
<?php endif; ?>
<!-- ============================================================ -->

<div class="box">
<h2>Welcome <?= htmlspecialchars($is_admin ? $_SESSION['admin'] : ($_SESSION['admin'] ?? 'User')) ?> [<?= strtoupper($is_admin ? $_SESSION['role'] : ($_SESSION['role'] ?? 'EDITOR')) ?>]
<a class="logout" href="/logout.php">Logout</a> 
<a href="/change-password.php" style="margin-right:15px;">Change Password</a>
<a href="?theme=<?= $current_theme=='dark'?'light':'dark' ?>" style="background:var(--accent); color:#000; padding:5px 10px; border-radius:5px;">
Switch to <?= $current_theme=='dark'?'Light':'Dark' ?> Mode
</a>
</h2>

<?php if($is_admin): ?>
<h3><?= $edit_user ? 'Edit user' : 'Add new user' ?></h3>
<form id="userForm" method="post" enctype="multipart/form-data">
 <?php if($edit_user): ?>
 <input type="hidden" name="id" value="<?= $edit_user['id'] ?>">
 Name: <input type="text" name="name" value="<?= $edit_user['name'] ?>" required>
 Email: <input type="email" name="email" value="<?= $edit_user['email'] ?>" required>
 Role: <select name="role">
  <option value="editor" <?= $edit_user['role']=='editor'?'selected':'' ?>>Editor</option>
  <option value="admin" <?= $edit_user['role']=='admin'?'selected':'' ?>>Admin</option>
 </select>
 <br><small>DP change karni hai to neeche upload karo</small><br>
 DP: <input type="file" name="dp" accept="image/*">
 <button name="update" type="submit">Update</button> <a href="/"><button type="button">Cancel</button></a>
 <?php else: ?>
 Name: <input type="text" name="name" required>
 Email: <input type="email" name="email" required>
 Password: <input type="password" name="pass" required>
 Role: <select name="role"><option value="admin">Admin</option><option value="editor">Editor</option></select>
 DP: <input type="file" name="dp" accept="image/*">
 <button name="add" type="submit">Add User</button>
 <?php endif; ?>
</form>
<?php elseif($edit_user && $edit_user['id']==$admin_id): ?>
<h3>Edit My Profile</h3>
<form method="post" enctype="multipart/form-data">
 <input type="hidden" name="id" value="<?= $edit_user['id'] ?>">
 Name: <input type="text" name="name" value="<?= $edit_user['name'] ?>" required>
 Email: <input type="email" name="email" value="<?= $edit_user['email'] ?>" required>
 <input type="hidden" name="role" value="<?= $edit_user['role'] ?>">
 DP: <input type="file" name="dp" accept="image/*">
 <button name="update" type="submit">Update</button> <a href="/"><button type="button">Cancel</button></a>
</form>
<?php endif; ?>
</div>

<div class="box">
<h3>Recent Activity Log</h3>
<div class="log-box">
<table>
<tr><th>User</th><th>Action</th><th>Time</th></tr>
<?php foreach($logs as $log): ?>
<tr><td><?= $log['name'] ?></td><td><?= $log['action'] ?></td><td><?= $log['created_at'] ?></td></tr>
<?php endforeach; ?>
</table>
</div>
</div>

<div class="box">
<h3>Users List - Total: <span id="totalCount"><?= $total ?></span>
 <?php if($is_admin): ?><a href="export.php" style="background:#00ff88; color:#000; padding:5px 10px; border-radius:5px; float:right;">Export CSV</a><?php endif; ?>
<div class="search-box"><input type="text" id="searchInput" placeholder="Search..." value="<?= htmlspecialchars($search) ?>"></div>
</h3>

<div id="tableData">
<table>
<tr><th>Sr</th><th>ID</th><th>Name</th><th>Email</th><th>DP</th><th>Role</th><th>Status</th><th>Action</th></tr>
<?php $sr=$start+1; foreach($users as $u): 
$status_text = $u['status']==1?'Active':($u['status']==2?'Banned':'Non-Active');
$status_color = $u['status']==1?'#00ff88':($u['status']==2?'#ff8800':'#ff0044');
?>
<tr>
 <td><?= $sr++ ?></td>
 <td><?= $u['id'] ?></td>
 <td><?= htmlspecialchars($u['name']) ?></td>
 <td><?= htmlspecialchars($u['email']) ?></td>
 <td><?= $u['dp'] ? '<img src="'.$u['dp'].'" width="50" height="50">' : '-' ?></td>
 <td><span class="badge <?= $u['role'] ?>"><?= strtoupper($u['role']) ?></span></td>
 <td>
 <?php if($is_admin): ?>
  <button class="toggleBtn" data-id="<?= $u['id'] ?>" data-status="<?= $u['status'] ?>" 
  style="padding:5px 12px;border:none;border-radius:5px;color:#000;font-weight:bold;cursor:pointer;
  background:<?= $status_color ?>">
  <?= $status_text ?></button>
 <?php else: ?>
  <span style="padding:5px 12px;border-radius:5px;background:<?= $status_color ?>;color:#000;font-weight:bold;">
  <?= $status_text ?></span>
 <?php endif; ?>
 </td>
 <td>
  <?php if($is_admin || $u['id'] == $admin_id): ?>
   <a href="/?edit=<?= $u['id'] ?>">Edit</a>
  <?php else: echo '-'; endif; ?>
  <?php if($is_admin || $u['id'] == $admin_id): ?> 
   | <a class="del" href="/?del=<?= $u['id'] ?>" onclick="return confirm('Delete?')">Del</a>
  <?php endif; ?>
 </td>
</tr>
<?php endforeach; ?>
</table>
<div class="pagination" id="pagination">
<?php for($i=1; $i<=$total_pages; $i++): ?>
 <a href="/?page=<?= $i ?>&search=<?= $search ?>" class="<?= ($i==$page)?'active':'' ?>"><?= $i ?></a>
<?php endfor; ?>
</div>
</div>
</div>

<script>
const tableData = document.getElementById('tableData');
const searchInput = document.getElementById('searchInput');
function showToast(msg, color){ 
 let d=document.createElement('div'); 
 d.style=`position:fixed;top:20px;right:20px;background:${color};color:#000;padding:10px 20px;border-radius:8px;font-weight:bold;z-index:999`; 
 d.innerText=msg; document.body.appendChild(d); 
 setTimeout(()=>d.remove(),3000); 
}
function bindEvents(){
 <?php if($is_admin): ?> 
 document.querySelectorAll('.toggleBtn').forEach(btn=>{
  btn.onclick = function(){
   let id = this.dataset.id; let status = this.dataset.status;
   fetch('ajax.php',{method:'POST', body:new URLSearchParams({action:'toggle', id:id, status:status})})
   .then(res=>res.json())
   .then(data=>{
    let txt = data.status==1?'Active':(data.status==2?'Banned':'Non-Active');
    let col = data.status==1?'#00ff88':(data.status==2?'#ff8800':'#ff0044');
    this.innerText = txt;
    this.style.background = col;
    this.dataset.status = data.status;
    showToast(data.msg, '#00e5ff');
   })
  }
 })
 <?php endif; ?>
 document.querySelectorAll('#pagination a').forEach(a => {
  a.onclick = (e) => { e.preventDefault(); let page = new URL(e.target.href).searchParams.get("page"); fetchData(searchInput.value, page); }
 });
}
function fetchData(search = '', page = 1){
 let xhr = new XMLHttpRequest();
 xhr.open('GET', `ajax.php?search=${search}&page=${page}`, true);
 xhr.onload = () => { 
  if(xhr.status == 200) { 
   tableData.innerHTML = xhr.responseText;
   searchInput.value = search;
   searchInput.focus();
   bindEvents(); 
  } 
 };
 xhr.send();
}
searchInput.onkeyup = (e) => fetchData(e.target.value, 1);
bindEvents();
</script>
</body></html>