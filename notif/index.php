<?php
require_once '../vendor/autoload.php';
require_once '../common_function.php';

use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

$config = vapid_key();
$webPush = new WebPush([ 'VAPID' => $config['VAPID'] ]);

$url = "https://batcanteen.com/bat_pwa/backend/api/notification_timing";
$headers = [
    "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
    "Username: prod_user"
];
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

$response = curl_exec($ch);
$error = curl_error($ch);
curl_close($ch);

if(!$error){
    if($response){
        $response_j = json_decode($response, true);
        if($response_j['status'] == 200){
            $timing = $response_j['data'];
            var_dump($timing);
            exit;
        }
    }    
}

$payload = json_encode([
    'title' => 'Meal Reminder',
    'body'  => 'Cutoff at 6 PM!',
    'icon'  => 'https://yourdomain.com/icon.png',
]);

foreach ($subs as $row) {
    $subscription = Subscription::create([
        'endpoint' => $row['endpoint'],
        'publicKey'=> $row['p256dh'],
        'authToken'=> $row['auth'],
    ]);
    $webPush->queueNotification($subscription, $payload);
}

// flush all
$reports = $webPush->flush();
