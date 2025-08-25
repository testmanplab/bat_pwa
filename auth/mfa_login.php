<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

require_once '../common_function.php';

// Session setup
$maxlifetime = 43200;
$path = '/';
$domain = '.batcanteen.com';
$secure = true;
$httponly = true;
session_name("bat_1");
ini_set("session.cookie_httponly", true);
session_set_cookie_params([
    'lifetime' => $maxlifetime,
    'path' => $path,
    'secure' => $secure,
    'httponly' => $httponly,
]);
$allowed_hostname = 'batcanteen.com';
session_start();

sanitize_all();

if (isset($_SESSION['email']) && !empty($_SESSION['email'])) {
    header("Location: ../index.php");
    exit;
}

$dbex = get_db();
$url = '';
$uu = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['u']) && !empty($_GET['u'])) {
        $sanitized_url = filter_input(INPUT_GET, 'u', FILTER_SANITIZE_URL);
        $parsed_url = parse_url($sanitized_url, PHP_URL_HOST);
        if ($parsed_url === $allowed_hostname) {
            $url .= '?u=' . $sanitized_url;
            $uu = $sanitized_url;
        } else {
            echo "Invalid URL. Only 'batcanteen.com' is allowed.";
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $captchaResponse = $_POST['cf-turnstile-response'] ?? null;

    if (!$captchaResponse) {
        echo "<script>alert('Please complete the CAPTCHA.')</script>";
        header("Location: " . htmlspecialchars($_SERVER['REQUEST_URI']));
        exit;
    }

    $captchaSecret = '0x4AAAAAAA0tEA2ziita_qEtI-FOQnb_YNY';
    $verifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    $data = [
        'secret' => $captchaSecret,
        'response' => $captchaResponse,
        'remoteip' => $_SERVER['REMOTE_ADDR']
    ];

    $options = [
        'http' => [
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'method'  => 'POST',
            'content' => http_build_query($data),
        ],
    ];

    $context = stream_context_create($options);
    $result = file_get_contents($verifyUrl, false, $context);
    $responseData = json_decode($result, true);

    if (!$responseData['success']) {
        echo "<script>alert('CAPTCHA verification failed. Please try again.')</script>";
        header("Location: " . htmlspecialchars($_SERVER['REQUEST_URI']));
        exit;
    }

    if (isset($_POST['user_email'])) {
        $email = filter_input(INPUT_POST, 'user_email', FILTER_SANITIZE_EMAIL);
        $password = filter_input(INPUT_POST, 'password', FILTER_SANITIZE_SPECIAL_CHARS);
        $key = "abcd1234";
        $pass = hash_hmac('sha256', $password, $key);
        $iterations = 10000;
        $pass_encode = hash_pbkdf2("sha256", $pass, $key, $iterations, 20);

        $sql = "SELECT * FROM app_user WHERE (user_email=? OR user_alternate_email=? OR one_id=?) AND user_pass=?";
        $stmt = $dbex->prepare($sql);
        $stmt->execute([$email, $email, $email, $pass_encode]);
        $row = $stmt->fetch();

        if ($stmt->rowCount()) {
            if ($row['attempts'] > 10) {
                $msg = "<div class=\"alert alert-danger alert-dismissible show\" role=\"alert\">Your account is locked. Please contact the Authority.</div>";
                $_SESSION['user_email'] = $row['user_email'];
                header("Location: https://batcanteen.com/bat_pwa/index.php");
                exit;
            } 
            else {
                $mail_data = $row['user_email'];
                $sql_st = "SELECT password_reset_date FROM canteen_app_user WHERE (user_email=? OR user_alternate_email=? OR one_id=?)";
                $stmt_expirary = $dbex->prepare($sql_st);
                $stmt_expirary->execute([$mail_data, $mail_data, $mail_data, $mail_data, $mail_data]);
                $date_expirary = $stmt_expirary->fetch();
                $lastResetDate = $date_expirary['password_reset_date'];
                $passwordExpires = date('Y-m-d', strtotime($lastResetDate . '+90 days'));
                $currentDate = date('Y-m-d');

                if ($passwordExpires <= $currentDate) {
                    $_SESSION['password_day_over'] = true;
                    $url = "change_pass.php";
                    if (isset($_GET['u']) && !empty($_GET['u'])) {
                        $sanitized_url = filter_input(INPUT_GET, 'u', FILTER_SANITIZE_URL);
                        $parsed_url = parse_url($sanitized_url, PHP_URL_HOST);
                        if ($parsed_url !== $allowed_hostname) {
                            echo "Invalid URL. Only 'batcanteen.com' is allowed.";
                            exit;
                        } 
                        else {
                            $url .= '?u=' . $sanitized_url;
                        }
                    }
                    header("Location: $url");
                    exit;
                }
                else {
                    $_SESSION['password_day_over'] = false;

                    if($email == 'bat_test@test.com' || $email == 'bat_test4@test.com' || $email == 'bat_test3@test.com'){

                        $USR_EMAIL = filter_var($email, FILTER_SANITIZE_EMAIL);
                        $expires_at = date('Y-m-d H:i:s', time() + 12 * 3600);
                        $user_ip = $_SERVER['REMOTE_ADDR'];
                        $time = date('Y-m-d H:i:s');
                    
                        // Start session with secure parameters
                        ini_set("session.cookie_httponly", true);
                    
                        session_name("bat_1");
                        session_set_cookie_params([
                            'lifetime' => 43200, // 12 hours
                            'path' => '/',
                            'domain' => '.batcanteen.com',
                            'secure' => true,     // Ensure it's HTTPS
                            'httponly' => true,   // Prevent JS access to session cookie
                            'samesite' => 'Strict' // CSRF protection
                        ]);
                    
                        session_start();
                        $_SESSION['user_email'] = $USR_EMAIL;
                        $session_id = session_id();
                        // Insert session data into the database
                        if(check_session_exists($session_id)) {
                            $stmt = $dbex->prepare("UPDATE user_sessions SET user_email = ?, expires_at = ?, user_ip = ?, logout_time = '', updated_at = ? WHERE session_id = ?");
                            $stmt->execute([$USR_EMAIL, $expires_at, $user_ip, $time, $session_id]);
                        } else {
                            $stmt = $dbex->prepare("INSERT INTO user_sessions (session_id, user_email, expires_at, user_ip, created_at, updated_at) VALUES (?, ?, ?, ?, ?,?)");
                            $stmt->execute([$session_id, $USR_EMAIL, $expires_at, $user_ip, $time, $time]);
                        }
                        $url = isset($_GET['u']) && !empty($_GET['u']) 
                            ? filter_var($_GET['u'], FILTER_SANITIZE_URL) 
                            : "https://batcanteen.com/bat_pwa/index.php";
                            // var_dump($url);
                            // exit;
                        // Redirect to the specified URL
                        // var_dump( session_id(), $_SESSION['user_email']);
                        header("Location: " . htmlspecialchars($url));
                        exit;
                    } else {
                        $verificationCode = sprintf('%06d', mt_rand(100000, 999999));
                        $em = $row['user_email'];
                        $ts = date("Y-m-d H:i:s");
                        mfa_mail_send($email, $row['user_name'], $verificationCode);
                        $connection->query("UPDATE canteen_app_user SET mfa_code = ?, mfa_timestamp  = ? WHERE user_email = ?", [$verificationCode, $ts, $em]);
                        $stmt = $connection->prepare("UPDATE canteen_app_user SET mfa_code = ?, mfa_timestamp = ? WHERE (user_email=? OR user_alternate_email=? OR one_id=?)");
                        $stmt->bind_param("sssss", $verificationCode, $ts, $email, $email, $email);
                        $stmt->execute();
                        // Store the unverified email and verification code in the session
                        // session_start();
                        $_SESSION['user_email_unverified'] = $email;
                        $_SESSION['verification_code'] = $verificationCode;
                        $_SESSION['mfa_timestamp'] = time();
                        // setcookie('user_email_unverified', $email, time() + 240, '/');
                        // setcookie('verification_code', 'true', time() + 240, '/');
    
                        $base_path = "https://batcanteen.com/bat_pwa/"; // Ensure the base path is correct for the current environment
                        $url = "verify_mfa.php";
                        if (isset($_POST['uu']) && !empty($_POST['uu'])) {
                            $sanitized_url = filter_input(INPUT_POST, 'uu', FILTER_SANITIZE_URL);
                            $parsed_url = parse_url($sanitized_url, PHP_URL_HOST);
                            if ($parsed_url !== $allowed_hostname) {
                                echo "Invalid URL. Only 'batcanteen.com' is allowed.";
                                exit;
                            } 
                            else {
                                $url .= '?u=' . $sanitized_url;
                            }
                        }
                        header("Location: $url");
                        exit();
                    }
                }
            }
        }
        else {
            $sql = "UPDATE canteen_app_user SET attempts = attempts + 1 WHERE (user_email=? OR user_alternate_email=? OR one_id=?)";
            $stmt = $dbex->prepare($sql);
            $stmt->execute([$email, $email, $email]);
            echo "<script>alert('Woops! Email or Password is Wrong.')</script>";
            $url = "https://batcanteen.com/bat_pwa/auth/login4.php";
            if (isset($_GET['u']) && !empty($_GET['u'])) {
                $sanitized_url = filter_input(INPUT_GET, 'u', FILTER_SANITIZE_URL);
                $parsed_url = parse_url($sanitized_url, PHP_URL_HOST);
                if ($parsed_url !== $allowed_hostname) {
                    echo "Invalid URL. Only 'batcanteen.com' is allowed.";
                    exit;
                } 
                else {
                    $url .= '?u=' . $sanitized_url;
                }
            }
            header("Location: $url");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login</title>
    <link rel="icon" type="image/png" href="https://batcanteen.com/dashboard/assets/images/icons/bat-white.png">
    <link rel="stylesheet" href="https://batcanteen.com/dashboard/assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://batcanteen.com/dashboard/assets/css/main.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <style>
        .disabled-btn {
            pointer-events: none;
            opacity: 0.6;
        }
        .wrap-login100{
            width: 100%;
            max-width: 470px;
            margin: 0 auto;
        }
    </style>
</head>
    <div class="container-login200 text-center">
        <img src="https://batcanteen.com/dashboard/assets/images/icons/bat-white.png" style="height:80px;margin-top:5%;">
    </div>
    <div class="limiter">
        <div class="container-login100">
            <div class="wrap-login100">
                <form class="login100-form validate-form" action="" method="POST" autocomplete="off">
                    <span class="login100-form-title">Authentication</span>
                    <input type="hidden" name="uu" value="<?= htmlspecialchars($uu) ?>">
					<div class="wrap-input100 validate-input" data-validate = "Valid email is required: ex@abc.xyz">
						<input class="input100" type="text" name="user_email" placeholder="Email">
						<span class="focus-input100"></span>
						<span class="symbol-input100">
							<i class="fa fa-envelope" aria-hidden="true"></i>
						</span>
					</div>

					<div class="wrap-input100 validate-input" data-validate = "Password is required">
						<input class="input100" type="password" name="password" placeholder="Password">
						<span class="focus-input100"></span>
						<span class="symbol-input100">
							<i class="fa fa-lock" aria-hidden="true"></i>
						</span>
					</div>
                    <div class="wrap-input100">
                        <div class="cf-turnstile text-center" 
                            data-sitekey="0x4AAAAAAA0tEOWoXfSM9JqS" 
                            data-theme="light" 
                            data-callback="turnstileCallback">
                        </div>
                    </div>

                    <div class="container-login100-form-btn">
						<button class="disabled-btn login100-form-btn"id="submit" name="submit">
							Login
						</button>
					</div>
                    <div class="text-center mb-1 mt-4">
                        <p class="fw-bold fs-5">Login With</p>
                    </div>
                    <div class="container-login100-form-btn">
                        <a id="loginButton" class="login100-form-btn disabled-btn d-flex align-items-center justify-content-center" 
                        href="ms_sso.php" style="gap: 8px;">
                            <i class="bi bi-microsoft"></i> Microsoft
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        function turnstileCallback(token) {
            console.log("CAPTCHA Verified:", token);
            let loginButton = document.getElementById('loginButton');
            let loginButton1 =document.getElementById('submit');
            loginButton.classList.remove('disabled-btn');
            loginButton1.classList.remove('disabled-btn');
            loginButton.style.pointerEvents = "auto";
            loginButton1.style.pointerEvents = "auto";
            loginButton.style.opacity = "1";
            loginButton1.style.opacity = "1";
        }
    </script>
    <!-- <script>
        document.addEventListener("contextmenu", function (event) {
        event.preventDefault();
        });
    </script> -->
</body>
</html>
