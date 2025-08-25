<?php
date_default_timezone_set('Asia/Dhaka');
require_once '../common_function.php';
require_once '../session_header.php';
load_env();
sanitize_all();

if (isset($_GET['session_set_access_failed']) && $_GET['session_set_access_failed'] === 'true') {
    header("Location: logout.php?session_set_access_failed=true");
}

$ip = getClientIP();

if ($ip == '59.153.101.181') {
    header("Location: ./plab_login.php");
    exit;
}
if (isset($_SESSION['email']) && !empty($_SESSION['email'])) {
    header("Location: ../index.php");
    exit;
}

$allowed_hostname = 'batcanteen.com';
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

    $captchaSecret = getenv("CF_CAPTCHA_SECRET_KEY");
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
    <link rel="manifest" href="../manifest.json">
    <style>
        /* Color Ribbon (Top & Bottom) */
        .head {
            width: 100%;
            height: 10px;
            background-image: linear-gradient(90deg,
                    rgb(14, 43, 99) 30.4785%, rgba(0, 0, 0, 0) 30.4785%),
                linear-gradient(90deg, rgb(0, 79, 159) 52.1579%, rgba(0, 0, 0, 0) 52.1579%),
                linear-gradient(90deg, rgb(0, 177, 235) 64.7281%, rgba(0, 0, 0, 0) 64.7281%),
                linear-gradient(90deg, rgb(239, 125, 0) 73.2255%, rgba(0, 0, 0, 0) 73.2255%),
                linear-gradient(90deg, rgb(255, 187, 0) 79.6279%, rgba(0, 0, 0, 0) 79.6279%),
                linear-gradient(90deg, rgb(80, 175, 71) 86.6924%, rgba(0, 0, 0, 0) 86.6924%),
                linear-gradient(90deg, rgb(175, 202, 11) 92.0305%, rgba(0, 0, 0, 0) 92.0305%),
                linear-gradient(90deg, rgb(90, 50, 138) 97.0083%, rgba(0, 0, 0, 0) 97.0083%),
                linear-gradient(90deg, rgb(231, 37, 130) 100%, rgba(0, 0, 0, 0) 100%);
        }

        .login100-form-title {
            text-align: center;
            font-size: 35px;
        }

        .disabled-btn {
            pointer-events: none;
            opacity: 0.6;
        }

        .wrap-login100 {
            width: 100%;
            max-width: 470px;
            margin: 0 auto;
        }

        #preloader {
            display: flex;
            justify-content: center;
            align-items: center;
            position: fixed;
            width: 100%;
            height: 100vh;
            background-color: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(3px);
            top: 0;
            left: 0;
            z-index: 1000;
        }

        /* Animated Loader */
        .loader {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 80px;
            height: 80px;
            border: 8px solid rgba(255, 255, 255, 0.3);
            border-top-color: #00b1eb;
            /* BAT cyan */
            border-radius: 50%;
            animation: spin 1.5s linear infinite;
        }



        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Bottom Ribbon Fix */
        .head.bottom-head {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
        }

        /* Mobile Devices: All screen widths ≤ 600px */
        @media only screen and (max-width: 600px) {
            .wrap-login100 {
                padding: 10px !important;
                max-width: 90vw !important;
            }

            .login100-form-title {
                font-size: 24px !important;
                margin-top: 10px !important;
            }

            /* .container-login200 img {
                height: 60px !important;
                margin-top: 15px !important;
            } */

            .cf-turnstile {
                transform: scale(0.95);
                transform-origin: center;
                width: 100% !important;
                overflow: hidden;
            }

            .container-login100-form-btn {
                margin-top: 10px;
            }

            .login100-form-btn {
                font-size: 15px !important;
                padding: 10px 20px !important;
                width: 100%;
                border-radius: 6px !important;
            }

            .head,
            .head.bottom-head {
                height: 6px !important;
            }

            .wrap-login100 {
                box-shadow: none !important;
                border-radius: 10 !important;
            }
        }

        /* Medium Devices: Tablets and large phones 601px–900px */
        /* @media only screen and (min-width: 601px) and (max-width: 900px) {
            .wrap-login100 {
                max-width: 90vw !important;
            }

            .login100-form-title {
                font-size: 28px;
            }

            .login100-form-btn {
                font-size: 16px;
                padding: 12px 24px;
            }
        } */

        /* Larger Tablets: 901px–1200px */
        /* @media only screen and (min-width: 901px) and (max-width: 1200px) {
            .wrap-login100 {
                max-width: 70vw;
            }

            .login100-form-title {
                font-size: 30px;
            }

            .login100-form-btn {
                font-size: 17px;
                padding: 14px 28px;
            }
        } */
    </style>
