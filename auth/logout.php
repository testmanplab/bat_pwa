<?php
date_default_timezone_set('Asia/Dhaka');
require_once "../session_header.php";
require_once "../common_function.php";

$client_ip = getClientIP();
$last_login_session_id = session_id();
$params = [
    'emp_ip' => urlencode($client_ip),
    'emp_id' => urlencode($_SESSION['emp_id']),
];
$queryString = http_build_query($params);
$endpoint12 = "https://batcanteen.com/bat_pwa/backend/api/employee_update_session_data?" . $queryString;
$headers12 = [
    "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
    "Content-Type: application/json",
    "Username: prod_user"
];
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $endpoint12);
curl_setopt($ch, CURLOPT_HTTPGET, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers12);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response12 = curl_exec($ch);
if($response12){
    $response_j12 = json_decode($response12, true);
    if($response_j12['status'] == 200){
    }
}

$_SESSION = [];
session_unset();
session_destroy();
header("Location: ./login.php");
exit;
?>
