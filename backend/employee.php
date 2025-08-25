<?php
namespace App;
date_default_timezone_set('Asia/Dhaka');
use DateTime;
use InvalidArgumentException;
use PDOException;
use PDO;
class Employee
{
    private $employeeId;
    private $pdo;

    public function __construct()
    {

    }
    public function insert_user_info($pdo, $emp_id, $name, $email, $one_id, $des, $dept) {
        $active_status = '1';
        $create_date_time = date('Y-m-d H:i:s');
    
        // Check if employee already exists
        $sql = "SELECT email, one_id FROM users WHERE employee_id = :employee_id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':employee_id', $emp_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
        if ($result) {
            $db_email = $result['email'] ?? null;
            $db_one_id = $result['one_id'] ?? null;
    
            // Case 1: If One ID exists but email is empty, update the email
            if (!empty($db_one_id) && empty($db_email) && !empty($email)) {
                $stmt = $pdo->prepare("UPDATE users SET email = :email, name = :name, designation = :des, department = :dept WHERE employee_id = :employee_id");
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':des', $des);
                $stmt->bindParam(':dept', $dept);
                $stmt->bindParam(':employee_id', $emp_id);
                try {
                    $stmt->execute();
                    return json_encode(["status" => 200, "message" => "Employee email updated successfully"]);
                } catch (PDOException $e) {
                    return json_encode(["status" => 500, "message" => $e->getMessage()]);
                }
            }
    
            // Case 2: If email exists but One ID is empty, update One ID
            if (!empty($db_email) && empty($db_one_id) && !empty($one_id)) {
                $stmt = $pdo->prepare("UPDATE users SET one_id = :one_id, name = :name, designation = :des, department = :dept WHERE employee_id = :employee_id");
                $stmt->bindParam(':one_id', $one_id);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':des', $des);
                $stmt->bindParam(':dept', $dept);
                $stmt->bindParam(':employee_id', $emp_id);
                try {
                    $stmt->execute();
                    return json_encode(["status" => 200, "message" => "Employee One ID updated successfully"]);
                } catch (PDOException $e) {
                    return json_encode(["status" => 500, "message" => $e->getMessage()]);
                }
            }
    
