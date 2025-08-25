<?php
namespace App;
date_default_timezone_set('Asia/Dhaka');
require_once "employee.php";
require_once "item.php";

use App\Employee;
use App\Item;
use Exception;
use PDO;
use DateTimeZone;
use DateTime;

class Order{
    private $pdo;
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }    

    public function per_day_order($start_date, $end_date, $location = NULL) {
        $sql = "SELECT COUNT(o.item_id) AS total_order, 
                       i.id AS item_id, 
                       i.item_name, 
                       i.item_pic,
                       v.name AS vendor_name
                FROM vendor_items i 
                JOIN orders o ON i.id = o.item_id 
                JOIN vendors v ON i.vendor_id = v.id
                WHERE o.for_date BETWEEN :start_date AND :end_date 
                  AND o.cancel_status != '1'";
        
        if ($location !== NULL) {
            $sql .= " AND o.orderer_location = :location";
        }
        $sql .= " GROUP BY i.id, i.item_name, v.name";
    
        $stmt = $this->pdo->prepare($sql);
    
        $params = [
            ':start_date' => $start_date,
            ':end_date'   => $end_date
        ];
        if ($location !== NULL) {
            $params[':location'] = $location;
        }
    
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function pre_order($item_id, $employee_id, $orderer_email, $orderer_location, $for_date, $pre_ordered = '0', $pre_ordered_confirm = '0') {
        $item = new Item($this->pdo);
        $item_check = $item->check_item($item_id);
    
        if (!$item_check) {
            return json_encode(["status" => "failed", "code" => "item does not exist"], JSON_PRETTY_PRINT);
        }
    
        $employee = new Employee();
        $employee_info = $employee->getEmployeeInfo($employee_id);
    
        if (empty($employee_info)) {
            return json_encode(["status" => "failed", "code" => "payload missing"], JSON_PRETTY_PRINT);
        }
    
        $employee_info = json_decode($employee_info, true);
        $employee_name = $employee_info['employee_name'];
        $employee_dept = $employee_info['employee_dept'];
        $unique_string = $employee_name . $employee_dept;
        $unique_id = $this->id_generate($unique_string);
        $current_date_time = date('Y-m-d H:i:s');
        $pre_ordered = '1';
        $pre_ordered_confirm = '0';
    
        $dateTime = DateTime::createFromFormat('d-m-Y', $for_date);
        if ($dateTime) {
            $for_date = $dateTime->format('Y-m-d');
        }
    
        try {

            $query = "DELETE FROM pre_orders WHERE for_date = :for_date AND orderer_id = :employee_id AND cancel_status = '0'";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([
                ':for_date' => $for_date,
                ':employee_id' => $employee_id
            ]);
    
            $query = "SELECT COUNT(*) as cs FROM orders WHERE orderer_id = :employee_id AND for_date = :for_date AND cancel_status = '0'";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([
                ':employee_id' => $employee_id,
                ':for_date' => $for_date
            ]);
            $result = $stmt->fetch();
    
            if ($result['cs'] > 0) {

                $query = "UPDATE orders SET orderer_location = :orderer_location, item_id = :item_id, update_date_time = :update_date_time 
                          WHERE orderer_id = :employee_id AND for_date = :for_date AND cancel_status = '0'";
                $stmt = $this->pdo->prepare($query);
                $stmt->execute([
                    ':orderer_location' => $orderer_location,
                    ':item_id' => $item_id,
                    ':update_date_time' => $current_date_time,
                    ':employee_id' => $employee_id,
                    ':for_date' => $for_date
                ]);
    
                return json_encode(["status" => "success", "code" => ""], JSON_PRETTY_PRINT);
            }
            
            $query = "INSERT INTO pre_orders (unique_id, item_id, pre_ordered, pre_ordered_confirm, for_date, order_date_time, order_status, cancel_status, orderer_id, orderer_name, orderer_dept, orderer_location, orderer_email) 
                      VALUES (:unique_id, :item_id, :pre_ordered, :pre_ordered_confirm, :for_date, :current_date_time, 'pending', '0', :employee_id, :employee_name, :employee_dept, :orderer_location, :orderer_email)";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([
                ':unique_id' => $unique_id,
                ':item_id' => $item_id,
                ':pre_ordered' => $pre_ordered,
                ':pre_ordered_confirm' => $pre_ordered_confirm,
                ':for_date' => $for_date,
                ':current_date_time' => $current_date_time,
                ':employee_id' => $employee_id,
                ':employee_name' => $employee_name,
                ':employee_dept' => $employee_dept,
                ':orderer_location' => $orderer_location,
                ':orderer_email' => $orderer_email
            ]);
    
            return json_encode(["status" => "success", "code" => $unique_id], JSON_PRETTY_PRINT);
        } catch (Exception $e) {
            return json_encode(["status" => "failed", "code" => $e->getMessage()], JSON_PRETTY_PRINT);
        }
    }
    
    public function create($item_id, $vendor_id, $employee_id, $orderer_location, $orderer_email, $for_date = NULL){
        $double_check = $this->duplicate_check($employee_id);
        if(!$double_check){
            $item = new Item($this->pdo);
            $item_check = $item->check_item($item_id);
            if($item_check){
                $employee = new Employee();
                $employee_info = $employee->getEmployeeInfo($employee_id);                        
                if(!empty($employee_info)){
                    $employee_info = json_decode($employee_info, true);
                    $employee_name = $employee_info['employee_name'];
                    $employee_dept = $employee_info['employee_dept'];
                    $unique_string = $employee_name . $employee_dept;
                    if(!$for_date){
                        $for_date = date('Y-m-d', strtotime('+1 day'));
                    }
                    $unique_id = $this->id_generate($unique_string);
                    $current_date_time = date('Y-m-d H:i:s');
                    try{
                        $query = "INSERT INTO orders (unique_id, item_id, vendor_id, for_date, order_date_time, order_status, cancel_status, expiry_status, orderer_id, orderer_name, orderer_dept, orderer_location, orderer_email, delivery_status) 
                                VALUES (:unique_id, :item_id, :vendor_id, :for_date, :current_date_time, 'pending', '0', '0', :employee_id, :employee_name, :employee_dept, :employee_location, :orderer_email, '0')";
                        $stmt = $this->pdo->prepare($query);
                        $stmt->execute([
                            ':unique_id' => $unique_id,
                            ':item_id' => $item_id,
                            ':vendor_id' => $vendor_id,
                            ':for_date' => $for_date,
                            ':current_date_time' => $current_date_time,
                            ':employee_id' => $employee_id,
                            ':employee_name' => $employee_name,
                            ':employee_dept' => $employee_dept,
                            ':employee_location' => $orderer_location,
                            ':orderer_email' => $orderer_email
                        ]);
                        $response = json_encode(["status" => "success", "code" => $unique_id], JSON_PRETTY_PRINT);
                    }
                    catch(Exception $e){
                        $response = json_encode(["status" => "failed", "code" => $e->getMessage()], JSON_PRETTY_PRINT);
                    }
                }
                else{
                    $response = json_encode(["status" => "failed", "code" => "payload missing"], JSON_PRETTY_PRINT);
                }
            }
            else{
                $response = json_encode(["status" => "failed", "code" => "item does not exist"], JSON_PRETTY_PRINT);
            }
        }
        else{
            $response = json_encode(["status" => "failed", "code" => "already ordered for today"], JSON_PRETTY_PRINT);
        }
        return $response;
    }
    public function update($order_id, $value, $update_type) {

        $date = date('Y-m-d');
        $date_time = date('Y-m-d H:i:s');
        $date_next = date('Y-m-d', strtotime('+1 day'));

        if($update_type == 'item' || $update_type == 'location'){
            if($update_type == 'item') $update_column = 'item_id';
            elseif($update_type == 'location') $update_column = 'orderer_location';
            $query = "SELECT $update_column FROM orders WHERE unique_id = :unique_id AND order_status = 'pending' AND DATE(for_date) = :next_date";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([':unique_id' => $order_id,':next_date' => $date_next]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if($result){
                if(strtolower($result[$update_column]) == strtolower($value)){
                    $response = json_encode(["status" => "failed", "code" => "$update_type not changed"], JSON_PRETTY_PRINT);
                }
                else{
                    $will_update = true;
                    if($update_type == 'location'){
                        $employee = new Employee();
                        $location_exist = $employee->location_exist($this->pdo, $value);
                        if(!$location_exist){
                            $response = json_encode(["status" => "failed", "code" => "location invalid"], JSON_PRETTY_PRINT);
                            $will_update = false;
                        }
                    }
                    if($update_type == 'item'){
                        $item = new Item($this->pdo);
                        $item_check = $item->check_item($value);
                        if(!$item_check){
                            $response = json_encode(["status" => "failed", "code" => "item invalid"], JSON_PRETTY_PRINT);
                            $will_update = false;
                        }
                    }
                    if($will_update){
                        try{
                            $query = "UPDATE orders SET $update_column = :value, update_date_time = :current_date WHERE unique_id = :unique_id";
                            $stmt = $this->pdo->prepare($query);
                            $stmt->execute([
                                ':value' => $value,
                                ':unique_id' => $order_id,
                                ':current_date' => $date_time
                            ]);
                            $response = json_encode(["status" => "success", "message" => "Order updated successfully"], JSON_PRETTY_PRINT);
                        }
                        catch(Exception $e){
                            $response = json_encode(["status" => "failed", "code" => $e->getMessage()], JSON_PRETTY_PRINT);
                        }
                    }
                }
            }
            else{
                $response = json_encode(["status" => "failed", "code" => "order not found"], JSON_PRETTY_PRINT);
            }
        }
        else{
            $response = json_encode(["status" => "failed", "code" => "update invalid"], JSON_PRETTY_PRINT);
        }
        return $response;
    }
    public function cancel($order_id, $cancelled_by, $cancelled_reason) {
        $date = (string)date('Y-m-d');
        $date_time = (string)date('Y-m-d H:i:s');
        $query = "SELECT COUNT(*) as cs FROM orders WHERE unique_id = :order_id AND order_status = 'pending' AND DATE(order_date_time) = :current_date";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([':order_id' => $order_id,':current_date' => $date]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if($result){
            $current_time = new DateTime();
            $ten_pm = new DateTime('23:59');
            if ($current_time > $ten_pm) {
                $response = json_encode(["status" => "failed", "code" => "cancel time is over"], JSON_PRETTY_PRINT);
            } else {
                try{
                    $query = "UPDATE orders SET order_status = 'cancelled', cancel_status = '1', cancelled_by = :cancelled_by, cancelled_reason = :cancelled_reason, cancel_date_time = :current_datetime WHERE unique_id = :order_id";
                    $stmt = $this->pdo->prepare($query);
                    $stmt->execute([
                        ':order_id' => $order_id,
                        ':cancelled_reason' => $cancelled_reason,
                        ':cancelled_by' => $cancelled_by,
                        ':current_datetime' => $date_time
                    ]);
                    $response = json_encode(["status" => "success", "message" => "Order Cancelled successfully"], JSON_PRETTY_PRINT);
                }
                catch(Exception $e){
                    $response = json_encode(["status" => "failed", "code" => $e->getMessage()], JSON_PRETTY_PRINT);
                }
            }
        }
        else{
            $response = json_encode(["status" => "failed", "code" => "order not found"], JSON_PRETTY_PRINT);
        }
        return $response;
    }
    public function show($start_date = NULL, $end_date = NULL, $employee_id, $order_id = NULL, $order_status = NULL, $cancel_status = NULL, $expiry_status = NULL, $delivery_status = NULL, $orderer_location = NULL, $limit = NULL, $order_create_date = NULL){

        $query = "SELECT * FROM orders WHERE 1 = 1";
        $params = [];
        if(!empty($start_date) && !empty($end_date)){
            $query .= " AND (DATE(for_date) BETWEEN :start_date AND :end_date)";
            $params[':start_date'] = $start_date;
            $params[':end_date'] = $end_date;
        }
        if(!empty($order_create_date)){
            $query .= " AND DATE(order_date_time) = :order_create_date";
            $params[':order_create_date'] = $order_create_date;
        }
        if(!empty($order_status)){
            $query .= " AND order_status = :order_status";
            $params[':order_status'] = $order_status;
        }
        if($cancel_status !== NULL){
            $query .= " AND cancel_status = :cancel_status";
            $params[':cancel_status'] = $cancel_status;
        }
        if(!empty($expiry_status)){
            $query .= " AND expiry_status = :expiry_status";
            $params[':expiry_status'] = $expiry_status;
        }
        if(!empty($delivery_status)){
            $query .= " AND delivery_status = :delivery_status";
            $params[':delivery_status'] = $delivery_status;
        }
        if(!empty($employee_id)){
            $query .= " AND orderer_id = :employee_id";
            $params[':employee_id'] = $employee_id;
        }
        if(!empty($order_id)){
            $query .= " AND unique_id = :order_id";
            $params[':order_id'] = $order_id;
        }
        if(!empty($orderer_location)){
            $query .= " AND orderer_location = :orderer_location";
            $params[':orderer_location'] = $orderer_location;
        }
        $query .= " ORDER BY id DESC";
        if(!empty($limit)){
            $query .= " LIMIT :limit";
            $params[':limit'] = $limit;
        }
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($orders as &$o) { 
            $item = new Item($this->pdo);
            $vendor = new Vendor($this->pdo);
            $item_info = $item->get_item($o['item_id']);
            $vendor_info = $vendor->get_vendor($o['vendor_id']);
            if ($item_info) {
                $o['item_name'] = $item_info['item_name'];
                $o['item_details'] = $item_info['item_details'];
                $o['item_price'] = $item_info['item_price'];
                $o['item_pic'] = $item_info['item_pic'];
                $o['vendor_name'] = $vendor_info['name'];
            }
        }
        return json_encode(['status' => 'success', 'message' => "fetched", 'data' => $orders], JSON_PRETTY_PRINT);
    }
    public function last_prev_order($employee_id = null, $limit = null){
        $query = "SELECT * FROM orders WHERE order_status = 'delivered'";
        $params = [];
        if($employee_id){
            $query .= " AND orderer_id = :orderer_id";
            $params[':orderer_id'] = $employee_id;
        }
        $query .= " ORDER BY id DESC";
        if($limit){
            $query .= " LIMIT :limit";
            $params[':limit'] = $limit;
        }
        $stmt = $this->pdo->prepare($query);
        $stmt->execute(['orderer_id' => $employee_id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        return json_encode(['status' => 'success', 'message' => "fetched", 'data' => $order], JSON_PRETTY_PRINT);
    }
    public function order_expiry($id){

        $date = (string)date('Y-m-d');
        $date_time = (string)date('Y-m-d H:i:s');
        $query = "SELECT * FROM orders WHERE id = :id";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([':id' => $id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if($order) { 
            try{
                $query = "UPDATE orders SET expiry_status = '1', expiry_date_time = :date_time, 
                order_status = 'expired' WHERE id = :id";
                $stmt = $this->pdo->prepare($query);
                $stmt->execute([
                    ':date_time' => $date_time,
                    ':id' => $id
                ]);
                $response = json_encode(["status" => "success", "message" => "Order expired successfully"], JSON_PRETTY_PRINT);
            }
            catch(Exception $e){
                $response = json_encode(["status" => "failed", "code" => $e->getMessage()], JSON_PRETTY_PRINT);
            }
        }
        else{
            $response = json_encode(["status" => "failed", "code" => "order not found"], JSON_PRETTY_PRINT);
        }
        return $response;
    }
    public function pre_order_show($start_date, $end_date, $employee_id, $order_id = NULL, $cancel_status = '0', $order_status = NULL, $for_date = NULL){

        $query = "SELECT * FROM pre_orders WHERE pre_ordered_confirm = '0'";
        $params = [];
        if(!empty($start_date) && !empty($end_date)){
            $query .= " AND DATE(for_date) BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $start_date;
            $params[':end_date'] = $end_date;
        }
        if(isset($cancel_status)){
            $query .= " AND cancel_status = :cancel_status";
            $params[':cancel_status'] = $cancel_status;
        }
        if(isset($employee_id)){
            $query .= " AND orderer_id = :employee_id";
            $params[':employee_id'] = $employee_id;
        }
        if(isset($order_id)){
            $query .= " AND unique_id = :order_id";
            $params[':order_id'] = $order_id;
        }
        if(isset($order_status)){
            $query .= " AND order_status = :order_status";
            $params[':order_status'] = $order_status;
        }
        if(isset($for_date)){
            $query .= " AND for_date = :for_date";
            $params[':for_date'] = $for_date;
        }
        $query .= " ORDER BY id DESC";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($orders as &$o) { 
            $item = new Item($this->pdo);
            $item_info = $item->get_item($o['item_id']);
            if ($item_info) {
                $o['item_name'] = $item_info['item_name'];
                $o['item_details'] = $item_info['item_details'];
                $o['item_price'] = $item_info['item_price'];
                $o['item_pic'] = $item_info['item_pic'];
            }
        }
        return $orders;
    }
    public function pre_order_cancel($employee_id = NULL, $order_id = NULL, $cancelled_by = NULL, $cancelled_reason = NULL, $for_date = NULL){

        $query = "SELECT * FROM pre_orders WHERE 1 = 1";
        $params = [];

        if(!empty($employee_id)){
            $query .= " AND orderer_id = :employee_id";
            $params[':employee_id'] = $employee_id;
        }
        if(!empty($order_id)){
            $query .= " AND unique_id = :order_id";
            $params[':order_id'] = $order_id;
        }
        if(!empty($for_date)){
            $query .= " AND for_date = :for_date";
            $params[':for_date'] = $for_date;
        }
        $query .= " ORDER BY id DESC LIMIT 1";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        $orders = $stmt->fetch(PDO::FETCH_ASSOC);
        if($orders){
            try{
                $query = "UPDATE pre_orders SET order_status = 'cancelled', cancel_status = '1', cancelled_by = :cancelled_by, cancelled_reason = :cancelled_reason, cancel_date_time = :current_datetime WHERE unique_id = :order_id";
                $stmt = $this->pdo->prepare($query);
                $stmt->execute([
                    ':order_id' => $order_id,
                    ':cancelled_reason' => $cancelled_reason,
                    ':cancelled_by' => $cancelled_by,
                    ':current_datetime' => date('Y-m-d H:i:s')
                ]);
                return json_encode(['status' => 'success', 'message' => "successful"], JSON_PRETTY_PRINT);
            }
            catch(Exception $e){
                return json_encode(['status' => 'failed', 'code' => $e->getMessage()], JSON_PRETTY_PRINT);
            }
        }
        else{
            return json_encode(['status' => 'failed', 'code' => "order not found"], JSON_PRETTY_PRINT);
        }
    }
    public function delivery($order_id, $delivered_by){
        $date = (string)date('Y-m-d');
        $query = "SELECT COUNT(*) as cs FROM orders WHERE unique_id = :order_id AND order_status = 'pending' AND DATE(order_date_time) = :current_date";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([':order_id' => $order_id,':current_date' => $date]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if($result){
            try{
                $query = "UPDATE orders SET order_status = 'delivered', delivery_status = '1', delivery_date_time = :current_date_time, delivered_by = :delivered_by WHERE unique_id = :order_id";
                $stmt = $this->pdo->prepare($query);
                $stmt->execute([':order_id' => $order_id, ':current_date_time' => date('Y-m-d H:i:s'), ':delivered_by' => $delivered_by]);
                return json_encode(['status' => 'success', 'message' => "Order delivered successfully"], JSON_PRETTY_PRINT);
            }
            catch(Exception $e){
                $response = json_encode(["status" => "failed", "code" => $e->getMessage()], JSON_PRETTY_PRINT);
            }
        }
        else{
            $response = json_encode(["status" => "failed", "code" => "order not found"], JSON_PRETTY_PRINT);
        }
        return $response;

    }

    public function bulk_delivery($order_id){
        $query = "UPDATE pre_orders SET pre_ordered_confirm = '1', order_status = 'confirmed' WHERE unique_id = :order_id";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([':order_id' => $order_id]);
        return json_encode(['status' => 'success', 'message' => "Order delivered successfully"], JSON_PRETTY_PRINT);
    }

    public function individual_orders($employee_id, $for_date){
        $yesterday = date('Y-m-d', strtotime($for_date . ' -1 day'));
        $query = "SELECT * FROM orders 
                  WHERE orderer_id = :orderer_id 
                  AND order_status = 'pending' 
                  AND for_date IN (:for_date, :yesterday)";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([
            ':orderer_id' => $employee_id, 
            ':for_date' => $for_date,
            ':yesterday' => $yesterday
        ]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return ['status' => 'success', 'message' => "fetched", 'data' => $orders];
    }
    
    public function duplicate_check($employee_id) {
        $timezone = new DateTimeZone('Asia/Dhaka');
        $date = new DateTime('now', $timezone);
        $current_date = $date->format('Y-m-d');
        $query = "SELECT COUNT(*) as tpo FROM orders WHERE orderer_id = :employee_id AND order_status = 'pending' AND DATE(order_date_time) = :current_date";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([
            ':employee_id' => $employee_id,
            ':current_date' => $current_date,
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['tpo'] > 0;
    }

    function getUsersWithoutOrders($start_date, $end_date) {

        if(empty($start_date)) {
            $start_date = date('Y-m-d');
        }
        if(empty($end_date)) {
            $end_date = date('Y-m-d');
        }
        $sql = "
            SELECT u.employee_id
            FROM users u
            WHERE NOT EXISTS (
                SELECT 1
                FROM orders o
                WHERE o.orderer_id = u.employee_id
                  AND o.for_date BETWEEN :start_date AND :end_date
            )
        ";
    
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':start_date' => $start_date,
            ':end_date'   => $end_date
        ]);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $employee_ids = array_column($result, 'employee_id');
        $data = [
            'employee_ids' => $employee_ids,
            'start_date' => $start_date,
            'end_date' => $end_date
        ];
        return $data;
    }    

    private function id_generate($string) {
        $microtime = microtime(true);
        $hash = md5($microtime . $string);
        $shuffledHash = str_shuffle($hash);
        $uniqueId = substr($shuffledHash, 0, 7);
        return $uniqueId;
    }
}