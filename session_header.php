<?php
date_default_timezone_set('Asia/Dhaka');
ini_set("session.cookie_httponly", true);
ini_set('session.gc_maxlifetime', 604800);

session_name("bat_pwa_1");
session_set_cookie_params([
    'lifetime' => 604800,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
]);

session_start();
?>
