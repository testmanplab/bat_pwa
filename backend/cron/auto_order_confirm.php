<?php
date_default_timezone_set('Asia/Dhaka');

$headers = [
    "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
    "Username: prod_user"
];

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$current_time = date("H:i:s");
$start_date = $end_date = $today;
$expire_time = "23:50:00";
// $expire_time = "13:57:00";
$expire_time = date('H:i:s', strtotime($expire_time));
$time_difference = strtotime($current_time) - strtotime($expire_time);

if($time_difference > 0){
    $url = "https://batcanteen.com/bat_pwa/backend/api/pre_order_show";
    $query_params = http_build_query([
        'start_date' => $tomorrow,
        'end_date' => $tomorrow,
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
    if($order_data_1 == null){
        echo "No order found";
        exit();
    }
    foreach ($order_data_1 as $od){
        $unique_id = $od['unique_id'];
        $item_id = $od['item_id'];
        $vendor_id = $od['vendor_id'];
        $employee_id = $od['orderer_id'];
        $orderer_email = $od['orderer_email'];
        $orderer_location = $od['orderer_location'];
        $for_date = $od['for_date'];
        $url = "https://batcanteen.com/bat_pwa/backend/api/order_create";
        $query_params = http_build_query([
            'item_id' => $item_id,
            'vendor_id' => $vendor_id,
            'employee_id' => $employee_id,
            'orderer_email' => $orderer_email,
            'orderer_location' => $orderer_location,
            'for_date' => $for_date,
        ]);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url . '?' . $query_params);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($ch);
        curl_close($ch);

        $url = "https://batcanteen.com/bat_pwa/backend/api/bulk_order_delivered";
        $query_params = http_build_query([
            'order_id' => $unique_id,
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