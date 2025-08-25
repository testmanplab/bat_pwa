<?php
require_once "common_function.php";
require_once "session_header.php";
date_default_timezone_set('Asia/Dhaka');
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
        $text = $_GET['msg'];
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
            background: linear-gradient(135deg, #0e2b63, #004f9f);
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

        /* Header */
        .header {
            display: flex;
            width: 100%;
            justify-content: space-between;
            align-items: center;
            margin: 10px auto;
        }

        .logo {
            width: 90px;
        }

        .logout-button {
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
            outline: none;
        }

        .logout-button img {
            width: 25px;
            height: auto;
        }

        /* Divider */
        .divider {
            border: none;
            height: 1px;
            background: #ddd;
            margin: 10px 0;
        }

        /* Container styling */
        .order-header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 18px;
            margin-top: 15px;
            border-radius: 10px;
            color: white;
            font-size: 18px;
            font-weight: bold;
        }

        /* Hello User text */
        .order-header {
            color: #ffbb00;
            font-weight: bold;
            font-size: 18px;
        }

        /* Buttons */
        .ordinary-button {
            background: #28A745;
            color: #fff;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        .ordinary-button:hover {
            background: #50af47;
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(33, 136, 56, 0.5);
        }

        /* Hide the Order button dynamically */
        .hidden {
            display: none;
        }

        .pending-order {
            background: linear-gradient(#004f9f, #0e2b63);
            padding: 25px;
            border-radius: 15px;
            color: white;
            text-align: center;
            font-size: 16px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
            margin: 15px auto;
            width: 95%;
        }

        /* Title Styling */
        .pending-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        /* Pending Box */
        .pending-box {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 10px;
            box-shadow: inset 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease-in-out;
        }

        .pending-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }

        /* Highlighted Meal Type */
        .pending-meal {
            color: #ffbb00;
            font-size: 17px;
            font-weight: bold;
        }

        /* OTP Box */
        .otp-box {
            font-size: 13px;
            font-weight: bold;
            background: white;
            padding: 5px 7px;
            display: inline-block;
            border-radius: 5px;
            letter-spacing: 1px;
            color: #0e2b63;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        }

        /* Time Left Section */
        .time-left-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 30px;
            text-align: center;
        }

        /* Time Box */
        .time-box {
            font-size: 15px;
            font-weight: bold;
        }

        /* Time Circle */
        .time-circle {
            width: 90px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 15px;
            color: white;
            padding: 5px;
        }

        .time-left-orange {
            background: #ffffff;
            color: #333;
            border: 2px solid #e72582;
        }

        .time-left-green {
            background: #ffffff;
            color: #333;
            border: 2px solid #50af47;
        }

        /* Buttons */
        .ordinary-button {
            background: #28A745;
            color: #fff;
            padding: 8px 12px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        .ordinary-button:hover {
            background: #50af47;
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(33, 136, 56, 0.5);
        }

        .edit-order-button {
            color: white;
            font-weight: bold;
            border: 2px solid #50af47;
            border-radius: 10px;
            margin-top: 5px;
            width: 70px;
        }

        .edit-order-button:hover {
            background: #50af47;
        }

        .cancel-order-button {
            color: white;
            font-weight: bold;
            border: 2px solid #e72582;
            border-radius: 10px;
            margin-top: 5px;
            width: 70px;
        }

        .cancel-order-button:hover {
            background: #FF69B4;
            border: 2px solid #e72582 !important;
        }

        /* No Pending Order Styling */
        .no-order-text {
            font-size: 16px;
            margin: 10px 0;
            color: #ffbb00;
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
            background: linear-gradient(135deg, #0e2b63, #004f9f);
            /* BAT dark to mid blue */
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 24px;
            width: 90%;
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
            font-size: 16px;
            font-weight: 600;
            margin: 20px auto;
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
            font-weight: 700;
            transition: color 0.3s;
        }

        .order-history a:hover {
            color: #00b1eb;
            /* BAT Cyan for hover */
        }

        /* Last Order Container - Glass Gradient */
        .last-order {
            background: linear-gradient(135deg, #0e2b63, #004f9f);
            color: #ffffff;
            padding: 25px;
            border-radius: 16px;
            width: 95%;
            margin: 20px auto;
            text-align: left;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
            position: relative;
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }

        /* Order List Header */
        .order-list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 15px;
            margin-left: 10px;
            color: #ffbb00;
        }

        /* Delivered Order List */
        .delivered-order-list {
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            padding: 20px;
            border-radius: 16px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        /* Optional Glow Overlay */
        .delivered-order-list::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.05);
            pointer-events: none;
        }

        /* Hover Effect */
        .delivered-order-list:hover {
            transform: scale(1.02);
            background: rgba(255, 255, 255, 0.12);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35);
        }

        /* Order Date */
        .otp-container {
            display: flex;
            align-items: center;
            font-size: 14px;
            font-weight: bold;
            color: #0e2b63;
        }

        .date-box {
            background: #f0f0f0;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 14px;
            display: inline-block;
        }

        /* Order Content */
        .order-content {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-top: 12px;
            flex-wrap: wrap;
        }

        /* Image Container */
        .order-image-container {
            flex-shrink: 0;
            width: 50%;
            max-width: 200px;
            border-radius: 10px;
            overflow: hidden;
        }

        .order-image {
            width: 100%;
            height: auto;
            border-radius: 10px;
            object-fit: cover;
            border: 3px solid #ffffff30;
        }

        /* Info */
        .order-info {
            flex: 1;
        }

        .order-title {
            font-weight: bold;
            font-size: 18px;
            color: #ffbb00;
            margin-bottom: 6px;
        }

        .order-text {
            font-size: 14px;
            color: #ffffff;
        }

        /* Status Tags */
        .order-status {
            font-weight: bold;
            padding: 4px 10px;
            border-radius: 6px;
            display: inline-block;
        }

        .pending {
            color: #e72582;
            background: rgba(231, 37, 130, 0.15);
        }

        .completed {
            color: #28A745;
            background: rgba(40, 167, 69, 0.15);
        }

        /* Divider */
        .divider {
            border: 0;
            height: 1px;
            background: rgba(255, 255, 255, 0.2);
            margin: 18px 0;
        }

        /* Edit/Cancel Info */
        .edit-cancel-info {
            text-align: center;
            font-size: 14px;
            color: #ffffff;
            font-weight: bold;
            background: rgba(255, 255, 255, 0.1);
            padding: 10px;
            border-radius: 10px;
            margin-top: 15px;
            backdrop-filter: blur(4px);
        }

        .edit-cancel-highlight {
            color: #ffbb00;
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
            .container {
                max-width: 100vw !important;
                min-height: 100vh !important;
                padding: 0 2vw 0 2vw !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                font-size: 1rem;
            }

            .head,
            .bottom-head {
                height: 7px !important;
            }

            .header {
                margin: 8px auto;
                flex-direction: row;
            }

            .logo {
                width: 60px !important;
            }

            .logout-button img {
                width: 20px !important;
            }

            .order-header-container {
                padding: 8px 8px !important;
                font-size: 16px;
            }

            .order-header {
                font-size: 15px !important;
            }

            .pending-order {
                padding: 10px !important;
                font-size: 15px;
                width: 99% !important;
            }

            .pending-title {
                font-size: 15px !important;
            }

            .pending-box {
                padding: 8px !important;
                font-size: 14px;
            }

            .pending-meal {
                font-size: 15px !important;
            }

            .otp-box {
                font-size: 12px !important;
                padding: 3px 4px !important;
            }

            .time-left-container {
                display: flex !important;
                flex-direction: row !important;
                justify-content: space-around !important;
                align-items: flex-start !important;
                gap: 10px !important;
                margin: 15px 0 !important;
            }

            .time-box {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                flex: 1;
                text-align: center;
            }

            .time-circle {
                width: 80px !important;
                height: 35px !important;
                font-size: 13px !important;
                border-radius: 8px !important;
            }

            .edit-order-button,
            .cancel-order-button {
                width: 80px !important;
                text-align: center;
                font-size: 13px !important;
                margin-top: 10px !important;
                padding: 6px 0 !important;
                border-radius: 8px !important;
            }

            .order-now-button {
                font-size: 13px !important;
                padding: 8px 12px !important;
                border-radius: 6px;
            }

            .order-history,
            .last-order {
                padding: 10px !important;
                font-size: 14px !important;
                width: 99% !important;
                margin: 12px auto !important;
                border-radius: 10px !important;
            }

            .order-list-header {
                font-size: 16px !important;
                margin-bottom: 7px !important;
            }

            .delivered-order-list {
                padding: 10px !important;
                font-size: 13px !important;
                border-radius: 10px !important;
            }

            .otp-container {
                font-size: 13px !important;
            }

            .date-box {
                padding: 5px 7px !important;
                font-size: 12px !important;
            }

            .order-content {
                flex-direction: column !important;
                gap: 8px;
                margin-top: 6px !important;
            }

            .order-image-container {
                width: 100% !important;
                max-width: 150px !important;
                margin: 0 auto 8px auto;
            }

            .order-image {
                border-radius: 8px !important;
            }

            .order-title {
                font-size: 15px !important;
            }

            .order-text {
                font-size: 13px !important;
            }

            .order-status {
                font-size: 13px !important;
                padding: 3px 8px !important;
                border-radius: 4px !important;
            }

            .divider {
                margin: 10px 0 !important;
            }

            .edit-cancel-info {
                font-size: 12px !important;
                padding: 8px !important;
                border-radius: 7px !important;
                margin-top: 7px !important;
            }

            .datetime-picker {
                font-size: 12px !important;
                padding: 6px !important;
                max-width: 99vw !important;
            }

            .datetime-display {
                padding: 6px 10px !important;
                font-size: 12px !important;
                border-radius: 6px !important;
            }

            .order-suggestion {
                font-size: 12px !important;
            }

            .no-order-text {
                font-size: 13px !important;
            }
        }

        /* For larger phones (iPhone Pro Max, large Android, iPads in portrait) */
        /* @media only screen and (min-width: 601px) and (max-width: 900px) {

            .order-history,
            .last-order {
                max-width: 99vw !important;
                width: 99vw !important;
                padding: 10px 3vw !important;
                border-radius: 12px !important;
            }

            .order-header-container,
            .pending-order {
                padding: 14px 10px !important;
                font-size: 17px;
            }

            .order-header {
                font-size: 17px !important;
            }

            .logo {
                width: 80px !important;
            }
        } */

        /* For iPad landscape and tablets */
        /* @media only screen and (min-width: 901px) and (max-width: 1200px) {
            .container {
                max-width: 700px !important;
                width: 100% !important;
                padding: 0 30px 0 30px !important;
                font-size: 1.1rem !important;
            }

            .order-history,
            .last-order {
                width: 96% !important;
                padding: 15px !important;
            }
        } */
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <div id="preloader"><div class="loader"></div></div>
    <div class="container">
        <div class="head"></div>
        <div class="header">
            <a href="./index.php">
                <img src="https://batcanteen.com/bat_pwa/assets/bat_bistro.png" alt="BAT Logo" class="logo">
            </a>
            <button class="logout-button" onclick="confirmLogout()">
                <img src="https://batcanteen.com/bat_pwa/assets/img/logout_white.png" alt="Logout Icon" class="logout-icon">
            </button>
        </div>
        <div class="order-header-container">
            <div class="order-header">Hello <?= $first_name ?>!</div>
        </div>
        <div class="pending-order" id="pendingOrderSection">
            <div id="noOrderExists">
                <p class="pending-title">Something went wrong...</p>
                <p class="no-order-text"><?=$text?></p>
                <a href="./index.php">
                    <button class="order-now-button">Go To Home</button>
                </a>
            </div>
        </div>
        <div class="datetime-picker">
            <div class="datetime-display">
                <span id="current-date"></span>
                <span class="separator">|</span>
                <span id="current-time"></span>
            </div>
        </div>
        <div class="head bottom-head"></div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="sw-footer.js"></script>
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
    </script>
    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const preloader = document.getElementById('preloader');
        if (preloader) {
            preloader.style.display = 'none';
        }
    });
    updateDateTime();
    setInterval(updateDateTime, 1000);
    </script>
</body>
</html>