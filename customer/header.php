<?php
    # Customer app shell. Session guard + shared chrome for every customer page.
    require_once __DIR__ . '/../app/security.php';
    dcss_session_start();
    if (empty($_SESSION['customerID'])) {
        die("<script>alert('Invalid Access. Please login.');
        window.location.href = '../auth/logout.php';</script>");
    }

    include("../app/connection.php");
    require_once __DIR__ . '/../app/ui.php';

    $customize_sql = "SELECT * FROM customize";
    $customize_execute = mysqli_query($conn, $customize_sql);
    $customize = mysqli_fetch_array($customize_execute);

    $customerID = $_SESSION['customerID'];
    $customer_sql = "SELECT * FROM user WHERE userID = $customerID AND userType = 'Customer'";
    $customer_execute = mysqli_query($conn, $customer_sql);
    $users = mysqli_fetch_array($customer_execute);

    $brand = dcss_brand($customize['colour'] ?? 'deep-purple');

    $titles = [
        'home.php' => ['Home', 'Your garage at a glance'],
        'vehicle_list.php' => ['My Vehicles', 'Cars registered to your account'],
        'vehicle_add.php' => ['Add Vehicle', 'Register a car for servicing'],
        'vehicle_update.php' => ['Edit Vehicle', 'Update your car details'],
        'booking_type.php' => ['Book a Service', 'Choose what your car needs'],
        'booking_schedule.php' => ['Book a Service', 'Pick a date and time'],
        'booking_summary.php' => ['Book a Service', 'Review your booking'],
        'actions/booking_payment.php' => ['Book a Service', 'Pay the deposit'],
        'current_booking_record.php' => ['Upcoming Service', 'Bookings in progress or scheduled'],
        'previous_booking_record.php' => ['Previous Bookings', 'Your service history'],
        'payment_records.php' => ['Payment Records', 'Your booking deposits'],
        'booking_feedback.php' => ['Service Feedback', 'Rate a completed service'],
        'feedback.php' => ['Feedback', 'Tell the workshop how your service went'],
        'account_settings.php' => ['Account Settings', 'Profile and password'],
    ];
    $here = basename($_SERVER['PHP_SELF']);
    $pageTitle = $pageTitle ?? ($titles[$here][0] ?? 'My Account');
    $pageSub = $pageSub ?? ($titles[$here][1] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?> · <?= htmlspecialchars($customize['webtitle']) ?></title>
    <link rel="shortcut icon" href="<?= htmlspecialchars($customize['logo']) ?>" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css" integrity="sha384-cya1SKeBBe5YTpHgx4WoICmzqkoHTxoGqjPySUq2nLksbJ/JiKXX2RmhyLz6jwST" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/dcss.css">
    <?= dcss_theme_head() ?>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha384-vtXRMe3mGCbOeY7l30aIg8H9p3GdeSe4IFlP6G8JMa7o7lXvnz3GFKzPxzJdPfGK" crossorigin="anonymous"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js" integrity="sha384-cjmdOgDzOE22dUheI5E6Gzd3upfmReW8N1y/4jwKQE50KYcvFKZJA9JxWgQOzqwQ" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js" integrity="sha384-F8SYeBSrTVPFojwQeAD1UQo0dI5CKJOzc992kU0M/q72tnFcDlxHwbkiw8GLrXd8" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" integrity="sha384-RkASv+6KfBMW9eknReJIJ6b3UnjKOKC5bOUaNgIY778NFbQ8MtWq9Lr/khUgqtTt" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js" integrity="sha384-5JqMv4L/Xa0hfvtF06qboNdhvuYXUku9ZrhZh3bSk8VXF0A/RuSLHpLsSV9Zqhl6" crossorigin="anonymous"></script>
    <script src="../assets/js/dcss.js" defer></script>

</head>
<body style="--brand: <?= $brand ?>; --brand-soft: color-mix(in srgb, <?= $brand ?> 10%, #fff); --brand-line: color-mix(in srgb, <?= $brand ?> 24%, #fff);">
<div class="app">
    <aside class="sidebar" id="sidebar">
        <a class="sidebar-brand" href="home.php">
            <img src="<?= htmlspecialchars($customize['logo']) ?>" alt="<?= htmlspecialchars($customize['webtitle']) ?>">
            <div>
                <div class="name"><?= htmlspecialchars($customize['webtitle']) ?></div>
                <div class="role">Customer portal</div>
            </div>
        </a>
        <nav class="sidebar-nav">
            <div class="sidebar-label">Overview</div>
            <a href="home.php" class="nav-item<?= dcss_active('home.php') ?>"><i data-lucide="layout-dashboard"></i> Home</a>
            <a href="current_booking_record.php" class="nav-item<?= dcss_active('current_booking_record.php') ?>"><i data-lucide="calendar-clock"></i> Upcoming service</a>

            <div class="sidebar-label">Garage</div>
            <a href="vehicle_list.php" class="nav-item<?= dcss_active('vehicle_list.php') ?>"><i data-lucide="car"></i> My vehicles</a>
            <a href="booking_type.php" class="nav-item<?= dcss_active('booking_type.php') ?><?= dcss_active('booking_schedule.php') ?><?= dcss_active('booking_summary.php') ?><?= dcss_active('actions/booking_payment.php') ?>"><i data-lucide="calendar-plus"></i> Book a service</a>
            <a href="previous_booking_record.php" class="nav-item<?= dcss_active('previous_booking_record.php') ?>"><i data-lucide="history"></i> Previous bookings</a>
            <a href="payment_records.php" class="nav-item<?= dcss_active('payment_records.php') ?>"><i data-lucide="receipt-text"></i> Payment records</a>
            <a href="feedback.php" class="nav-item<?= dcss_active('feedback.php') ?>"><i data-lucide="message-square-text"></i> Feedback</a>

            <div class="sidebar-label">Account</div>
            <a href="account_settings.php" class="nav-item<?= dcss_active('account_settings.php') ?>"><i data-lucide="settings"></i> Account settings</a>
            <a href="../auth/logout.php" class="nav-item" onclick="return dcss.confirmGo('../auth/logout.php','Log out of your account?')"><i data-lucide="log-out"></i> Log out</a>
        </nav>
        <div class="sidebar-foot">
            <a class="user-card" href="account_settings.php">
                <span class="avatar"><?= dcss_initials($users['firstName'] ?? '', $users['lastName'] ?? '') ?></span>
                <span class="who">
                    <b><?= htmlspecialchars(trim(($users['firstName'] ?? '') . ' ' . ($users['lastName'] ?? ''))) ?></b>
                    <span><?= htmlspecialchars($users['email'] ?? '') ?></span>
                </span>
            </a>
        </div>
    </aside>
    <div class="scrim" data-side-close></div>
    <div class="app-body">
        <header class="topbar">
            <button class="icon-btn side-toggle" data-side-open aria-label="Open menu"><i data-lucide="menu"></i></button>
            <div>
                <h1><?= htmlspecialchars($pageTitle) ?></h1>
                <div class="crumb"><?= htmlspecialchars($customize['webtitle']) ?><?= $pageSub ? ' · ' . htmlspecialchars($pageSub) : '' ?></div>
            </div>
            <div class="spacer"></div>
            <?= dcss_theme_toggle() ?>
            <a class="pill" href="booking_type.php"><i data-lucide="plus"></i> New booking</a>
        </header>
        <main class="page">
