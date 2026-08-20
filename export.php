<?php
session_start(); 
if(!isset($_SESSION['admin'])){ header("Location: login.php"); exit; }

$host='mysql'; $db='rajadb'; $user='raja'; $pass='raja123';
$pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=users_".date('d-m-Y').".xls");

echo "ID\tName\tEmail\tDP Path\n";
$stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
while($row = $stmt->fetch()){
    echo $row['id']."\t".$row['name']."\t".$row['email']."\t".$row['dp']."\n";
}