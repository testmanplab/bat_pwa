<?php
require_once "common_function.php";
require_once "session_header.php";
date_default_timezone_set('Asia/Dhaka');
load_env();
sanitize_all();
$logged_in = false;

if (isset($_SESSION['email'])) {
    $logged_in = true;
}
if ($logged_in) {
    if ($_SERVER['REQUEST_METHOD'] == 'GET') {
        if (!empty($_SESSION['email'])) $email = $_SESSION['email'];
        if (!empty($_SESSION['name'])) $name = $_SESSION['name'];
        if (!empty($_SESSION['emp_id'])) $emp_id = $_SESSION['emp_id'] ?? NULL;
        $name_split = splitName($name);
        $first_name = $name_split['first_name'];
        $last_name = $name_split['last_name'];
        $order_id = $_GET['order_id'];
        $url = getenv("BASE_URL") . "backend/api/pre_order_show";
        $query_params = http_build_query([
            'employee_id' => $emp_id,
            'order_id' => $order_id,
            'cancel_status' => '0',
        ]);
        $headers = [
            "Authorization: Basic " . getenv("AUTH_CODE"),
            "Username: " . getenv("AUTH_USERNAME"),
        ];
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url . '?' . $query_params);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($ch);
        curl_close($ch);
        $order_data = json_decode($response, true);
        $order_data = $order_data['data'][0];
        if (!$order_data) {
            header("Location: ./index.php");
            exit();
        }
    }
} else {
    header("Location: ./auth/login.php" . '?u=' .  getCurrentUrl());
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <title><?= getenv("APP_TITLE") ?></title>
    <link rel="manifest" href="./manifest.json">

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
            width: 500px;
            background: #dee5ed;
            /* border-radius: 12px; */
            overflow: hidden;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
            padding: 0px 20px 0px 20px;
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

        /* Order Confirmation Box - Gradient Centered Layout */
        .menu-section {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            padding: 25px;
            background: transparent;
            /* Fully transparent */
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }

        /* Menu Card Styling */
        .menu-item {
            background: rgba(255, 255, 255, 0.08);
            /* Frosted glass feel */
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
            padding: 25px;
            width: 100%;
            max-width: 480px;
            text-align: center;
            color: #ffffff;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .menu-item:hover {
            transform: scale(1.01);
            box-shadow: 0 14px 28px rgba(0, 0, 0, 0.35);
        }

        /* Menu Content */
        .menu-content {
            padding: 20px;
        }

        .menu-content h3 {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #e72582;
            /* BAT Yellow */
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .menu-content p {
            font-size: 16px;
            margin-bottom: 12px;
            color: #0e2b63;
            line-height: 1.6;
        }

        .menu-highlight {
            font-size: 15px;
            font-weight: bold;
            color: #00b1eb;
            /* BAT Cyan */
        }

        /* Menu Image Container */
        .menu-image-container {
            margin: 20px 0;
            border-radius: 15px;
            overflow: hidden;
            border: 5px solid #ffffff30;
            background: #0e2b63;
            width: 100%;
            height: 220px;
            display: flex;
            justify-content: center;
            align-items: center;
            transition: border-color 0.3s, transform 0.3s ease, box-shadow 0.3s ease;
        }

        .menu-image-container:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.25);
            border-color: #e72582;
            /* Light cyan accent */
        }

        .menu-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cancel-box {
            margin-top: 20px;
            padding: 5px 20px;
            border: 2px solid #ef7d00;
            /* BAT Orange */
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(4px);
            text-align: center;
        }


        .cancel-timer {
            font-size: 17px;
            font-weight: bold;
            color: #e72582;
            /* BAT Cyan */
            letter-spacing: 1px;
        }


        /* Button Group */
        /* .button-group {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 25px;
            gap: 15px;
        } */

        .button-group {
            display: flex;
            flex-wrap: wrap;
            /* Allow buttons to wrap on small screens */
            gap: 30px;
            /* Adds space between buttons */
            justify-content: center;
            align-items: center;
            margin: 15px 20px;
        }

        /* Individual Buttons Inside Button Group */
        .button-group .ordinary-button {
            flex: 1 1 100%;
            max-width: 220px;
            width: 100%;
            text-align: center;
        }

        /* Confirm Button */
        .ordinary-button {
            background: #28A745;
            color: #fff;
            padding: 9px 15px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s;
        }

        .ordinary-button:hover {
            background: #50af47;
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(33, 136, 56, 0.5);
        }

        /* Cancel Button */
        .cancel-button {
            background: #e72582;
            color: #fff;
            padding: 10px 15px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease, box-shadow 0.3s;
        }

        .cancel-button:hover {
            background: rgb(241, 79, 157);
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(33, 136, 56, 0.5);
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
            /* Ensure spacing above bottom ribbon */
        }

        /* ====== MOBILE: iPhone, Android, All Small Screens ====== */
        @media only screen and (max-width: 600px) {
            body {
                padding: 0;
                align-items: flex-start;
            }

            .container {
                width: 100%;
                padding: 0 10px;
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

            .menu-section {
                padding: 7px !important;
                width: 100% !important;
            }

            .menu-item {
                padding: 10px 3vw !important;
                max-width: 99vw !important;
                border-radius: 12px !important;
                font-size: 13px !important;
            }

            .menu-content {
                padding: 6px !important;
            }

            .menu-content h3 {
                font-size: 15px !important;
                gap: 4px !important;
            }

            .menu-content p {
                font-size: 12px !important;
                margin-bottom: 6px !important;
            }

            .menu-highlight {
                font-size: 12px !important;
            }

            .menu-image-container {
                margin: 10px auto !important;
                border-radius: 10px !important;
                width: 80% !important;
                /* ⬅️ reduced width */
                height: 180px !important;
                /* ⬆️ increased height */
                min-height: 180px !important;
                max-height: 200px !important;
            }

            .menu-image {
                border-radius: 7px !important;
                height: 100% !important;
                max-height: 180px !important;
                object-fit: cover !important;
            }

            .cancel-box {
                padding: 2px 8px !important;
                font-size: 11px !important;
                border-radius: 8px !important;
                margin-top: 10px !important;
                width: 95% !important;
            }

            .cancel-timer {
                font-size: 13px !important;
            }

            .button-group {
                display: flex !important;
                flex-direction: row !important;
                flex-wrap: wrap;
                justify-content: center;
                align-items: center;
                gap: 8px !important;
                margin: 15px 5px !important;
            }

            .button-group .ordinary-button,
            .button-group .cancel-button {
                flex: 1 1 45% !important;
                max-width: 45% !important;
                min-width: 120px !important;
                font-size: 12px !important;
                border-radius: 6px !important;
                padding: 8px 7px !important;
                width: auto !important;
                text-align: center;
            }

            .datetime-picker {
                font-size: 11px !important;
                padding: 6px !important;
                max-width: 99vw !important;
                border-radius: 6px !important;
            }

            .datetime-display {
                padding: 6px 10px !important;
                font-size: 11px !important;
                border-radius: 5px !important;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

</head>

<body>
    <div id="preloader">
        <div class="loader"></div>
    </div>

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
                        <img src=getenv("BASE_URL") . "assets/bat_bistro.png" alt="BAT Logo" class="logo">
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

        <!-- Order Confirmation Section -->
        <div class="menu-section">
            <div class="menu-item">
                <div class="menu-content">
                    <h3><i class="fas fa-check-circle"></i> Wanna Cancel Preorder?</h3>

                    <p><strong>For Meal:</strong> <span class="menu-highlight">Lunch</span></p>
                    <p><strong>Menu Item:</strong> <span class="menu-highlight"><?= $order_data['item_name'] ?></span></p>
                    <p><strong>For Date:</strong><br><span class="menu-highlight"><?= $order_data['for_date'] ?></span></p>


                    <p><strong>Cancel Time Remaining</strong><br>
                    <div class="cancel-box">
                        <div class="cancel-timer" id="countdown">04h : 29m : 13s</div>
                    </div>
                    </p>

                    <div class="menu-image-container">
                        <img src="<?= $order_data['item_pic'] ?>" alt="Ordered Meal" class="menu-image">
                    </div>
                </div>
            </div>
        </div>


        <div class="button-group">
            <button type="button" class="btn btn-danger cancel-button" id="cancelBtn">Cancel Order</button>
            <a href="./index.php">
                <button type="button" class="btn btn-success ordinary-button">Go to Home</button>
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
    <!-- Include SweetAlert2 Library -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmLogout() {
            Swal.fire({
                title: "Are you sure?",
                text: "Do you want to log out?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Confirm",
                cancelButtonText: "Go Back"
            }).then((result) => {
                if (result.isConfirmed) {
                    // Redirect to logout page
                    localStorage.removeItem("emp_id");
                    localStorage.removeItem("id_token");
                    localStorage.removeItem("email");
                    localStorage.removeItem("name");
                    window.location.href = "./auth/logout.php";
                }
            });
        }

        document.getElementById("cancelBtn").addEventListener("click", function() {
            Swal.fire({
                title: 'Are you sure to cancel your preorder?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Cancel it',
                cancelButtonText: 'No',
                reverseButtons: true,
                confirmButtonColor: '#e72582', // BAT Orange
                cancelButtonColor: '#50af47' // BAT Green
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: "Provide a reason for cancellation",
                        input: "text",
                        inputPlaceholder: "Enter your reason (optional)",
                        showCancelButton: true,
                        confirmButtonText: "Submit",
                        cancelButtonText: "Skip",
                        showLoaderOnConfirm: true,
                        preConfirm: (reason) => {
                            return reason || "No reason provided"; // Default if no reason given
                        }
                    }).then((reasonResult) => {
                        if (reasonResult.isConfirmed) {
                            cancelOrder(reasonResult.value);
                        }
                    });
                }
            });
        });

        function cancelOrder(cancelledReason) {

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
                url: getenv("BASE_URL") . "backend/api/pre_order_cancel",
                type: "GET",
                data: {
                    order_id: "<?= $order_id ?>",
                    employee_id: "<?= $emp_id ?>",
                    cancelled_by: "<?= $email ?>",
                    for_date: "<?= $order_data['for_date'] ?>",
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

            // Define target deadlines for today
            const sixPM = new Date();
            sixPM.setHours(18, 0, 0, 0); // 6:00 PM

            const elevenFiftyNinePM = new Date();
            elevenFiftyNinePM.setHours(23, 59, 0, 0); // 11:59 PM

            // Time remaining to 6 PM
            let diffSixPM = sixPM - now;
            if (diffSixPM > 0) {
                let hours = Math.floor(diffSixPM / (1000 * 60 * 60));
                let minutes = Math.floor((diffSixPM % (1000 * 60 * 60)) / (1000 * 60));
                let seconds = Math.floor((diffSixPM % (1000 * 60)) / 1000);
                document.getElementById("time-left-green").textContent =
                    `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            } else {
                document.getElementById("time-left-green").textContent = "00:00:00";
            }

            // Time remaining to 11:59 PM
            let diffCancel = elevenFiftyNinePM - now;
            if (diffCancel > 0) {
                let hours = Math.floor(diffCancel / (1000 * 60 * 60));
                let minutes = Math.floor((diffCancel % (1000 * 60 * 60)) / (1000 * 60));
                let seconds = Math.floor((diffCancel % (1000 * 60)) / 1000);
                document.getElementById("time-left-orange").textContent =
                    `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            } else {
                document.getElementById("time-left-orange").textContent = "00:00:00";
            }
        }

        setInterval(updateTimeLeft, 1000);

        function updateCountdown() {
            const now = new Date();
            const midnight = new Date();
            midnight.setHours(24, 0, 0, 0);

            const diff = midnight - now;
            const hours = Math.floor(diff / 1000 / 60 / 60);
            const minutes = Math.floor((diff / 1000 / 60) % 60);
            const seconds = Math.floor((diff / 1000) % 60);

            document.getElementById('countdown').textContent =
                `${hours.toString().padStart(2, '0')}h : ${minutes.toString().padStart(2, '0')}m : ${seconds.toString().padStart(2, '0')}s`;
        }

        setInterval(updateCountdown, 1000);
        updateCountdown();
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const preloader = document.getElementById('preloader');
            if (preloader) {
                preloader.style.display = 'none';
            }
        });
    </script>
    <script src="sw-footer.js"></script>
</body>

</html>