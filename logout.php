<?php 
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 0);
session_start(); 
session_unset(); 
session_destroy(); 
header("Location: /login.php"); 
exit;
?>