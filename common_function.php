<?php
function copy_env_file(){
    $envExampleFile = __DIR__ . '/.env.example';
    $envFile = __DIR__ . '/.env';
    if (!file_exists($envFile)) {
        if (file_exists($envExampleFile)) {
            if (copy($envExampleFile, $envFile)) {
                echo ".env file has been created from .env.example.\n";
            } else {
                echo "Failed to copy .env.example to .env.\n";
            }
        } else {
            echo ".env.example file not found.\n";
        }
    } else {
        echo ".env file already exists.\n";
    }
}
function load_env($file = '.env') {
    $file = __DIR__ . '/' . ltrim($file, '/');
    if (!file_exists($file)) {
        throw new Exception("Environment file ($file) not found.");
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            if (!array_key_exists($key, $_ENV) && !array_key_exists($key, $_SERVER)) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}
function decodeWebRequestArray($data) {
    $decodedArray = [];
    foreach ($data as $key => $value) {
        $decodedArray[$key] = urldecode(str_replace('+', ' ', $value));
    }
    return $decodedArray;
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
function decodeWebRequest($input) {
    $decoded = urldecode($input);
    $decoded = str_replace('+', ' ', $decoded);
    return $decoded;
}
function get_db($db_no = 1){
    load_env();
    $server = "localhost";
    if ($_SERVER['HTTP_HOST'] === 'localhost') {
        $user = "root";
        $pass = "";
    } else {
        $user = getenv('DB_USER');
        $pass = getenv('DB_PASSWORD');
    }
    $database1 = getenv('DB_NAME');
    $database2 = getenv('DB2_NAME');
    $database = ($db_no == 1) ? $database1 : $database2;
    try {
        $dbex = new PDO("mysql:host=$server;dbname=$database;charset=utf8", $user, $pass);
        return $dbex;
    }
    catch (PDOException $dbex) {
        return false;
    }
}
function vapid_key(){
    load_env();
    return [
        'VAPID' => [
            'subject' => getenv('VAPID_SUBJECT'),
            'publicKey' => getenv('VAPID_PUBLIC_KEY'),
            'privateKey' => getenv('VAPID_PRIVATE_KEY')
        ]
    ];
}
function splitName($fullName) {
    $nameParts = explode(' ', trim($fullName), 2);
    
    return [
        'first_name' => $nameParts[0] ?? '',
        'last_name'  => $nameParts[1] ?? ''
    ];
}
function get_dhaka_time(){
    $timezone = new DateTimeZone('Asia/Dhaka');
    $date = new DateTime();
    $date->setTimezone($timezone);
    return $date->format('Y-m-d H:i:s');
}
function number_val($id){
    $expr = '/^[1-9][0-9]*$/';
    if (preg_match($expr, $id) && filter_var($id, FILTER_VALIDATE_INT)) {
        return true;
    } else {
        return false;
    }
}
function getCurrentUrl() {
    $scheme = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $requestUri = $_SERVER['REQUEST_URI'];
    
    return $scheme . '://' . $host . $requestUri;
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
function sanitize_check($data) {
    $sanitizedData = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    $data1 = str_replace('&', '&amp;', $data);
    if ($sanitizedData !== $data1) {
        return false;
    }
    return true;
}
function sanitize_all() {
    foreach ($_GET as $key => $value) {
        if (!sanitize_check($value)) {
            echo "Invalid GET data detected: $key";
            exit;
        }
    }
    
    foreach ($_POST as $key => $value) {
        if($key !== 'role_access'){
            if (!sanitize_check($value)) {
                echo "Invalid POST data detected: $key";
                exit;
            }
        }
    }    
    // foreach ($_SESSION as $key => $value) {
    //     if (!sanitize_check($value)) {
    //         echo "Invalid SESSION data detected: $key";
    //         exit;
    //     }
    // }
    // foreach ($_COOKIE as $key => $value) {
    //     if (!sanitize_check($value)) {
    //         echo "Invalid COOKIE data detected: $key";
    //         exit;
    //     }
    // }
}
function generateToken($length = 32) {
    $randomBytes = random_bytes($length);
    return bin2hex($randomBytes);
}
function checkEmailType($email) {
    if (preg_match('/^\d+@bat\.com$/', $email)) {
        return "One ID";
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Normal Email";
    } else {
        return "Invalid Email Format";
    }
}
function get_sso_config($user = 'bat', $type = 'prod'){
    load_env();
    $bat_prod_tenantId = getenv('BAT_PROD_SSO_TENANT_ID');
    $bat_prod_clientId = getenv('BAT_PROD_SSO_CLIENT_ID');
    $bat_prod_clientSecret = getenv('BAT_PROD_SSO_CLIENT_SECRET');
    $bat_prod_redirectUri = getenv('BAT_PROD_SSO_REDIRECT_URI');

    $bat_dev_tenantId = getenv('BAT_DEV_SSO_TENANT_ID');
    $bat_dev_clientId = getenv('BAT_DEV_SSO_CLIENT_ID');
    $bat_dev_clientSecret = getenv('BAT_DEV_SSO_CLIENT_SECRET');
    $bat_dev_redirectUri = getenv('BAT_DEV_SSO_REDIRECT_URI');
 
    if($type == 'prod'){
        $bat_val = [
            'clientId' => $bat_prod_clientId,
            'tenantId' => $bat_prod_tenantId,
            'clientSecret' => $bat_prod_clientSecret,
           'redirectUri' => $bat_prod_redirectUri,
        ];    
    }
    elseif($type == 'dev'){
        $bat_val = [
            'clientId' => $bat_dev_clientId,
            'tenantId' => $bat_dev_tenantId,
            'clientSecret' => $bat_dev_clientSecret,
           'redirectUri' => $bat_dev_redirectUri,
        ];
    }
    $bat_val_j = json_encode($bat_val);

    $plab_clientId = getenv('PLAB_PROD_SSO_CLIENT_ID');
    $plab_tenantId = getenv('PLAB_PROD_SSO_TENANT_ID');
    $plab_clientSecret = getenv('PLAB_PROD_SSO_CLIENT_SECRET');
    $plab_clientSecret_id = getenv('PLAB_PROD_SSO_CLIENT_SECRET_ID');
    if ($_SERVER['HTTP_HOST'] === 'batcanteen.com') {
        $plab_redirectUri = getenv('PLAB_PROD_SSO_REDIRECT_URI');
    } else {
        $plab_redirectUri = getenv('PLAB_DEV_SSO_REDIRECT_URI');
    }
    $plab_val = [
        'clientId' => $plab_clientId,
        'tenantId' => $plab_tenantId,
        'clientSecret' => $plab_clientSecret,
        'clientSecretId' => $plab_clientSecret_id,
        'redirectUri' => $plab_redirectUri,
    ];
    $plab_val_j = json_encode($plab_val);
    return ($user == 'plab') ? $plab_val_j : $bat_val_j;
}
function refreshAccessToken($refresh_token) {

    // $sso_config = get_sso_config('bat', 'dev');
    $sso_config = get_sso_config('plab');
    $sso_config = json_decode($sso_config, true);
    $clientId = $sso_config['clientId'];
    $tenantId = $sso_config['tenantId'];
    $clientSecret = $sso_config['clientSecret'];
    $refreshToken = $refresh_token;

    $tokenUrl = "https://login.microsoftonline.com/$tenantId/oauth2/v2.0/token";
    
    $tokenParams = [
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'grant_type' => 'refresh_token',
        'refresh_token' => $refreshToken
    ];

    $ch = curl_init($tokenUrl);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenParams));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        return json_encode([
            'error' => $newTokenData['error'] ?? 'Unknown error',
            'error_description' => $newTokenData['error_description'] ?? 'No description available'
        ]);
    }

    $newTokenData = json_decode($response, true);

    if (isset($newTokenData['access_token'])) {
        $data =[
            'access_token' => $newTokenData['access_token'],
            'refresh_token' => $newTokenData['refresh_token'],
            'expires_in' => $newTokenData['expires_in']
        ];
        return json_encode($data);
    }
}
function getAccessToken($sso_access_token, $sso_refresh_token, $sso_expires_at) {
    if ($sso_access_token && time() < $sso_expires_at) {
        return json_encode([
            'access_token' => $sso_access_token,
            'refresh_token' => $sso_refresh_token,
            'expires_in' => $sso_expires_at
        ]);
    }

    if ($sso_refresh_token) {
        $newTokenData = refreshAccessToken($sso_refresh_token);
        $newTokenData = json_decode($newTokenData, true);

        if (isset($newTokenData['error'])) {
            return json_encode(['error' => 'Refresh token expired or invalid. Please log in again.']);
        }

        if (isset($newTokenData['access_token'])) {
            return json_encode([
                'access_token' => $newTokenData['access_token'],
                'refresh_token' => $newTokenData['refresh_token'],
                'expires_in' => time() + $newTokenData['expires_in']
            ]);
        }
    }
    return json_encode(['error' => 'Token refresh failed']);
}

