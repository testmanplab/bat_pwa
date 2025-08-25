<?php
require_once "common_function.php";
ob_clean();
date_default_timezone_set('Asia/Dhaka');
load_env();
$raw_input = file_get_contents('php://input');
$data = $_POST ?: [];
if (!$data) {
    parse_str($raw_input, $data);
}

$action = $data['action'] ?? null;
if (!$action) {
    echo json_encode(["status" => "error", "message" => "Missing action parameter"]);
    exit;
}

if ($action === 'order_create') {
    $item_id = $data['item_id'] ?? null;
    $vendor_id = $data['vendor_id'] ?? null;
    $employee_id = $data['employee_id'] ?? null;
    $orderer_email = $data['orderer_email'] ?? null;
    $orderer_location = $data['orderer_location'] ?? null;
    $order_date = $data['order_date'] ?? null;

    if (!empty($item_id) && !empty($employee_id) && !empty($orderer_email) && !empty($orderer_location)) {
        $api_url = getenv("BASE_URL") . "backend/api/order_create";

        $headers = [
             "Authorization: Basic " . getenv("AUTH_CODE"),
            "Username: " . getenv("AUTH_USERNAME"),
            "Content-Type: application/x-www-form-urlencoded"
        ];

        $query_params = http_build_query([
            "item_id" => $item_id,
            "vendor_id" => $vendor_id,
            "employee_id" => $employee_id,
            "orderer_email" => $orderer_email,
            "orderer_location" => $orderer_location,
            "for_date" => $order_date,
        ]);

        $api_url_with_params = $api_url . '?' . $query_params;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url_with_params);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code === 200) {
            echo $response;
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to create order"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Missing required parameters"]);
    }
} 

