<?php
require_once "session_header.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['employee_location'])) {
    $_SESSION['employee_location'] = htmlspecialchars($_POST['employee_location']);
    echo json_encode(['status' => 200]);
    exit;
} else {
    http_response_code(400);
    echo json_encode(['status' => 400, 'message' => 'Invalid request']);
    exit; 
}
?>