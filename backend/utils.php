<?php
date_default_timezone_set('Asia/Dhaka');
function get_db($db_no = 1){
    $dbHost = 'localhost';
    $dbUser = 'batcante_bdixpren_xhoto_email2';
    $dbPassword = "Kn$]Ez*h05#S";
    if ($_SERVER['HTTP_HOST'] === 'localhost') {
        $dbUser = "root";
        $dbPassword = "";
    } else {
        $dbUser = "batcante_bdixpren_xhoto_email2";
        $dbPassword = "Kn$]Ez*h05#S";
    }
    $dbName = ($db_no == 2) ? 'batcante_bdixpren_xhoto_email2': 'batcante_bat_pwa';
    $dsn = "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4";
    $options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    try {
        $pdo = new PDO($dsn, $dbUser, $dbPassword, $options);
        return $pdo;
    } catch (PDOException $e) {
        return false;
    }
}
function decodeWebRequest($input) {
    $decoded = urldecode($input);
    $decoded = str_replace('+', ' ', $decoded);
    return $decoded;
}
function decodeWebRequestArray($data) {
    $decodedArray = [];
    foreach ($data as $key => $value) {
        $decodedArray[$key] = urldecode(str_replace('+', ' ', $value));
    }
    return $decodedArray;
}
function authenticate($pdo, $apiName) {
    $headers = apache_request_headers();
    $authorizationHeader = isset($headers['Authorization']) ? $headers['Authorization'] : null;
    $username = isset($headers['Username']) ? strtolower($headers['Username']) : null;

    if (!$authorizationHeader || !$username) {
        $response = "Authorization/Username missing";
        log_request($pdo, null, $_SERVER['REQUEST_METHOD'], 'Failed', $apiName, get_request_info(), $response);
        handle_error(401, $response);
    }
    else{
        if (!preg_match('/Basic\s+(.+)/', $authorizationHeader, $matches)) {
            $response = "Invalid Authorization code format";
            log_request($pdo, null, $_SERVER['REQUEST_METHOD'], 'Failed', $apiName, get_request_info(), $response);
            handle_error(401, $response);
        }
        else{
            $token = $matches[1];
            if (empty($token)) {
                $response = "Token is missing";
                log_request($pdo, null, $_SERVER['REQUEST_METHOD'], 'Failed', $apiName, get_request_info(), $response);
                handle_error(401, $response);
            }
            else{
                $stmt = $pdo->prepare("SELECT * FROM api_secret WHERE secret_key = ? AND username = ? AND active = 1");
                $stmt->execute([$token, $username]);
                $authInfo = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$authInfo) {
                    $response = 'Invalid secret key or username.';
                    log_request($pdo, null, $_SERVER['REQUEST_METHOD'], 'Failed', $apiName, get_request_info(), $response);
                    handle_error(401, $response);
                }
                else{
                    return $authInfo['username'];
                }   
            }
        }
    }
}
function log_request($pdo, $username, $request_type, $status, $apiName, $requestUserInfo, $apiResponse) {
    $status = strtoupper($status);
    if($username == NULL) $username = 'NOT AUTHENTICATED';
    $stmt = $pdo->prepare("INSERT INTO api_log (username, request_type, request_user_info, date_time, status, api_name, api_response) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$username, $request_type, $requestUserInfo, get_dhaka_time(), $status, $apiName, $apiResponse]);
}
function get_request_info() {
    $info = [
        'ip_address' => getClientIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'request_method' => $_SERVER['REQUEST_METHOD'] ?? null,
        'request_uri' => $_SERVER['REQUEST_URI'] ?? null,
        'query_params' => $_GET ?? null,
        'post_data' => $_POST ?? null,
        'request_headers' => apache_request_headers() ?? null,
        'referer' => isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : null,
        'timestamp' => time(),
        'dhaka_time' => get_dhaka_time()
    ];
    return json_encode($info, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}
function getClientIP() {
    $ipAddress = '';
    if (isset($_SERVER['HTTP_CLIENT_IP'])) {
        $ipAddress = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ipAddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED'])) {
        $ipAddress = $_SERVER['HTTP_X_FORWARDED'];
    } elseif (isset($_SERVER['HTTP_FORWARDED_FOR'])) {
        $ipAddress = $_SERVER['HTTP_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_FORWARDED'])) {
        $ipAddress = $_SERVER['HTTP_FORWARDED'];
    } elseif (isset($_SERVER['REMOTE_ADDR'])) {
        $ipAddress = $_SERVER['REMOTE_ADDR'];
    }
    return $ipAddress;
}
function get_dhaka_time() {
    date_default_timezone_set('Asia/Dhaka');
    return date('Y-m-d H:i:s');
}
function handle_error($status, $message) {
    $message = strtoupper($message);
    http_response_code($status);
    exit(json_encode(["status" => $status, "message" => $message]));
}
function get_post_filtering($val){
    $val = htmlspecialchars($val);
    $val = str_replace("'","",$val);
    $val = str_replace('"','',$val);
    $val = str_replace('<','',$val);
    $val = str_replace('>','',$val);
    $val = str_replace('%','',$val);
    return $val;
}
?>