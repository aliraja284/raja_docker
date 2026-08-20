<?php
function logActivity($pdo, $user_id, $action){
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, ip_address) VALUES (?,?,?)");
    $stmt->execute([$user_id, $action, $ip]);
}
?>