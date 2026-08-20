<?php
session_start();
header('Content-Type: application/json'); // JSON return karna hai
if(!isset($_SESSION['admin'])){ exit(json_encode(['error'=>'Not logged in'])); }

$is_admin = ($_SESSION['role'] == 'admin'); 
$admin_id = $_SESSION['admin_id']; 

$host='mysql'; $db='rajadb'; $user='raja'; $pass='raja123';
$pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function logActivity($pdo, $user_id, $action){
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, ip_address) VALUES (?,?,?)");
    $stmt->execute([$user_id, $action, $ip]);
}

// ===== 1. POST ACTIONS = TOGGLE =====
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])){
    
    // JANG #1: TOGGLE ACTIVE/BAN/ACTIVE - SIRF ADMIN
    if($_POST['action'] == 'toggle'){
        if(!$is_admin){ 
            exit(json_encode(['error'=>'Permission Denied ❌'])); 
        }

        $id = $_POST['id'];
        $current = $_POST['status']; // 0, 1, ya 2 aayega
        
        // Cycle: 0/1 = Active, 2 = Banned. To: Active->Banned->Active
        $new = ($current == 1) ? 2 : 1; // Agar Active hai to Ban, warna Active
        
        $stmt = $pdo->prepare("UPDATE users SET status=? WHERE id=?");
        $stmt->execute([$new, $id]);
        
        if($new == 1) $msg = 'Active Kar Diya ✅';
        else if($new == 2) $msg = 'Banned Kar Diya 🚫';
        else $msg = 'Non-Active Kar Diya ❌';
        
        logActivity($pdo, $admin_id, "Changed user ID $id status to $msg");
        echo json_encode(['status'=>$new, 'msg'=>$msg]);
        exit;
    }
}

// ===== 2. GET = TABLE + SEARCH + PAGINATION =====
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;
$search = isset($_GET['search']) ? $_GET['search'] : '';

$where = ""; $params = [];
if($search != ''){
    $where = " WHERE id = ? OR name LIKE ? OR email LIKE ? ";
    $params[] = $search; 
    $params[] = "%$search%"; 
    $params[] = "%$search%"; 
}

// Total Count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users" . $where);
$stmt->execute($params); $total = $stmt->fetchColumn();
$total_pages = ceil($total / $limit);

// Data Fetch
$sql = "SELECT * FROM users" . $where . " ORDER BY id DESC LIMIT ?, ?";
$stmt = $pdo->prepare($sql); $i = 1;
foreach($params as $p){ $stmt->bindValue($i++, $p); }
$stmt->bindValue($i++, (int)$start, PDO::PARAM_INT);
$stmt->bindValue($i++, (int)$limit, PDO::PARAM_INT);
$stmt->execute(); $users = $stmt->fetchAll();

// ===== 3. SIRF TABLE PRINT =====
$sr = $start + 1;
echo '<h3>Users List - Total: <span id="totalCount">'.$total.'</span></h3>';

echo '<table><tr><th>Sr</th><th>ID</th><th>Name</th><th>Email</th><th>DP</th><th>Role</th><th>Status</th><th>Action</th></tr>';
foreach($users as $u){
    
    // Status text aur color
    if($u['status']==1){ $status_text='Active'; $status_color='#00ff88'; }
    else if($u['status']==2){ $status_text='Banned'; $status_color='#ff8800'; }
    else { $status_text='Non-Active'; $status_color='#ff0044'; }
    
echo '<tr>
 <td>'.$sr++.'</td>
 <td>'.$u['id'].'</td>
 <td>'.htmlspecialchars($u['name']).'</td>
 <td>'.htmlspecialchars($u['email']).'</td>
 <td>'.($u['dp'] ? '<img src="'.$u['dp'].'" width="50" height="50">' : '-').'</td>
 <td><span class="badge '.$u['role'].'">'.ucfirst($u['role']).'</span></td>

 <!-- STATUS: Sirf Admin button dekh sakta hai -->
 <td>';
 if($is_admin){
  echo '<button class="toggleBtn" data-id="'.$u['id'].'" data-status="'.$u['status'].'" 
  style="padding:5px 12px;border:none;border-radius:5px;color:#000;font-weight:bold;cursor:pointer;
  background:'.$status_color.'">'.$status_text.'</button>';
 } else {
  echo '<span style="padding:5px 12px;border-radius:5px;background:'.$status_color.';color:#000;font-weight:bold;">'.$status_text.'</span>';
 }
 echo '</td>

 <!-- ACTION: Admin=sab, Editor=sirf khud -->
 <td>';
 if($is_admin || $u['id'] == $admin_id){
  echo '<a href="/?edit='.$u['id'].'">Edit</a>';
 } else {
  echo '-';
 }
 
 if($is_admin || $u['id'] == $admin_id){
  echo ' | <a class="del" href="/?del='.$u['id'].'" onclick="return confirm(\'Delete?\')">Del</a>';
 }
 echo '</td>
</tr>';
}
echo '</table><div class="pagination">';
for($i=1; $i<=$total_pages; $i++) echo '<a href="/?page='.$i.'&search='.$search.'" class="'.($i==$page?'active':'').'">'.$i.'</a>';
echo '</div>';
?>