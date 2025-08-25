<?php
require_once "../common_function.php";
require_once "../session_header.php";
date_default_timezone_set('Asia/Dhaka');
$log_file = "/var/log/sso_refresh.log";

if(isset($_SESSION['sso_access_token']) && isset($_SESSION['sso_refresh_token']) && isset($_SESSION['sso_expires_at'])){
    $data_j = getAccessToken($_SESSION['sso_access_token'], $_SESSION['sso_refresh_token'], $_SESSION['sso_expires_at']);
    $data = json_decode($data_j, true);

    if (isset($data['error'])) {
        file_put_contents($log_file, "[" . date("Y-m-d H:i:s") . "] " . $data['error'] . "\n", FILE_APPEND);
        unset($_SESSION['sso_access_token']);
        unset($_SESSION['sso_refresh_token']);
        unset($_SESSION['sso_expires_at']);
    } else {
        $_SESSION['sso_access_token'] = $data['access_token'];
        $_SESSION['sso_refresh_token'] = $data['refresh_token'];
        $_SESSION['sso_expires_at'] = $data['expires_in'];
    }
}
?>
