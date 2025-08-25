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
if (!$logged_in) {
    header("Location: ./auth/login.php" . '?u=' .  getCurrentUrl());
    exit;
} else {
    if ($_SERVER['REQUEST_METHOD'] == 'GET') {

        $email = null;
        $name = null;
        $emp_id = null;
        $order_id = null;

        $currentTime = new DateTime();
        $startEditTime = new DateTime('00:00:00'); // 12:00 AM
        $endEditTime = new DateTime('18:00:00'); // 6:00 PM

        if ($currentTime < $startEditTime || $currentTime > $endEditTime) {
            $text = "Order edit is eligible only between 12AM to 6PM";
            $text = urlencode($text);
            header("location: error_page.php?msg=$text");
            exit;
        }
        if (!empty($_SESSION['email'])) $email = $_SESSION['email'];
        if (!empty($_SESSION['name'])) $name = $_SESSION['name'];
        if (!empty($_SESSION['emp_id'])) $emp_id = $_SESSION['emp_id'] ?? NULL;
        if (!empty($_GET['order_id'])) $order_id = $_GET['order_id'] ?? NULL;
        if (!$order_id) {
            echo "Order ID not found! <a href='index.php'>Please go back and try again.</a>";
            exit;
        }
        $name_split = splitName($name);
        $first_name = $name_split['first_name'];
        $last_name = $name_split['last_name'];


        $url = getenv("BASE_URL") . "backend/api/order_show";
        // $start_date = date('Y-m-d');
        // $end_date = date('Y-m-d', strtotime('+1 days'));
        $query_params = http_build_query([
            // 'start_date' => $start_date,
            // 'end_date' => $end_date,
            'employee_id' => $emp_id,
            'order_id' => $order_id
        ]);
        $headers = [
            "Authorization: Basic" . getenv("AUTH_CODE"),
            "Username: " . getenv("AUTH_USERNAME")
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
        $order_data_1 = json_decode($order_data['data'], true);
        $order_data_2 = $order_data_1['data'];
        // var_dump($order_data_2);
        // exit;

        if (isset($_GET['changed_location']) && !empty($_GET['changed_location'])) {
            $default_location = $_GET['changed_location'];
        } else {
            $default_location = $order_data_2[0]['orderer_location'];
        }

        // $new_week_day1 = date('l', strtotime('tomorrow'));
        $holiday_month = date('F');
        $endpoint_holiday = getenv("BASE_URL") . "backend/api/total_holiday";

        $curl_holiday = curl_init();
        curl_setopt_array($curl_holiday, [
            CURLOPT_URL => $endpoint_holiday,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers
        ]);
        $response_holiday = curl_exec($curl_holiday);
        curl_close($curl_holiday);
        $holiday_data = json_decode($response_holiday, true);
        $holiday_list = $holiday_data['data'] ?? [];

        $holiday_dates = array_map(function ($entry) {
            return $entry['date'];
        }, $holiday_list);

        $nextDate = new DateTime('+1 day');
        while (true) {
            $dayOfWeek = (int)$nextDate->format('w'); // 5 = Friday, 6 = Saturday
            $formattedDate = $nextDate->format('Y-m-d');

            if ($dayOfWeek !== 5 && $dayOfWeek !== 6 && !in_array($formattedDate, $holiday_dates)) {
                break;
            }
            $nextDate->modify('+1 day');
        }

        $new_week_day1 = $nextDate->format('l');

        $endpoint = getenv("BASE_URL") . "backend/api/item_list?day=" . strtolower($new_week_day1) . "&location=" . urlencode($default_location);
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers
        ]);
        $response = curl_exec($curl);
        $resp = json_decode($response, true);
        $data = $resp['data'];
        curl_close($curl);
        // var_dump($new_week_day1);
        // exit;

        $endpoint2 = getenv("BASE_URL") . "backend/api/employee_locations";
        $curl2 = curl_init();
        curl_setopt_array($curl2, [
            CURLOPT_URL => $endpoint2,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers
        ]);
        $response2 = curl_exec($curl2);
        $resp2 = json_decode($response2, true);
        $data2 = $resp2['data'];
        curl_close($curl2);

        $locations = array('');
        foreach ($data2 as $d2) {
            $locations[] = $d2['location'];
        }
    }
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

        /* Order Box */
        .order-box {
            /* background: #50AF47; */
            /* background: linear-gradient(#004f9f, #0e2b63); */
            padding: 15px;
            border-radius: 10px;
            color: #0e2b63;
            font-weight: bold;
            font-size: 13px;
            width: 95%;
            margin: 5px auto 0px auto;
            border: 2px inset #0e2b63;
        }

        /* Order Item Layout */
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0;
            padding: 3px;
        }

        .order-item label {
            flex: 1;
            text-align: left;
            font-size: 13px;
            font-weight: bold;
            color: #0e2b63;
        }

        /* Date Display Styling */
        .date-display {
            background: white;
            border: 2px solid #50af47;
            /* Green border */
            padding: 8px 15px;
            border-radius: 6px;
            font-weight: bold;
            text-align: center;
            pointer-events: none;
            width: 43%;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
            color: #333;
        }

        /* Location Display Styling (Non-Editable) */
        .location-display {
            background: #28A745;
            color: white;
            padding: 8px 15px;
            width: 43%;
            border-radius: 6px;
            text-align: center;
            border: none;
            font-weight: bold;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            /* Subtle shadow */
        }

        /* Dropdown for Selecting Location */
        .location-dropdown {
            background: #50af47;
            color: white;
            width: 43%;
            border-radius: 6px;
            text-align: center;
            border: 2px solid #004f9f;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease-in-out;
            position: relative;
        }

        /* Dropdown Select Styling */
        .location-dropdown select {
            background: #50af47;
            color: white;
            border: none;
            font-weight: bold;
            cursor: pointer;
            appearance: none;
            /* Remove default arrow */
            width: 70%;
            padding: 5px;
            text-align: center;
        }

        /* Hover & Focus Effects */
        .location-dropdown:hover {
            background: #50af47;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.25);
        }

        .location-dropdown:focus-within {
            border-color: #00b1eb;
            background: #50af47;
        }

        /* Custom Dropdown Arrow */
        .location-dropdown::after {
            content: "▼";
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: white;
            font-size: 12px;
            pointer-events: none;
            /* Disable interaction */
        }

        /* Meal Selection */
        .meal-section {
            background: none;
            /* remove gradient */
            padding: 10px;
            width: 95%;
            margin: 20px auto;
            max-width: 600px;
        }

        /* Activate Scroll When Needed */
        .meal-section.scroll-active {
            max-height: calc((170px + 40px) * 2);
            /* height + margin of two meal cards */
            overflow-y: auto;
            padding-right: 8px;
            /* ensures scrollbar doesn't overlay content */
        }

        /* Custom Scrollbar */
        .meal-section::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .meal-section::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        .meal-section::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #004f9f, #0e2b63);
            border-radius: 10px;
        }

        .meal-section::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, #0e2b63, #004f9f);
            width: 8px;
        }

        .meal-section::-webkit-scrollbar-thumb:active {
            background: #002f6c;
        }

        .meal-card {
            display: flex;
            align-items: flex-start;
            background: #0e2b63;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s ease;
            gap: 10px;
            cursor: pointer;
            border: 1px solid #e0e0e0;
        }

        .meal-card:hover {
            transform: translateY(-2px);
        }

        .meal-card.selected {
            border: 2px solid #ffbb00;
            box-shadow: 0 0 10px rgba(255, 187, 0, 0.4);
        }

        /* Move image to the left */
        .meal-image-container {
            flex-shrink: 0;
            width: 150px;
            height: 150px;
            border-radius: 8px;
            overflow: hidden;
            border: 3px solid white;
        }

        .meal-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Text content on the right */
        .meal-info {
            flex: 1;
            text-align: left;
        }

        .meal-title {
            font-weight: 700;
            font-size: 16px;
            color: #ffbb00;
            margin-bottom: 6px;
        }

        .meal-desc {
            font-size: 14px;
            color: white;
            line-height: 1.4;
        }

        /* Optional: remove divider if not needed */
        .divider {
            display: none;
        }

        /* Buttons */
        /* .button-group {
            display: flex;
            justify-content: space-between;
            margin: 15px 40px;
        } */

        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            justify-content: center;
            align-items: center;
            margin: 15px 20px;
        }

        .button-group .ordinary-button {
            flex: 1 1 100%;
            max-width: 220px;
            width: 100%;
            text-align: center;
        }

        .ordinary-button {
            background: #28A745;
            color: #fff;
            padding: 9px 15px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        .ordinary-button:hover {
            background: #50af47;
            transform: scale(1.05);
            /* Gentle zoom effect on hover */
            box-shadow: 0 6px 15px rgba(33, 136, 56, 0.5);
            /* Hover glow */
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
            color: #000;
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

        /* RESPONSIVE: iPhone, Android, All Mobile Devices */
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

            .order-box {
                padding: 10px;
                font-size: 10px;
            }

            .order-item {
                flex-direction: row !important;
                align-items: flex-start;
                gap: 5px;
            }

            .order-item label {
                width: 45% !important;
                font-size: 12px !important;
                text-align: left !important;
            }

            .date-display,
            .location-display,
            .location-dropdown {
                border-radius: 6px !important;
                font-size: 12px !important;
                width: 48% !important;
            }

            .location-dropdown select {
                width: 100% !important;
                font-size: 13px !important;
            }

            .meal-section {
                padding: 5px;
            }

            .meal-card {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .meal-image-container {
                width: 100%;
                height: auto;
            }

            .meal-image {
                height: auto;
                max-height: 150px;
            }

            .meal-info {
                margin-top: 10px;
                text-align: center;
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

            .ordinary-button {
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
        }
    </style>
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

        <!-- Order Box for Next Day -->
        <div class="order-box" id="order-box-next-day">
            <div class="order-item">
                <label>ORDER LOCATION</label>
                <div class="location-dropdown">
                    <select id="order-location" onchange="refreshWithLocation(this)">
                        <?php foreach ($locations as $l) {
                            $isSelected = (strtolower($l) == strtolower($default_location)) ? 'selected' : '';
                        ?>
                            <option value="<?= strtolower($l) ?>" <?= $isSelected ?>><?= $l ?></option>
                        <?php } ?>
                    </select>
                </div>
            </div>

            <div class="order-item">
                <label>ORDER DATE</label>
                <?php
                $for_date_raw = $order_data_2[0]['for_date'];
                $for_date = new DateTime($for_date_raw);
                $for_date_formatted = $for_date->format('d M Y'); // Day with leading zero, short month, full year
                ?>
                <input type="text" id="order-date" class="date-display" value="<?= $for_date_formatted ?>" readonly>
            </div>

        </div>

        <div class="meal-section" id="meal-section">
            <?php foreach ($data as $d):
                $radioId = 'meal-' . $d['item_id']; ?>
                <div class="meal-card"
                    data-item-id="<?= $d['item_id'] ?>"
                    data-vendor-id="<?= $d['vendor_id'] ?>">
                    <div class="meal-image-container">
                        <img src="<?= $d['item_pic'] ?>" class="meal-image" alt="<?= $d['item_name'] ?>">
                    </div>
                    <div class="meal-info">
                        <div class="meal-title"><?= $d['item_name'] ?></div>
                        <div class="meal-desc"><?= $d['item_details'] ?></div>
                    </div>
                </div>
                <hr class="divider">
            <?php endforeach; ?>
        </div>

        <!-- Buttons -->
        <div class="button-group">
            <a id="update-order-btn">
                <button type="button" class="btn btn-success ordinary-button">Update Order</button>
            </a>
            <a href="./index.php"><button type="button" class="btn btn-success ordinary-button">Go to Home</button></a>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function refreshWithLocation(selectObj) {
            const newLoc = selectObj.value;
            const url = new URL(window.location.href);
            url.searchParams.set('changed_location', newLoc);
            url.hash = "";
            window.location.href = url.toString();
        }
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const mealSection = document.getElementById("meal-section");
            if (mealSection.querySelectorAll(".meal-card").length > 2) {
                mealSection.classList.add("scroll-active");
            }
        });
        document.getElementById("update-order-btn").addEventListener("click", function() {
            confirmSingleOrderUpdate();
        });

        function formatDate(inputDate) {
            let datePatternSlash = /^(\d{2})\/(\d{2})\/(\d{4})$/; // Matches "01/01/2020"
            let datePatternDash = /^(\d{2})-(\d{2})-(\d{4})$/; // Matches "01-01-2020"

            if (datePatternSlash.test(inputDate)) {
                return inputDate.replace(/\//g, "-"); // Convert "01/01/2020" to "01-01-2020"
            } else if (datePatternDash.test(inputDate)) {
                return inputDate; // Already correct
            } else {
                console.error("Invalid date format:", inputDate);
                return null; // Return null for invalid formats
            }
        }

        function confirmSingleOrderUpdate() {
            const selectedMeal = document.querySelector(".meal-section .meal-card.selected");

            if (!selectedMeal) {
                Swal.fire("Error", "Please select a meal before confirming.", "error");
                return;
            }

            const item_id = selectedMeal.getAttribute("data-item-id");
            const orderer_location = document.getElementById("order-location").value;

            // Use JSON encoding to avoid syntax errors
            const item_id_prev = <?= json_encode($order_data_2[0]['item_id'] ?? null) ?>;
            const orderer_location_prev = <?= json_encode($order_data_2[0]['orderer_location'] ?? null) ?>;

            let item_id_final = (item_id === item_id_prev) ? null : item_id;
            let orderer_location_final = (orderer_location === orderer_location_prev) ? null : orderer_location;

            if (!item_id_final && !orderer_location_final) {
                Swal.fire("No Changes Made", "No changes were made to the order.", "info");
                return;
            }

            const order_id = '<?= $order_id ?>';
            const employeeId = "<?php echo $_SESSION['emp_id'] ?? ''; ?>";
            const ordererEmail = "<?php echo $_SESSION['email'] ?? ''; ?>";

            // Create Form Data
            const params = new URLSearchParams();
            params.append("action", "order_update");
            params.append("order_id", order_id);
            params.append("employee_id", employeeId);
            params.append("orderer_email", ordererEmail);

            if (item_id_final !== null) params.append("item_id", item_id_final);
            if (orderer_location_final !== null) params.append("orderer_location", orderer_location_final);

            fetch("ajax.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: params
                })
                .then(response => response.text()) // Get raw response as text
                .then(text => {
                    try {
                        console.log(text);
                        const data = JSON.parse(text); // Attempt to parse JSON manually
                        if (data.status === 'success') {
                            Swal.fire({
                                title: "Success!",
                                text: `Order updated successfully!`,
                                icon: "success",
                                confirmButtonText: "OK"
                            }).then(() => {
                                window.location.href = `index.php`;
                            });
                            setTimeout(() => {
                                window.location.href = `index.php`;
                            }, 5000);
                        } else {
                            Swal.fire("Error", data.message || "Update failed", "error");
                        }
                    } catch (error) {
                        console.error("JSON Parse Error:", error);
                        Swal.fire("Error", "Invalid JSON response received. Check console for details.", "error");
                    }
                })
                .catch(error => {
                    console.error("Fetch Error:", error);
                    Swal.fire("Error", "Network error or server issue. Check console for details.", "error");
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

        document.addEventListener("DOMContentLoaded", () => {
            updateDateTime();
            setInterval(updateDateTime, 1000);
        });

        // Function to update date and time every second
        const updateDateTime = () => {
            const now = new Date();
            document.getElementById("current-date").textContent = now.toLocaleDateString("en-GB", {
                weekday: "long",
                day: "2-digit",
                month: "short",
                year: "numeric"
            });

            document.getElementById("current-time").textContent = now.toLocaleTimeString("en-GB", {
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit",
                hour12: true
            }).replace(" ", "");
        };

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
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const preloader = document.getElementById('preloader');
            if (preloader) {
                preloader.style.display = 'none';
            }

            // Add this inside DOMContentLoaded
            document.querySelectorAll(".meal-card").forEach(card => {
                card.addEventListener("click", function() {
                    document.querySelectorAll(".meal-card").forEach(c => c.classList.remove("selected"));
                    this.classList.add("selected");
                    checkSelection(); // triggers Confirm Order button enabling
                });
            });
        });
    </script>
    <script src="sw-footer.js"></script>
</body>

</html>