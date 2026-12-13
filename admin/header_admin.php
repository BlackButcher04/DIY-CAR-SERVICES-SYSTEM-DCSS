<?php
    # Admin app shell. Session guard + shared chrome for every admin page.
    require_once __DIR__ . '/../assets/security.php';
    dcss_session_start();
    include("../connection.php");
    if (empty($_SESSION['adminID'])) {
        die("<script>alert('Invalid Access. Please login.');
        window.location.href = '../logout.php';</script>");
    }
    require_once __DIR__ . '/../assets/ui.php';

    $customize_sql = "SELECT * FROM customize";
    $customize_execute = mysqli_query($conn, $customize_sql);
    $customize = mysqli_fetch_array($customize_execute);

    $adminID = $_SESSION['adminID'];
    $admin_sql = "SELECT * FROM admin WHERE adminID = $adminID";
    $admin_execute = mysqli_query($conn, $admin_sql);
    $admin = mysqli_fetch_array($admin_execute);

    $brand = dcss_brand($customize['colour'] ?? 'deep-purple');

    $titles = [
        'dashboard_admin.php' => ['Dashboard', 'Workshop performance today'],
        'booking_list.php' => ['Current Bookings', 'Active and upcoming jobs'],
        'past_booking_list.php' => ['Previous Bookings', 'Completed service history'],
        'services_list.php' => ['Service Catalogue', 'What your workshop offers'],
        'services_add.php' => ['Add Service', 'Create a new service package'],
        'services_update.php' => ['Edit Service', 'Update service details'],
        'website_preferences.php' => ['Website Preferences', 'Branding and storefront content'],
        'operations_settings.php' => ['Operations Settings', 'Availability and location'],
        'payment_account.php' => ['Payment Gateway', 'Where deposits are received'],
        'email_settings.php' => ['Email Settings', 'Outgoing mail for codes and updates'],
        'account_settings.php' => ['Account Settings', 'Profile and password'],
        'done_report.php' => ['Service Report', 'Printable job record'],
    ];
    $here = basename($_SERVER['PHP_SELF']);
    $pageTitle = $pageTitle ?? ($titles[$here][0] ?? 'Admin');
    $pageSub = $pageSub ?? ($titles[$here][1] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?> · <?= htmlspecialchars($customize['webtitle']) ?> Admin</title>
    <link rel="icon" href="<?= htmlspecialchars($customize['logo']) ?>" type="image/x-icon">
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
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H" crossorigin="anonymous">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH" crossorigin="anonymous"></script>
    <script src="../assets/js/dcss.js" defer></script>
</head>
<body style="--brand: <?= $brand ?>; --brand-soft: color-mix(in srgb, <?= $brand ?> 10%, #fff); --brand-line: color-mix(in srgb, <?= $brand ?> 24%, #fff);">
<div class="app">
    <aside class="sidebar" id="sidebar">
        <a class="sidebar-brand" href="dashboard_admin.php">
            <img src="<?= htmlspecialchars($customize['logo']) ?>" alt="<?= htmlspecialchars($customize['webtitle']) ?>">
            <div>
                <div class="name"><?= htmlspecialchars($customize['webtitle']) ?></div>
                <div class="role">Workshop admin</div>
            </div>
        </a>
        <nav class="sidebar-nav">
            <div class="sidebar-label">Overview</div>
            <a href="dashboard_admin.php" class="nav-item<?= dcss_active('dashboard_admin.php') ?>"><i data-lucide="layout-dashboard"></i> Dashboard</a>

            <div class="sidebar-label">Bookings</div>
            <a href="booking_list.php" class="nav-item<?= dcss_active('booking_list.php') ?>"><i data-lucide="calendar-clock"></i> Current bookings</a>
            <a href="past_booking_list.php" class="nav-item<?= dcss_active('past_booking_list.php') ?>"><i data-lucide="history"></i> Previous bookings</a>

            <div class="sidebar-label">Workshop</div>
            <a href="services_list.php" class="nav-item<?= dcss_active('services_list.php') ?>"><i data-lucide="wrench"></i> Service catalogue</a>

            <div class="sidebar-label">Storefront</div>
            <a href="website_preferences.php" class="nav-item<?= dcss_active('website_preferences.php') ?>"><i data-lucide="palette"></i> Website preferences</a>
            <a href="operations_settings.php" class="nav-item<?= dcss_active('operations_settings.php') ?>"><i data-lucide="sliders-horizontal"></i> Operations</a>
            <a href="payment_account.php" class="nav-item<?= dcss_active('payment_account.php') ?>"><i data-lucide="credit-card"></i> Payment gateway</a>
            <a href="email_settings.php" class="nav-item<?= dcss_active('email_settings.php') ?>"><i data-lucide="mail"></i> Email settings</a>

            <div class="sidebar-label">Account</div>
            <a href="account_settings.php" class="nav-item<?= dcss_active('account_settings.php') ?>"><i data-lucide="user-round"></i> My account</a>
            <a href="../logout.php" class="nav-item" onclick="return dcss.confirmGo('../logout.php','Log out of the admin console?')"><i data-lucide="log-out"></i> Log out</a>
        </nav>
        <div class="sidebar-foot">
            <a class="user-card" href="account_settings.php">
                <span class="avatar"><?= dcss_initials($admin['fname'] ?? '', $admin['lname'] ?? '') ?></span>
                <span class="who">
                    <b><?= htmlspecialchars(trim(($admin['fname'] ?? '') . ' ' . ($admin['lname'] ?? ''))) ?></b>
                    <span><?= htmlspecialchars($admin['status'] ?? 'Administrator') ?></span>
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
            <a class="pill" href="booking_list.php"><i data-lucide="activity"></i> Live jobs</a>
        </header>
        <main class="page">
