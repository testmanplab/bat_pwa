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
    if (!empty($_SESSION['email'])) $email = $_SESSION['email'];
    if (!empty($_SESSION['name'])) $name = $_SESSION['name'];
    if (!empty($_SESSION['emp_id'])) $emp_id = $_SESSION['emp_id'] ?? NULL;
    $name_split = splitName($name);
    $first_name = $name_split['first_name'];
    $last_name = $name_split['last_name'];
    $full_name = $name;

    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime('+30 days'));

    $headers = [
        "Authorization: Basic " . getenv("AUTH_CODE"),
        "Username: " . getenv("AUTH_USERNAME"),
    ];

    $url = getenv("BASE_URL") . "backend/api/order_show";
    $query_params = http_build_query([
        'start_date' => $start_date,
        'end_date' => $end_date,
        'employee_id' => $emp_id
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
    if ($order_data['status'] == '200') {
        $order_data_1 = json_decode($order_data['data'], true);
        $order_data_2 = $order_data_1['data'];
    } else {
        $order_data_2 = [];
    }

    $url = getenv("BASE_URL") . "backend/api/pre_order_show";
    $query_params = http_build_query([
        'start_date' => $start_date,
        'end_date' => $end_date,
        'employee_id' => $emp_id,
    ]);
    $headers = [
        "Authorization: Basic cHJvZF9wd2FfYmF0X25ldw==",
        "Username: prod_user"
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
    if ($order_data['status'] == '200') {
        $order_data_11 = $order_data['data'];
    } else {
        $order_data_11 = [];
    }
    foreach ($order_data_2 as &$order) {
        $order['type'] = 'general order';
        $order['ajax_type'] = 'order';
    }
    foreach ($order_data_11 as &$preorder) {
        $preorder['type'] = 'pre order';
        $preorder['ajax_type'] = 'pre_order';
    }

    $merged_mapped_data = array_merge_recursive($order_data_2, $order_data_11);
    $merged_by_unique = [];
    foreach ($merged_mapped_data as $entry) {
        $merged_by_unique[$entry['unique_id']] = $entry;
    }
    $merged_mapped_data = array_values($merged_by_unique);
    usort($merged_mapped_data, function ($a, $b) {
        return strtotime($b['for_date']) - strtotime($a['for_date']);
    });
} else {
    header('location: auth/login.php' . '?u=' .  getCurrentUrl());
    exit;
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">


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

        /* Order List Container - Aesthetic Gradient Glass Look */
        .order-list-container {
            border-radius: 16px;
            width: 95%;
            margin: 20px auto;
            text-align: center;
            min-height: 300px;
            display: flex;
            flex-direction: column;
        }

        /* Header Section */
        .order-list-header {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #afca0b;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 15px;
            color: #ffffff;
        }

        /* Table Header Text */
        .order-table-header {
            font-size: 20px;
            font-weight: bold;
        }

        /* Table Styling */
        .table-responsive-wrapper {
            width: 100%;
            overflow-x: auto;
            border-radius: 10px;
            -webkit-overflow-scrolling: touch;
        }

        .table-responsive-wrapper::after {
            content: "← scroll →";
            display: block;
            text-align: center;
            font-size: 12px;
            color: #0e2b63;
            margin-top: 5px;
        }

        .order-table {
            width: 100%;
            border-collapse: collapse;
            /* border: 3px solid #0e2b63; */
        }

        /* Separated look ONLY for header */
        .order-table thead th {
            background-color: #0e2b63;
            color: #ffffff;
            font-weight: bold;
            padding: 5px;
            text-align: center;
            font-size: 13px;
            border-radius: 6px;
            border: 1px solid white;
            margin: 4px;
        }

        /* Restore original cell style for data rows */
        .order-table td {
            padding: 5px 5px;
            text-align: center;
            font-size: 13px;
            white-space: nowrap;
            color: #0e2b63;
        }

        /* Striped body rows */
      

        /* Hover effect */
        .order-table tbody tr:hover {
            background: rgba(0, 177, 235, 0.15);
            transform: scale(1.01);
            transition: 0.2s ease;
        }

        /* Status Badges */
        .status {
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
            display: inline-block;
            text-transform: capitalize;
            color: #ffffff;
        }

        /* Status Variants */
        .received {
            background-color: #50af47;
        }

        .canceled {
            background-color: #e72582;
        }

        .pending {
            background-color: #00b1eb;
        }

        /* Pagination Controls */
        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
        }

        .pagination-btn {
            background-color: #ffbb00;
            color: #0e2b63;
            padding: 8px 14px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: background 0.3s ease;
        }

        .pagination-btn:hover {
            background-color: #ffd44d;
        }

        .pagination-btn:disabled {
            background-color: #cccccc;
            color: #666;
            cursor: not-allowed;
        }

        /* Go Home Button */
        .ordinary-button {
            background: #afca0b;
            /* BAT light green */
            color: #0e2b63;
            /* BAT dark blue for icon */
            padding: 5px 0;
            width: 100%;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 15px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .ordinary-button:hover {
            background: #c4e018;
            /* brighter green on hover */
            transform: scale(1.01);
            box-shadow: 0 4px 10px rgba(175, 202, 11, 0.3);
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
       
        .order-table tbody tr:nth-child(even) {
            background-color: rgb(209, 235, 255);
        }
        .order-table tbody tr:nth-child(odd) {
            background-color: rgb(236, 247, 255);
        }
        .order-table td.sticky-date {
            position: sticky;
            left: 0;
            background-color: inherit !important; /* inherit row stripe */
            z-index: 3;
            min-width: 100px;
            max-width: 100px;
            white-space: nowrap;
            border-right: 1px solid #ddd;
        }
        .order-table thead th.sticky-date {
            position: sticky;
            left: 0;
            z-index: 4; /* Higher than td */
            background-color: #0e2b63 !important; /* BAT dark blue */
            color: white;
            min-width: 100px;
            max-width: 100px;
            white-space: nowrap;
            border-right: 1px solid white;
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


            .order-list-container {
                width: 99% !important;
                padding: 7px 2vw !important;
                border-radius: 9px !important;
                margin: 8px auto !important;
                font-size: 12px !important;
                min-height: 160px !important;
            }

            .order-list-header {
                padding: 7px !important;
                margin-bottom: 7px !important;
                border-radius: 7px !important;
                font-size: 14px !important;
            }

            .order-table-header {
                font-size: 15px !important;
            }

            .table-responsive-wrapper {
                font-size: 11px !important;
                padding: 0 !important;
            }

            .table-responsive-wrapper::after {
                font-size: 11px !important;
                margin-top: 2px !important;
            }

            .order-table {
                font-size: 11px !important;
                border-radius: 5px !important;
                min-width: 450px !important;
            }

            .order-table th,
            .order-table td {
                padding: 4px 2px !important;
                font-size: 11px !important;
                white-space: nowrap !important;
            }

            .status {
                font-size: 10px !important;
                padding: 4px 6px !important;
                border-radius: 3px !important;
            }

            .pagination-container {
                gap: 6px !important;
                margin-top: 10px !important;
            }

            .pagination-btn {
                padding: 6px 9px !important;
                border-radius: 5px !important;
                font-size: 11px !important;
            }

            .ordinary-button {
                font-size: 18px;
                padding: 12px 0;
                width: 100%;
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

        <div class="order-list-container">
            <div class="order-list-header">
                <div class="order-table-header">
                    <span>Order History</span>
                </div>
            </div>

            <?php if (count($merged_mapped_data) > 0): ?>
                <div class="table-responsive-wrapper">
                    <table class="order-table">
                        <thead>
                            <tr>
                                <th class="sticky-date">Date</th>
                                <th>Type</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Meal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="order-table-body">
                            <?php
                            $totalRowsToShow = 15;
                            $actualOrderCount = count($merged_mapped_data);
                            for ($i = 0; $i < $totalRowsToShow; $i++):
                                if ($i < $actualOrderCount):
                                    $order = $merged_mapped_data[$i];
                            ?>
                                    <tr>
                                        <td class="sticky-date"><?= htmlspecialchars($order['for_date']) ?></td>
                                        <td><?= htmlspecialchars(ucfirst($order['type'])) ?></td>
                                        <td><?= htmlspecialchars($order['orderer_location']) ?></td>
                                        <td><?= htmlspecialchars($order['order_status']) ?></td>
                                        <td><?= htmlspecialchars($order['item_name']) ?></td>
                                        <td>
                                            <?php
                                            $forDate      = $order['for_date'];
                                            $cutoffEdit   = strtotime("$forDate -1 day 17:59:59");
                                            $cutoffCancel = strtotime("$forDate -1 day 23:59:59");
                                            $nowTs        = time();
                                            $canEdit   = ($nowTs <= $cutoffEdit);
                                            $canCancel = ($nowTs <= $cutoffCancel);
                                            ?>
                                            <?php if ($order['order_status'] == 'pending'): ?>
                                                <button type="button" data-unique-id="<?= htmlspecialchars($order['unique_id']) ?>" class="btn btn-warning btn-sm" <?= $canEdit ? '' : 'disabled' ?> onclick="order_edit('<?= $order['ajax_type'] ?>')">Edit</button>
                                                <button type="button" data-unique-id="<?= htmlspecialchars($order['unique_id']) ?>" class="btn btn-danger btn-sm" <?= $canCancel ? '' : 'disabled' ?> onclick="order_cancel('<?= $order['ajax_type'] ?>', '<?= $email ?>', '<?= $order['for_date'] ?>')">Cancel</button>
                                            <?php elseif ($order['order_status'] == 'cancelled'): ?>
                                                <button type="button" class="btn btn-secondary btn-sm" disabled>Cancelled</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6">&nbsp;</td>
                                    </tr>
                            <?php endif;
                            endfor; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Pagination Controls -->
                <?php if ($actualOrderCount > 15): ?>
                    <div class="pagination-container">
                        <button id="prevPage" class="pagination-btn" onclick="changePage(-1)">⏪ Prev</button>
                        <span id="pageIndicator">Page 1</span>
                        <button id="nextPage" class="pagination-btn" onclick="changePage(1)">Next ⏩</button>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div style="padding: 40px 10px; text-align: center; font-weight: bold; font-size: 16px; color: #ffbb00;">
                    No History to display.
                </div>
            <?php endif; ?>

            <a href="./index.php">
                <button type="button" class="ordinary-button">
                    <i class="fas fa-home"></i>
                </button>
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
        <div class="head bottom-head"></div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const preloader = document.getElementById('preloader');
            if (preloader) {
                preloader.style.display = 'none';
            }
        });
    </script>
    <script>
        function showPage(page) {
            const start = (page - 1) * rowsPerPage;
            const end = start + rowsPerPage;
            rows.forEach((row, index) => {
                row.style.display = (index >= start && index < end) ? "" : "none";
            });
            document.getElementById("pageIndicator").textContent = `Page ${page} of ${totalPages}`;
            document.getElementById("prevPage").disabled = page === 1;
            document.getElementById("nextPage").disabled = page === totalPages;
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
                weekday: 'long',
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
            document.getElementById("current-time").textContent = now.toLocaleTimeString("en-GB", {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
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

        function order_cancel(type, cancelledBy, for_date) {
            const orderId = event.target.getAttribute("data-unique-id");
            console.log(orderId);
            console.log(type);
            console.log(cancelledBy);
            console.log(for_date);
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
                            cancelOrder(type, orderId, cancelledBy, reasonResult.value, for_date);
                        }
                    });
                }
            });
        }

        function cancelOrder(type, id, cancelledBy, cancelledReason, for_date) {
            action = type + "_cancel_from_list";
            data = {
                action: action,
                order_id: id,
                cancelledBy: cancelledBy,
                cancelledReason: cancelledReason,
                for_date: for_date
            };
            console.log(data);
            $.ajax({
                url: 'ajax.php',
                type: 'POST',
                data: data,
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.status === 'success') {
                        Swal.fire("Success", "order canceled successfully!", "success").then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire("Error", data.message, "error");
                    }
                },
                error: function() {
                    Swal.fire("Error", "An error occurred while processing your request.", "error");
                }
            });
        }

        function order_edit(type) {
            const orderId = event.target.getAttribute("data-unique-id");
            let link;

            if (type === 'order') {
                link = "edit_order.php?order_id=" + orderId;
            } else if (type === 'pre_order') {
                link = "both_order.php?try=pre_order_edit";
            }

            if (link) {
                window.location.href = link;
            }
        }
    </script>
    <script>
        const rowsPerPage = 15;
        let currentPage = 1;
        const tableBody = document.getElementById("order-table-body");
        const rows = Array.from(tableBody.getElementsByTagName("tr"));
        const totalPages = Math.ceil(rows.length / rowsPerPage);
    </script>
    <script>
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>
    <script>
        document.querySelectorAll(".status").forEach(status => {
            const text = status.textContent.trim().toLowerCase();
            if (["pending", "received", "canceled"].includes(text)) {
                status.classList.add(text);
            }
        });
        document.getElementById("prevPage").addEventListener("click", () => {
            if (currentPage > 1) {
                currentPage--;
                showPage(currentPage);
            }
        });
        document.getElementById("nextPage").addEventListener("click", () => {
            if (currentPage < totalPages) {
                currentPage++;
                showPage(currentPage);
            }
        });
        showPage(currentPage);
    </script>
</body>

</html>