</head>

<body>
    <div class="head"></div>
    <div class="container-login200 text-center">
        <img src="https://batcanteen.com/bat_pwa/assets/bat_bistro.png" style="height:80px;margin-top:5%;">
    </div>

    <div class="limiter">
        <div class="container-login100">
            <div class="wrap-login100">
                <form class="login100-form validate-form" action="" method="POST" autocomplete="off">
                    <span class="login100-form-title">Authentication</span>
                    <input type="hidden" name="uu" value="<?= htmlspecialchars($uu) ?>">
                    <div class="wrap-input100">
                        <div class="cf-turnstile text-center"
                            data-sitekey="<?= getenv("CF_DATA_KEY") ?>"
                            data-theme="light"
                            data-callback="turnstileCallback">
                        </div>
                    </div>
                    <div class="text-center mb-1">
                        <p class="fw-bold fs-5">Login With</p>
                    </div>
                    <div class="container-login100-form-btn">
                        <a id="loginButton" class="login100-form-btn disabled-btn d-flex align-items-center justify-content-center"
                            href="ms_sso.php<?php if ($uu) echo "?u=$uu"; ?>" style="gap: 8px;">
                            <i class="bi bi-microsoft"></i> Microsoft
                        </a>
                    </div>
                    <!-- Loader Wrapper (Initially Hidden) -->
                    <div id="preloader" style="display: none;">
                        <div class="loader"></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="head bottom-head"></div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../sw-footer.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            const theme = prefersDark ? "dark" : "light";
            const container = document.getElementById("turnstile-container");
            const sitekey = container.getAttribute("data-sitekey");
            const callback = container.getAttribute("data-callback");
            container.innerHTML = "";
            turnstile.render(container, {
                sitekey: sitekey,
                theme: theme,
                callback: window[callback]
            });
        });
    </script>
    <script>
        window.addEventListener('load', () => {
            const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
            const isMacSafari = /Macintosh/.test(navigator.userAgent) && 'ontouchend' in document;
            const isStandalone = window.navigator.standalone || window.matchMedia('(display-mode: standalone)').matches;

            async function requestPushPermission() {
                const {
                    isDenied
                } = Notification;

                const {
                    isConfirmed
                } = await Swal.fire({
                    title: "Enable Push Notifications",
                    text: "Get meal reminders and updates from BAT BISTRO",
                    icon: "info",
                    showCancelButton: true,
                    confirmButtonText: "Allow",
                    cancelButtonText: "Cancel",
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    backdrop: true,
                });

                if (isConfirmed) {
                    const permission = await Notification.requestPermission();
                    if (permission === 'granted') {
                        await registerServiceWorkerAndSubscribe();
                        Swal.fire({
                            icon: "success",
                            title: "Notifications Enabled",
                            text: "Thanks for confirming",
                            timer: 3000,
                            showConfirmButton: false
                        });

                    } else {
                        Swal.fire("Blocked", "Notification permission not granted.", "warning");
                        setTimeout(requestPushPermission, 5000);
                    }
                } else {
                    setTimeout(requestPushPermission, 10000);
                }
            }

            if ((isIos || isMacSafari) && isStandalone) {
                requestPushPermission();
            }
        });
    </script>

    <script>
        function turnstileCallback(token) {
            console.log("CAPTCHA Verified:", token);
            let loginButton = document.getElementById('loginButton');
            loginButton.classList.remove('disabled-btn');
            loginButton.style.pointerEvents = "auto";
            loginButton.style.opacity = "1";
        }
    </script>
    <script>
        const BISTRO_PUSH_KEY = 'bistroPushPromptShown';
        if (localStorage.getItem(BISTRO_PUSH_KEY)) return;
        document.getElementById('iosPushPromptBtn')?.addEventListener('click', async () => {
            const permission = await Notification.requestPermission();
            if (permission === 'granted') {
                await registerServiceWorkerAndSubscribe();
            } else {
                Swal.fire("Permission Denied", "Notification permission was not granted.", "warning");
                localStorage.setItem(BISTRO_PUSH_KEY, 'true');
            }
        });
        document.getElementById('loginButton').addEventListener('click', function(event) {
            event.preventDefault();
            document.getElementById('preloader').style.display = 'flex';
            this.classList.add('disabled-btn');
            setTimeout(() => {
                window.location.href = "ms_sso.php<?php if ($uu) echo "?u=$uu"; ?>";
            }, 2000);
        });
    </script>
</body>

</html>