<?php
namespace App;
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Authorization, Content-Type, Username");
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);

date_default_timezone_set('Asia/Dhaka');

require_once "utils.php";
require_once "employee.php";
require_once "item.php";
require_once "order.php";
require_once "vendor.php";

use PDO;
use App\Order;
use App\Item;
use DateTime;

$pdo = get_db();
$pdo2 = get_db(2);

$requestUri = basename($_SERVER['REQUEST_URI']);
$first_string = explode('/', $requestUri)[count(explode('/', $requestUri)) - 1];
if (strpos($first_string, '?') !== false) {
    $sec_string = explode("?", $first_string);
    $apiName = $sec_string[0];
} else {
    $apiName = $first_string;
}

$username = authenticate($pdo, $apiName);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $request_type = "GET";
    switch ($apiName) {
        case "order_create": {
            $item_id = $_GET['item_id'] ?? null;
            $vendor_id = $_GET['vendor_id'] ?? null;
            $employee_id = $_GET['employee_id'] ?? null;
            $orderer_email = $_GET['orderer_email'] ?? NULL;
            $orderer_location = $_GET['orderer_location'] ?? NULL;
            $for_date = $_GET['for_date'] ?? NULL;
            if(!empty($item_id) && !empty($employee_id) && !empty($orderer_email) && !empty($orderer_location)){
                $order = new Order($pdo);
                $order_json_response = $order->create($item_id, $vendor_id, $employee_id, $orderer_location, $orderer_email, $for_date);
                $order_response = json_decode($order_json_response, true);
                if($order_response['status'] == 'success'){
                    $unique_id = $order_response['code'];
                    echo json_encode(["status" => 200, "message" => "Order created successfully", "order_id" => $unique_id], JSON_UNESCAPED_UNICODE);
                    log_request($pdo, $username, $request_type, 200, $apiName, get_request_info(), "success");
                }
                elseif($order_response['status'] == 'failed'){
                    $error = $order_response['code'];
                    handle_error(404, $error);
                    log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), $error);
                }
            }
            break;
        }
        case "order_update": {
            $order_id = $_GET['order_id'] ?? null;
            $update_type = $_GET['update_type'] ?? null;
            $value = $_GET['value'] ?? null;

            if ($order_id && $value && $update_type) {
                $order = new Order($pdo);
                $order_json_response = $order->update($order_id, $value, $update_type);
                $order_response = json_decode($order_json_response, true);
                if($order_response['status'] == 'success'){
                    echo json_encode(["status" => 200, "message" => "Order updated successfully", "order_id" => $order_id], JSON_UNESCAPED_UNICODE);
                }
                elseif($order_response['status'] == 'failed'){
                    $error = $order_response['code'];
                    handle_error(404, $error);
                    log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), $error);
                }
            } else {
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "order_cancel":{
            $order_id = $_GET['order_id'] ?? null;
            $cancelled_by = $_GET['cancelled_by'] ?? null;
            $cancelled_reason = $_GET['cancelled_reason'] ?? null;
            if ($order_id && $cancelled_by) {
                $order = new Order($pdo);
                $order_json_response = $order->cancel($order_id, $cancelled_by, $cancelled_reason);
                $order_response = json_decode($order_json_response, true);
                $msg = $order_response['message'];
                if($order_response['status'] == 'success'){
                    echo json_encode(["status" => 200, "message" => $msg, "order_id" => $order_id], JSON_UNESCAPED_UNICODE);
                }
                elseif($order_response['status'] == 'failed'){
                    $error = $order_response['code'];
                    handle_error(404, $error);
                    log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), $error);
                }
            } else {
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "order_show": {
            $order = new Order($pdo);
            $start_date = $_GET['start_date'] ?? null;
            $end_date = $_GET['end_date'] ?? null;
            $employee_id = $_GET['employee_id'] ?? null;
            $order_id = $_GET['order_id'] ?? null;
            $order_status = $_GET['order_status'] ?? null;
            $expiry_status = $_GET['expiry_status'] ?? null;
            $cancel_status = $_GET['cancel_status'] ?? null;
            $delivery_status = $_GET['delivery_status'] ?? null;
            $orderer_location = $_GET['orderer_location'] ?? null;
            $limit = $_GET['limit'] ?? null;
            $orders = $order->show(
                isset($start_date) ? $start_date : null,
                isset($end_date) ? $end_date : null,
                isset($employee_id) ? $employee_id : null,
                isset($order_id) ? $order_id : null,
                isset($order_status) ? $order_status : null,
                isset($cancel_status) ? $cancel_status : null,
                isset($expiry_status) ? $expiry_status : null,
                isset($delivery_status) ? $delivery_status : null,
                isset($orderer_location) ? $orderer_location : null,
                isset($limit) ? $limit : null
            );         
            if($orders){
                echo json_encode(["status" => 200, "data" => $orders], JSON_UNESCAPED_UNICODE);
            }
            else{
                $response_message = "No orders found";
                $response_status = 404;
                handle_error($response_status, $response_message);
                log_request($pdo, $username, $request_type, $response_status, $apiName, get_request_info(), $response_message);

            }
            break;
        }
        case "order_show_create": {
            $order = new Order($pdo);
            $order_create_date = $_GET['order_create_date'] ?? null;
            $employee_id = $_GET['employee_id'] ?? null;
            $orderer_location = $_GET['orderer_location'] ?? null;
            $limit = $_GET['limit'] ?? null;
            $orders = $order->show(
                null, null, $employee_id, null, null, null, null, null, $orderer_location, $limit, $order_create_date
            );         
            if($orders){
                echo json_encode(["status" => 200, "data" => $orders], JSON_UNESCAPED_UNICODE);
            }
            else{
                $response_message = "No orders found";
                $response_status = 404;
                handle_error($response_status, $response_message);
                log_request($pdo, $username, $request_type, $response_status, $apiName, get_request_info(), $response_message);

            }
            break;
        }
        case "order_not_done": {
            $order = new Order($pdo);
            $start_date = $_GET['start_date'] ?? null;
            $end_date = $_GET['end_date'] ?? null;
            $orders = $order->getUsersWithoutOrders(
                isset($start_date) ? $start_date : null,
                isset($end_date) ? $end_date : null,
            );         
            if($orders){
                echo json_encode(["status" => 200, "data" => $orders], JSON_UNESCAPED_UNICODE);
            }
            else{
                $response_message = "No data found";
                $response_status = 404;
                handle_error($response_status, $response_message);
                log_request($pdo, $username, $request_type, $response_status, $apiName, get_request_info(), $response_message);

            }
            break;
        }
        case "last_prev_order":{
            $employee_id = $_GET['employee_id'] ?? null;
            $limit = $_GET['limit'] ?? null;
            $order = new Order($pdo);
            $orders = $order->last_prev_order(
                $employee_id ?: null, 
                $limit ?: null
            );
            if($orders){
                echo json_encode(["status" => 200, "data" => $orders], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No orders found");
                log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), "No orders found");
            }
            break;
        }
        case "individual_orders":{
            $employee_id = $_GET['employee_id'] ?? null;
            $for_date = $_GET['for_date'] ?? null;
            if(!$for_date) $for_date = date('Y-m-d');
            $order = new Order($pdo);
            $orders = $order->individual_orders($employee_id, $for_date);
            if($orders){
                echo json_encode(["status" => 200, "data" => $orders], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No orders found");
                log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), "No orders found");
            }
            break;
        }
        case "bulk_order_create":{
            $orders = $_GET['orders'] ?? null;
            $employee_id = $_GET['employee_id'] ?? null;
            $orderer_email = $_GET['orderer_email'] ?? null;
        
            if (empty($orders) || empty($employee_id) || empty($orderer_email)) {
                $string = "Missing required parameters: ";
                if (empty($orders)){
                    $string .= 'orders, ';
                }
                if (empty($employee_id)){
                    $string .= 'employee_id, ';
                }
                if (empty($orderer_email)){
                    $string .= 'orderer_email';
                }
                handle_error(400, $string);
                exit;
            }
        
            $orders = json_decode($orders, true);
            if (!is_array($orders)) {
                handle_error(400, "Invalid order data format");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Invalid order data format");
                exit;
            }
        
            $order = new Order($pdo);
            $order_ids = [];
        
            foreach ($orders as $orderData) {
                $item_id = $orderData['item_id'] ?? null;
                $orderer_location = $orderData['location'] ?? null;
                $for_date = $orderData['order_date'] ?? null;
                if ($for_date) {
                    $dateTime = DateTime::createFromFormat('d-m-Y', $for_date);
                    if ($dateTime) {
                        $for_date = $dateTime->format('Y-m-d');
                    }
                }
                if (empty($item_id) || empty($orderer_location) || empty($for_date)) {
                    continue; // Skip invalid orders
                }
        
                $order_json_response = $order->pre_order($item_id, $employee_id, $orderer_email, $orderer_location, $for_date);
                $order_response = json_decode($order_json_response, true);
        
                if ($order_response['status'] == 'success') {
                    $order_ids[] = $order_response['code']; // Store order ID
                }
            }
        
            if (!empty($order_ids)) {
                echo json_encode(["status" => 200, "message" => "Bulk orders created successfully", "order_ids" => $order_ids], JSON_UNESCAPED_UNICODE);
            } else {
                handle_error(400, "No orders were successfully processed");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "No orders were successfully processed");
            }
            break;
        }
        case "pre_order_show":{
            $order = new Order($pdo);
            $start_date = $_GET['start_date'] ?? null;
            $end_date = $_GET['end_date'] ?? null;
            $employee_id = $_GET['employee_id'] ?? null;
            $order_id = $_GET['order_id'] ?? null;
            $cancel_status = $_GET['cancel_status'] ?? null;
            $order_status = $_GET['order_status'] ?? null;
            $for_date = $_GET['for_date'] ?? null;
            $orders = $order->pre_order_show(
                $start_date, 
                $end_date, 
                $employee_id, 
                $order_id, 
                $cancel_status, 
                $order_status,
                $for_date
            );            
            if($orders){
                echo json_encode(["status" => 200, "data" => $orders], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No orders found");
                log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), "No orders found");
            }
            break;
        }
        case "pre_order_cancel":{
            $order = new Order($pdo);
            $employee_id = $_GET['employee_id'] ?? null;
            $order_id = $_GET['order_id'] ?? null;
            $cancelled_by = $_GET['cancelled_by'] ?? null;
            $cancelled_reason = $_GET['cancelled_reason'] ?? null;
            $for_date = $_GET['for_date'] ?? date('Y-m-d');

            $orders = $order->pre_order_cancel(
            $employee_id ?: null, 
            $order_id ?: null,
            $cancelled_by ?: null,
            $cancelled_reason ?: null,
            $for_date ?: null
            );            
            if($orders){
                echo json_encode(["status" => 200, "data" => $orders], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No orders found");
                log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), "No orders found");
            }
            break;
        }
        case "order_delivered":{
            $order_id = $_GET['order_id'] ?? null;
            $delivered_by = $_GET['delivered_by'] ?? null;
            if ($order_id && $delivered_by) {
                $order = new Order($pdo);
                $order_json_response = $order->delivery($order_id, $delivered_by);
                $order_response = json_decode($order_json_response, true);
                if($order_response['status'] == 'success'){
                    echo json_encode(["status" => 200, "message" => "Order delivered successfully", "order_id" => $order_id], JSON_UNESCAPED_UNICODE);
                }
                elseif($order_response['status'] == 'failed'){
                    $error = $order_response['code'];
                    handle_error(404, $error);
                    log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), $error);

                }
            } else {
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "bulk_order_delivered":{
            $order_id = $_GET['order_id'] ?? null;
            if ($order_id) {
                $order = new Order($pdo);
                $order_json_response = $order->bulk_delivery($order_id);
                $order_response = json_decode($order_json_response, true);
                if($order_response['status'] == 'success'){
                    echo json_encode(["status" => 200, "message" => "Order delivered successfully", "order_id" => $order_id], JSON_UNESCAPED_UNICODE);
                }
                elseif($order_response['status'] == 'failed'){
                    $error = $order_response['code'];
                    handle_error(404, $error);
                    log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), $error);

                }
            } else {
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "item_create":{
            $item_name = $_GET['name'] ?? null;
            $created_by = $_GET['created_by'] ?? null;
            $item = new Item($pdo);
            $item_response = $item->add($item_name, $created_by);
            if($item_response){
                echo json_encode(["status" => 200, "message" => "Item created successfully"], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "failed");
                log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), "failed");

            }
            break;
        }
        case "item_name_update":{
            $decodedGET = decodeWebRequestArray($_GET);
            $item_id = $decodedGET['item_id']?? null;
            $name = $decodedGET['name']?? null;
            $updated_by = $decodedGET['updated_by']?? null;
            $vendor = new Item($pdo);
            $response = $vendor->update($item_id, $name, $updated_by);
            if($response){
                echo json_encode(["status" => 200, "message" => "updated"], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(400, "Failed to update vendor name");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Failed to update vendor name");

            }
            break;
        }
        case "item_list": {
            $day = $_GET['day'] ?? null;
            $location = $_GET['location'] ?? null;
            $item = new Item($pdo);
            $items = $item->listAll($day, $location);
            if($items){
                echo json_encode(["status" => 200, "data" => $items], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No items found");
                log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), "No items found");

            }
            break;
        }
        case "item_all_list":{
            $item = new Item($pdo);
            $items = $item->list_all();
            if($items){
                echo json_encode(["status" => 200, "data" => $items], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No items found");
                log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), "No items found");

            }
            break;
        }
        case "item_deactivate":{
            $item_id = $_GET['item_id'] ?? null;
            $updated_by = $_GET['updated_by'] ?? null;
            if($item_id){
                $item = new Item($pdo);
                $item_json_response = $item->deactivate($item_id, $updated_by);
                if($item_json_response){
                    echo json_encode(["status" => 200, "message" => "Item deactivated successfully", "item_id" => $item_id], JSON_UNESCAPED_UNICODE);
                }
                else{
                    $error = "failed";
                    handle_error(404, $error);
                    log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), $error);

                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                
            }
            break;
        }
        case "item_activate": {
            $item_id = $_GET['item_id'] ?? null;
            $updated_by = $_GET['updated_by'] ?? null;
            if($item_id){
                $item = new Item($pdo);
                $item_json_response = $item->activate($item_id, $updated_by);
                $item_response = json_decode($item_json_response, true);
                if($item_response['status'] == 'success'){
                    echo json_encode(["status" => 200, "message" => "Item activated successfully", "item_id" => $item_id], JSON_UNESCAPED_UNICODE);
                }
                else{
                    $error = $item_response['message'];
                    handle_error(404, $error);
                    log_request($pdo, $username, $request_type, 404, $apiName, get_request_info(), $error);

                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "employee_info":{
            $employee_id = $_GET['employee_id'] ?? null;
            if($employee_id){
                $employee = new Employee();
                $employee_info = $employee->getEmployeeInfo($employee_id);
                $employee_info = json_decode($employee_info, true);
                if($employee_info){
                    echo json_encode(["status" => 200, "data" => $employee_info], JSON_UNESCAPED_UNICODE);
                }
                else{
                    handle_error(404, "Employee not found");
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "employee_info_by_email":{
            $email = $_GET['email'] ?? null;
            $email = strtolower($email);
            if($email){
                $employee = new Employee();
                $employee_info = $employee->getEmployeeInfoByEmail($email);
                $employee_info = json_decode($employee_info, true);
                if($employee_info){
                    echo json_encode(["status" => 200, "data" => $employee_info], JSON_UNESCAPED_UNICODE);
                }
                else{
                    handle_error(404, "Employee not found");
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "user_info":{
            $field = $_GET['field'] ?? null;
            $value = $_GET['value'] ?? null;
            if($field && $value){
                $employee = new Employee();
                $employee_info = $employee->get_user_info($pdo, $field, $value);
                if($employee_info){
                    echo json_encode(["status" => 200, "data" => $employee_info], JSON_UNESCAPED_UNICODE);
                }
                else{
                    handle_error(404, "Employee not found");
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "user_insert":{
            $decodedGET = decodeWebRequestArray($_GET);
            $name = $decodedGET['name'] ?? null;
            $email = $decodedGET['email'] ?? null;
            $des = $decodedGET['des'] ?? null;
            $dept = $decodedGET['dept'] ?? null;
            $emp_id = $decodedGET['emp_id'] ?? null;
            $one_id = $decodedGET['one_id'] ?? null;
            $employee = new Employee();
            $response = $employee->insert_user_info($pdo, $emp_id, $name, $email, $one_id, $des, $dept);
            if($response){
                echo $response;
            }
            else{
                handle_error(400, "Failed to insert employee");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "employee_locations":{
            $employee = new Employee();
            $locations = $employee->locations($pdo);
            if($locations){
                echo json_encode(["status" => 200, "data" => $locations], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No locations found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "notification_timing":{
            $alert_type = $_GET["alert_type"] ?? NULL;
            $employee = new Employee();
            $timings = $employee->warning_notification($pdo, $alert_type);
            if($timings){
                echo json_encode(["status" => 200, "data" => $timings], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No notification timing found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "per_day_order":{
            $start_date = $_GET['start_date'] ?? null;
            $end_date = $_GET['end_date'] ?? null;
            $location = $_GET['location'] ?? null;
            if($start_date && $end_date){
                $order = new Order($pdo);
                $orders = $order->per_day_order($start_date, $end_date, $location ?? null);
                if($orders){
                    echo json_encode(["status" => 200, "data" => $orders], JSON_UNESCAPED_UNICODE);
                }
                else{
                    handle_error(404, "No orders found for the given date");
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "No orders found for the given date");
                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "order_expiry":{
            $id = $_GET['id'] ?? null;
            if($id){
                $order = new Order($pdo);
                $orders = $order->order_expiry($id);
                if($orders){
                    echo json_encode(["status" => 200, "data" => $orders], JSON_UNESCAPED_UNICODE);
                }
                else{
                    handle_error(404, "No orders found that are about to expire");
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "item_details_by_day": {
            $day = $_GET['day'] ?? null;
            $location = $_GET['location'] ?? null;
            if($day){
                $item = new Item($pdo);
                $item_info = $item->get_item_details($day, $location);
                if($item_info){
                    echo json_encode(["status" => 200, "data" => $item_info], JSON_UNESCAPED_UNICODE);
                }
                else{
                    handle_error(404, "Item not found");
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "vendor_list":{
            $vendor = new vendor($pdo);
            $vendors = $vendor->vendor_list();
            if($vendors){
                echo json_encode(["status" => 200, "data" => $vendors], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No vendors found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "vendor_all_list":{
            $vendor = new vendor($pdo);
            $vendors = $vendor->vendor_all_list();
            if($vendors){
                echo json_encode(["status" => 200, "data" => $vendors], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No vendors found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "vendor_create":{
            $decodedGET = decodeWebRequestArray($_GET);
            $name = $decodedGET['name']?? null;
            $added_by = $decodedGET['added_by']?? null;
            $vendor = new vendor($pdo);
            $response = $vendor->add($name, $added_by);
            if($response){
                echo json_encode(["status" => 200, "message" => "created"], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(400, "Failed to create vendor");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "item_vendor_day_create":{
            $decodedGET = decodeWebRequestArray($_GET);
            $vendor_id = $decodedGET['vendor_id']?? null;
            $item_id = $decodedGET['item_id']?? null;
            $day = $decodedGET['day']?? null;
            $location = $decodedGET['location']?? null;
            $created_by = $decodedGET['created_by']?? null;
            if(!$vendor_id || !$item_id || !$day || !$created_by){
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                break;
            }
            $vendor = new vendor($pdo);
            $vci = $vendor->item_vendor_day_create($vendor_id, $item_id, $day, $location, $created_by);
            if($vci){
                $vcii = json_decode($vci, true);
                if($vcii['status'] == 'error'){
                    handle_error(400, $vcii['message']);
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), $vcii['message']);
                    break;
                }
                else{
                    echo json_encode(["status" => 200, "message" => "created"], JSON_UNESCAPED_UNICODE);
                }
            }
            else{
                handle_error(400, "Failed to create vendor item");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "item_vendor_day_update":{
            $decodedGET = decodeWebRequestArray($_GET);
            $booking_id = $decodedGET['booking_id']?? null;
            $vendor_id = $decodedGET['vendor_id']?? null;
            $item_id = $decodedGET['item_id']?? null;
            $day = $decodedGET['day']?? null;
            $location = $decodedGET['location']?? null;
            $updated_by = $decodedGET['updated_by']?? null;

            if(!$vendor_id || !$item_id || !$day || !$updated_by){
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                break;
            }
            $vendor = new vendor($pdo);
            $vci = $vendor->item_vendor_day_update($booking_id, $vendor_id, $item_id, $day, $location, $updated_by);
            if($vci){
                echo json_encode(["status" => 200, "message" => "updated"], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(400, "Failed to update vendor item");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "item_vendor_day_deactive":{
            $decodedGET = decodeWebRequestArray($_GET);
            $booking_id = $decodedGET['booking_id']?? null;
            $vendor_id = $decodedGET['vendor_id']?? null;
            $item_id = $decodedGET['item_id']?? null;
            $day = $decodedGET['day']?? null;
            $updated_by = $decodedGET['updated_by']?? null;

            if(!$vendor_id || !$item_id || !$day || !$updated_by){
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                break;
            }
            $vendor = new vendor($pdo);
            $vci = $vendor->item_vendor_day_deactive($booking_id, $vendor_id, $item_id, $day, $updated_by);
            if($vci){
                echo json_encode(["status" => 200, "message" => "updated"], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(400, "Failed to update vendor item");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "vendor_name_update":{
            $decodedGET = decodeWebRequestArray($_GET);
            $vendor_id = $decodedGET['vendor_id']?? null;
            $name = $decodedGET['name']?? null;
            $updated_by = $decodedGET['updated_by']?? null;
            $vendor = new vendor($pdo);
            $response = $vendor->update($vendor_id, $name, $updated_by);
            if($response){
                echo json_encode(["status" => 200, "message" => "updated"], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(400, "Failed to update vendor name");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "vendor_deactivate":{
            $decodedGET = decodeWebRequestArray($_GET);
            $vendor_id = $decodedGET['vendor_id']?? null;
            $updated_by = $decodedGET['updated_by']?? null;
            $vendor = new vendor($pdo);
            $response = $vendor->deactivate($vendor_id, $updated_by);
            if($response){
                echo json_encode(["status" => 200, "message" => "deactivated"], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(400, "Failed to deactivate vendor");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "vendor_activate":{
            $decodedGET = decodeWebRequestArray($_GET);
            $vendor_id = $decodedGET['vendor_id']?? null;
            $updated_by = $decodedGET['updated_by']?? null;
            $vendor = new vendor($pdo);
            $response = $vendor->activate($vendor_id, $updated_by);
            if($response){
                    echo json_encode(["status" => 200, "message" => "activated"], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(400, "Failed to activate vendor");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "item_vendor_list":{
            $vendor = new vendor($pdo);
            $item_vendors = $vendor->vendor_item_list_all();
            if($item_vendors){
                echo json_encode(["status" => 200, "data" => $item_vendors], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No item vendors found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "item_vendor_list_new":{
            $decodedGET = decodeWebRequestArray($_GET);
            $location = $decodedGET['location'] ?? null;
            $vendor = new vendor($pdo);
            $item_vendors = $vendor->vendor_item_list_all_new($location);
            if($item_vendors){
                echo json_encode(["status" => 200, "data" => $item_vendors], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No item vendors found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
      
        case "item_vendor_create": {
            $decodedGET = decodeWebRequestArray($_GET);
            $vendor_id = $decodedGET['vendor_id'] ?? null;
            $item_name = $decodedGET['item_name'] ?? null;
            $item_details = $decodedGET['item_details'] ?? null;
            $item_price = $decodedGET['item_price'] ?? null;
            $created_by = $decodedGET['created_by'] ?? null;
            $item_pic_path = $decodedGET['item_pic_path'] ?? null;
        
            if (!$item_pic_path || !$item_name || !$item_price || !$created_by || !$vendor_id || !$item_details) {
                $response_message = "Missing parameters";
                $response_code = "400";
                handle_error($response_code, $response_message);
                log_request($pdo, $username, "GET", 400, $apiName, get_request_info(), "Missing parameters");
                break;
            }
        
            $vendor = new vendor($pdo);
            $response = $vendor->vendor_item_add($vendor_id, $item_name, $item_details, $item_price, $item_pic_path, $created_by);
        
            if ($response) {
                echo json_encode(["status" => 200, "message" => "created"], JSON_UNESCAPED_UNICODE);
            } else {
                handle_error(400, "Vendor item creation failed");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Vendor item creation failed");
            }
            break;
        }
        
        case "item_vendor_all_update": {
            $decodedGET = decodeWebRequestArray($_GET);
            $item_id = $decodedGET['item_id'] ?? null;
            $item_name = $decodedGET['item_name'] ?? null; 
            $item_details = $decodedGET['item_details'] ?? null;
            $item_price = $decodedGET['item_price'] ?? null;
            $item_pic_path = $decodedGET['item_pic_path'] ?? null;
            $updated_by = $decodedGET['updated_by'] ?? null;
        
            if (!$item_pic_path || !$item_id || !$item_name || !$updated_by || !$item_details || !$item_price) {
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                break;
            }
        
            $vendor = new vendor($pdo);
            $response = $vendor->vendor_item_update_details($item_id, $item_name, $item_details, $item_price, $item_pic_path, $updated_by);
        
            if ($response) {
                echo json_encode(["status" => 200, "message" => "updated"], JSON_UNESCAPED_UNICODE);
            } else {
                handle_error(400, "Vendor item update failed");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Vendor item update failed");
            }
            break;
        }
        
        case "pre_order_employee_id_today":{
            $employee = new Employee();
            $employee_id = $employee->pre_order_employee_id_today($pdo);
            if($employee_id){
                echo json_encode(["status" => 200, "data" => $employee_id], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No employee found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "employee_notification_data":{
            $decodedGET = decodeWebRequestArray($_GET);
            $employee_id = $decodedGET['employee_id']?? null;
            $employee = new Employee();
            $response = $employee->notification_data($pdo, $employee_id ?? null);
            if($response){
                echo json_encode(["status" => 200, "data" => $response], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No notification data found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "total_holiday":{
            $decodedGET = decodeWebRequestArray($_GET);
            $year = $decodedGET['year'] ?? date('Y');
            $month = $decodedGET['month'] ?? null;
            $employee = new Employee();
            $response = $employee->total_holiday($pdo, $year, $month);
            if($response){
                echo json_encode(["status" => 200, "data" => $response], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No holiday data found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "is_holiday":{
            $decodedGET = decodeWebRequestArray($_GET);
            $year = $decodedGET['year'] ?? date('Y');
            $date = $decodedGET['date'] ?? date('Y-m-d');
            $employee = new Employee();
            $response = $employee->is_holiday($pdo, $year, $date);
            if($response){
                echo json_encode(["status" => 200, "data" => $response], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No holiday data found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "create_holiday":{
            $decodedGET = decodeWebRequestArray($_GET);
            $year = $decodedGET['year'] ?? date('Y');
            $month = $decodedGET['month'] ?? date('l');
            $date = $decodedGET['date'] ?? date('Y-m-d');
            $holiday_title = $decodedGET['holiday_title'] ?? null;
            $employee = new Employee();
            $response = $employee->create_holiday($pdo, $year, $month, $date, $holiday_title);
            if($response){
                $resp = json_decode($response, true);
                if($resp['status'] == 'error'){
                    handle_error(400, $resp['message']);
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), $resp['message']);
                    break;
                }
                else{
                    echo json_encode(["status" => 200, "data" => $resp['message']], JSON_UNESCAPED_UNICODE);
                }
            }
            else{
                handle_error(404, "No holiday data found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;            
        }
        case "edit_holiday":{
            $decodedGET = decodeWebRequestArray($_GET);
            $holiday_id = $decodedGET['holiday_id'] ?? null;
            $holiday_title = $decodedGET['holiday_title'] ?? null;
            $employee = new Employee();
            $response = $employee->edit_holiday($pdo, $holiday_id, $holiday_title);
            if($response){
                echo json_encode(["status" => 200, "data" => $response], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No holiday data found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "delete_holiday":{
            $decodedGET = decodeWebRequestArray($_GET);
            $holiday_id = $decodedGET['holiday_id'] ?? null;
            $employee = new Employee();
            $response = $employee->delete_holiday($pdo, $holiday_id);
            if($response){
                echo json_encode(["status" => 200, "data" => $response], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No holiday data found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "is_consumed":{
            $decodedGET = decodeWebRequestArray($_GET);
            $employee_id = $decodedGET['employee_id'] ?? null;
            $date = $decodedGET['date'] ?? null;
            if(!$employee_id || !$date){
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                break;
            }
            $employee = new Employee();
            $response = $employee->is_consumed($pdo, $employee_id, $date);
            if($response){
                echo json_encode(["status" => 200, "data" => $response], JSON_UNESCAPED_UNICODE);
            }
            else{
                handle_error(404, "No Consumption data found");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "vendor_info":{
            $decodedGET = decodeWebRequestArray($_GET);
            $vendor_id = $decodedGET['vendor_id'] ?? null;
            if($vendor_id){
                $vendor = new vendor($pdo);
                $vendor_info = $vendor->get_vendor($vendor_id);
                if($vendor_info){
                    echo json_encode(["status" => 200, "data" => $vendor_info], JSON_UNESCAPED_UNICODE);
                }
                else{
                    handle_error(404, "Vendor not found");
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "employee_set_session_data":{
            $decodedGET = decodeWebRequestArray($_GET);
            $emp_id = $decodedGET['emp_id'] ?? null;
            $emp_ip = $decodedGET['emp_ip'] ?? null;
            $last_login_session_id = $decodedGET['last_login_session_id'] ?? null;
            if($emp_id && $emp_ip && $last_login_session_id){
                $employee = new Employee();
                $response = $employee->set_session_data(
                    $pdo, 
                    $emp_ip, 
                    $emp_id,
                    $last_login_session_id,
                );
                if($response){
                    echo $response; 
                    echo json_encode(["status" => 200, "message" => "Session data set successfully"], JSON_UNESCAPED_UNICODE);
                }
                else{
                    handle_error(404, "Failed to set session data");
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }
        case "employee_update_session_data":{
            $decodedGET = decodeWebRequestArray($_GET);
            $emp_id = $decodedGET['emp_id'] ?? null;
            $emp_ip = $decodedGET['emp_ip'] ?? null;
            if($emp_id && $emp_ip){
                $employee = new Employee();
                $response = $employee->update_session_data(
                    $pdo, 
                    $emp_ip, 
                    $emp_id,
                );
                if($response){
                    echo json_encode(["status" => 200, "message" => "Session data update successfully"], JSON_UNESCAPED_UNICODE);
                }
                else{
                    handle_error(404, "Failed to set session data");
                    log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
                }
            }
            else{
                handle_error(400, "Missing parameters");
                log_request($pdo, $username, $request_type, 400, $apiName, get_request_info(), "Missing parameters");
            }
            break;
        }

        default: {
            echo json_encode(["status" => "error", "message" => "Invalid API endpoint"]);
            break;
        }
        
    }
}
?>
