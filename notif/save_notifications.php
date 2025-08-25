<?php 
date_default_timezone_set('Asia/Dhaka');
require_once "../common_function.php";
header('Content-Type: application/json');

$jsonInput = file_get_contents('php://input');
$subscriptionData = json_decode($jsonInput, true);

$emp_id  = isset($subscriptionData['emp_id']) ? $subscriptionData['emp_id'] : null;
$endpoint = isset($subscriptionData['subscription']['endpoint']) ? $subscriptionData['subscription']['endpoint'] : null;
$p256dh   = isset($subscriptionData['subscription']['keys']['p256dh']) ? $subscriptionData['subscription']['keys']['p256dh'] : null;
$auth     = isset($subscriptionData['subscription']['keys']['auth'])   ? $subscriptionData['subscription']['keys']['auth']   : null;

if (!$emp_id || !$endpoint || !$p256dh || !$auth) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing subscription fields']);
    exit;
}

try {
    $pdo = get_db();
    $date_time = date('Y-m-d H:i:s');

    $sql = "INSERT INTO push_subscriptions (emp_id, endpoint, p256dh, auth, date_time)
            VALUES (:emp_id, :endpoint, :p256dh, :auth, :date_time)
            ON DUPLICATE KEY UPDATE
                p256dh = VALUES(p256dh),
                auth   = VALUES(auth),
                date_time = VALUES(date_time)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':emp_id' => $emp_id,
        ':endpoint' => $endpoint,
        ':p256dh' => $p256dh,
        ':auth' => $auth,
        ':date_time' => $date_time
    ]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
?>
