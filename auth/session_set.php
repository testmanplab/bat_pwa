<?php
date_default_timezone_set('Asia/Dhaka');
require_once "../common_function.php";
require_once "../session_header.php";

$email = null;
$name = null;
$refresh_token = null;

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    if (!empty($_GET['email'])) $email = base64_decode($_GET['email']);
    if (!empty($_GET['name'])) $name = $_GET['name'];
    if(!empty($_GET['refresh_token'])) $refresh_token = $_GET['refresh_token'];
    if($email && $name && $refresh_token){
        $data = refreshAccessToken($refresh_token);
        $tokenData = json_decode($data, true);
        if (isset($tokenData['refresh_token'])) {
            $_SESSION['sso_access_token'] = $tokenData['access_token'];
            $_SESSION['sso_refresh_token'] = $tokenData['refresh_token'];
            $_SESSION['sso_expires_at'] = time() + $tokenData['expires_in'];
        }
    }
    if($email == 'dip.preneurlab@outlook.com'){
        $email = 'md._ahnaf_hasan@bat.com';
    }
    elseif($email == 'shafiqulshahin363@hotmail.com'){
        $email = 'md_islam@bat.com';
    }
    elseif($email == 'raihanoni.preneurlab@gmail.com'){
        $email = 'zillur_rahaman@bat.com';
    }
    elseif($email == 'adnan.preneurlab@gmail.com'){
        $email = 'naveed_nazrul@bat.com';
    }
    elseif($email == 'raihanoni.preneurlab@gmail.com'){
        $email = 'md_rwanakul_chowdhury@bat.com';
    }
    elseif($email == 'tanvir.preneurlab@gmail.com'){
        $email = 'shahriar_kabir@bat.com';
    }
    if(checkEmailType($email) == 'One ID'){
        $first_req_field = 'one_id';
    }
    elseif(checkEmailType($email) == 'Normal Email'){
        $first_req_field = 'email';
    }

    $endpoint = "https://batcanteen.com/bat_pwa/backend/api/user_info?field=$first_req_field&value=" . urlencode($email);
    $headers = [
        "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
        "Username: prod_user"
    ];    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $endpoint,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers
    ]);
    $response = curl_exec($curl);
    $error = curl_error($curl);
    curl_close($curl);

    if(!$error) {
        if($response){
            $response_j = json_decode($response, true);
            if($response_j['status'] !== 200){
                $endpoint2 = "https://batcanteen.com/bat_pwa/backend/api/employee_info_by_email?email=" . urlencode($email);
                $headers2 = [
                    "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
                    "Username: prod_user"
                ];
                $curl2 = curl_init();
                curl_setopt_array($curl2, [
                    CURLOPT_URL => $endpoint2,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => $headers2
                ]);
                $response2 = curl_exec($curl2);
                $error2 = curl_error($curl2);
                curl_close($curl);
                if(!$error2) {
                    if($response2){
                        $response_j2 = json_decode($response2, true);
                        if($response_j2['status'] == 200){
                            $name = $response_j2['data']['employee_name'];
                            $emp_id = $response_j2['data']['employee_no'];
                            $dept = $response_j2['data']['employee_dept'];
                            $des = $response_j2['data']['employee_des'];
                            $params = [
                                'emp_id' => urlencode($emp_id),
                                'name' => urlencode($name),
                                'des' => urlencode($des),
                                'dept' => urlencode($dept),
                            ];
                            if(checkEmailType($email) == 'One ID'){
                                $params['one_id'] = urlencode($email);
                            }
                            elseif(checkEmailType($email) == 'Normal Email'){
                                $params['email'] = urlencode($email);
                            }
                            $queryString = http_build_query($params);
                            $endpoint3 = "https://batcanteen.com/bat_pwa/backend/api/user_insert?" . $queryString;
                            $headers3 = [
                                "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
                                "Content-Type: application/json",
                                "Username: prod_user"
                            ];
                            $ch = curl_init();
                            curl_setopt($ch, CURLOPT_URL, $endpoint3);
                            curl_setopt($ch, CURLOPT_HTTPGET, true);
                            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers3);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                            $response3 = curl_exec($ch);
                            if($response3){
                                $response_j3 = json_decode($response3, true);
                                if($response_j3['status'] == 200){
                                    $_SESSION['emp_id'] = $emp_id;
                                    $_SESSION['id_token'] = generateToken();
                                    $_SESSION['email'] = $email;
                                    $_SESSION['name'] = $name;
                                }
                            }
                        }
                    }
                }
            }
            else{
                $emp_id = $response_j['data']['employee_id'];
                $_SESSION['emp_id'] = $emp_id;
                $_SESSION['id_token'] = generateToken();
                $_SESSION['email'] = $email;
                $_SESSION['name'] = $name;
            }
        }
    } 
    // if (!preg_match('/^[Mm]/', $_SESSION['emp_id'])) {
    //     echo 'Sorry, you don\'t have access to the app. For more information, please contact IDT. 
    //           <a href="login.php?session_set_access_failed=true">Go back to Login</a>';
    //     exit;
    // }
    $client_ip = getClientIP();
    $last_login_session_id = session_id();
    $params = [
        'emp_ip' => urlencode($client_ip),
        'emp_id' => urlencode($_SESSION['emp_id']),
        'last_login_session_id' => urlencode($last_login_session_id),
    ];
    $queryString = http_build_query($params);
    $endpoint12 = "https://batcanteen.com/bat_pwa/backend/api/employee_set_session_data?" . $queryString;
    $headers12 = [
        "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
        "Content-Type: application/json",
        "Username: prod_user"
    ];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $endpoint12);
    curl_setopt($ch, CURLOPT_HTTPGET, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers12);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response12 = curl_exec($ch);
    if($response12){
        $response_j12 = json_decode($response12, true);
        if($response_j12['status'] == 200){
        }
    }
    if (isset($_GET['link'])) {
        $link = $_GET['link'];
        header('Location: ' . $link);
    } 
    else {
        header('Location: ../index.php');
    }
}