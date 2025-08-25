<?php
date_default_timezone_set('Asia/Dhaka');
require_once('../common_function.php');

ini_set('session.cookie_domain', '');

// Session settings
$maxlifetime = 43200;
$path = '/';
$domain = '.batcanteen.com';
$secure = true;
$httponly = true;

session_name("bat_1");

// Setting session cookie parameters
session_set_cookie_params([
    'lifetime' => $maxlifetime,
    'path' => $path,
    'domain' => $domain,
    'secure' => $secure,
    'httponly' => $httponly,
    'samesite' => 'Strict'
]);
session_start();
// $e = "mail@preneurlab.com";

// print_r($row['user_email']);

if(isset($_SESSION['user_email']) && !empty($_SESSION['user_email'])) {
    header("Location: index.php");
    exit();
} else {
  if (isset($_SESSION['verification_code'])) {
    
    if (isset($_POST['verify_code'])) {

            $currentTime = time();
            $timeElapsed = $currentTime - $_SESSION['mfa_timestamp'];
            // var_dump($timeElapsed);
            if ($timeElapsed > 240) {
                // Code expired, clear session and prompt for re-login
                unset($_SESSION['verification_code']);
                unset($_SESSION['user_email_unverified']);
                unset($_SESSION['mfa_timestamp']);
                
                echo "<h4 style='color: red;'>MFA Code Expired. Please request a new one.</h4>";
                exit;
            }

            $userCode = $_POST['verify_code'];
            $e = $_SESSION['user_email_unverified'];
            
            // $m = $connection->query("SELECT mfa_code FROM canteen_app_user WHERE user_email = '$e'");
            // $row = $m->fetch_assoc();

            $sql = "SELECT mfa_code FROM app_user WHERE (user_email=? OR user_alternate_email=? OR one_id=?)";
            $stmt = $connection->prepare($sql);
            $stmt->bind_param("sss", $e, $e, $e);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            
            $verificationCode = $row['mfa_code'];
            // echo $verificationCode;
            if ($userCode == $verificationCode) {
                $email = $e;
                // $connection->query("UPDATE canteen_app_user SET mfa_verified = 1 WHERE user_email = '$e'");
                $sql = "UPDATE canteen_app_user SET mfa_verified = 1 WHERE (user_email=? OR user_alternate_email=? OR one_id=?)";
                $stmt = $connection->prepare($sql);
                $stmt->bind_param("sss", $e, $e, $e);
                $stmt->execute();
                $stmt->close();
                
                unset($_SESSION['verification_code']);
                unset($_SESSION['user_email_unverified']);
                unset($_SESSION['mfa_timestamp']);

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
            
                // session_start();
                $_SESSION['user_email'] = $USR_EMAIL;
                $session_id = session_id();
                // Insert session data into the database
                if(check_session_exists($session_id)) {
                    $stmt = $dbex->prepare("UPDATE user_sessions SET user_email = ?, expires_at = ?, user_ip = ?, logout_time = '', updated_at = ? WHERE session_id = ?");
                    $stmt->execute([$USR_EMAIL, $expires_at, $user_ip, $time, $session_id]);
                } else {
                    $stmt = $dbex->prepare("INSERT INTO user_sessions (session_id, user_email, expires_at, user_ip, created_at,updated_at) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$session_id, $USR_EMAIL, $expires_at, $user_ip, $time, $time]);
                }
                $url = isset($_GET['u']) && !empty($_GET['u']) 
                    ? filter_var($_GET['u'], FILTER_SANITIZE_URL) 
                    : "https://batcanteen.com/dashboard/index.php";

                header("Location: " . htmlspecialchars($url));
                exit;
            }
            else {
                echo "<h4 style='color: red;'>Wrong Code</h4>";
            }
        }
    }  else {
        $url = "https://batcanteen.com/dashboard/admin_login.php";
        if(isset($_GET['u']) && !empty($_GET['u'])){
            $url .= '?u=' .  $_GET['u'];
        }
        // echo "session error";
        header("Location: $url");
        exit();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Login</title>
<!--===============================================================================================-->	
	<link rel="icon" type="image/png" href="https://batcanteen.com/dashboard/assets/images/icons/bat-white.png"/>
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="https://batcanteen.com/dashboard/assets/vendor/bootstrap/css/bootstrap.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="https://batcanteen.com/dashboard/assets/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="https://batcanteen.com/dashboard/assets/vendor/animate/animate.css">
<!--===============================================================================================-->	
	<link rel="stylesheet" type="text/css" href="https://batcanteen.com/dashboard/assets/vendor/css-hamburgers/hamburgers.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="https://batcanteen.com/dashboard/assets/vendor/select2/select2.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="https://batcanteen.com/dashboard/assets/css/util.css">
	<link rel="stylesheet" type="text/css" href="https://batcanteen.com/dashboard/assets/css/main.css">
<!--===============================================================================================-->

    <style>
        @media only screen and (min-width: 400px) and (max-width: 600px){
            .wrap-input100{
                width: 80% !important;
                margin: 13% !important;
            }
            .login100-form-title{
                margin-left: 0% !important;
            }
        }
        .login100-form-btn:hover{
            background-color:rgb(14, 43, 99);
        }
        @media only screen and (min-width: 601px) and (max-width: 699px){
            .wrap-input100{
                width: 80% !important;
                margin: 13% !important;
            }
            .login100-form-title{
                margin-left: 2% !important;
            }
            .container-login100-form-btn{
                margin-left: 3% !important;
            }
            .text-attempts{
                margin-left: 19% !important;
                width: 60% !important;
            }
        }
        
        @media only screen and (min-width: 700px) and (max-width: 980px){
            .wrap-input100{
                width: 190% !important;
                margin: 13% !important;
            }
            .login100-form-title{
                margin-left: 55% !important;
            }
            .container-login100-form-btn{
                margin-left: 50% !important;
            }
            .text-attempts{
                margin-left: 5% !important;
                width: 180% !important;
            }
        }
    </style>


</head>
<body>
    <div class="text-center container-login200">
        <img src="https://batcanteen.com/dashboard/assets/images/icons/bat-white.png" style="height:80px;margin-top:5%;">
    </div>
	
	<div class="limiter">
		<div class="container-login100">
			<div class="wrap-login100">
				<!--<div class="login100-pic js-tilt" data-tilt>-->
				<!--	<img src="https://batcanteen.com/dashboard/assets/images/icons/bat-white.png" alt="IMG">-->
				<!--</div>-->

				<form class="login100-form validate-form" action="" method="POST" class="login-email" autocomplete="off">
				    <!--<img src="https://batcanteen.com/dashboard/assets/images/icons/bat-white.png" alt="IMG" style="color: #ff0000; width: 40px; heoght: 40px;">-->
					<span class="login100-form-title ml-4" style="font-size: 1.8rem;">
						Enter Verification Code Sent to Your Email.
					</span>

					<div class="wrap-input100 validate-input" data-validate = "Code is required">
						<input class="input100" type="password" name="verify_code" placeholder="Verification Code">
						<span class="focus-input100"></span>
						<span class="symbol-input100">
							<i class="fa fa-lock" aria-hidden="true"></i>
						</span>
					</div>
					
					<div class="container-login100-form-btn ml-4">
						<button class="login100-form-btn"id="submit" name="submit">
							Verify Code
						</button>
					</div>

				</form>
			</div>
		</div>
	</div>
	
	

	
<!--===============================================================================================-->	
	<script src="https://batcanteen.com/dashboard/assets/vendor/jquery/jquery-3.2.1.min.js"></script>
<!--===============================================================================================-->
	<script src="https://batcanteen.com/dashboard/assets/vendor/bootstrap/js/popper.js"></script>
	<script src="https://batcanteen.com/dashboard/assets/vendor/bootstrap/js/bootstrap.min.js"></script>
<!--===============================================================================================-->
	<script src="https://batcanteen.com/dashboard/assets/vendor/select2/select2.min.js"></script>
<!--===============================================================================================-->
	<script src="https://batcanteen.com/dashboard/assets/vendor/tilt/tilt.jquery.min.js"></script>
	<script >
		$('.js-tilt').tilt({
			scale: 1.1
		})
	</script>
<!--===============================================================================================-->
	<script src="https://batcanteen.com/dashboard/assets/js/main.js"></script>

</body>
</html>
