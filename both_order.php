<?php
require_once "common_function.php";
require_once "session_header.php";
date_default_timezone_set('Asia/Dhaka');
load_env();
sanitize_all();
$logged_in = false;
$hasSingleOrder = false;

if (isset($_SESSION['email'])) {
    $logged_in = true;
}
if ($logged_in) {

    $currentTime = new DateTime();
    $startEditTime = new DateTime('00:00:00'); // 12:00 AM
    $endEditTime = new DateTime('20:00:00');   // 6:00 PM
    $currentDay = (int)$currentTime->format('w'); // 0 = Sunday, 6 = Saturday

    $headers = [
        "Authorization: Basic " . getenv("AUTH_CODE"),
        "Username: " . getenv("AUTH_USERNAME"),
    ];

    $endpoint_holiday = getenv("BASE_URL") . "backend/api/is_holiday";
    $curl_hol = curl_init();
    curl_setopt_array($curl_hol, [
        CURLOPT_URL => $endpoint_holiday,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers
    ]);
    $response_hol = curl_exec($curl_hol);
    curl_close($curl_hol);
    $resp_hol = json_decode($response_hol, true);
    $holiday = $resp_hol['data']['is_holiday'];

    if ($currentTime < $startEditTime || $currentTime > $endEditTime) {
        $text = "Order is eligible only between 12AM to 6PM";
        $text = urlencode($text);
        header("location: error_page.php?msg=$text");
        exit;
    }

    $holiday_month = date('F');
    $endpoint_holiday2 = getenv("BASE_URL") . "backend/api/total_holiday" . '?month=' . strtolower($holiday_month);
    $endpoint_holiday1 = getenv("BASE_URL") . "backend/api/total_holiday";

    $curl_hol1 = curl_init();
    curl_setopt_array($curl_hol1, [
        CURLOPT_URL => $endpoint_holiday1,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers
    ]);
    $response_hol1 = curl_exec($curl_hol1);
    curl_close($curl_hol1);
    $resp_hol1 = json_decode($response_hol1, true);

    $all_holiday = $resp_hol1['data'];
    $holidayDates = array_map(function ($holiday) {
        return $holiday['date'];
    }, $all_holiday);
    $new_current = new DateTime('+1 day');
    $workingDays = [];
    while (count($workingDays) < 5) {
        $dayOfWeek = $new_current->format('w'); // 5 = Friday, 6 = Saturday
        $dateStr = $new_current->format('Y-m-d');

        if (!in_array($dayOfWeek, [5, 6]) && !in_array($dateStr, $holidayDates)) {
            $workingDays[] = $dateStr;
        }

        $new_current->modify('+1 day');
    }
    if (!empty($_SESSION['email'])) $email = $_SESSION['email'];
    if (!empty($_SESSION['name'])) $name = $_SESSION['name'];
    if (!empty($_SESSION['emp_id'])) $emp_id = $_SESSION['emp_id'] ?? NULL;
    $name_split = splitName($name);
    $first_name = $name_split['first_name'];
    $last_name = $name_split['last_name'];
    $nextDate = new DateTime();
    $nextDate->modify('+1 day');
    while (true) {
        $dayOfWeek = (int)$nextDate->format('w');
        $formattedDate = $nextDate->format('Y-m-d');
        if ($dayOfWeek !== 5 && $dayOfWeek !== 6 && !in_array($formattedDate, $holidayDates)) {
            break;
        }
        $nextDate->modify('+1 day');
    }
    $new_week_day1 =  $nextDate->format('l');
    $order_date1 = $nextDate->format('Y-m-d');

    $working_day_next = $workingDays[0];
    $order_date2 = date($working_day_next, strtotime('+1 day'));
    $endpoint3 = getenv("BASE_URL") . "backend/api/order_show";
    $order_date = date('Y-m-d', strtotime('+1 day'));
    $query_params = http_build_query([
        'start_date' => $order_date2,
        'end_date' => $order_date2,
        'employee_id' => $emp_id,
        'order_status' => 'pending'
    ]);

    $curl3 = curl_init();
    curl_setopt_array($curl3, [
        CURLOPT_URL => $endpoint3 . '?' . $query_params,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers
    ]);

    $response3 = curl_exec($curl3);
    curl_close($curl3);
    $resp3 = json_decode($response3, true);
    $data3 = $resp3['data'] ?? '';
    $data3_3 = json_decode($data3, true);
    $data4 = $data3_3['data'];
    $hasSingleOrder = !empty($data4) ? 'true' : 'false';



    // $new_week_day1 = date('l', strtotime('tomorrow'));
    $location = isset($_SESSION['employee_location']) ? strtolower($_SESSION['employee_location']) : '';
    $endpoint = getenv("BASE_URL") . "backend/api/item_list?day=" . strtolower($new_week_day1) . "&location=" . urlencode($location);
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
    $meal_names = [];
    $meal_names_all = [];
    $weekdays = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday"];
    $location = isset($_SESSION['employee_location']) ? strtolower($_SESSION['employee_location']) : '';

    foreach ($weekdays as $w) {
        $endpoint = getenv("BASE_URL") . "backend/api/item_list" .
            '?day=' . urlencode($w);

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers
        ]);
        $response = curl_exec($curl);
        curl_close($curl);

        $resp = json_decode($response, true);
        $data_week = $resp['data'];

        foreach ($data_week as $d) {
            $meal_names[] = [
                'name' => $d['item_name'],
                'id' => $d['item_id'],
                'vendor_id' => $d['vendor_id'],
                'location' => $d['location'],
                'pic' => $d['item_pic'],
                'details' => $d['item_details']
            ];
        }

        $meal_names_all[] = [
            'week_day' => $w,
            'meal_names' => $meal_names
        ];

        $meal_names = []; // reset for next day
    }

    $meal_names_json = json_encode($meal_names_all);

    $locations = array();
    foreach ($data2 as $d2) {
        $locations[] = $d2['location'];
    }
    $locations_json = json_encode($locations);

    $endpoint4 = getenv("BASE_URL") . "backend/api/order_show";
    $order_start_date = date('Y-m-d', strtotime('+1 day'));
    $order_end_date = date('Y-m-d', strtotime('+5 day', strtotime($order_start_date)));
    $query_params = http_build_query([
        'start_date' => $order_start_date,
        'end_date' => $order_end_date,
        'employee_id' => $emp_id,
        'order_status' => 'pending'
    ]);

    $curl4 = curl_init();
    curl_setopt_array($curl4, [
        CURLOPT_URL => $endpoint4 . '?' . $query_params,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers
    ]);

    $response4 = curl_exec($curl4);
    curl_close($curl4);
    $resp4 = json_decode($response4, true);
    $data4 = $resp4['data'] ?? '';
    $data4_3 = json_decode($data4, true);
    $data4 = $data4_3['data'];

    $mappedData = [];


    foreach ($data4 as $order) {
        $for_date = $order['for_date'];
        $mappedData[$for_date][] = [
            "name" => $order['item_name'],
            "id" => $order['item_id'],
            "location" => $order['orderer_location']
        ];
    }
    $endpoint5 = getenv("BASE_URL") . "backend/api/pre_order_show";
    $order_start_date1 = date('Y-m-d', strtotime('+1 day'));
    $order_end_date1 = date('Y-m-d', strtotime('+6 day', strtotime($order_start_date1)));
    $query_params1 = http_build_query([
        'start_date' => $order_start_date1,
        'end_date' => $order_end_date1,
        'employee_id' => $emp_id,
        'order_status' => 'pending'
    ]);
    $ff =  $endpoint5 . '?' . $query_params1;
    $curl5 = curl_init();
    curl_setopt_array($curl5, [
        CURLOPT_URL => $endpoint5 . '?' . $query_params1,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers
    ]);

    $response5 = curl_exec($curl5);
    curl_close($curl5);
    $resp5 = json_decode($response5, true);
    $data5 = $resp5['data'] ?? '';
    $mappedData1 = [];

    $next_day_pre_order = 'false';
    $order_new_date12 = date('Y-m-d', strtotime('+1 day'));

    $working_day_next = $workingDays[0];
    $order_new_date12 = date($working_day_next, strtotime('+1 day'));

    if ($data5) {
        $data4_4 = $data5;
        $data5 = $data4_4;
        foreach ($data5 as $order) {
            $for_date = $order['for_date'];
            $for_date12 = date($order['for_date'], strtotime('+1 day'));
            if ($for_date == $order_new_date12) {
                $next_day_pre_order = 'true';
            }
            $mappedData1[$for_date][] = [
                "name" => $order['item_name'],
                "id" => $order['item_id'],
                "location" => $order['orderer_location'],
            ];
        }
    }
    $merged_mapped_data = array_merge_recursive($mappedData, $mappedData1);
    $mappedData_json = json_encode($merged_mapped_data, true);
    // var_dump($mappedData1);
    // exit;
    
    if (isset($_SESSION['employee_location']) && !empty($_SESSION['employee_location'])) {
        $selected_location = $_SESSION['employee_location'];
    } else {
        $selected_location = '';
    }
} else {
    header('Location: ./auth/login.php' . '?u=' .  getCurrentUrl());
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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

        /* Container - remove gradient and shadow */
        .tab-container {
            display: flex;
            justify-content: center;
            gap: 10px;
            /* space between buttons */
            padding: 10px;
            background: transparent;
            /* no gradient */
            border-radius: 12px;
            width: 95%;
            max-width: 500px;
            margin: 20px auto 0;
        }

        /* Individual Tab - clean white buttons with soft border */
        .tab {
            flex: 1;
            background: #ffffff;
            color: #111;
            border: 1px solid #d0d0d0;
            border-radius: 10px;
            padding: 10px;
            font-size: 15px;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.2s ease-in-out;
            min-width: 100px;
        }

        /* Hover effect */
        .tab:hover {
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
            transform: translateY(-1px);
        }

        /* Active tab - slightly darker text */
        .tab.active {
            font-weight: 700;
            border-color: #004f9f;
            /* optional blue border */
            color: #004f9f;
        }



        /* Meal Selection */
        .meal-section {
            background: none;
            padding: 5px;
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
            height: 170px;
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


        /* Order Exists Section - Modern Look */
        .order-exist-container {
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 20px;
            width: 95%;
            background: linear-gradient(135deg, #0e2b63, #004f9f);
            margin: 20px auto 0;
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        }

        /* Glassy White Box */
        .order-exist-box {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 30px 25px;
            border-radius: 16px;
            max-width: 420px;
            width: 100%;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
            color: #ffffff;
        }

        /* Order Icon Styling */
        .order-icon {
            width: 70px;
            margin-bottom: 15px;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
        }

        /* Title with Brand Yellow */
        .order-exist-title {
            font-size: 20px;
            font-weight: bold;
            color: #ffbb00;
            margin-bottom: 12px;
        }

        /* Subtext */
        .order-exist-text {
            font-size: 15px;
            color: #f8f9fa;
            margin-bottom: 18px;
        }

        /* Hidden Class */
        .hidden {
            display: none;
        }

        /* Bulk Order Container - Elevated Look */
        .bulk-list-container {
            background: linear-gradient(135deg, #0e2b63, #004f9f);
            padding: 20px;
            border-radius: 16px;
            width: 95%;
            margin: 20px auto 0;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
            text-align: center;
            overflow-x: auto;
        }

        .bulk-list-container::after {
            content: "← scroll →";
            display: block;
            text-align: center;
            font-size: 12px;
            color: #ccc;
            margin-top: 5px;
        }

        /* Table Styling - Smooth, Rounded, Clean */
        .bulk-table {
            width: 100%;
            border-collapse: collapse;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
            margin-top: 10px;
            border: 3px solid white;

        }

        /* Table Header */
        .bulk-table thead {
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            background: #0e2b63;
        }

        .bulk-table th {
            color: #ffffff;
            font-size: 13px;
            text-transform: uppercase;
            padding: 10px;
            font-weight: bold;
            letter-spacing: 1px;
            white-space: nowrap;
            border-bottom: 1px solid #fff;
        }

        /* Header Icons */
        .bulk-table th img {
            width: 22px;
            height: 22px;
            vertical-align: middle;
            filter: invert(1) brightness(2);
            margin-right: 6px;
        }

        /* Table Rows */
        .bulk-table tbody tr:nth-child(odd) {
            background-color: rgb(209, 235, 255);
            /* light sky blue */
        }

        .bulk-table tbody tr:nth-child(even) {
            background-color: rgb(236, 247, 255);
            /* softer bluish white */
        }

        .bulk-table td {
            color: #0e2b63 !important;
            font-size: 13px;
            font-weight: 500;
            padding: 10px 13px;
            text-align: center;
            transition: background 0.25s ease;
        }

        /* Hover Effect */
        .bulk-table tbody tr:hover td {
            background: rgba(0, 177, 235, 0.15);
            transform: scale(1.01);
            transition: 0.2s ease;
        }

        .bulk-table td select,
        .bulk-table td button,
        .bulk-table td strong,
        .bulk-table td span {
            color: #0e2b63 !important;
        }

        /* Dropdown Styling */
        .dropdown {
            width: 95%;
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            background: #ffffff;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        /* Dropdown Interactions */
        .dropdown:hover {
            background: #e1f2ff;
        }

        .dropdown:focus {
            outline: none;
            border-color: #004f9f;
            background: #d7edff;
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

        /* MOBILE RESPONSIVENESS: iPhone, Android, Small Devices */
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

            .tab-container {
                flex-direction: row !important;
                gap: 10px;
            }

            .tab {
                width: 100%;
                font-size: 14px;
                padding: 10px 0;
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

            .bulk-list-container {
                width: 100%;
                padding: 15px 5px;
                overflow-x: hidden;
                /* prevent scroll */
            }

            .bulk-table {
                width: 100%;
                table-layout: fixed;
                /* important to prevent overflow */
                display: table;
            }

            .bulk-table th,
            .bulk-table td {
                font-size: 12px;
                padding: 8px;
                word-wrap: break-word;
                white-space: normal;
            }

            .bulk-table td select,
            .bulk-table td button {
                width: 100%;
                font-size: 12px;
            }

            .bulk-table th img {
                width: 18px;
                height: 18px;
            }

            .dropdown {
                font-size: 13px;
            }

            .button-group {
                flex-direction: row !important;
                gap: 10px;
                margin: 15px 0;
            }

            .button-group .ordinary-button {
                width: 100%;
                max-width: 100%;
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

        <div class="order-box" id="order-box-next-day">
            <div class="order-item">
                <label>ORDER LOCATION</label>
                <div class="location-dropdown">
                    <?php $selected_location = isset($_SESSION['employee_location']) ? strtolower($_SESSION['employee_location']) : ''; ?>
                    <select id="order-location">
                        <option value="" disabled <?= $selected_location == '' ? 'selected' : '' ?>>Select</option>
                        <?php foreach ($locations as $l) {
                            $lower = strtolower($l);
                            $selected = ($selected_location === $lower) ? 'selected' : '';
                            echo "<option value=\"$lower\" $selected>$l</option>";
                        } ?>
                    </select>
                </div>
            </div>
            <div class="order-item">
                <label>ORDER DATE</label>
                <input type="text" id="order-date" class="date-display" readonly>
            </div>
        </div>
        <div class="order-box" id="order-box-multiple-day" style="display: none;">
            <div class="order-item">
                <label>LOCATION FOR</label>
                <input type="text" id="selected-locations" class="location-display" readonly>
            </div>
            <div class="order-item">
                <label>DAYS FOR</label>
                <input type="text" id="selected-days" class="date-display" readonly>
            </div>
        </div>
        <div class="tab-container">
            <div class="tab active" id="order-tomorrow-tab">
                Next Day
            </div>
            <div class="tab" id="bulk-order-tab">
                Multiple Day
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


        <!-- Order Exists Section -->
        <div id="singleOrderExists" class="order-exist-container hidden">
            <div class="order-exist-box">
                <img src="https://cdn-icons-png.flaticon.com/512/190/190411.png" alt="Order Confirmed" class="order-icon">
                <h2 class="order-exist-title">Your meal for next-day is already booked!</h2>
                <p class="order-exist-text">If you want to plan ahead, you can place pre orders!</p>
            </div>
        </div>

        <div id="singleBulkOrderExists" class="order-exist-container hidden">
            <div class="order-exist-box">
                <img src="https://cdn-icons-png.flaticon.com/512/190/190411.png" alt="Order Confirmed" class="order-icon">
                <h2 class="order-exist-title">Your already preordered meal for tomorrow!</h2>
                <p class="order-exist-text">If you want to plan ahead, you can place bulk orders for other days!</p>
            </div>
        </div>


        <div class="bulk-list-container" id="bulk-list-section" style="display: none;">
            <table class="bulk-table">
                <thead>
                    <tr>
                        <th>
                            <img src="https://cdn-icons-png.flaticon.com/512/149/149363.png" alt="Date Icon">
                            <strong>Date</strong>
                        </th>
                        <th>
                            <img src="https://cdn-icons-png.flaticon.com/512/1232/1232728.png" alt="Location Icon">
                            <strong>Location</strong>
                        </th>
                        <th>
                            <img src="https://cdn-icons-png.flaticon.com/512/535/535239.png" alt="Meal Type Icon">
                            <strong>Meal Type</strong>
                        </th>
                    </tr>
                </thead>
                <tbody id="bulk-table-body"></tbody>
            </table>
        </div>

        <div class="button-group">
            <a id="confirm-order-link">
                <button type="button" class="btn btn-success ordinary-button" id="confirm-order-btn" disabled>Confirm Order</button>
            </a>
            <a href="./index.php"><button type="button" class="btn btn-success ordinary-button">Go to Home</button></a>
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
    <script>
        const sessionLocation = "<?= $selected_location ?>";
        const hasSingleOrder = <?= $hasSingleOrder ?>;
        const next_day_pre_order = <?= $next_day_pre_order ?>;
        const mappedData = <?php echo $mappedData_json; ?>;
        const mealOptionsByWeekday = <?php echo $meal_names_json; ?>;
        const locationOptions = <?php echo $locations_json; ?>;
        const workingDays = <?= json_encode($workingDays); ?>;
        const localLocation = localStorage.getItem("employee_location");
        const locationDropdown = document.getElementById("order-location");
        const locationSelect = document.getElementById("order-location");
        const mealSection = document.getElementById("meal-section");
        const orderExistsSection = document.getElementById("singleOrderExists");
        const singleBulkOrderExistsSection = document.getElementById("singleBulkOrderExists");
        const confirmOrderBtn = document.getElementById("confirm-order-btn");
        const confirmOrderLink = document.getElementById("confirm-order-link");
    </script>
    <script>
        function setLocationSession(loc) {
            localStorage.setItem("employee_location", loc);
            fetch("location_set.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: "employee_location=" + encodeURIComponent(loc)
            }).then(() => {
                location.reload();
            });
        }

        function fetchLocationsAndPrompt() {
            fetch(getenv("BASE_URL") . "backend/api/employee_locations", {
                    method: "GET",
                    headers: {
                        "Authorization": "Basic cHJvZF9wd2FfYmF0X25ldw==",
                        "Username": "prod_user"
                    }
                })
                .then(response => response.json())
                .then(res => {
                    if (res.status === 200) {
                        const activeLocations = res.data.filter(loc => loc.is_active === "1");
                        const locationOptions = activeLocations.map(loc => ({
                            value: loc.location,
                            label: loc.location
                        }));

                        const selectHTML = `<option value="" disabled selected>Select Location</option>` +
                            locationOptions.map(opt => `<option value="${opt.value}">${opt.label}</option>`).join("");


                        Swal.fire({
                            title: "Select Your Delivery Location",
                            html: `<select id="locationSelect" class="swal2-select">${selectHTML}</select>`,
                            confirmButtonText: "Save",
                            allowOutsideClick: false,
                            preConfirm: () => {
                                const selected = document.getElementById("locationSelect").value;
                                if (!selected) {
                                    Swal.showValidationMessage("Please select a location.");
                                    return false;
                                }
                                localStorage.setItem("employee_location", selected);
                                setLocationSession(selected);
                            }
                        });
                    } else {
                        Swal.fire("Error", "Unable to fetch locations", "error");
                    }
                })
                .catch(() => {
                    Swal.fire("Error", "Network issue fetching locations", "error");
                });
        }

        function formatDate(inputDate) {
            let datePatternSlash = /^(\d{2})\/(\d{2})\/(\d{4})$/;
            let datePatternDash = /^(\d{2})-(\d{2})-(\d{4})$/;

            if (datePatternSlash.test(inputDate)) {
                return inputDate.replace(/\//g, "-");
            } else if (datePatternDash.test(inputDate)) {
                return inputDate;
            } else {
                console.error("Invalid date format:", inputDate);
                return null;
            }
        }

        function normalizeDate(inputDate) {
            let dateStr = inputDate.replace(/\//g, "-").trim();
            const ddmmyyyy = /^(\d{2})-(\d{2})-(\d{4})$/;
            if (ddmmyyyy.test(dateStr)) {
                const [, dd, mm, yyyy] = dateStr.match(ddmmyyyy);
                dateStr = `${yyyy}-${mm}-${dd}`;
            }
            const date = new Date(dateStr);
            if (isNaN(date)) {
                const date2 = new Date(inputDate);
                if (isNaN(date2)) {
                    console.error("Invalid date format:", inputDate);
                    return null;
                }
                return [
                    date2.getFullYear(),
                    String(date2.getMonth() + 1).padStart(2, '0'),
                    String(date2.getDate()).padStart(2, '0')
                ].join('-');
            }
            return [
                date.getFullYear(),
                String(date.getMonth() + 1).padStart(2, '0'),
                String(date.getDate()).padStart(2, '0')
            ].join('-');
        }

        function confirmSingleOrder() {
            const selectedMeal = document.querySelector(".meal-section .meal-card.selected");
            const item_id = selectedMeal.getAttribute("data-item-id");
            const vendor_id = selectedMeal.getAttribute("data-vendor-id");
            const orderer_location = document.getElementById("order-location").value;
            const employeeId = "<?php echo $_SESSION['emp_id'] ?? ''; ?>";
            const ordererEmail = "<?php echo $_SESSION['email'] ?? ''; ?>";
            const orderDate = document.getElementById("order-date").value;
            const orderDateFormatted = normalizeDate(orderDate);

            if (!selectedMeal) {
                Swal.fire("Error", "Please select a meal", "error");
                return;
            }
            if (!orderer_location) {
                Swal.fire("Error", "Please select a location", "error");
                return;
            }
            fetch("ajax.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: new URLSearchParams({
                        action: "order_create",
                        item_id: item_id,
                        vendor_id: vendor_id,
                        employee_id: employeeId,
                        orderer_email: ordererEmail,
                        orderer_location: orderer_location,
                        order_date: orderDateFormatted
                    })
                })
                .then(response => response.json())
                .then(data => {
                    console.log("📝 Response Data:", data);
                    if (data.status === 200) {
                        Swal.fire({
                            title: "Success!",
                            text: `Order placed successfully!\nOrder ID: ${data.order_id}`,
                            icon: "success",
                            confirmButtonText: "OK"
                        }).then(() => {
                            window.location.href = `order_confirm.php?order_id=${data.order_id}&type=single_order`;
                        });
                        setTimeout(() => {
                            window.location.href = `order_confirm.php?order_id=${data.order_id}&type=single_order`;
                        }, 5000);
                    } else {
                        Swal.fire("Error", data.message || "Order failed", "error");
                    }

                })
                .catch(error => {
                    Swal.fire("Error", "Network error or server issue. Check console for details.", "error");
                });
        }

        function confirmBulkOrder() {
            const bulkTableBody = document.getElementById("bulk-table-body");
            const rows = bulkTableBody.querySelectorAll("tr");

            if (rows.length === 0) {
                Swal.fire("Error", "No bulk orders available to confirm.", "error");
                return;
            }

            let bulkOrders = [];

            rows.forEach(row => {
                const date = row.children[0].textContent.trim();
                const mealBtn = row.querySelector(".meal-select-btn");
                const mealType = mealBtn?.dataset.mealId || "";
                const location = row.querySelector(".location-select").value;

                let formattedDate = normalizeDate(date);
                bulkOrders.push({
                    order_date: formattedDate,
                    item_id: mealType,
                    location: location
                });
            });

            if (bulkOrders.length === 0) {
                Swal.fire("Error", "No valid orders selected.", "error");
                return;
            }

            const employeeId = "<?php echo $_SESSION['emp_id'] ?? ''; ?>";
            const ordererEmail = "<?php echo $_SESSION['email'] ?? ''; ?>";

            const urlEncodedData = new URLSearchParams();
            urlEncodedData.append("action", "bulk_order");
            urlEncodedData.append("employee_id", employeeId);
            urlEncodedData.append("orderer_email", ordererEmail);
            urlEncodedData.append("orders", JSON.stringify(bulkOrders));

            fetch("ajax.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: urlEncodedData.toString()
                })
                .then(response => response.text())
                .then(text => {
                    console.log("📝 Response Text:", text);
                    try {
                        return JSON.parse(text);
                    } catch (error) {
                        console.error("⚠️ JSON Parse Error:", error);
                        throw new Error("❌ Invalid JSON response from server. Check logs.");
                    }
                })
                .then(data => {
                    if (data.status === 200) {
                        let orderIdsParam = data.order_ids.join(",");
                        Swal.fire({
                            title: "Success!",
                            text: `Bulk orders placed successfully!\n(${data.order_ids.length} Orders)`,
                            icon: "success",
                            confirmButtonText: "OK"
                        }).then(() => {
                            window.location.href = `order_confirm.php?type=bulk_order&order_ids=${encodeURIComponent(orderIdsParam)}`;
                        });
                        setTimeout(() => {
                            window.location.href = `order_confirm.php?type=bulk_order&order_ids=${encodeURIComponent(orderIdsParam)}`;
                        }, 5000);
                    } else {
                        Swal.fire("Error", data.message || "Order failed", "error");
                    }
                })
                .catch(error => {
                    Swal.fire("Network Error", "Check console for details.", "error");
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
        }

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


        function setNextDayDate() {
            let nextDate = new Date();
            nextDate.setDate(nextDate.getDate() + 1);
            const holidayDates = <?= json_encode($holidayDates); ?>;
            while (true) {
                const day = nextDate.getDay();
                const formattedDate = nextDate.toISOString().split('T')[0];
                if (day !== 5 && day !== 6 && !holidayDates.includes(formattedDate)) {
                    break;
                }
                nextDate.setDate(nextDate.getDate() + 1);
            }
            document.getElementById("order-date").value = nextDate.toLocaleDateString("en-GB", {
                month: "short",
                day: "2-digit",
                year: "numeric"
            });
        }

        function generateNext5Days() {
            const tbody = document.getElementById("bulk-table-body");
            tbody.innerHTML = "";
            const weekdayMealMap = {};
            mealOptionsByWeekday.forEach(entry => {
                weekdayMealMap[entry.week_day.toLowerCase()] = entry.meal_names;
            });
            workingDays.forEach(dateStr => {
                let date = new Date(dateStr + "T00:00:00");
                let bdDate = new Date(date.getTime() + (6 * 60 * 60 * 1000));
                const weekdayName = bdDate.toLocaleDateString("en-GB", {
                    weekday: "long"
                }).toLowerCase();
                const formattedDate = bdDate.toLocaleDateString("en-GB", {
                    weekday: "long",
                    day: "2-digit",
                    month: "long",
                    year: "numeric"
                });
                const formattedDate2 = bdDate.getFullYear() + "-" + String(bdDate.getMonth() + 1).padStart(2, '0') + "-" + String(bdDate.getDate()).padStart(2, '0');
                let prefilledMeal = null;
                let prefilledLocation = null;
                if (mappedData.hasOwnProperty(formattedDate2)) {
                    let firstEntry = mappedData[formattedDate2][0];
                    prefilledMeal = firstEntry.id;
                    prefilledLocation = firstEntry.location.toLowerCase();
                }
                const mealsForDay = weekdayMealMap[weekdayName] || [];
                const row = document.createElement("tr");
                row.innerHTML = `
                    <td style="color: #ffffff; font-weight: bold;">${formattedDate}</td>
                    <td>
                        <select class="dropdown location-select">
                            <option value=""></option>
                            ${locationOptions.map(option =>
                                `<option value="${option}" ${option.toLowerCase() === prefilledLocation ? "selected" : ""}>${option}</option>`
                            ).join("")}
                        </select>
                    </td>
                    <td>
                        <button class="meal-select-btn btn btn-outline-light btn-sm">Select Meal</button>
                    </td>
                `;
                tbody.appendChild(row);
                const locationSelect = row.querySelector(".location-select");
                const mealSelectBtn = row.querySelector(".meal-select-btn");
                const showMealSwal = () => {
                    const selectedLocation = locationSelect.value.toLowerCase();
                    const filteredMeals = mealsForDay.filter(m => m.location.toLowerCase() === selectedLocation);
                    if (filteredMeals.length === 0) {
                        Swal.fire("No meals found", "Please select a location first.", "info");
                        return;
                    }
                    const mealHTML = filteredMeals.map(meal => `
                        <label style="display: flex; align-items: center; margin-bottom: 10px; cursor: pointer;">
                            <input type="radio" name="meal_option" value="${meal.id}" data-name="${meal.name}" data-vendor="${meal.vendor_id}" style="margin-right:10px;" ${meal.id == mealSelectBtn.dataset.mealId ? "checked" : ""}>
                            <img src="${meal.pic}" alt="${meal.name}" style="width:40px; height:40px; object-fit:cover; border-radius:4px; margin-right:10px;">
                            <div>
                                <strong>${meal.name}</strong><br>
                                <small>${meal.details}</small>
                            </div>
                        </label>
                    `).join("");

                    Swal.fire({
                        title: 'Select Meal',
                        html: `
                            <div style="text-align:left; max-height: 200px; overflow-y: auto;">
                                ${mealHTML}
                            </div>
                        `,
                        confirmButtonText: 'Confirm',
                        showCancelButton: true,
                        preConfirm: () => {
                            const selected = document.querySelector('input[name="meal_option"]:checked');
                            if (!selected) {
                                Swal.showValidationMessage("Please select a meal.");
                                return false;
                            }
                            return {
                                id: selected.value,
                                name: selected.dataset.name,
                                vendor: selected.dataset.vendor
                            };
                        }
                    }).then(result => {
                        if (result.isConfirmed) {
                            mealSelectBtn.innerHTML = `${result.value.name}`;
                            mealSelectBtn.dataset.mealId = result.value.id;
                            mealSelectBtn.dataset.vendorId = result.value.vendor;
                            updateSelectedDays();
                            updateSelectedLocations();
                            checkSelection();
                        }
                    });
                };

                mealSelectBtn.addEventListener("click", () => {
                    showMealSwal();
                    setTimeout(() => {
                        checkSelection();
                    }, 500);
                });

                if (prefilledLocation && prefilledMeal) {
                    const filteredMeals = mealsForDay.filter(m => m.location.toLowerCase() === prefilledLocation);
                    const selectedMeal = filteredMeals.find(m => m.id == prefilledMeal);
                    if (selectedMeal) {
                        mealSelectBtn.innerHTML = `${selectedMeal.name}`;
                        mealSelectBtn.dataset.mealId = selectedMeal.id;
                        mealSelectBtn.dataset.vendorId = selectedMeal.vendor_id;
                    }
                }

                locationSelect.addEventListener("change", () => {
                    mealSelectBtn.innerHTML = "Select Meal";
                    delete mealSelectBtn.dataset.mealId;
                    delete mealSelectBtn.dataset.vendorId;
                    updateSelectedDays();
                    updateSelectedLocations();
                });
            });
        }

        function updateSelectedDays() {
            const selectedRows = [...document.querySelectorAll(".meal-select-btn")]
                .filter(btn => btn.dataset.mealId && btn.dataset.mealId !== "");
            document.getElementById("selected-days").value = selectedRows.length;
        }

        function updateSelectedLocations() {
            const selectedLocations = new Set();
            document.querySelectorAll(".location-select").forEach(select => {
                if (select.value && select.value !== "") {
                    selectedLocations.add(select.value);
                }
            });

            let locationText = "";
            if (selectedLocations.size === 1) {
                locationText = [...selectedLocations][0];
            } else if (selectedLocations.size > 1) {
                locationText = "Dhaka, Savar";
            }

            document.getElementById("selected-locations").value = locationText;
        }

        function handleTabSwitching() {
            const tabs = {
                tomorrow: {
                    tab: document.getElementById("order-tomorrow-tab"),
                    sections: [],
                    orderBox: document.getElementById("order-box-next-day"),
                },
                bulk: {
                    tab: document.getElementById("bulk-order-tab"),
                    sections: [document.getElementById("bulk-list-section")],
                    orderBox: document.getElementById("order-box-multiple-day"),
                }
            };
            const setActiveTab = (tab) => {
                Object.values(tabs).forEach(({
                    tab,
                    sections,
                    orderBox
                }) => {
                    tab.classList.remove("active");
                    if (sections.length > 0) {
                        sections.forEach(section => section.style.display = "none");
                    }
                    if (orderBox) orderBox.style.display = "none";
                });

                tabs[tab].tab.classList.add("active");
                if (tabs[tab].sections.length > 0) {
                    tabs[tab].sections.forEach(section => section.style.display = "block");
                }
                if (tabs[tab].orderBox) tabs[tab].orderBox.style.display = "block";
                if (tab === "tomorrow") {
                    if (hasSingleOrder) {
                        orderExistsSection.classList.remove("hidden");
                        mealSection.classList.add("hidden");
                    } else {
                        if (next_day_pre_order) {
                            singleBulkOrderExistsSection.classList.remove("hidden");
                            mealSection.classList.add("hidden");
                        } else {
                            singleBulkOrderExistsSection.classList.add("hidden");
                            orderExistsSection.classList.add("hidden");
                            mealSection.classList.remove("hidden");
                        }
                    }
                } else {
                    orderExistsSection.classList.add("hidden");
                    mealSection.classList.add("hidden");
                    singleBulkOrderExistsSection.classList.add("hidden");
                }
            };
            setActiveTab("tomorrow");
            Object.keys(tabs).forEach(tab => {
                tabs[tab].tab.addEventListener("click", () => setActiveTab(tab));
            });
            Object.keys(tabs).forEach(tab => {
                tabs[tab].tab.addEventListener("click", () => setActiveTab(tab));
            });
            const urlParams = new URLSearchParams(window.location.search);
            const shouldSwitchToBulk = urlParams.get("try") === "pre_order_edit";

            setActiveTab(shouldSwitchToBulk ? "bulk" : "tomorrow");
        }

        function checkSelection() {
            const selectedMeal = document.querySelector(".meal-section .meal-card.selected");
            const selectedBulkMeals = [...document.querySelectorAll(".bulk-table tbody tr")].filter(row => {
                const mealBtn = row.querySelector(".meal-select-btn");
                const location = row.querySelector(".location-select");
                const mealId = mealBtn?.dataset.mealId || "";
                const locVal = location?.value || "";
                return mealId !== "" && locVal !== "";
            }).length >= 2;

            console.log(selectedBulkMeals);
            if (selectedMeal || selectedBulkMeals) {
                confirmOrderBtn.disabled = false;
            } else {
                confirmOrderBtn.disabled = true;
                confirmOrderLink.removeAttribute("href");
            }
        }
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const preloader = document.getElementById('preloader');
            if (preloader) {
                preloader.style.display = 'none';
            }
            if (!sessionLocation && !localLocation) fetchLocationsAndPrompt();
            else if (!sessionLocation && localLocation) setLocationSession(localLocation);
            if (localLocation && locationDropdown) {
                for (let i = 0; i < locationDropdown.options.length; i++) {
                    if (locationDropdown.options[i].value.toLowerCase() === localLocation.toLowerCase()) {
                        locationDropdown.selectedIndex = i;
                        break;
                    }
                }
            }
            locationSelect.addEventListener("change", function() {
                const selected = this.value;
                const fromSession = localStorage.getItem("employee_location");
                if (selected !== fromSession) {
                    Swal.fire({
                        title: "Changed Location",
                        text: "Your selected location has changed. Please confirm.",
                        icon: "warning",
                        confirmButtonText: "OK"
                    }).then(() => {
                        localStorage.setItem("employee_location", selected);
                        setLocationSession(selected);
                    });
                }
            });
            mealSection.classList.add("hidden");
            orderExistsSection.classList.add("hidden");
            singleBulkOrderExistsSection.classList.add("hidden");
            if (hasSingleOrder === true || hasSingleOrder === "true") {
                orderExistsSection.classList.remove("hidden");
            } else if (next_day_pre_order === true || next_day_pre_order === "true") {
                singleBulkOrderExistsSection.classList.remove("hidden");
            } else {
                mealSection.classList.remove("hidden");
            }
            if (mealSection.querySelectorAll(".meal-card").length > 2) {
                mealSection.classList.add("scroll-active");
            }
            updateDateTime();
            setNextDayDate();
            generateNext5Days();
            handleTabSwitching();
            setInterval(updateDateTime, 1000);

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
    <script>
        document.getElementById("confirm-order-btn").addEventListener("click", function() {
            const isBulkOrder = document.getElementById("bulk-order-tab").classList.contains("active");
            if (isBulkOrder) confirmBulkOrder();
            else confirmSingleOrder();
        });
        document.querySelectorAll(".bulk-table tbody").forEach(tbody => {
            tbody.addEventListener("change", checkSelection);
        });
        confirmOrderBtn.addEventListener("click", (event) => {
            if (confirmOrderBtn.disabled) {
                event.preventDefault();
                alert("Please select a meal or a valid bulk order before proceeding.");
            }
        });
    </script>
</body>

</html>