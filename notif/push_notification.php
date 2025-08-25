<?php
require '../vendor/autoload.php';
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

$auth = [
    'VAPID' => [
        'subject' => 'mailto:dip.preneurlab@gmail.com',
        'publicKey' => 'BCKqLdKSZ47AVe1_4czlMINWyadIDDWLhyWpv4zzKSsGsw79Did-eYjH8uEw9bFg2WEj_1wyt7El9s9Gmg4QdLc',
        'privateKey' => '0FY4asJHVAd17yFNy6KD49DzjNRZMIF7ucg5LAjCRk4'
    ],
];

$webPush = new WebPush($auth);

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $endpoint = $_POST['endpoint'];
    $ps256dh = $_POST['ps256dh'];
    $authToken = $_POST['auth'];
    $payload_title = $_POST['payload_title'];
    $payload_description = $_POST['payload_description'];
    $payload_icon_link = $_POST['payload_icon_link'];
    $payload_url = $_POST['payload_url'];
    try {
        $subscription = Subscription::create([
            'endpoint' => $endpoint,
            'publicKey' => $ps256dh,
            'authToken' => $authToken,
            'contentEncoding' => 'aes128gcm',
        ]);
    
        $payload = json_encode([
            'title' => $payload_title,
            'body' => $payload_description,
            'icon' => $payload_icon_link,
            'url' => $payload_url
        ]);
    
        $webPush->queueNotification($subscription, $payload);
    
        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getRequest()->getUri()->__toString();
            if ($report->isSuccess()) {
                echo "✅ Sent notification to {$endpoint}\n";
            } else {
                $log = date('Y-m-d H:i:s') . " Failed to send notification to {$endpoint}: " . $report->getReason() . "\n";
                file_put_contents('push_notification.txt', $log, FILE_APPEND);
            }
        }
    
    } catch (Exception $e) {
        $log = date('Y-m-d H:i:s') . " Exception: " . $e->getMessage() . "\n";
        file_put_contents('push_notification.txt', $log, FILE_APPEND);
    }
}
else{
    header("https://batcanteen.com/bat_pwa/error_page.php?msg=" . "Invalid request method for push notification. Only POST is allowed.");
    exit;
}
?>
