<?php
date_default_timezone_set('Asia/Dhaka');
require_once '../common_function.php';
require_once '../session_header.php';
sanitize_all();
if(!isset($_SESSION['email']) || !empty($_SESSION['email'])) { 
    $u = $_GET['u'] ?? null;
    $authorizationUrl = sso_login_link_plab($u);
    header('Location: ' . $authorizationUrl);
    exit();
} else {
    header("Location: ../index.php");
    exit();
}
?>
