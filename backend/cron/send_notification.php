<?php
date_default_timezone_set('Asia/Dhaka');
$headers = [
    "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
    "Username: prod_user"
];
$url = "https://batcanteen.com/bat_pwa/backend/api/notification_timing";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
$response = curl_exec($ch);
curl_close($ch);
$timing_data = json_decode($response, true);


foreach ($timing_data['data'] as $t){
    $send_type = $t['send_type'];
    $alert_type = $t['alert_type'];
    $timing = $t['timing'];
    $title = $t['title'];
    $icon = $t['icon'];
    $description = $t['description'];
    if($send_type == 'broadcast'){
        $timing_formatted = date('H:i', strtotime($timing));
        $current_hour_time = date('H:i');
        if ($current_hour_time === $timing_formatted) {
            $url = "https://batcanteen.com/bat_pwa/backend/api/employee_notification_data";
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $response = curl_exec($ch);
            curl_close($ch);
            $employee_notification_data = json_decode($response, true);
            if($employee_notification_data['status'] == 200){
                $employee_notification_data = $employee_notification_data['data'];
                foreach ($employee_notification_data as $end){
                    $endpoint = $end['endpoint'];
                    $p256dh = $end['p256dh'];
                    $auth = $end['auth'];
                    $go_link = "https://batcanteen.com/bat_pwa/index.php";
                    $postfields = array(
                        "endpoint" => $endpoint,
                        "ps256dh" => $p256dh,
                        "auth" => $auth,
                        "payload_title" => $title,
                        "payload_description" => $description,
                        "payload_icon_link" => $icon,
                        "payload_url" => $link,
                    );
                    $link = "https://batcanteen.com/bat_pwa/notif/push_notification.php";
                    $curl = curl_init();
                    curl_setopt($curl, CURLOPT_URL, $link);
                    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($curl, CURLOPT_POST, true);
                    curl_setopt($curl, CURLOPT_POSTFIELDS, $postfields);
                    $response = curl_exec($curl);
                    curl_close($curl);
                }
            }
        } 
    }
    if($send_type == 'unicast'){
        if($alert_type == 'cancel_preorder'){
            $timing_formatted = date('H:i', strtotime($timing));
            $current_hour_time = date('H:i');
            if ($current_hour_time === $timing_formatted) {
                $url = "https://batcanteen.com/bat_pwa/backend/api/pre_order_show";
                $query_params = http_build_query([
                    'cancel_status' => '0',
                    'order_status' => 'pending',
                    'start_date' => date('Y-m-d', strtotime('+1 day')),
                    'end_date'   => date('Y-m-d', strtotime('+1 day'))
                ]);
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url . "?" . $query_params);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                $response = curl_exec($ch);
                curl_close($ch);
                $employee_cancel_data = json_decode($response, true);            
                if($employee_cancel_data['status'] == 200){
                    $employee_cancel_data = $employee_cancel_data['data'];
                    foreach($employee_cancel_data as $employee){
                        $employee_id = $employee['orderer_id'];
                        $unique_id = $employee['unique_id'];
                        $url = "https://batcanteen.com/bat_pwa/backend/api/employee_notification_data?employee_id=" . $employee_id;
                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, $url);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                        $response = curl_exec($ch);
                        curl_close($ch);
                        $employee_notification_data = json_decode($response, true);
                        if($employee_notification_data['status'] == 200){
                            $employee_notification_data = $employee_notification_data['data'];
                            foreach ($employee_notification_data as $end){
                                $endpoint = $end['endpoint'];
                                $p256dh = $end['p256dh'];
                                $auth = $end['auth'];
                                $sending_cancel_link = "https://batcanteen.com/bat_pwa/order_cancel.php?order_id=" . $unique_id;
                                $postfields = array(
                                    "endpoint" => $endpoint,
                                    "ps256dh" => $p256dh,
                                    "auth" => $auth,
                                    "payload_title" => $title,
                                    "payload_description" => $description,
                                    "payload_icon_link" => $icon,
                                    "payload_url" => $sending_cancel_link,
                                );
                                $link = "https://batcanteen.com/bat_pwa/notif/push_notification.php";
                                $curl = curl_init();
                                curl_setopt($curl, CURLOPT_URL, $link);
                                curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                                curl_setopt($curl, CURLOPT_POST, true);
                                curl_setopt($curl, CURLOPT_POSTFIELDS, $postfields);
                                $response = curl_exec($curl);
                                curl_close($curl);        
                            }
                        }
                    }
                }
            }
        }
        if($alert_type == 'no_order'){
            $timing_formatted = date('H:i', strtotime($timing));
            $current_hour_time = date('H:i');
            if ($current_hour_time === $timing_formatted) {

                $url = "https://batcanteen.com/bat_pwa/backend/api/order_not_done";
                $query_params = http_build_query([
                    'start_date' => date('Y-m-d'),
                    'end_date'   => date('Y-m-d')
                ]);
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url . "?" . $query_params);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                $response = curl_exec($ch);
                curl_close($ch);
                $employee_no_order_data = json_decode($response,true);  
                $employee_no_order_data_1 = $employee_no_order_data['data'];
                $employee_no_order_data_2 = $employee_no_order_data_1['employee_ids'];
                
                foreach($employee_no_order_data_2 as $eid){
                    $url = "https://batcanteen.com/bat_pwa/backend/api/employee_notification_data?employee_id=" . $eid;
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                    $response = curl_exec($ch);
                    curl_close($ch);
                    $employee_notification_data = json_decode($response,true);
                    if($employee_notification_data['status'] == 200){
                        $employee_notification_data = $employee_notification_data['data'];
                        foreach ($employee_notification_data as $end){
                            $endpoint = $end['endpoint'];
                            $p256dh = $end['p256dh'];
                            $auth = $end['auth'];
                            $sending_cancel_link = "https://batcanteen.com/bat_pwa/order_cancel.php?order_id=" . $unique_id;
                            $postfields = array(
                                "endpoint" => $endpoint,
                                "ps256dh" => $p256dh,
                                "auth" => $auth,
                                "payload_title" => $title,
                                "payload_description" => $description,
                                "payload_icon_link" => $icon,
                                "payload_url" => $sending_cancel_link,
                            );
                            $link = "https://batcanteen.com/bat_pwa/notif/push_notification.php";
                            $curl = curl_init();
                            curl_setopt($curl, CURLOPT_URL, $link);
                            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                            curl_setopt($curl, CURLOPT_POST, true);
                            curl_setopt($curl, CURLOPT_POSTFIELDS, $postfields);
                            $response = curl_exec($curl);
                            echo $response;
                            curl_close($curl);        
                        }
                    }
                }
            }
        }
        if($alert_type === 'expire_warning'){
            $timing_formatted = date('H:i', strtotime($timing));
            $current_hour_time = date('H:i');
            if ($current_hour_time === $timing_formatted) {
                $url = "https://batcanteen.com/bat_pwa/backend/api/order_show";
                $order_date = date('Y-m-d');
                $query_params = http_build_query([
                    'start_date' => $order_date,
                    'end_date' => $order_date,
                    'order_status' => 'pending'
                ]);
                $url = $url. "?". $query_params;
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                $response = curl_exec($ch);
                curl_close($ch);
                $order_data = json_decode($response, true);
                if($order_data['status'] == 200){
                    $order_data = $order_data['data'];
                    $oo = json_decode($order_data, true);
                    $order_data = $oo['data'];
                    foreach ($order_data as $order){
                        $employee_id = $order['orderer_id'];
                        $url = "https://batcanteen.com/bat_pwa/backend/api/employee_notification_data?employee_id=" . $employee_id;
                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, $url);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                        $response = curl_exec($ch);
                        curl_close($ch);
                        $employee_notification_data = json_decode($response, true);
                        if($employee_notification_data['status'] == 200){
                            $employee_notification_data = $employee_notification_data['data'];
                            foreach ($employee_notification_data as $end){
                                $endpoint = $end['endpoint'];
                                $p256dh = $end['p256dh'];
                                $auth = $end['auth'];
                                $sending_general_link = "https://batcanteen.com/bat_pwa/index.php";
                                $postfields = array(
                                    "endpoint" => $endpoint,
                                    "ps256dh" => $p256dh,
                                    "auth" => $auth,
                                    "payload_title" => $title,
                                    "payload_description" => $description,
                                    "payload_icon_link" => $icon,
                                    "payload_url" => $sending_general_link,
                                );
                                $link = "https://batcanteen.com/bat_pwa/notif/push_notification.php";
                                $curl = curl_init();
                                curl_setopt($curl, CURLOPT_URL, $link);
                                curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                                curl_setopt($curl, CURLOPT_POST, true);
                                curl_setopt($curl, CURLOPT_POSTFIELDS, $postfields);
                                $response = curl_exec($curl);
                                curl_close($curl);
                                echo $response;
                            }
                        }
                    }
                }
            }
        }    
    }
}
?>