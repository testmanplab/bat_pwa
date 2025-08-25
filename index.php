<?php
require_once "common_function.php";
require_once "session_header.php";
date_default_timezone_set('Asia/Dhaka');
sanitize_all();
$logged_in = false;
$hasPendingOrder = false; // Default to false

if (isset($_SESSION['email'])) {
    $logged_in = true;
}

if ($logged_in) {
    $pdo = get_db();
    $main_dashboard = false;
    $email = '';
    $name = '';
    if ($_SERVER['REQUEST_METHOD'] == 'GET') {
        if (!empty($_SESSION['email'])) $email = $_SESSION['email'];
        if (!empty($_SESSION['name'])) $name = $_SESSION['name'];
        if (!empty($_SESSION['emp_id'])) $emp_id = $_SESSION['emp_id'] ?? NULL;
        $name_split = splitName($name);
        $first_name = $name_split['first_name'];
        $last_name = $name_split['last_name'];
        if (!empty($emp_id)) {
            $main_dashboard = true;
        }
        if ($main_dashboard) {

            $headers = [
                "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
                "Username: prod_user"
            ];

            $url = "https://batcanteen.com/bat_pwa/backend/api/order_show";
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d', strtotime('+1 days'));
            $query_params = http_build_query([
                'start_date' => $start_date,
                'end_date' => $end_date,
                'employee_id' => $emp_id,
            ]);
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url . '?' . $query_params);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $response = curl_exec($ch);
            curl_close($ch);
            $order_data = json_decode($response, true);


            $pending_order = null;
            $meal_type = "Lunch";
            $latest_order_date = false;

            if ($order_data['status'] == 200) {
                $decoded_data = json_decode($order_data['data'], true);
                $decoded_data = $decoded_data['data'];

                foreach ($decoded_data as $order) {
                    if (($order['order_status'] === "pending" && $order['order_status'] !== "expired") && !$pending_order) {
                        $pending_order = [
                            "item_name" => $order['item_name'] ?? 'N/A',
                            "item_image" => $order['item_pic'] ?? 'N/A',
                            "item_details" => $order['item_details'] ?? 'N/A',
                            "employee_id" => $order['orderer_id'] ?? 'N/A',
                            "otp" => $order['unique_id'] ?? 'N/A',
                            "order_date" => $order['for_date'] ?? 'N/A',
                            "meal_type" => $meal_type
                        ];
                        $hasPendingOrder = true;
                        $formattedDate = 'N/A';
                        if ($pending_order['order_date'] !== 'N/A') {
                            $dateObj = DateTime::createFromFormat('Y-m-d', $pending_order['order_date']);
                            $formattedDate = $dateObj ? $dateObj->format('j F Y') : 'Invalid date';
                        }
                        if (!$latest_order_date) {
                            $order_date_kk = $order['order_date_time'];
                            $order_date_kk = date('Y-m-d', strtotime($order_date_kk));
                            $latest_order_date = true;
                        }
                    }
                }
            }
        } else {
            $text = "Your Email: $email. Sorry, access denied, if you think it is a mistake, please contact your administrator";
            $text = urlencode($text);
            header("location: error_page.php?msg=$text");
        }
    }
} else {
    header('location: auth/login.php' . '?u=' .  getCurrentUrl());
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <title>BAT BISTRO</title>
    <link rel="manifest" href="./manifest.json">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat&family=Roboto&display=swap" rel="stylesheet">
    <style>
        /* General Reset */
        body {
            /* font-family: Cambria, Cochin, Georgia, Times, 'Times New Roman', serif; */
            font-family: 'Montserrat', 'Roboto', 'Avenir', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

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

        /* Main Container */
        .container {
            max-width: 500px;
            width: 100%;
            background: #dee5ed;
            overflow: hidden;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
            color: white;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Loader Wrapper */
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

        /* Loader */
        .loader {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            max-width: 500px;
            height: 100vh;
            background: transparent;
            border-radius: 12px;
            position: relative;
        }

        /* Animated Loader Effect */
        .loader::before {
            content: "";
            width: 80px;
            height: 80px;
            border: 8px solid rgba(255, 255, 255, 0.3);
            border-top-color: #00b1eb;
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

        /* Header Container Layout */
        .header-container {
            display: flex;
            flex-direction: column;
            background: #ffffff;
            padding: 7px 15px;
        }

        /* Top row with user and logo */
        .header-top-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Left and right sections inside top row */
        .left-section .user-info {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .greeting {
            font-size: 17px;
            font-weight: bolder;
            color: #0e2b63;
            margin: 0;
        }

        .right-section .logo {
            width: 80px;
            height: auto;
        }

        /* Time section in bottom row */
        .time-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            width: 100%;
            padding: 6px 10px;
            margin: 10px auto;
        }

        /* Shared Pill Style */
        .time-pill {
            flex: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 4px 10px;
            border-radius: 5px;
            /* more pill-like */
            font-size: 12px;
            font-weight: bold;
            color: white;
            gap: 6px;
            min-width: 150px;
        }

        /* Specific Pills */
        .edit-pill {
            background-color: #004f9f;
            /* BAT mid blue */
        }

        .cancel-pill {
            background-color: #5a328a;
            /* BAT purple */
        }

        .pill-label {
            white-space: nowrap;
        }

        .pill-time {
            background: #ffffff;
            color: #333;
            padding: 2px 10px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 12px;
        }

        .pending-order {
            /* background: #ffffff; */
            width: 95%;
            max-width: 450px;
            margin: 10px auto;
            font-family: 'Segoe UI', sans-serif;
            /* box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1); */
            overflow: hidden;
        }

        .pending-header-banner {
            background-color: #e72582;
            border-radius: 5px;
            /* BAT Magenta */
            color: white;
            font-size: 15px;
            font-weight: bold;
            padding: 10px 20px;
            text-align: center;
        }

        /* Pending Box */
        .pending-box {
            padding: 15px;
            text-align: center;
        }

        /* Blue box below the image */
        .food-info-box {
            background: #0e2b63;
            color: white;
            padding: 10px 10px;
            font-size: 13px;
            border-radius: 10px;
            text-align: left;
            line-height: 1.4;
            max-width: 350px;
            margin: 0 auto;
        }

        .food-info-box strong {
            display: block;
            color: #ffbb00;
            font-size: 15px;
            margin-top: 10px;
        }

        .food-info-box p {
            font-size: 15px;
            margin-left: 15px;
            margin-top: -5px;
        }

        .order-image-container {
            margin: 0 auto;
            text-align: center;
            overflow: hidden;
            border-radius: 10px;
            max-width: 350px;
            aspect-ratio: 4 / 3;
            background: #f4f4f4;
        }

        .order-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border: 5px solid #ffffff;
            border-radius: 10px;
            display: block;
        }

        .meal-details {
            text-align: center;
            padding: 10px 20px 0;
            color: #333;
            font-size: 15px;
        }

        .meal-details p {
            margin: 6px 0;
            color: #0e2b63;
        }

        .otp-box {
            display: inline-block;
            padding: 4px 12px;
            background: #e9f0fb;
            color: #0e2b63;
            font-weight: bold;
            font-size: 14px;
            border-radius: 6px;
            border: 1px solid #c0d0e0;
            letter-spacing: 1px;
        }

        .button-container {
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .button-container a {
            text-decoration: none;
        }

        .full-width-button {
            width: 80%;
            padding: 10px;
            border: none;
            font-weight: bold;
            font-size: 13px;
            color: white;
            border-radius: 10px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            margin: 0 auto;
            display: block;
        }

        .full-width-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .edit-order-button {
            background-color: #e72582;
            /* Pink */
        }

        .cancel-order-button {
            background-color: #ffbb00;
            /* Yellow */
            color: #000;
        }

        .order-more-button {
            background-color: #50af47;
            /* Green */
        }

        /* No Pending Order Styling */
        .no-pending-header {
            background-color: #004f9f;
            border-radius: 5px;
            color: white;
            font-size: 16px;
            font-weight: bold;
            padding: 10px 20px;
            text-align: center;
        }

        .no-meal-details {
            text-align: center;
            padding: 10px 20px 0;
            font-size: 14px;
        }

        .no-order-text {
            font-size: 16px;
            margin: 10px 0;
            color: #ef7d00;
        }

        .order-now-button {
            background: #ef7d00;
            color: white;
            font-size: 14px;
            font-weight: bold;
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        .order-now-button:hover {
            background: #ffbb00;
            transform: scale(1.05);
        }

        .order-suggestion {
            font-size: 14px;
            margin-top: 10px;
            color: #00b1eb;
        }

        /* Hide/Show Elements */
        .hidden {
            display: none;
        }

        /* Order History Card - Dark Gradient with Elevation */
        .order-history {
            background: #004f9f;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 11px;
            width: 90%;
            border-radius: 13px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
            font-size: 15px;
            font-weight: bold;
            margin: 10px auto;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }

        /* Hover Effect */
        .order-history:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35);
        }

        /* Paragraph Text */
        .order-history p {
            margin: 0;
            color: #ffffff;
        }

        /* Link Styling */
        .order-history a {
            text-decoration: none;
            color: #ffbb00;
            /* BAT Yellow */
            font-weight: bold;
            transition: color 0.3s;
        }

        .order-history a:hover {
            color: #00b1eb;
            /* BAT Cyan for hover */
        }

        /* Buttons */
        .history-button {
            background: #28A745;
            color: #fff;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        .history-button:hover {
            background: #50af47;
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(33, 136, 56, 0.5);
        }

        .disabled-button {
            opacity: 0.5;
            /* Make it appear faded */
            cursor: not-allowed;
            /* Show a disabled cursor */
        }


        /* DateTime Picker */
        .datetime-picker {
            display: flex;
            justify-content: center;
            align-items: center;
            background: #ffffff;
            padding: 10px;
            border-radius: 10px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            width: 95%;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
            margin-top: auto;
        }

        .datetime-display {
            background: #f8f8f8;
            color: #333;
            padding: 10px 15px;
            border-radius: 10px;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .separator {
            font-weight: bold;
        }

        /* Bottom Ribbon Fix */
        .bottom-head {
            margin-top: 5px;
        }

        /* Responsive: All Mobile Devices */
        @media only screen and (max-width: 600px) {
            body {
                padding: 0;
                margin: 0;
                font-size: 14px;
                align-items: flex-start;
            }

            .container {
                padding: 0px 10px;
                box-shadow: none;
            }

            .header-container {
                padding: 12px 10px;
            }

            .greeting {
                font-size: 16px;
            }

            .header-top-row {
                flex-direction: row !important;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
            }

            .right-section .logo {
                width: 70px;
                height: auto;
            }

            .time-section {
                flex-direction: row;
                justify-content: space-between;
                align-items: stretch;
                gap: 7px;
                padding: 4px 8px;
            }

            .time-pill {
                flex: 1;
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 4px 8px;
                border-radius: 6px;
                font-size: 11px;
                gap: 6px;
                min-width: auto;
                overflow: hidden;
                box-sizing: border-box;
            }

            .pill-label {
                font-size: 11px;
                white-space: nowrap;
                flex-shrink: 1;
            }

            .pill-time {
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                background: #ffffff;
                color: #333;
                padding: 2px 8px;
                border-radius: 4px;
                font-weight: bold;
                font-size: 10px;
                flex-shrink: 0;
            }

            .pending-order {
                width: 100%;
                margin: 15px 0;
            }

            .order-image {
                max-width: 100%;
                height: auto;
            }

            .food-info-box {
                max-width: 100%;
                font-size: 12px;
                padding: 10px;
            }

            .meal-details {
                padding: 10px;
                font-size: 13px;
            }

            .otp-box {
                font-size: 13px;
                padding: 4px 10px;
            }

            .button-container {
                padding: 15px 10px;
            }

            .full-width-button {
                font-size: 11px;
                padding: 10px;
            }

            .no-meal-details {
                padding: 10px;
                font-size: 13px;
            }

            .order-history {
                flex-direction: row !important;
                align-items: center;
                justify-content: space-between;
                flex-wrap: nowrap;
                width: 100%;
                gap: 10px;
                font-size: 13px;
            }

            .datetime-picker {
                padding: 8px 10px;
                box-sizing: border-box;
                width: 100%;
                max-width: 100%;
            }

            .datetime-display {
                flex-direction: row !important;
                justify-content: center;
                flex-wrap: wrap;
                gap: 5px;
                padding: 8px 10px;
                font-size: 11px;
                width: 100%;
                box-sizing: border-box;
            }

            .head {
                height: 6px;
            }

            .order-now-button {
                width: 100%;
                font-size: 13px;
                padding: 10px;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <div id="preloader">
        <div class="loader"></div>
    </div>

    <?php if ($main_dashboard): ?>
        <div class="container">
            <!-- Top Color Ribbon -->
            <div class="head"></div>

            <!-- Combined Header Section with White Background -->
            <div class="header-container">
                <!-- First Row: User info + Logo -->
                <div class="header-top-row">
                    <div class="left-section">
                        <div class="user-info">
                            <p class="greeting">Hello <?= $first_name ?>!</p>
                        </div>
                    </div>
                    <div class="right-section">
                        <a href="./index.php">
                            <img src="https://batcanteen.com/bat_pwa/assets/bat_bistro.png" alt="BAT Logo" class="logo">
                        </a>
                    </div>
                </div>

                <!-- Second Row: Timers -->
                <div class="time-section">
                    <div class="time-pill edit-pill">
                        <span class="pill-label">Edit time</span>
                        <span class="pill-time" id="time-left-green">00:00:00</span>
                    </div>
                    <div class="time-pill cancel-pill">
                        <span class="pill-label">Cancel time</span>
                        <span class="pill-time" id="time-left-orange">00:00:00</span>
                    </div>
                </div>

            </div>


            <!-- Pending Order Section -->
            <div class="pending-order" id="pendingOrderSection">
                <div id="orderExists">
                    <div class="pending-header-banner">
                        You have an order waiting for you!
                    </div>
                    <?php if ($pending_order): ?>
                        <div class="pending-box">

                            <div class="food-info-box">
                                <div class="order-image-container">
                                    <img src="<?= htmlspecialchars(stripslashes($pending_order['item_image']), ENT_QUOTES, 'UTF-8') ?>" alt="Meal Image" class="order-image">
                                </div>
                                <p><strong><?= htmlspecialchars($pending_order['item_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <p>
                                <p><?= htmlspecialchars($pending_order['item_details'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>

                            <div class="meal-details">
                                <p><strong>Meal for</strong> <?= htmlspecialchars($pending_order['meal_type'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p><strong>Date:</strong> <?= htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8') ?></p>
                                <p><strong>OTP:</strong> <span class="otp-box"><?= htmlspecialchars($pending_order['otp'], ENT_QUOTES, 'UTF-8') ?></span></p>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="button-container">
                        <a href="./edit_order.php?order_id=<?= $pending_order['otp'] ?>">
                            <button class="full-width-button edit-order-button">Click to edit order</button>
                        </a>
                        <button class="full-width-button cancel-order-button"
                            onclick="confirmCancelOrder('<?= $pending_order['otp'] ?>', '<?= $email ?>')">Click to Cancel order</button>
                        <a href="./both_order.php" id="orderNowBtn">
                            <button class="full-width-button order-more-button">Click to order more</button>
                        </a>
                    </div>
                </div>

                <!-- No Pending Order Section (Visible when there are no pending orders) -->
                <div id="noOrderExists" class="hidden">
                    <div class="pending-box">
                        <div class="no-pending-header">You have no pending orders today!</div>
                        <div class="no-meal-details">
                            <p class="no-order-text">If you want to book a meal, click below.</p>
                            <a href="./both_order.php">
                                <button class="order-now-button">Order Now</button>
                            </a>
                            <p class="order-suggestion">Order your meal in advance to avoid last-minute rush!</p>
                        </div>
                    </div>
                </div>

                <div id="noOrderExists_Notime" class="hidden">
                    <div class="no-meal-details">
                        <p class="no-order-text">Thanks for stopping by! Ordering isn't available now.</p>
                        <p class="order-suggestion">Try placing your order after 12:00am!</p>
                    </div>
                </div>
            </div>

            <!-- Order History -->
            <div class="order-history">
                <p>Wanna see order history?</p>
                <a href="./order_lists.php">
                    <button type="button" class="btn btn-success btn-sm history-button">View History</button>
                </a>
            </div>


            <!-- DateTime Picker (Now Right Above Bottom Ribbon) -->
            <div class="datetime-picker">
                <div class="datetime-display">
                    <span id="current-date"></span>
                    <span class="separator">|</span>
                    <span id="current-time"></span>
                </div>
            </div>

            <!-- Bottom Color Ribbon -->
            <div class="head bottom-head"></div>


        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                const preloader = document.getElementById('preloader');
                if (preloader) {
                    preloader.style.display = 'none';
                }
            });
        </script>
        <script>
            function confirmCancelOrder(orderId, cancelledBy) {
                Swal.fire({
                    title: "Are you sure?",
                    text: "Do you want to cancel this order?",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#d33",
                    cancelButtonColor: "#3085d6",
                    confirmButtonText: "Yes, cancel it",
                    cancelButtonText: "No"
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: "Provide a reason for cancellation",
                            input: "text",
                            inputPlaceholder: "Enter your reason",
                            showCancelButton: true,
                            confirmButtonText: "Submit",
                            cancelButtonText: "Go Back",
                            showLoaderOnConfirm: true,
                            inputValidator: (value) => {
                                const trimmed = value.trim();
                                if (!trimmed) {
                                    return "Reason cannot be empty";
                                }
                                if (trimmed.length < 2) {
                                    return "Please enter at least 2 characters";
                                }
                            },
                            preConfirm: (reason) => {
                                return reason.trim();
                            }
                        }).then((reasonResult) => {
                            if (reasonResult.isConfirmed) {
                                cancelOrder(orderId, cancelledBy, reasonResult.value);
                            }
                        });
                    }
                });
            }

            function cancelOrder(orderId, cancelledBy, cancelledReason) {

                const now = new Date();
                let elevenFiftyNinePM = new Date();
                elevenFiftyNinePM.setHours(23, 59, 0, 0);
                let diffElevenFiftyNinePM = elevenFiftyNinePM - now;
                if (diffElevenFiftyNinePM < 0) {
                    Swal.fire({
                        title: "Error",
                        text: "Cannot cancel an order more than 11:59 PM today.",
                        icon: "error",
                        timer: 5000, // Auto close after 5 seconds
                        showConfirmButton: true, // Show "OK" button
                        confirmButtonText: "OK"
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.reload();
                        }
                    });
                    return;
                }

                $.ajax({
                    url: "https://batcanteen.com/bat_pwa/backend/api/order_cancel",
                    type: "GET",
                    data: {
                        order_id: orderId,
                        cancelled_by: cancelledBy,
                        cancelled_reason: cancelledReason
                    },
                    headers: {
                        "Authorization": "Basic cHJvZF9wd2FfYmF0X25ldw==",
                        "Username": "prod_user",
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    success: function(response) {
                        response = JSON.parse(response);
                        if (response.status === 200) {
                            Swal.fire({
                                title: "Cancelled!",
                                text: "Your order has been cancelled successfully.",
                                icon: "success",
                                timer: 5000, // Auto close after 5 seconds
                                showConfirmButton: true, // Show "OK" button
                                confirmButtonText: "OK"
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    window.location.reload();
                                }
                            });
                            setTimeout(() => {
                                window.location.reload();
                            }, 5000);
                        } else {
                            Swal.fire({
                                title: "Error",
                                text: response.message || "Cancellation failed.",
                                icon: "error",
                                timer: 5000, // Auto close after 5 seconds
                                showConfirmButton: true, // Show "OK" button
                                confirmButtonText: "OK"
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    // If user clicks "OK", refresh immediately
                                    window.location.reload();
                                }
                            });
                            setTimeout(() => {
                                window.location.reload();
                            }, 5000);
                        }

                    },
                    error: function(xhr) {
                        Swal.fire({
                            title: "Error",
                            text: "Something went wrong! Please try again.",
                            icon: "error"
                        });
                    }
                });
            }
        </script>

        <script>
            let hasPendingOrder = <?= json_encode($hasPendingOrder); ?>; // Dynamically set from PHP

            document.addEventListener('DOMContentLoaded', function() {

                window.userData = {
                    emp_id: "<?php echo $_SESSION['emp_id'] ?? ''; ?>",
                    id_token: "<?php echo $_SESSION['id_token'] ?? ''; ?>",
                    email: "<?php echo $_SESSION['email'] ?? ''; ?>",
                    name: "<?php echo $_SESSION['name'] ?? ''; ?>"
                };
                if (window.userData) {
                    localStorage.setItem("emp_id", window.userData.emp_id);
                    localStorage.setItem("id_token", window.userData.id_token);
                    localStorage.setItem("email", window.userData.email);
                    localStorage.setItem("name", window.userData.name);
                }

                const now = new Date();
                const currentHour = now.getHours();

                if (hasPendingOrder) {
                    document.getElementById("orderExists").style.display = "block";
                    document.getElementById("noOrderExists").style.display = "none";
                } else {
                    document.getElementById("orderExists").style.display = "none";
                    document.getElementById("noOrderExists").style.display = "block";
                }

                // Show Order Now only before 6 PM
                if (currentHour < 18) {
                    if (hasPendingOrder) {
                        document.getElementById("orderNowBtn").classList.remove("hidden"); // show in header only if pending
                    } else {
                        document.getElementById("orderNowBtn").classList.add("hidden"); // hide from header if no pending order
                    }
                } else {
                    disableOrderButton();
                    disableNewOrderText();
                }

                const currentTimeElement = document.getElementById('current-time');

                function updateDateTime() {
                    const now = new Date();
                    const timeOptions = {
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: true
                    };
                    const dateOptions = {
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    };

                    currentTimeElement.textContent = now.toLocaleTimeString([], timeOptions);
                }

                updateDateTime();
                setInterval(updateDateTime, 60000);
            });
        </script>
        <script>
            function updateDateTime() {
                const now = new Date();
                const dateOptions = {
                    weekday: 'long',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                };
                const timeOptions = {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                };

                document.getElementById("current-date").textContent = now.toLocaleDateString("en-GB", dateOptions);
                document.getElementById("current-time").textContent = now.toLocaleTimeString("en-GB", timeOptions).replace(" ", "");
            }

            updateDateTime();
            setInterval(updateDateTime, 1000);

            function updateTimeLeft() {
                const now = new Date();
                const tomorrow = new Date();
                tomorrow.setDate(now.getDate() + 1);
                tomorrow.setHours(0, 0, 0, 0);

                let orderDate = new Date("<?= $pending_order['order_date'] ?? '' ?>");
                orderDate.setHours(0, 0, 0, 0);

                const isForTomorrow = orderDate.getTime() === tomorrow.getTime();

                let sixPM = new Date();
                sixPM.setHours(18, 0, 0, 0); // 6 PM today

                let elevenFiftyNinePM = new Date();
                elevenFiftyNinePM.setHours(23, 59, 0, 0); // 11:59 PM today

                let diffSixPM = sixPM - now;
                let diffCancel = elevenFiftyNinePM - now;

                // --- Edit Button ---
                if ((isForTomorrow && diffSixPM < 0) || now.getDay() === 4 || now.getDay() === 5 || orderDate < now) {
                    document.getElementById("time-left-green").textContent = "00:00:00";
                    disableEditButton();
                } else {
                    let hours = Math.floor(diffSixPM / (1000 * 60 * 60));
                    let minutes = Math.floor((diffSixPM % (1000 * 60 * 60)) / (1000 * 60));
                    let seconds = Math.floor((diffSixPM % (1000 * 60)) / 1000);
                    document.getElementById("time-left-green").textContent =
                        `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                }

                // --- Cancel Button ---
                if ((isForTomorrow && diffCancel < 0) || orderDate < now) {
                    document.getElementById("time-left-orange").textContent = "00:00:00";
                    disableCancelButton();
                } else {
                    let hours = Math.floor(diffCancel / (1000 * 60 * 60));
                    let minutes = Math.floor((diffCancel % (1000 * 60 * 60)) / (1000 * 60));
                    let seconds = Math.floor((diffCancel % (1000 * 60)) / 1000);
                    document.getElementById("time-left-orange").textContent =
                        `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                }

                // Disable order now button after 6 PM
                if (diffSixPM < 0) {
                    disableOrderButton();
                    disableNewOrderText();
                }
            }



            function disableEditButton() {
                let editButton = document.querySelector(".edit-order-button");
                let editLink = editButton ? editButton.closest("a") : null;
                if (editButton) {
                    editButton.disabled = true;
                    editButton.style.pointerEvents = "none";
                    editButton.classList.add("disabled-button");
                }
                if (editLink) {
                    editLink.style.pointerEvents = "none";
                    editLink.style.opacity = "0.5";
                    editLink.removeAttribute("href");
                }
            }

            function disableOrderButton() {
                let orderButton = document.querySelector("#orderNowBtn");
                let orderLink = orderButton ? orderButton.closest("a") : null;
                if (orderButton) {
                    orderButton.disabled = true;
                    orderButton.style.pointerEvents = "none";
                    orderButton.classList.add("disabled-button");
                }
                if (orderLink) {
                    orderLink.style.pointerEvents = "none";
                    orderLink.style.opacity = "0.5";
                    orderLink.removeAttribute("href");
                }
            }

            function disableNewOrderText() {
                let newOrderText = document.querySelector("#noOrderExists");
                if (newOrderText) {
                    newOrderText.style.display = "none";
                }
                let newOrderText1 = document.querySelector("#noOrderExists_Notime");
                if (newOrderText1) {
                    newOrderText1.style.display = "block";
                }
            }

            function disableCancelButton() {
                let cancelButton = document.querySelector(".cancel-order-button");
                if (cancelButton) {
                    cancelButton.disabled = true;
                    cancelButton.style.pointerEvents = "none";
                    cancelButton.classList.add("disabled-button");
                    cancelButton.setAttribute("onclick", "return false;");
                }
            }

            updateTimeLeft();
            setInterval(updateTimeLeft, 1000);
        </script>
    <?php endif; ?>
    <script src="sw-footer.js"></script>
</body>

</html>