            // Case 3: If both email and One ID exist, just update the name, des, and dept
            if (!empty($db_email) && !empty($db_one_id)) {
                $stmt = $pdo->prepare("UPDATE users SET name = :name, designation = :des, department = :dept WHERE employee_id = :employee_id");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':des', $des);
                $stmt->bindParam(':dept', $dept);
                $stmt->bindParam(':employee_id', $emp_id);
                try {
                    $stmt->execute();
                    return json_encode(["status" => 200, "message" => "Employee info updated successfully"]);
                } catch (PDOException $e) {
                    return json_encode(["status" => 500, "message" => $e->getMessage()]);
                }
            }
        } else {
            // Case 4: Employee does not exist, insert new entry
            // if (!empty($one_id)) {
                
            // } else {
            //     return json_encode(["status" => 400, "message" => "Cannot register without a One ID"]);
            // }
            $sql = "INSERT INTO users (employee_id, name, email, one_id, designation, department, create_date_time, is_active) 
                        VALUES (:employee_id, :name, :email, :one_id, :des, :dept, :create_date_time, :active_status)";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':employee_id', $emp_id);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':one_id', $one_id);
            $stmt->bindParam(':des', $des);
            $stmt->bindParam(':dept', $dept);
            $stmt->bindParam(':create_date_time', $create_date_time);
            $stmt->bindParam(':active_status', $active_status);
            try {
                $stmt->execute();
                return json_encode(["status" => 200, "message" => "Employee registered successfully"]);
            } catch (PDOException $e) {
                return json_encode(["status" => 500, "message" => $e->getMessage()]);
            }
        }
    }    
    public function get_user_info($pdo, $field, $value){
        $this->pdo = $pdo;
        $allowed_fields = ['employee_id', 'name', 'email', 'one_id'];
        if (!in_array($field, $allowed_fields)) {
            throw new InvalidArgumentException("Invalid field: $field");
        }
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE $field = :value");
        $stmt->execute(['value' => $value]);
        return $stmt->fetch();
    }
    public function getEmployeeInfo($employeeId)
    {
        $this->employeeId = $employeeId;
        $url = "https://batcanteen.com/bat_x/ghsync/api_check_local.php?user_id=" . $this->employeeId;
        $response = file_get_contents($url);
        $responseData = json_decode($response, true);
        return ($responseData) ? $this->processLocalData($responseData) : $this->fetchExternalData($employeeId);
    }
    public function getEmployeeInfobyEmail($employeeEmail){
        $url = "https://batcanteen.com/bat_x/ghsync/api_check_local_email.php?user_email=" . urlencode($employeeEmail);
        $response = file_get_contents($url);
        $responseData = json_decode($response, true);
        return ($responseData) ? $this->processLocalData($responseData) : $this->fetchExternalData($employeeEmail);
    }    
    public function warning_notification($pdo, $alert_type = NULL){
        $this->pdo = $pdo;
        $sql = "SELECT * FROM `notification_timings` WHERE 1 = 1";
        $params = [];

        if($alert_type){
            $sql.= " AND alert_type = :alert_type";
            $params['alert_type'] = $alert_type;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $notif = $stmt->fetchAll();
        $alerts = array();
        foreach ($notif as $notification) {
            $alert = array();
            $alert['alert_type'] = $notification['alert_type'];
            $alert['send_type'] = $notification['send_type'];
            $alert['timing'] = $notification['timing'];
            $alert['title'] = $notification['notif_title'];
            $alert['icon'] = $notification['notif_icon'];
            $alert['description'] = $notification['notif_des'];
            $alerts[] = $alert;
        }
        return $alerts;
    }
    public function locations($pdo){
        $this->pdo = $pdo;
        $sql = "SELECT * FROM `locations` ORDER BY `id` ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetchAll();
        return $result;
    }
    public function location_exist($pdo, $location_name){
        $this->pdo = $pdo;
        $sql = "SELECT COUNT(*) as cs FROM `locations` WHERE location = '$location_name'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['cs'];
    }
    public function pre_order_employee_id_today($pdo){
        $this->pdo = $pdo;
        $currentDate = date('Y-m-d');
        $stmt = $this->pdo->prepare("SELECT orderer_id FROM pre_orders WHERE DATE(for_date) = :current_date AND cancel_status = '0' AND pre_ordered_confirm = '0'");
        $stmt->bindParam(':current_date', $currentDate);
        $stmt->execute();
        $result = $stmt->fetchAll();
        return $result;
    }
    public function notification_data($pdo, $employee_id = null){
        $this->employeeId = $employee_id;
        $this->pdo = $pdo;
        $params = array();
        $stmt = "SELECT emp_id, endpoint, p256dh,auth FROM push_subscriptions WHERE 1 = 1";
        if($employee_id){
            $stmt.= " AND emp_id = :employee_id";
            $params['employee_id'] = $employee_id;
        }
        $stmt = $this->pdo->prepare($stmt);
        $stmt->execute($params);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }
    public function total_holiday($pdo, $year = null, $month = null){
        $this->pdo = $pdo;
        $params = array();
        $stmt = "SELECT id, title, date FROM `office_holiday` WHERE 1 = 1";
        if($year){
            $stmt.= " AND year = :year";
            $params['year'] = $year;
        }
        if($month){
            $stmt.= " AND month = :month";
            $params['month'] = $month;
        }
        $stmt.= " ORDER BY date ASC";
        $stmt = $this->pdo->prepare($stmt);
        $stmt->execute($params);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }
    public function is_holiday($pdo, $year, $date){
        $this->pdo = $pdo;
        $params = array();
        $stmt = "SELECT COUNT(*) as flag FROM `office_holiday` WHERE 1 = 1";
        if($year){
            $stmt.= " AND year = :year";
            $params['year'] = $year;
        }
        if($date){
            $stmt.= " AND date = :date";
            $params['date'] = $date;
        }
        $stmt = $this->pdo->prepare($stmt);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $flag = ($result['flag'] == 1) ? true : false;
        $data = [
            'year' => $year,
            'date' => $date,
            'is_holiday' => $flag
        ];
        return $data;
    }
    public function is_consumed($pdo, $employee_id, $date){
        $this->pdo = $pdo;
        $sql = "SELECT COUNT(*) as flag FROM `orders` 
                WHERE (order_status = 'pending' OR order_status = 'delivered' OR delivery_status = '1') 
                AND orderer_id = :employee_id 
                AND for_date = :date";
    
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':employee_id' => $employee_id,
            ':date' => $date
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return ($result['flag'] == 1) ? true : false;
    }
    public function create_holiday($pdo, $year, $month, $date, $title){
        
        $this->pdo = $pdo;

        $sql = "SELECT COUNT(*) as cs FROM `office_holiday` WHERE year = :year AND month = :month AND date = :date";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':year' => $year,
            ':month' => $month,
            ':date' => $date
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result['cs'] > 0) {
            return json_encode(["status" => "error", "message" => "Holiday already exists for this date"]);
        }

        $params = array();
        $create_date_time = date('Y-m-d H:i:s');
        $stmt = "INSERT INTO `office_holiday` (year, month, date, title, add_date_time) VALUES (:year, :month, :date, :title, :add_date_time)";
        $params['year'] = $year;
        $params['month'] = $month;
        $params['date'] = $date;
        $params['title'] = $title;
        $params['add_date_time'] = $create_date_time;
        $stmt = $this->pdo->prepare($stmt);
        try {
            if ($stmt->execute($params)) {
                return json_encode(["status" => "success", "message" => "Holiday created successfully"]);
            } else {
                return json_encode(["status" => "error", "message" => "Failed to create holiday"]);
            }
        } catch (PDOException $e) {
            return json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    }
    public function edit_holiday($pdo, $holiday_id, $title){
        $this->pdo = $pdo;
        $params = array();
        $create_date_time = date('Y-m-d H:i:s');
        $stmt = "UPDATE `office_holiday` SET title = :title, update_date_time = :update_date_time WHERE id = :holiday_id";
        $params['holiday_id'] = $holiday_id;
        $params['title'] = $title;
        $params['update_date_time'] = $create_date_time;
        $stmt = $this->pdo->prepare($stmt);
        try {
            if ($stmt->execute($params)) {
                return true;
            } else {
                return false;
            }
        } catch (PDOException $e) {
            return false;
        }
    }
    public function delete_holiday($pdo, $holiday_id){
        $this->pdo = $pdo;
        $params = array();
        $stmt = "DELETE FROM `office_holiday` WHERE id = :holiday_id";
        $params['holiday_id'] = $holiday_id;
        $stmt = $this->pdo->prepare($stmt);
        try {
            if ($stmt->execute($params)) {
                return true;
            } else {
                return false;
            }
        } catch (PDOException $e) {
            return false;
        }
    }

    public function set_session_data($pdo, $emp_ip, $emp_id, $last_login_session_id) {
        $this->pdo = $pdo;
        $created_at = date('Y-m-d H:i:s');

        $check_sql = "SELECT COUNT(*) as cs FROM `user_sessions` WHERE emp_id = :emp_id";
        $check_stmt = $this->pdo->prepare($check_sql);
        $check_stmt->execute([':emp_id' => $emp_id]);
        $result = $check_stmt->fetch();

        if ($result['cs'] > 0) {
            $sql = "UPDATE `user_sessions` 
                    SET emp_ip = :emp_ip, logged_in = 'yes', last_login_time = :created_at, 
                        last_login_session_id = :last_login_session_id, updated_at = :updated_at
                    WHERE emp_id = :emp_id";
            $params = [
                ':emp_ip' => $emp_ip,
                ':created_at' => $created_at,
                ':updated_at' => $created_at,
                ':last_login_session_id' => $last_login_session_id,
                ':emp_id' => $emp_id
            ];
        } else {
            $sql = "INSERT INTO `user_sessions` 
            (emp_ip, emp_id, logged_in, last_login_time, last_logout_time, last_login_session_id, expires_at, created_at, updated_at) 
            VALUES (:emp_ip, :emp_id, 'yes', :created_at, :last_logout_time, :last_login_session_id, :expires_at, :created_at, :updated_at)";
            $params = [
                ':emp_ip' => $emp_ip,
                ':emp_id' => $emp_id,
                ':created_at' => $created_at,
                ':last_login_session_id' => $last_login_session_id,
                ':updated_at' => $created_at,
                ':last_logout_time' => null,
                ':expires_at' => null
            ];
        }
        $stmt = $this->pdo->prepare($sql);
        try {
            $stmt->execute($params);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function update_session_data($pdo, $emp_ip, $emp_id){

        $this->pdo = $pdo;
        $created_at = date('Y-m-d H:i:s');
        $sql = "UPDATE `user_sessions` SET last_login_session_id = NULL, logged_in = 'no', last_logout_time = :created_at, emp_ip = :emp_ip, updated_at = :updated_at WHERE emp_id = :emp_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':emp_ip', $emp_ip);
        $stmt->bindParam(':emp_id', $emp_id);
        $stmt->bindParam(':created_at', $created_at);
        $stmt->bindParam(':updated_at', $created_at);
        try {
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    private function processLocalData($data)
    {
        if ($data['expired'] === "false") {
            $startDateTime = new DateTime($data['start_datetime']);
            $endDateTime = new DateTime($data['expiry_datetime']);
            $currentDateTime = new DateTime("now");
            if ($currentDateTime >= $startDateTime && $currentDateTime <= $endDateTime) {
                return json_encode([
                    'employee_no' => $data['EMP_NO'],
                    'employee_name' => $data['EMPLOYEE_NAME'],
                    'employee_dept' => $data['DEPARTMENT'],
                    'employee_des' => $data['DESIGNATION'],   
                    'employee_expiration_status' => $data['expired'],
                ], JSON_UNESCAPED_UNICODE);
            }
        }
        return false;
    }
    private function fetchExternalData($employeeId)
    {
        $this->employeeId = $employeeId;
        $url = "https://batcanteen.com/bat_x/ghsync/api_check.php?user_id=" . $this->employeeId;
        $response = file_get_contents($url);
        $responseData = json_decode($response, true);
        if (isset($responseData['Response']['code'])) {
            $responseCode = $responseData['Response']['code'];
            $responseMessage = strtolower($responseData['Response']['message']);

            if ($responseCode == '201' || $responseMessage == 'user can not be found with id') {
                return false;
            } elseif ($responseCode == '0' && $responseMessage == 'success') {
                return $this->processExternalData($responseData['User']);
            }
        }
        return false;
    }
    private function processExternalData($userData)
    {
        $startDateTime = new DateTime($userData['start_datetime']);
        $endDateTime = new DateTime($userData['expiry_datetime']);
        $currentDateTime = new DateTime("now");
        if ($currentDateTime >= $startDateTime && $currentDateTime <= $endDateTime) {
            return json_encode([
                'employee_name' => $userData['name'],
                'employee_dept' => $userData['department']
            ], JSON_UNESCAPED_UNICODE);
        }
        return false;
    }
}
?>
