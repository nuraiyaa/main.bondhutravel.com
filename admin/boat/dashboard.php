<?php 
include "config.php";
$admin_id = $_SESSION['admin_id'] ?? 0;

if(!in_array($admin_id, [1,2,3])){
    header("Location: bookings.php");
    exit();
}

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// ===== ADD ADMIN HANDLER =====
if(isset($_POST['add_admin'])){
    $email = $conn->real_escape_string($_POST['new_email']);
    $password = $_POST['new_password'];
    $role = $conn->real_escape_string($_POST['role']);
    $name = $conn->real_escape_string($_POST['new_name']);
    $pass = password_hash($password, PASSWORD_DEFAULT);

    $conn->query("
        INSERT INTO admin
        (email, password, role, name)
        VALUES
        ('$email', '$pass', '$role', '$name')
    ");
    
    $_SESSION['admin_success'] = "Administrator '$name' successfully added!";
}

$custom_date = $_GET['custom_date'] ?? '';
$is_range    = isset($_GET['is_range']) && ($_GET['is_range'] == '1' || $_GET['is_range'] == 'true');
$start_date  = $_GET['start_date'] ?? '';
$end_date    = $_GET['end_date'] ?? '';
$range       = $_GET['range'] ?? 'today';

if ($is_range && !empty($start_date) && !empty($end_date)) {
    $range = 'range';
    $s_date = $conn->real_escape_string($start_date);
    $e_date = $conn->real_escape_string($end_date);
    $dateFilter = "(DATE(created_at) BETWEEN '$s_date' AND '$e_date' OR DATE(checkin) BETWEEN '$s_date' AND '$e_date')";
} elseif (!empty($custom_date)) {
    $range = 'custom';
    $escaped_date = $conn->real_escape_string($custom_date);
    $dateFilter = "(DATE(created_at)='$escaped_date' OR DATE(checkin)='$escaped_date')";
} else {
    switch($range){
        case 'week':
            $dateFilter = "(YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1) OR YEARWEEK(checkin,1)=YEARWEEK(CURDATE(),1))";
            break;

        case 'month':
            $dateFilter = "((MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())) OR (MONTH(checkin)=MONTH(CURDATE()) AND YEAR(checkin)=YEAR(CURDATE())))";
            break;

        case 'year':
            $dateFilter = "(YEAR(created_at)=YEAR(CURDATE()) OR YEAR(checkin)=YEAR(CURDATE()))";
            break;

        case 'all':
            $dateFilter = "1";
            break;

        default:
            $range = 'today';
            $dateFilter = "(DATE(created_at)=CURDATE() OR DATE(checkin)=CURDATE())";
    }
}

// Queries with DISTINCT booking group tracking for multi-room orders
$total = $conn->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(booking_group_id, ''), CAST(id AS CHAR))) as t FROM boat_bookings WHERE $dateFilter")->fetch_assoc()['t'] ?? 0;
$confirmed = $conn->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(booking_group_id, ''), CAST(id AS CHAR))) as t FROM boat_bookings WHERE status='Confirmed' AND $dateFilter")->fetch_assoc()['t'] ?? 0;
$pending = $conn->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(booking_group_id, ''), CAST(id AS CHAR))) as t FROM boat_bookings WHERE status='Pending' AND $dateFilter")->fetch_assoc()['t'] ?? 0;
$cancelled = $conn->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(booking_group_id, ''), CAST(id AS CHAR))) as t FROM boat_bookings WHERE status='Cancelled' AND $dateFilter")->fetch_assoc()['t'] ?? 0;
$earnings = $conn->query("SELECT SUM(total) as t FROM boat_bookings WHERE status='Confirmed' AND $dateFilter")->fetch_assoc()['t'] ?? 0;
$customers = $conn->query("SELECT COUNT(DISTINCT phone) as t FROM boat_bookings WHERE $dateFilter")->fetch_assoc()['t'] ?? 0;