function sso_login_link($u = null) {
    $state = 'pwa';
    if ($u) {
        $state = 'pwa_link_' . $u;
    }
    $sso_config = get_sso_config('bat', 'dev');
    //$sso_config = get_sso_config('plab');
    $sso_config = json_decode($sso_config, true);
    $clientId = $sso_config['clientId'];
    $tenantId = $sso_config['tenantId'];
    $redirectUri = $sso_config['redirectUri'];
    $authorizationUrl = 'https://login.microsoftonline.com/' . $tenantId . '/oauth2/v2.0/authorize';
    $authorizationParams = [
        'client_id' => $clientId,
        'response_type' => 'code',
        'redirect_uri' => $redirectUri,
        'scope' => 'openid email offline_access',
        'state' => $state
    ];
    $authorizationUrl .= '?' . http_build_query($authorizationParams);
    return $authorizationUrl;
}
function sso_login_link_plab($u = null) {
    $state = 'pwa';
    if ($u) {
        $state = 'pwa_link_' . $u;
    }
    //$sso_config = get_sso_config('bat', 'dev');
    $sso_config = get_sso_config('plab');
    $sso_config = json_decode($sso_config, true);
    $clientId = $sso_config['clientId'];
    $tenantId = $sso_config['tenantId'];
    $redirectUri = $sso_config['redirectUri'];
    $authorizationUrl = 'https://login.microsoftonline.com/' . $tenantId . '/oauth2/v2.0/authorize';
    $authorizationParams = [
        'client_id' => $clientId,
        'response_type' => 'code',
        'redirect_uri' => $redirectUri,
        'scope' => 'openid email offline_access',
        'state' => $state
    ];
    $authorizationUrl .= '?' . http_build_query($authorizationParams);
    return $authorizationUrl;
}
function mfa_mail_send($email, $name, $code){
    load_env();
    date_default_timezone_set('Asia/Dhaka');
    $date = date('d-m-Y H:i:s');
    $year = date('Y');
    $MAIL_BODY = "
        <html>
        <head></head>
        <body>
            <p style='text-align: center;'>Your Verification Code for BAT Meal Booking</p>
            <div style='font-size: 24px; font-weight: bold; text-align: center;'>
                <span style='border: 1px solid #000; padding: 10px;'>$code</span>
            </div>
            <p style='text-align: center; margin-top: 20px;'>This code is valid for a single use and expires in a short period.</p>
            <div style='text-align: center; margin-top: 20px;'>
                <p>© $year PreneurLab Digital. All rights reserved.</p>
            </div>
        </body>
        </html>";


    $data = array(
        "sender" => array(
            "email" => 'batsupport@preneurlab.com',
            "name" => 'PreneurLab Digital'
        ),
        "to" => array(
            array(
                "email" => $email,
                "name" => $name
            )
        ),
        "subject" => 'Verification Code | CanteenMS',
        "htmlContent" => $MAIL_BODY

    );
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.sendinblue.com/v3/smtp/email');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $headers = array();
    $headers[] = 'Accept: application/json';
    $headers[] = 'Api-Key: ' . getenv('SENDINBLUE_API_KEY');
    $headers[] = 'Content-Type: application/json';
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $result = curl_exec($ch);
    curl_close($ch);
    if (curl_errno($ch)) {
        echo 'Error:' . curl_error($ch);
        return false;
    }
    else return true;

}