<?php
date_default_timezone_set('Asia/Dhaka');

$headers = [
    "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
    "Username: prod_user"
];

$today = date('Y-m-d');
$current_time = date("H:i:s");
$start_date = $today;
$end_date = $today;
$expire_time = "13:59:59";
$expire_time = date('H:i:s', strtotime($expire_time));
$time_difference = strtotime($current_time) - strtotime($expire_time);

if($time_difference > 0){
    $url = "https://batcanteen.com/bat_pwa/backend/api/order_show";
    $query_params = http_build_query([
        'start_date' => $start_date,
        'end_date' => $end_date,
        'order_status' => "pending",
        'expiry_status' => '0'
    ]);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url . '?' . $query_params);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    curl_close($ch);
    $order_data = json_decode($response, true);
    $order_data_1 = $order_data['data'];
    $order_data_2 = json_decode($order_data_1, true);
    $order_data_3 = $order_data_2['data'];
    foreach ($order_data_3 as $od){

        $order_id = $od['id'];
        $order_status = $od['order_status'];
        $url = "https://batcanteen.com/bat_pwa/backend/api/order_expiry";
        $query_params = http_build_query([
            'id' => $order_id,
        ]);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url . '?' . $query_params);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($ch);
        curl_close($ch);
    }
}
?>