// New Stat Cards: Advance Paid & Due Remaining
$advance_paid = $conn->query("SELECT SUM(advance) as t FROM boat_bookings WHERE status != 'Cancelled' AND $dateFilter")->fetch_assoc()['t'] ?? 0;
$due_remaining = $conn->query("SELECT SUM(due) as t FROM boat_bookings WHERE status != 'Cancelled' AND $dateFilter")->fetch_assoc()['t'] ?? 0;

// ===== CHART DATA =====
$chartData = [];
$res = $conn->query("
    SELECT DATE(created_at) as date,
    SUM(CASE WHEN status='Confirmed' THEN 1 ELSE 0 END) as confirmed,
    SUM(CASE WHEN status='Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status='Cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM boat_bookings
    GROUP BY DATE(created_at)
    ORDER BY DATE(created_at) ASC
");

while($row = $res->fetch_assoc()){
    $chartData[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Overview - Admin Panel</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-light: rgba(37, 99, 235, 0.06);
            --success: #10b981;
            --success-light: rgba(16, 185, 129, 0.06);
            --warning: #f59e0b;
            --warning-light: rgba(245, 158, 11, 0.06);
            --danger: #ef4444;
            --danger-light: rgba(239, 68, 68, 0.06);
            --info: #0ea5e9;
            --info-light: rgba(14, 165, 233, 0.06);
            --dark: #0f172a;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.02);
            --shadow-md: 0 10px 20px rgba(15, 23, 42, 0.04);
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.06), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --radius-sm: 8px;
            --radius-md: 14px;
            --radius-lg: 18px;
            --radius-xl: 28px;
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f8fafc;
            color: var(--slate-800);
        }

        .content {
            margin-left: 260px;
            padding: 40px;
            width: calc(100% - 260px);
            box-sizing: border-box;
            overflow-x: hidden;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        /* Adjust content margin when sidebar is collapsed */
        .sidebar.collapsed ~ .content {
            margin-left: 80px;
            width: calc(100% - 80px);
        }

        @media(max-width: 991px) {
            .content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 24px 15px;
            }
        }

        /* Title Area */
        .dashboard-title-area {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .dashboard-title-area h2 {
            margin: 0;
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.8px;
        }

        /* Filter Links / Tabs */
        .range-tabs {
            display: flex;
            background: #ffffff;
            padding: 4px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
        }

        .range-tab {
            padding: 8px 18px;
            border-radius: 10px;
            text-decoration: none;
            color: var(--slate-600);
            font-size: 13px;
            font-weight: 700;
            transition: all 0.2s ease;
        }

        .range-tab.active {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        /* Grid Layout */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 24px;
            box-shadow: var(--shadow-md);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid var(--slate-200);
            position: relative;
            overflow: hidden;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: transparent;
            transition: background-color 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        /* Card accents on hover */
        .stat-card.total-bookings:hover::after { background: var(--primary); }
        .stat-card.confirmed-bookings:hover::after { background: var(--success); }
        .stat-card.pending-bookings:hover::after { background: var(--warning); }
        .stat-card.cancelled-bookings:hover::after { background: var(--danger); }
        .stat-card.customers-stat:hover::after { background: var(--info); }
        .stat-card.earnings-stat:hover::after { background: var(--success); }
        .stat-card.advance-stat:hover::after { background: #059669; }
        .stat-card.due-stat:hover::after { background: #dc2626; }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            box-shadow: var(--shadow-sm);
        }

        .stat-icon.blue { background: var(--primary-light); color: var(--primary); }
        .stat-icon.green { background: var(--success-light); color: var(--success); }
        .stat-icon.yellow { background: var(--warning-light); color: var(--warning); }
        .stat-icon.red { background: var(--danger-light); color: var(--danger); }
        .stat-icon.cyan { background: var(--info-light); color: var(--info); }
        .stat-icon.emerald { background: rgba(5, 150, 105, 0.12); color: #059669; }
        .stat-icon.amber { background: rgba(220, 38, 38, 0.12); color: #dc2626; }

        /* Date Filter Box & Controls */
        .date-filter-box {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #ffffff;
            padding: 6px 14px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
            flex-wrap: wrap;
        }

        .range-toggle-label {
            font-size: 12.5px;
            font-weight: 700;
            color: var(--slate-700);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            user-select: none;
            background: var(--slate-100);
            padding: 4px 10px;
            border-radius: 6px;
            transition: background 0.2s;
        }

        .range-toggle-label:hover {
            background: var(--slate-200);
        }

        .range-toggle-label input[type="checkbox"] {
            width: 14px;
            height: 14px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        .date-input-field {
            border: 1px solid var(--slate-200);
            border-radius: 6px;
            padding: 4px 8px;
            font-family: inherit;
            font-size: 13px;
            color: var(--slate-800);
            outline: none;
            font-weight: 600;
            background: var(--slate-50);
        }

        .date-input-field:focus {
            border-color: var(--primary);
            background: #ffffff;
        }

        .btn-apply-range {
            background: var(--primary);
            color: #ffffff;
            border: none;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }

        .btn-apply-range:hover {
            background: var(--primary-hover);
        }

        .clear-filter-link {
            color: var(--danger);
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            padding: 2px 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .stat-details h4 {
            margin: 0 0 8px 0;
            font-size: 13px;
            color: var(--slate-600);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-details h3 {
            margin: 0;
            font-size: 26px;
            color: var(--dark);
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        /* Containers / Cards */
        .card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            margin-bottom: 35px;
            box-sizing: border-box;
        }

        .card-title {
            margin: 0 0 24px 0;
            font-size: 17px;
            font-weight: 800;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid var(--slate-100);
            padding-bottom: 16px;
        }
        
        .card-title i {
            font-size: 18px;
        }

        /* Recent Bookings Table */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
        }

        table.modern-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.modern-table th {
            background: var(--slate-50);
            padding: 16px 20px;
            font-size: 11px;
            font-weight: 800;
            color: var(--slate-600);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-bottom: 1px solid var(--slate-200);
        }

        table.modern-table td {
            padding: 16px 20px;
            font-size: 14.5px;
            color: var(--slate-800);
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        table.modern-table tr:last-child td {
            border-bottom: none;
        }

        table.modern-table tr:hover {
            background: var(--slate-50);
        }

        /* Status Badge */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-status.confirmed { background: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.15); }
        .badge-status.pending { background: var(--warning-light); color: var(--warning); border: 1px solid rgba(245, 158, 11, 0.15); }
        .badge-status.cancelled { background: var(--danger-light); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.15); }
        .badge-status.refunded { background: var(--info-light); color: var(--info); border: 1px solid rgba(14, 165, 233, 0.15); }

        /* Double Card bottom grid */
        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        @media(max-width: 768px) {
            .bottom-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }

        /* Forms styling */
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 18px;
        }

        .form-group label {
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-600);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            padding: 12px 16px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            font-family: inherit;
            font-size: 14px;
            color: var(--slate-800);
            outline: none;
            transition: all 0.25s ease;
            box-sizing: border-box;
            width: 100%;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
            background: #ffffff;
        }

        .btn {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            border: none;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.25s ease;
            text-decoration: none;
            width: 100%;
            box-shadow: var(--shadow-sm);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.3);
            background: linear-gradient(135deg, var(--primary-hover), #172554);
        }

        .btn-primary:active {
            transform: scale(0.99);
        }

        /* Alerts */
        .alert {
            padding: 16px 24px;
            border-radius: var(--radius-md);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14.5px;
            font-weight: 700;
            box-shadow: var(--shadow-sm);
            border: 1px solid transparent;
        }

        .alert-success {
            background: var(--success-light);
            color: var(--success);
            border-color: rgba(16, 185, 129, 0.15);
        }
    </style>
</head>

<body>

    <!-- Sidebar and Header Inclusion -->
    <?php include "includes/sidebar.php"; ?>
    <?php include "includes/header.php"; ?>

    <div class="content">

        <!-- Title Area -->
        <div class="dashboard-title-area">
            <div>
                <h2>📊 Dashboard Overview</h2>
                <p style="margin: 5px 0 0 0; font-size: 14px; color: var(--slate-600); font-weight: 500;">Business metrics and analytics for houseboat stays</p>
            </div>
            
            <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <!-- Date Picker / Range Filter Form -->
                <form method="GET" action="dashboard.php" id="dashboardFilterForm" class="date-filter-box">
                    <label class="range-toggle-label">
                        <input type="checkbox" id="is_range_checkbox" name="is_range" value="1" <?php echo $is_range ? 'checked' : ''; ?> onchange="toggleDateFilterMode()">
                        <span><i class="fas fa-calendar-week" style="color: var(--primary);"></i> Date Range</span>
                    </label>

                    <!-- Single Date Input Container -->
                    <div id="single_date_wrapper" style="display: <?php echo $is_range ? 'none' : 'flex'; ?>; align-items: center; gap: 6px;">
                        <label style="font-size: 13px; font-weight: 700; color: var(--slate-600); margin: 0;">Select Date:</label>
                        <input type="date" name="custom_date" value="<?php echo htmlspecialchars($custom_date); ?>" onchange="this.form.submit()" class="date-input-field">
                    </div>

                    <!-- Date Range Inputs Container -->
                    <div id="range_date_wrapper" style="display: <?php echo $is_range ? 'flex' : 'none'; ?>; align-items: center; gap: 6px; flex-wrap: wrap;">
                        <span style="font-size: 12px; font-weight: 700; color: var(--slate-600);">Start:</span>
                        <input type="date" name="start_date" id="start_date_input" value="<?php echo htmlspecialchars($start_date); ?>" class="date-input-field" onchange="onStartDateChange()">
                        <span style="font-size: 12px; font-weight: 700; color: var(--slate-600);">End:</span>
                        <input type="date" name="end_date" id="end_date_input" value="<?php echo htmlspecialchars($end_date); ?>" class="date-input-field" onchange="onEndDateChange()">
                    </div>

                    <?php if(!empty($custom_date) || ($is_range && !empty($start_date) && !empty($end_date))){ ?>
                        <a href="dashboard.php" class="clear-filter-link" title="Reset Filter"><i class="fas fa-times-circle"></i> Clear</a>
                    <?php } ?>
                </form>

                <div class="range-tabs">
                    <a href="?range=today" class="range-tab <?php echo ($range=='today')?'active':''; ?>">Today</a>
                    <a href="?range=week" class="range-tab <?php echo ($range=='week')?'active':''; ?>">This Week</a>
                    <a href="?range=month" class="range-tab <?php echo ($range=='month')?'active':''; ?>">This Month</a>
                    <a href="?range=year" class="range-tab <?php echo ($range=='year')?'active':''; ?>">This Year</a>
                    <a href="?range=all" class="range-tab <?php echo ($range=='all')?'active':''; ?>">All Time</a>
                </div>
            </div>
        </div>

        <!-- Feedback alert banner -->
        <?php if(isset($_SESSION['admin_success'])){ ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo $_SESSION['admin_success']; unset($_SESSION['admin_success']); ?></span>
            </div>
        <?php } ?>

        <!-- Stats grid cards -->
        <div class="stats-grid">
            <div class="stat-card total-bookings">
                <div class="stat-details">
                    <h4>Total Bookings</h4>
                    <h3><?php echo number_format($total); ?></h3>
                </div>
                <div class="stat-icon blue">
                    <i class="fas fa-ship"></i>
                </div>
            </div>
            <div class="stat-card confirmed-bookings">
                <div class="stat-details">
                    <h4>Confirmed</h4>
                    <h3><?php echo number_format($confirmed); ?></h3>
                </div>
                <div class="stat-icon green">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
            <div class="stat-card pending-bookings">
                <div class="stat-details">
                    <h4>Pending</h4>
                    <h3><?php echo number_format($pending); ?></h3>
                </div>
                <div class="stat-icon yellow">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <div class="stat-card cancelled-bookings">
                <div class="stat-details">
                    <h4>Cancelled</h4>
                    <h3><?php echo number_format($cancelled); ?></h3>
                </div>
                <div class="stat-icon red">
                    <i class="fas fa-times"></i>
                </div>
            </div>
            <div class="stat-card customers-stat">
                <div class="stat-details">
                    <h4>Customers</h4>
                    <h3><?php echo number_format($customers); ?></h3>
                </div>
                <div class="stat-icon cyan">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="stat-card earnings-stat">
                <div class="stat-details">
                    <h4>Earnings</h4>
                    <h3>৳<?php echo number_format($earnings); ?></h3>
                </div>
                <div class="stat-icon green">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
            <div class="stat-card advance-stat">
                <div class="stat-details">
                    <h4>Advance Paid</h4>
                    <h3>৳<?php echo number_format($advance_paid); ?></h3>
                </div>
                <div class="stat-icon emerald">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>
            <div class="stat-card due-stat">
                <div class="stat-details">
                    <h4>Due Remaining</h4>
                    <h3>৳<?php echo number_format($due_remaining); ?></h3>
                </div>
                <div class="stat-icon amber">
                    <i class="fas fa-clock-rotate-left"></i>
                </div>
            </div>
        </div>

        <!-- Booking Trend Chart -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-chart-line" style="color: var(--primary);"></i> Booking Trend Overview
            </div>
            <div style="position: relative; height: 320px; width: 100%;">
                <canvas id="chart"></canvas>
            </div>
        </div>

        <!-- Recent Bookings Table -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-history" style="color: var(--success);"></i> Recent Reservations
            </div>
            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Customer Name</th>
                            <th>Phone Number</th>
                            <th>Guests</th>
                            <th>Check-in Date</th>
                            <th>Booking Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $res = $conn->query("SELECT * FROM boat_bookings WHERE $dateFilter ORDER BY id DESC LIMIT 12");
                        if ($res && $res->num_rows > 0) {
                            while($row = $res->fetch_assoc()){
                                $raw_status = strtolower(trim($row['status'] ?? ''));
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                <td><strong><?php echo htmlspecialchars($row['person']); ?> Guests</strong></td>
                                <td><i class="far fa-calendar-alt text-primary"></i> <?php echo htmlspecialchars($row['checkin']); ?></td>
                                <td>
                                    <?php 
                                    if($raw_status == 'confirmed'){
                                        echo "<span class='badge-status confirmed'><i class='fas fa-check-circle'></i> Confirmed</span>";
                                    } elseif($raw_status == 'cancelled') {
                                        echo "<span class='badge-status cancelled'><i class='fas fa-times-circle'></i> Cancelled</span>";
                                    } elseif($raw_status == 'refunded') {
                                        echo "<span class='badge-status refunded'><i class='fas fa-undo'></i> Refunded</span>";
                                    } else {
                                        echo "<span class='badge-status pending'><i class='fas fa-clock'></i> Pending</span>";
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center; padding:20px; color:var(--slate-600);'>No reservations logged.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Bottom Cards Form Panels -->
        <div class="bottom-grid">
            
            <!-- Add Admin Form -->
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-user-plus" style="color: var(--primary);"></i> Register New Administrator
                </div>
                <form method="POST">
                    <div class="form-group">
                        <label>Admin Name *</label>
                        <input type="text" name="new_name" class="form-control" placeholder="Full Name" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="new_email" class="form-control" placeholder="admin@domain.com" required>
                    </div>
                    <div class="form-group">
                        <label>Login Password *</label>
                        <input type="password" name="new_password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="form-group">
                        <label>Administrative Role *</label>
                        <select name="role" class="form-control" required>
                            <option value="">Select Administrative Role</option>
                            <option value="staff">Staff Admin</option>
                            <option value="superadmin">Super Admin</option>
                        </select>
                    </div>
                    <button type="submit" name="add_admin" class="btn btn-primary" style="margin-top: 18px;">
                        <i class="fas fa-save"></i> Register Admin Account
                    </button>
                </form>
            </div>

            <!-- Generate Report Card -->
            <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div class="card-title">
                        <i class="fas fa-file-invoice-dollar" style="color: var(--warning);"></i> Financial Report Generator
                    </div>
                    <p style="font-size: 13.5px; color: var(--slate-600); margin: 0 0 25px 0; line-height: 1.6; font-weight: 500;">
                        Generate exportable reports and analytics of houseboat reservations, including income totals, advance deposits, and outstanding balances within custom date bounds.
                    </p>
                    <form method="GET" action="report.php">
                        <div class="form-group">
                            <label>Starting Date *</label>
                            <input type="date" name="from" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Ending Date *</label>
                            <input type="date" name="to" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, var(--warning), #d97706); color: #ffffff; margin-top: 18px; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.2);">
                            <i class="fas fa-file-excel"></i> Compile Report
                        </button>
                    </form>
                </div>
            </div>

        </div>

    </div>

    <!-- Chart JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const chartLabels = <?php echo json_encode(array_column($chartData, 'date')); ?>;
        const confirmedData = <?php echo json_encode(array_column($chartData, 'confirmed')); ?>;
        const pendingData = <?php echo json_encode(array_column($chartData, 'pending')); ?>;
        const cancelledData = <?php echo json_encode(array_column($chartData, 'cancelled')); ?>;
        
        const ctx = document.getElementById('chart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [
                    {
                        label: 'Confirmed Bookings',
                        data: confirmedData,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.04)',
                        tension: 0.38,
                        fill: true,
                        borderWidth: 3,
                        pointBackgroundColor: '#10b981',
                        pointBorderColor: '#ffffff',
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Pending Bookings',
                        data: pendingData,
                        borderColor: '#f59e0b',
                        backgroundColor: 'rgba(245, 158, 11, 0.04)',
                        tension: 0.38,
                        fill: true,
                        borderWidth: 3,
                        pointBackgroundColor: '#f59e0b',
                        pointBorderColor: '#ffffff',
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Cancelled Bookings',
                        data: cancelledData,
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.04)',
                        tension: 0.38,
                        fill: true,
                        borderWidth: 3,
                        pointBackgroundColor: '#ef4444',
                        pointBorderColor: '#ffffff',
                        pointHoverRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                family: 'Plus Jakarta Sans',
                                weight: 700,
                                size: 12
                            },
                            color: '#475569',
                            boxWidth: 15,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            font: {
                                family: 'Plus Jakarta Sans',
                                weight: 600,
                                size: 11
                            },
                            color: '#64748b'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(226, 232, 240, 0.6)' },
                        ticks: {
                            font: {
                                family: 'Plus Jakarta Sans',
                                weight: 600,
                                size: 11
                            },
                            color: '#64748b',
                            stepSize: 1
                        }
                    }
                }
            }
        });

        function toggleDateFilterMode() {
            const isRangeChecked = document.getElementById('is_range_checkbox').checked;
            const singleWrapper = document.getElementById('single_date_wrapper');
            const rangeWrapper = document.getElementById('range_date_wrapper');

            if (isRangeChecked) {
                singleWrapper.style.display = 'none';
                rangeWrapper.style.display = 'flex';
                const singleInput = singleWrapper.querySelector('input[type="date"]');
                if (singleInput) singleInput.value = '';
            } else {
                singleWrapper.style.display = 'flex';
                rangeWrapper.style.display = 'none';
                const startInp = document.getElementById('start_date_input');
                const endInp = document.getElementById('end_date_input');
                if (startInp) startInp.value = '';
                if (endInp) endInp.value = '';
            }
        }

        function onStartDateChange() {
            const startVal = document.getElementById('start_date_input').value;
            const endVal = document.getElementById('end_date_input').value;

            if (startVal && endVal) {
                if (startVal > endVal) {
                    alert('Start Date cannot be after End Date. Please select a valid range.');
                    document.getElementById('end_date_input').value = '';
                    return;
                }
                document.getElementById('dashboardFilterForm').submit();
            } else if (startVal && !endVal) {
                document.getElementById('end_date_input').focus();
            }
        }

        function onEndDateChange() {
            const startVal = document.getElementById('start_date_input').value;
            const endVal = document.getElementById('end_date_input').value;

            if (!startVal) {
                alert('Please select a Start Date first!');
                document.getElementById('end_date_input').value = '';
                document.getElementById('start_date_input').focus();
                return;
            }

            if (startVal > endVal) {
                alert('Start Date cannot be after End Date. Please select a valid range.');
                document.getElementById('end_date_input').value = '';
                return;
            }

            document.getElementById('dashboardFilterForm').submit();
        }
    </script>
</body>
</html>