elseif ($action === 'bulk_order') {
    $orders = $_POST['orders'] ?? null;
    $employee_id = $_POST['employee_id'] ?? null;
    $orderer_email = $_POST['orderer_email'] ?? null;    
    $orders = json_decode($orders, true);
    if (empty($orders) || empty($employee_id) || empty($orderer_email)) {
        echo json_encode(["status" => "error", "message" => "Missing required parameters"]);
        exit;
    }
    $api_url = getenv("BASE_URL") . "backend/api/bulk_order_create";

    $headers = [
         "Authorization: Basic " . getenv("AUTH_CODE"),
        "Username: " . getenv("AUTH_USERNAME"),
    ];
    
    $bulk_orders = [];
    foreach ($orders as $order) {
        if (empty($order['order_date']) || empty($order['location']) || empty($order['item_id'])) {
            continue;
        }
    
        $bulk_orders[] = [
            "order_date" => $order['order_date'],
            "item_id" => $order['item_id'],
            "location" => $order['location'],
            "employee_id" => $employee_id,
            "orderer_email" => $orderer_email
        ];
    }
    
    if (empty($bulk_orders)) {
        echo json_encode(["status" => "error", "message" => "No valid bulk orders"]);
        exit;
    }
    
    $query_params = http_build_query([
        "employee_id" => $employee_id,
        "orderer_email" => $orderer_email,
        "orders" => json_encode($bulk_orders)
    ]);    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url . '?' . $query_params);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPGET, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code === 200 && !empty($response)) {
        echo $response;
    } else {
        echo json_encode(["status" => "error", "message" => "Bulk order failed", "api_response" => $response]);
    }
} 
elseif ($action == 'order_update') {
    $order_id = $data['order_id'] ?? null;
    $item_id = $data['item_id'] ?? null;
    $employee_id = $data['employee_id'] ?? null;
    $orderer_email = $data['orderer_email'] ?? null;
    $orderer_location = $data['orderer_location'] ?? null;
    if (!empty($order_id) && !empty($employee_id) && !empty($orderer_email)) {

        $api_url = getenv("BASE_URL") . "backend/api/order_update";    
        $headers = [
             "Authorization: Basic " . getenv("AUTH_CODE"),
            "Username: " . getenv("AUTH_USERNAME"),
            "Content-Type: application/x-www-form-urlencoded"
        ];
        function sendApiRequest($api_url, $params, $headers) {
            $api_url_with_params = $api_url . '?' . http_build_query($params);
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $api_url_with_params);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPGET, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ($http_code === 200) ? $response : json_encode(["status" => "error", "message" => "Failed to update the order"]);
        }

        $responses = [];
        if (!empty($item_id)) {
            $responses[] = sendApiRequest($api_url, [
                "update_type" => "item",
                "value" => $item_id,
                "order_id" => $order_id,
            ], $headers);
        }
        if (!empty($orderer_location)) {
            $responses[] = sendApiRequest($api_url, [
                "update_type" => "location",
                "value" => $orderer_location,
                "order_id" => $order_id,
            ], $headers);
        }
        echo json_encode(["status" => "success", "responses" => $responses]);
    } else {
        echo json_encode(["status" => "error", "message" => "Missing required parameters"]);
    }
}
elseif($action == 'order_cancel_from_list') {
    $order_id = $data['order_id'] ?? null;
    $cancelled_by = $data['cancelledBy'] ?? null;
    $cancelled_reason = $data['cancelledReason'] ?? null;
    if (!empty($order_id)) {
        $api_url = getenv("BASE_URL") . "backend/api/order_cancel";
        $headers = [
             "Authorization: Basic " . getenv("AUTH_CODE"),
            "Username: " . getenv("AUTH_USERNAME"),
            "Content-Type: application/x-www-form-urlencoded"
        ];
        $query_params = http_build_query([
            "order_id" => $order_id,
            "cancelled_by" => $cancelled_by,
            "cancelled_reason" => $cancelled_reason,
        ]);
        $api_url_with_params = $api_url . '?' . $query_params;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url_with_params);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($http_code === 200) {
            echo json_encode(["status" => "success", "message" => "Order deleted successfully"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to delete the order"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Missing required parameters"]);
    }
}
elseif($action == 'vendor_page_cancel') {
    $order_id = $data['order_id'] ?? null;
    $cancelled_by = $data['cancelledBy'] ?? null;
    $cancelled_reason = $data['cancelledReason'] ?? null;
    if (!empty($order_id)) {
        $api_url = getenv("BASE_URL") . "backend/api/order_cancel";
        $headers = [
             "Authorization: Basic " . getenv("AUTH_CODE"),
            "Username: " . getenv("AUTH_USERNAME"),
            "Content-Type: application/x-www-form-urlencoded"
        ];
        $query_params = http_build_query([
            "order_id" => $order_id,
            "cancelled_by" => $cancelled_by,
            "cancelled_reason" => $cancelled_reason,
        ]);
        $api_url_with_params = $api_url . '?' . $query_params;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url_with_params);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($http_code === 200) {
            echo json_encode(["status" => "success", "message" => "Order deleted successfully"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to delete the order"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Missing required parameters"]);
    }
}
elseif($action == 'pre_order_cancel_from_list'){
    $order_id = $data['order_id'] ?? null;
    $cancelled_by = $data['cancelledBy'] ?? null;
    $cancelled_reason = $data['cancelledReason'] ?? null;
    $for_date = $data['for_date'] ?? null;
    if (!empty($order_id)) {
        $api_url = getenv("BASE_URL") . "backend/api/pre_order_cancel";
        $headers = [
             "Authorization: Basic " . getenv("AUTH_CODE"),
            "Username: " . getenv("AUTH_USERNAME"),
            "Content-Type: application/x-www-form-urlencoded"
        ];
        $query_params = http_build_query([
            "order_id" => $order_id,
            "cancelled_by" => $cancelled_by,
            "cancelled_reason" => $cancelled_reason,
            "for_date" => $for_date
        ]);
        $api_url_with_params = $api_url . '?' . $query_params;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url_with_params);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($http_code === 200) {
            echo json_encode(["status" => "success", "message" => "Order deleted successfully"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to delete the order"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Missing required parameters"]);
    }
}
else {
    echo json_encode(["status" => "error", "message" => "Invalid action"]);
}
?>
