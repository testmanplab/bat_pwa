<?php
require_once "common_function.php";
require_once "session_header.php";
date_default_timezone_set('Asia/Dhaka');
load_env();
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
                "Authorization: Basic " . getenv("AUTH_CODE"),
                "Username: " . getenv("AUTH_USERNAME"),
            ];

            $url = getenv("BASE_URL") . "backend/api/order_show";
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d', strtotime('+7 days'));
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

            $url1 = getenv("BASE_URL") . "backend/api/last_prev_order";
            $query_params1 = http_build_query([
                'employee_id' => $emp_id,
                'limit' => 1
            ]);

            $ch1 = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url1 . '?' . $query_params1);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $response1 = curl_exec($ch);
            curl_close($ch1);
            $order_data1 = json_decode($response1, true);

            $pending_order = null;
            $delivered_order = null;
            $meal_type = "Lunch";
            $latest_order_date = false;

            if ($order_data['status'] == 200) {
                $decoded_data = json_decode($order_data['data'], true);

                if (isset($decoded_data['data']) && is_array($decoded_data['data'])) {
                    foreach ($decoded_data['data'] as $order) {

                        if (($order['order_status'] === "pending" && $order['order_status'] !== "expired") && !$pending_order) {
                            $pending_order = [
                                "item_name" => $order['item_name'] ?? 'N/A',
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
                        }
                        if ($order['order_status'] === "delivered" && !$delivered_order) {
                            $delivered_order = [
                                "item_name" => $order['item_name'] ?? 'N/A',
                                "item_image" => $order['item_pic'] ?? 'N/A',
                                "order_status" => $order['order_status'] ?? 'N/A',
                                "order_date" => $order['for_date'] ?? 'N/A',
                                "otp" => $order['unique_id'] ?? 'N/A',
                                "meal_type" => $meal_type
                            ];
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
            echo "Your Email: $email. Sorry, access denied, if you think it is a mistake, please contact your administrator";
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
    <title><?= getenv("APP_TITLE") ?></title>
    <link rel="manifest" href="./manifest.json">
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

        /* Order History Card */
        .order-history {
            background: linear-gradient(135deg, #f3f4f6, #e2e8f0);
            color: #333;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            width: 85%;
            border-radius: 15px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
            font-size: 16px;
            font-weight: 600;
            margin: 20px auto;
            transition: all 0.3s ease-in-out;
        }

        .order-history:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }

        .order-history p {
            margin: 0;
        }

        .order-history a {
            text-decoration: none;
        }

        .order-list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
            margin-left: 15px;
        }

        /* Last Order Container */
        .last-order {
            background: linear-gradient(to bottom, #FAF9F6, #ffffff);
            color: #333;
            padding: 20px;
            border-radius: 12px;
            width: 95%;
            margin: 15px auto;
            text-align: left;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
        }

        /* Last Order Box */
        .delivered-order-list {
            background: #ffffff;
            color: #333;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease-in-out;
        }

        .delivered-order-list:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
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
            background: #f8f8f8;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
            display: inline-block;
        }

        /* Order Content */
        .order-content {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 10px;
            flex-wrap: wrap;
            /* Allow content to wrap on small screens */
        }

        /* Ensure the image container is responsive */
        .order-image-container {
            flex-shrink: 0;
            width: 50%;
            max-width: 200px;
            border-radius: 10px;
            overflow: hidden;
        }

        /* Make the image responsive */
        .order-image {
            width: 100%;
            height: auto;
            border-radius: 10px;
            object-fit: cover;
            border: 3px solid #0e2b63;
        }

        /* Order Info */
        .order-info {
            flex: 1;
        }

        /* Order Text */
        .order-title {
            font-weight: bold;
            font-size: 16px;
            color: #004f9f;
            margin-bottom: 5px;
        }

        .order-text {
            font-size: 14px;
            color: #333;
        }

        /* Order Status */
        .order-status {
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 5px;
            display: inline-block;
        }

        .pending {
            color: #e72582;
            background: rgba(231, 37, 130, 0.1);
        }

        .completed {
            color: #28A745;
            background: rgba(40, 167, 69, 0.1);
        }

        /* Divider */
        .divider {
            border: 0;
            height: 1px;
            background: #ddd;
            margin: 15px 0;
        }

        /* Edit and Cancel Info */
        .edit-cancel-info {
            text-align: center;
            font-size: 14px;
            color: #333;
            font-weight: bold;
            background: #f8f8f8;
            padding: 5px;
            border-radius: 8px;
            margin-top: 10px;
        }

        .edit-cancel-highlight {
            color: #004f9f;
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

        /* ===== MOBILE: iPhone, Android, All Small Screens ===== */
        @media only screen and (max-width: 600px) {
            .container {
                width: 100vw !important;
                max-width: 100vw !important;
                min-height: 100vh !important;
                border-radius: 0 !important;
                padding: 0 5px !important;
                box-shadow: none !important;
                font-size: 0.98rem;
            }

            .head,
            .bottom-head {
                height: 7px !important;
            }

            .header {
                margin: 6px auto !important;
                flex-direction: row !important;
                width: 100% !important;
                padding: 0 5px !important;
            }

            .logo {
                width: 54px !important;
            }

            .logout-button img {
                width: 19px !important;
            }

            .order-header-container {
                font-size: 15px !important;
                padding: 8px 6px !important;
                margin-top: 6px !important;
                width: 100% !important;
                flex-direction: column !important;
                align-items: flex-start !important;
            }

            .order-header {
                font-size: 14px !important;
            }

            .ordinary-button,
            .order-now-button,
            .edit-order-button,
            .cancel-order-button {
                font-size: 12px !important;
                border-radius: 6px !important;
                padding: 8px 7px !important;
                min-width: 100px !important;
                width: 100% !important;
                margin-top: 5px !important;
            }

            .pending-order {
                font-size: 13px !important;
                padding: 9px 3vw !important;
                border-radius: 8px !important;
                width: 100% !important;
                margin: 8px auto !important;
            }

            .pending-title {
                font-size: 14px !important;
                margin-bottom: 6px !important;
            }

            .pending-meal {
                font-size: 12px !important;
            }

            .pending-box {
                padding: 7px !important;
                border-radius: 7px !important;
                margin-bottom: 7px !important;
                font-size: 12px !important;
            }

            .otp-box {
                font-size: 11px !important;
                border-radius: 4px !important;
                padding: 3px 6px !important;
            }

            .time-left-container {
                margin: 10px 0 !important;
                flex-direction: column !important;
                gap: 7px !important;
            }

            .time-box {
                font-size: 12px !important;
                margin-bottom: 3px !important;
            }

            .time-circle {
                width: 80px !important;
                height: 34px !important;
                font-size: 12px !important;
                border-radius: 6px !important;
                margin: 0 auto 3px auto !important;
            }

            .order-history {
                font-size: 12px !important;
                width: 100% !important;
                border-radius: 8px !important;
                padding: 10px 7px !important;
                margin: 10px auto !important;
            }

            .last-order {
                font-size: 12px !important;
                width: 100% !important;
                border-radius: 8px !important;
                padding: 8px 6px !important;
                margin: 8px auto !important;
            }

            .order-content {
                flex-direction: column !important;
                gap: 6px !important;
            }

            .order-image-container {
                max-width: 98vw !important;
                border-radius: 8px !important;
            }

            .order-image {
                border-radius: 6px !important;
            }

            .order-title {
                font-size: 13px !important;
                margin-bottom: 2px !important;
            }

            .order-status,
            .order-text {
                font-size: 11px !important;
            }

            .edit-cancel-info {
                font-size: 11px !important;
                padding: 4px !important;
                border-radius: 5px !important;
                margin-top: 7px !important;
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

        /* ===== TABLET & MID SIZE ===== */
        /* @media only screen and (min-width: 601px) and (max-width: 900px) {
            .container {
                width: 98vw !important;
                max-width: 98vw !important;
                min-height: 100vh !important;
                padding: 0 14px !important;
                font-size: 15px !important;
            }

            .logo {
                width: 78px !important;
            }

            .order-header-container {
                padding: 11px 10px !important;
                margin-top: 12px !important;
                font-size: 15px !important;
            }

            .ordinary-button,
            .order-now-button,
            .edit-order-button,
            .cancel-order-button {
                font-size: 13px !important;
                border-radius: 7px !important;
                padding: 8px 10px !important;
                min-width: 120px !important;
            }

            .pending-order,
            .order-history,
            .last-order {
                font-size: 14px !important;
                padding: 13px 10px !important;
                border-radius: 10px !important;
            }

            .time-circle {
                width: 85px !important;
                height: 36px !important;
                font-size: 13px !important;
            }

            .order-image-container {
                max-width: 160px !important;
                border-radius: 10px !important;
            }
        } */

        /* ===== SMALL LAPTOP / LANDSCAPE iPad ===== */
        /* @media only screen and (min-width: 901px) and (max-width: 1200px) {
            .container {
                width: 92vw !important;
                max-width: 670px !important;
                padding: 0 28px !important;
            }

            .logo {
                width: 90px !important;
            }

            .order-header-container,
            .order-history,
            .last-order,
            .pending-order {
                font-size: 15px !important;
            }

            .order-image-container {
                max-width: 190px !important;
                border-radius: 12px !important;
            }
        } */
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

            <!-- Header at the top -->
            <div class="header">
                <a href="./index.php">
                    <img src="https://batcanteen.com/dashboard/assets/images/icons/bat-white.png" alt="BAT Logo" class="logo">
                </a>
                <button class="logout-button" onclick="confirmLogout()">
                    <img src=getenv("BASE_URL") . "assets/img/logout_white.png" alt="Logout Icon" class="logout-icon">
                </button>
            </div>

            <!-- Order Header Section -->
            <div class="order-header-container">
                <div class="order-header">Hello <?= $first_name ?>!</div>

                <!-- Order Now Button (Only visible if there is a pending order) -->
                <a href="./both_order.php" id="orderNowBtn">
                    <button type="button" class="btn btn-success btn-sm ordinary-button">Order Now</button>
                </a>
            </div>


            <!-- Pending Order Section -->
            <div class="pending-order" id="pendingOrderSection">
                <!-- Content for Pending Order (Visible when an order exists) -->
                <div id="orderExists">
                    <p class="pending-title"><strong>You Have a Pending Order</strong></p>

                    <?php if ($pending_order): ?>
                        <div class="pending-box">
                            <p>Your Order is Set for <span class="pending-meal"><b><?= htmlspecialchars($pending_order['item_name'], ENT_QUOTES, 'UTF-8') ?></b></span></p>
                            <p><strong>For Meal:</strong> <?= htmlspecialchars($pending_order['meal_type'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p><strong>For Date:</strong> <?= htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8') ?></p>
                            <p><strong>Your OTP:</strong> <span class="otp-box"><?= htmlspecialchars($pending_order['otp'], ENT_QUOTES, 'UTF-8') ?></span></p>
                        </div>
                    <?php endif; ?>

                    <!-- Time Left Section -->
                    <div class="time-left-container">
                        <div class="time-box">
                            <p>Edit Time</p>
                            <div class="time-circle time-left-green" id="time-left-green">00 : 00 : 00</div>
                            <a href="./edit_order.php?order_id=<?= $pending_order['otp'] ?>">
                                <button type="button" class="btn btn-outline-success btn-sm edit-order-button">Edit</button>
                            </a>
                        </div>
                        <div class="time-box">
                            <p>Cancel Time</p>
                            <div class="time-circle time-left-orange" id="time-left-orange">00 : 00 : 00</div>
                            <?php
                            $cancel_order_id = $pending_order['otp'];
                            $cancelled_by = $email;
                            ?>
                            <button type="button" class="btn btn-outline-danger btn-sm cancel-order-button" onclick="confirmCancelOrder('<?= $cancel_order_id ?>', '<?= $cancelled_by ?>')">Cancel</button>
                        </div>
                    </div>
                </div>

                <!-- No Pending Order Section (Visible when there are no pending orders) -->
                <div id="noOrderExists" class="hidden">
                    <p class="pending-title">You have no pending orders today</p>
                    <p class="no-order-text">If you want to book a meal, click below.</p>
                    <a href="./both_order.php">
                        <button class="order-now-button">Order Now</button>
                    </a>
                    <p class="order-suggestion">Order your meal in advance to avoid last-minute rush!</p>
                </div>
            </div>

            <!-- Order History -->
            <div class="order-history">
                <p>Wanna see order history?</p>
                <a href="./order_lists.php">
                    <button type="button" class="btn btn-success btn-sm ordinary-button">View History</button>
                </a>
            </div>

            <!-- Last Order Section -->
            <div class="last-order">
                <?php if ($delivered_order): ?>
                    <div class="order-list-header">
                        <span>Last Order</span>
                    </div>

                    <div class="delivered-order-list">
                        <!-- Order Date -->
                        <div class="otp-container">
                            <p class="date-box"><i class="fas fa-calendar-alt"></i> <?= htmlspecialchars($delivered_order['order_date'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>

                        <!-- Order Content with Image and Details -->
                        <div class="order-content">
                            <div class="order-image-container">
                                <img src="<?= htmlspecialchars(stripslashes($delivered_order['item_image']), ENT_QUOTES, 'UTF-8') ?>" alt="Meal Image" class="order-image">
                            </div>
                            <div class="order-info">
                                <p class="order-title"><i class="fas fa-utensils"></i><?= htmlspecialchars($delivered_order['item_name'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="order-text"><strong>Meal:</strong><?= htmlspecialchars($delivered_order['meal_type'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="order-text"><strong>Status:</strong> <span class="order-status pending"><?= htmlspecialchars($delivered_order['order_status'], ENT_QUOTES, 'UTF-8') ?></span></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>


                <!-- Divider -->
                <hr class="divider">

                <!-- Edit and Cancel Time Info -->
                <div class="edit-cancel-info">
                    <p><strong>Last Edit Time for Today</strong> <br> <span class="edit-cancel-highlight"> <?= date('Y-m-d') ?> 17:59:59</span></p>
                    <p><strong>Last Cancellation Time for Today</strong> <br> <span class="edit-cancel-highlight"> <?= date('Y-m-d') ?> 23:59:59</span></p>
                </div>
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
                    url: getenv("BASE_URL") . "backend/api/order_cancel",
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

            // Remove the preloader after 3 seconds
            // setTimeout(() => {
            //     document.getElementById('preloader').style.display = 'none';
            // }, 2000);
        </script>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                const preloader = document.getElementById('preloader');
                if (preloader) {
                    preloader.style.display = 'none';
                }
            });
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
                // Toggle Pending Order Section
                if (hasPendingOrder) {
                    document.getElementById("orderExists").style.display = "block";
                    document.getElementById("noOrderExists").style.display = "none";
                    document.getElementById("orderNowBtn").classList.remove("hidden"); // Show Order Now button in header
                } else {
                    document.getElementById("orderExists").style.display = "none";
                    document.getElementById("noOrderExists").style.display = "block";
                    document.getElementById("orderNowBtn").classList.add("hidden"); // Hide Order Now button in header
                }


                // const dateTimeElement = document.getElementById('date-time');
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
                    // dateTimeElement.textContent = now.toLocaleDateString([], dateOptions);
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

                let sixPM = new Date("<?= $order_date_kk ?>");
                sixPM.setHours(18, 0, 0, 0); // 6:00 PM

                let elevenFiftyNinePM = new Date("<?= $order_date_kk ?>");
                elevenFiftyNinePM.setHours(23, 59, 0, 0); // 11:59 PM

                let sixPM1 = new Date();
                sixPM1.setHours(18, 0, 0, 0); // 6:00 PM

                let diffSixPM = sixPM - now;
                let diffSixPM1 = sixPM1 - now;
                let diffElevenFiftyNinePM = elevenFiftyNinePM - now;

                if (diffSixPM < 0) {
                    document.getElementById("time-left-green").textContent = "00:00:00";
                    disableEditButton();
                } else {
                    let hoursSixPM = Math.floor(diffSixPM / (1000 * 60 * 60));
                    let minutesSixPM = Math.floor((diffSixPM % (1000 * 60 * 60)) / (1000 * 60));
                    let secondsSixPM = Math.floor((diffSixPM % (1000 * 60)) / 1000);

                    document.getElementById("time-left-green").textContent =
                        `${hoursSixPM.toString().padStart(2, '0')}:${minutesSixPM.toString().padStart(2, '0')}:${secondsSixPM.toString().padStart(2, '0')}`;
                }
                if (diffElevenFiftyNinePM < 0) {
                    document.getElementById("time-left-orange").textContent = "00:00:00";
                    disableCancelButton();
                } else {
                    let hoursCancel = Math.floor(diffElevenFiftyNinePM / (1000 * 60 * 60));
                    let minutesCancel = Math.floor((diffElevenFiftyNinePM % (1000 * 60 * 60)) / (1000 * 60));
                    let secondsCancel = Math.floor((diffElevenFiftyNinePM % (1000 * 60)) / 1000);

                    document.getElementById("time-left-orange").textContent =
                        `${hoursCancel.toString().padStart(2, '0')}:${minutesCancel.toString().padStart(2, '0')}:${secondsCancel.toString().padStart(2, '0')}`;
                }
                if (diffSixPM1 < 0) {
                    disableOrderButton();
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