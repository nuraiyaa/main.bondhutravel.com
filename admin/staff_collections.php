<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}
include '../config/config.php';

/* RESOLVE LOGGED-IN ADMIN NAME & ROLE FROM DB */
$admin_session_email = $mysqli->real_escape_string($_SESSION['admin'] ?? '');
$admin_query = $mysqli->query("SELECT name, role FROM admin WHERE email='$admin_session_email'");
if($admin_query && $admin_query->num_rows > 0) {
    $admin_data = $admin_query->fetch_assoc();
    $_SESSION['admin_name'] = !empty($admin_data['name']) ? $admin_data['name'] : $_SESSION['admin'];
    $_SESSION['admin_role'] = !empty($admin_data['role']) ? $admin_data['role'] : 'staff';
}

$current_admin_name = !empty($_SESSION['admin_name']) ? $_SESSION['admin_name'] : ($_SESSION['admin'] ?? 'Admin');
$current_admin_role = strtolower($_SESSION['admin_role'] ?? 'staff');
$is_superadmin = ($current_admin_role === 'superadmin');

/* STRICT SUPERADMIN ACCESS CONTROL */
if (!$is_superadmin) {
    $_SESSION['booking_error'] = "Access Denied: Only Super Admin can access Staff Cash Collections & Settlements.";
    header("Location: dashboard.php");
    exit();
}

/* SCHEMA MIGRATIONS FOR STAFF SETTLEMENTS */
$mysqli->query("
    CREATE TABLE IF NOT EXISTS `staff_settlements` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `staff_name` VARCHAR(100) NOT NULL,
        `amount_cleared` DECIMAL(10,2) NOT NULL,
        `cleared_by` VARCHAR(100) NOT NULL,
        `note` VARCHAR(255) NULL,
        `cleared_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(`staff_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

/* AUTO MIGRATION: SYNC INITIAL TRIP BOOKING ADVANCES INTO PAYMENT LEDGER IF MISSING */
$mysqli->query("
    INSERT INTO trip_booking_payments (booking_id, amount, payment_method, received_by, note, created_at)
    SELECT id, advance, IF(payment_method IS NULL OR payment_method='', 'Cash', payment_method), confirmed_by, 'Initial Booking Advance', created_at 
    FROM trip_bookings 
    WHERE advance > 0 AND confirmed_by IS NOT NULL AND confirmed_by != '' 
    AND id NOT IN (SELECT DISTINCT booking_id FROM trip_booking_payments)
");

/* PROCESS MARK AS COLLECTED / SETTLED ACTION */
if (isset($_POST['mark_staff_collected_submit'])) {
    $staff_name = trim($mysqli->real_escape_string($_POST['staff_name']));
    $note = trim($mysqli->real_escape_string($_POST['settlement_note'] ?? ''));

    if (!empty($staff_name)) {
        // Find last settlement date for this staff
        $last_settlement = $mysqli->query("
            SELECT cleared_at FROM staff_settlements 
            WHERE staff_name = '$staff_name' 
            ORDER BY id DESC LIMIT 1
        ")->fetch_assoc();

        $last_cleared_at = $last_settlement ? $last_settlement['cleared_at'] : null;
        $where_date = $last_cleared_at ? "AND created_at > '$last_cleared_at'" : "";

        // Calculate current uncollected balance
        $sum_res = $mysqli->query("
            SELECT SUM(amount) as uncollected 
            FROM trip_booking_payments 
            WHERE received_by = '$staff_name' $where_date
        ")->fetch_assoc();

        $uncollected_amount = floatval($sum_res['uncollected'] ?? 0);

        if ($uncollected_amount > 0) {
            $mysqli->query("
                INSERT INTO staff_settlements (staff_name, amount_cleared, cleared_by, note, cleared_at)
                VALUES ('$staff_name', $uncollected_amount, '$current_admin_name', '$note', NOW())
            ");

            $_SESSION['collection_success'] = "Successfully collected ৳" . number_format($uncollected_amount) . " from " . htmlspecialchars($staff_name) . "! Staff balance is now Cleared (৳0).";
        } else {
            $_SESSION['collection_error'] = "Staff " . htmlspecialchars($staff_name) . " already has a cleared balance (৳0).";
        }
    } else {
        $_SESSION['collection_error'] = "Invalid staff selected.";
    }

    header("Location: staff_collections.php");
    exit();
}

$success_msg = $_SESSION['collection_success'] ?? "";
$error_msg = $_SESSION['collection_error'] ?? "";
unset($_SESSION['collection_success'], $_SESSION['collection_error']);

/* FETCH ALL STAFF / ADMIN USERS */
$staff_list = [];
$admin_res = $mysqli->query("SELECT id, name, email, role FROM admin ORDER BY role DESC, name ASC");
while($a_row = $admin_res->fetch_assoc()) {
    $s_name = !empty($a_row['name']) ? $a_row['name'] : $a_row['email'];

    // 1. Get last settlement info
    $last_set = $mysqli->query("
        SELECT cleared_at, amount_cleared 
        FROM staff_settlements 
        WHERE staff_name = '" . $mysqli->real_escape_string($s_name) . "' 
        ORDER BY id DESC LIMIT 1
    ")->fetch_assoc();

    $last_cleared_at = $last_set ? $last_set['cleared_at'] : null;
    $where_date = $last_cleared_at ? "AND created_at > '$last_cleared_at'" : "";

    // 2. Uncollected balance (money received after last settlement)
    $uncollected_res = $mysqli->query("
        SELECT SUM(amount) as total 
        FROM trip_booking_payments 
        WHERE received_by = '" . $mysqli->real_escape_string($s_name) . "' $where_date
    ")->fetch_assoc();
    $uncollected_balance = floatval($uncollected_res['total'] ?? 0);

    // 3. All-time total received
    $all_time_res = $mysqli->query("
        SELECT SUM(amount) as total 
        FROM trip_booking_payments 
        WHERE received_by = '" . $mysqli->real_escape_string($s_name) . "'
    ")->fetch_assoc();
    $total_received_all_time = floatval($all_time_res['total'] ?? 0);

    // 4. All-time total cleared
    $cleared_res = $mysqli->query("
        SELECT SUM(amount_cleared) as total 
        FROM staff_settlements 
        WHERE staff_name = '" . $mysqli->real_escape_string($s_name) . "'
    ")->fetch_assoc();
    $total_cleared_all_time = floatval($cleared_res['total'] ?? 0);

    $staff_list[] = [
        'id' => $a_row['id'],
        'name' => $s_name,
        'email' => $a_row['email'],
        'role' => $a_row['role'],
        'uncollected_balance' => $uncollected_balance,
        'total_received_all_time' => $total_received_all_time,
        'total_cleared_all_time' => $total_cleared_all_time,
        'last_cleared_at' => $last_cleared_at
    ];
}

/* OVERALL STATS */
$total_uncollected_all = array_sum(array_column($staff_list, 'uncollected_balance'));
$total_cleared_all = array_sum(array_column($staff_list, 'total_cleared_all_time'));
$total_received_all = array_sum(array_column($staff_list, 'total_received_all_time'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Cash Collections & Settlements - Bondhu Travel</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* TOP BAR */
        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .title-box h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.5px;
        }

        .title-box p {
            margin: 5px 0 0 0;
            font-size: 14px;
            color: var(--slate-600);
            font-weight: 500;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .stat-details h4 {
            margin: 0 0 6px 0;
            font-size: 11.5px;
            color: var(--slate-600);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-details h3 {
            margin: 0;
            font-size: 24px;
            color: var(--dark);
            font-weight: 800;
        }

        .stat-icon {
            width: 46px;
            height: 46px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        .stat-icon.orange { background: rgba(245, 158, 11, 0.12); color: #d97706; }
        .stat-icon.green { background: rgba(16, 185, 129, 0.12); color: #10b981; }
        .stat-icon.blue { background: rgba(59, 130, 246, 0.12); color: #3b82f6; }

        /* STAFF CARDS GRID */
        .staff-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 22px;
            margin-bottom: 35px;
        }

        .staff-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 24px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.25s ease;
        }

        .staff-card:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-lg);
        }

        .staff-card-header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 18px;
        }

        .staff-avatar-circle {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 800;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .staff-info h4 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: var(--dark);
        }

        .staff-info p {
            margin: 2px 0 0 0;
            font-size: 12.5px;
            color: var(--slate-600);
        }

        .badge-role {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            margin-top: 4px;
        }
        .badge-role.superadmin { background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; }
        .badge-role.staff { background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; }

        .staff-balance-box {
            background: var(--slate-50);
            border-radius: var(--radius-md);
            padding: 16px;
            margin-bottom: 18px;
            border: 1px solid var(--slate-200);
        }

        .staff-balance-box.uncollected {
            background: #fffbe6;
            border-color: #ffe58f;
        }

        .staff-balance-box.cleared {
            background: #f6ffed;
            border-color: #b7eb8f;
        }

        .balance-label {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--slate-600);
            display: block;
            margin-bottom: 4px;
        }

        .balance-amount {
            font-size: 24px;
            font-weight: 800;
            line-height: 1.2;
        }

        .balance-amount.has-due { color: #d97706; }
        .balance-amount.is-cleared { color: #10b981; }

        .staff-meta-row {
            display: flex;
            justify-content: space-between;
            font-size: 12.5px;
            color: var(--slate-600);
            margin-top: 6px;
        }

        .btn-collect-cash {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #10b981, #059669);
            color: #ffffff;
            font-weight: 800;
            font-size: 13.5px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.25s ease;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }

        .btn-collect-cash:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(16, 185, 129, 0.3);
            background: linear-gradient(135deg, #059669, #047857);
        }

        .btn-collect-cash:disabled {
            background: var(--slate-200);
            color: var(--slate-600);
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }

        /* Container Card & Tables */
        .card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            margin-bottom: 35px;
            box-sizing: border-box;
        }

        .card-header-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--slate-100);
            flex-wrap: wrap;
            gap: 15px;
        }

        .card-header-flex h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: var(--dark);
        }

        /* Table Filter Controls */
        .filter-controls-flex {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 8px 14px;
            border-radius: 10px;
            border: 1px solid var(--slate-200);
            background: #ffffff;
            font-family: inherit;
            font-size: 13px;
            color: var(--slate-700);
            outline: none;
            cursor: pointer;
        }

        /* Table Styling */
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
            padding: 14px 16px;
            font-size: 11px;
            font-weight: 800;
            color: var(--slate-600);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-bottom: 1px solid var(--slate-200);
        }

        table.modern-table td {
            padding: 14px 16px;
            font-size: 13px;
            color: var(--slate-800);
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        table.modern-table tr:hover {
            background: var(--slate-50);
        }

        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 20px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-status.cleared { background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); }
        .badge-status.pending { background: rgba(245, 158, 11, 0.12); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.2); }

        /* Modal Overlay */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 20px;
            box-sizing: border-box;
        }

        .modal-wrapper {
            background: #ffffff;
            width: 100%;
            max-width: 480px;
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--slate-200);
            box-sizing: border-box;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 16px;
        }

        .form-group label {
            font-size: 11px;
            font-weight: 700;
            color: var(--slate-600);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            padding: 10px 14px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            font-family: inherit;
            font-size: 13.5px;
            color: var(--slate-800);
            outline: none;
            width: 100%;
            box-sizing: border-box;
        }

        .modal-actions-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 25px;
            border-top: 1px solid var(--slate-100);
            padding-top: 15px;
        }

        .btn-cancel-modal {
            background: var(--slate-100);
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
            padding: 10px 18px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-confirm-modal {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #ffffff;
            border: none;
            padding: 10px 18px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        /* ALERTS */
        .alert {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .alert-danger { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    </style>
</head>
<body>

    <!-- SIDEBAR & HEADER -->
    <?php include 'sidebar.php'; ?>
    <?php include 'header.php'; ?>

    <div class="main">

        <!-- PAGE HEADER -->
        <div class="top-bar">
            <div class="title-box">
                <h2><i class="fas fa-wallet" style="color: var(--primary);"></i> Staff Cash Collections & Settlements</h2>
                <p>Monitor money received by staff members and execute official cash settlements (Super Admin Only)</p>
            </div>
        </div>

        <!-- NOTIFICATION ALERTS -->
        <?php if(!empty($success_msg)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($success_msg) ?></span>
            </div>
        <?php endif; ?>

        <?php if(!empty($error_msg)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error_msg) ?></span>
            </div>
        <?php endif; ?>

        <!-- OVERALL STATS SUMMARY CARDS -->
        <div class="stats-grid">
            <div class="stat-card" style="border-left: 4px solid #d97706;">
                <div class="stat-details">
                    <h4>Total Uncollected Staff Cash</h4>
                    <h3 style="color: #d97706;">৳<?= number_format($total_uncollected_all) ?></h3>
                </div>
                <div class="stat-icon orange">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
            </div>

            <div class="stat-card" style="border-left: 4px solid #10b981;">
                <div class="stat-details">
                    <h4>Total Settled All-Time</h4>
                    <h3 style="color: #10b981;">৳<?= number_format($total_cleared_all) ?></h3>
                </div>
                <div class="stat-icon green">
                    <i class="fas fa-check-double"></i>
                </div>
            </div>

            <div class="stat-card" style="border-left: 4px solid #3b82f6;">
                <div class="stat-details">
                    <h4>Active Staff Members</h4>
                    <h3 style="color: #3b82f6;"><?= count($staff_list) ?></h3>
                </div>
                <div class="stat-icon blue">
                    <i class="fas fa-users-cog"></i>
                </div>
            </div>
        </div>

        <!-- STAFF FINANCIAL CARDS GRID -->
        <h3 style="margin-bottom: 16px; font-size: 18px; font-weight: 800; color: var(--dark);">
            Staff Cash Status & Collection Controls
        </h3>

        <div class="staff-cards-grid">
            <?php foreach($staff_list as $st): 
                $has_due = ($st['uncollected_balance'] > 0);
            ?>
                <div class="staff-card">
                    <div>
                        <div class="staff-card-header">
                            <div class="staff-avatar-circle">
                                <?= strtoupper(substr($st['name'], 0, 1)) ?>
                            </div>
                            <div class="staff-info">
                                <h4><?= htmlspecialchars($st['name']) ?></h4>
                                <p><?= htmlspecialchars($st['email']) ?></p>
                                <span class="badge-role <?= strtolower($st['role']) ?>">
                                    <?= htmlspecialchars($st['role'] == 'superadmin' ? 'Super Admin' : 'Staff Admin') ?>
                                </span>
                            </div>
                        </div>

                        <!-- BALANCE CARD -->
                        <div class="staff-balance-box <?= $has_due ? 'uncollected' : 'cleared' ?>">
                            <span class="balance-label">Current Uncollected Cash</span>
                            <div class="balance-amount <?= $has_due ? 'has-due' : 'is-cleared' ?>">
                                ৳<?= number_format($st['uncollected_balance']) ?>
                                <?php if(!$has_due): ?>
                                    <span style="font-size: 12px; vertical-align: middle; background: rgba(16,185,129,0.15); color: #10b981; padding: 2px 8px; border-radius: 12px; font-weight: 700;">Cleared (৳0)</span>
                                <?php endif; ?>
                            </div>

                            <div class="staff-meta-row" style="margin-top: 10px; border-top: 1px dashed rgba(0,0,0,0.08); padding-top: 8px;">
                                <span>Total All-Time Received:</span>
                                <strong>৳<?= number_format($st['total_received_all_time']) ?></strong>
                            </div>
                            <div class="staff-meta-row">
                                <span>Total Settled All-Time:</span>
                                <strong style="color: #10b981;">৳<?= number_format($st['total_cleared_all_time']) ?></strong>
                            </div>
                            <div class="staff-meta-row">
                                <span>Last Settled Date:</span>
                                <strong><?= $st['last_cleared_at'] ? date('d M Y, h:i A', strtotime($st['last_cleared_at'])) : 'Never' ?></strong>
                            </div>
                        </div>
                    </div>

                    <!-- ACTION BUTTON -->
                    <div>
                        <?php if($has_due): ?>
                            <button type="button" class="btn-collect-cash" 
                                    onclick="openMarkCollectedModal('<?= htmlspecialchars($st['name'], ENT_QUOTES) ?>', <?= $st['uncollected_balance'] ?>)">
                                <i class="fas fa-hand-holding-usd"></i> Mark as Collected (৳<?= number_format($st['uncollected_balance']) ?>)
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn-collect-cash" disabled>
                                <i class="fas fa-check-circle"></i> Balance Cleared (৳0)
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- MAIN TABLE 1: ALL PAYMENT RECEIVING HISTORY -->
        <div class="card">
            <div class="card-header-flex">
                <h3><i class="fas fa-receipt" style="color: #3b82f6;"></i> Payment Receiving History</h3>
                
                <div class="filter-controls-flex">
                    <select id="staffFilterSelect" class="filter-select" onchange="filterPaymentTable()">
                        <option value="">All Staff Members</option>
                        <?php foreach($staff_list as $st): ?>
                            <option value="<?= htmlspecialchars($st['name']) ?>"><?= htmlspecialchars($st['name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <div class="search-box-container" style="display: flex; align-items: center; background: #fff; padding: 6px 12px; border-radius: 10px; border: 1px solid var(--slate-200);">
                        <i class="fas fa-search" style="color: #94a3b8; margin-right: 6px;"></i>
                        <input type="text" id="tableSearchInput" placeholder="Search payments..." style="border: none; outline: none; font-size: 13px;">
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="modern-table" id="paymentsTable">
                    <thead>
                        <tr>
                            <th style="width: 40px;">SL</th>
                            <th>Date & Time</th>
                            <th>Received By (Staff)</th>
                            <th>Customer Name</th>
                            <th>Trip Package</th>
                            <th>Gateway</th>
                            <th style="text-align: right;">Amount</th>
                            <th style="text-align: center;">Staff Cash Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $p_query = "
                            SELECT tbp.*, tb.name as customer_name, t.title as trip_title
                            FROM trip_booking_payments tbp
                            LEFT JOIN trip_bookings tb ON tbp.booking_id = tb.id
                            LEFT JOIN trips t ON tb.trip_id = t.id
                            ORDER BY tbp.id DESC
                        ";
                        $p_result = $mysqli->query($p_query);
                        $sl = 1;

                        if ($p_result && $p_result->num_rows > 0):
                            while($p_row = $p_result->fetch_assoc()):
                                $r_staff = $p_row['received_by'];
                                
                                // Determine if this specific payment is before or after staff's last settlement date
                                $last_set = $mysqli->query("
                                    SELECT cleared_at FROM staff_settlements 
                                    WHERE staff_name = '" . $mysqli->real_escape_string($r_staff) . "' 
                                    ORDER BY id DESC LIMIT 1
                                ")->fetch_assoc();

                                $is_cleared = false;
                                if ($last_set && strtotime($p_row['created_at']) <= strtotime($last_set['cleared_at'])) {
                                    $is_cleared = true;
                                }
                        ?>
                            <tr data-staff="<?= htmlspecialchars($r_staff) ?>">
                                <td style="font-weight: 600; color: var(--slate-600);"><?= $sl++ ?></td>
                                <td style="font-weight: 600; color: var(--dark);"><?= date('d M Y, h:i A', strtotime($p_row['created_at'])) ?></td>
                                <td>
                                    <strong style="color: var(--primary);"><?= htmlspecialchars($r_staff) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($p_row['customer_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($p_row['trip_title'] ?? 'N/A') ?></td>
                                <td><span class="badge-status approved" style="padding: 2px 8px; font-size: 10.5px;"><?= htmlspecialchars($p_row['payment_method']) ?></span></td>
                                <td style="text-align: right; font-weight: 800; color: var(--success);">৳<?= number_format($p_row['amount']) ?></td>
                                <td style="text-align: center;">
                                    <?php if($is_cleared): ?>
                                        <span class="badge-status cleared"><i class="fas fa-check-circle"></i> Cleared</span>
                                    <?php else: ?>
                                        <span class="badge-status pending"><i class="fas fa-clock"></i> Uncollected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--slate-600); padding: 20px;">No payment receiving history found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MAIN TABLE 2: SUPER ADMIN SETTLEMENT HISTORY LOG -->
        <div class="card">
            <div class="card-header-flex">
                <h3><i class="fas fa-history" style="color: #10b981;"></i> Settlement History Log (Super Admin Collection Log)</h3>
            </div>

            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th style="width: 40px;">SL</th>
                            <th>Settlement Date & Time</th>
                            <th>Staff Name</th>
                            <th style="text-align: right;">Amount Cleared</th>
                            <th>Cleared By (Super Admin)</th>
                            <th>Settlement Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $set_res = $mysqli->query("SELECT * FROM staff_settlements ORDER BY id DESC");
                        $ssl = 1;
                        if ($set_res && $set_res->num_rows > 0):
                            while($s_row = $set_res->fetch_assoc()):
                        ?>
                            <tr>
                                <td style="font-weight: 600; color: var(--slate-600);"><?= $ssl++ ?></td>
                                <td style="font-weight: 700; color: var(--dark);"><?= date('d M Y, h:i A', strtotime($s_row['cleared_at'])) ?></td>
                                <td><strong style="color: var(--primary);"><?= htmlspecialchars($s_row['staff_name']) ?></strong></td>
                                <td style="text-align: right; font-weight: 800; color: var(--success);">৳<?= number_format($s_row['amount_cleared']) ?></td>
                                <td><strong style="color: var(--slate-700);"><i class="fas fa-user-shield" style="color: #ef4444;"></i> <?= htmlspecialchars($s_row['cleared_by']) ?></strong></td>
                                <td><?= !empty($s_row['note']) ? htmlspecialchars($s_row['note']) : '-' ?></td>
                            </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--slate-600); padding: 20px;">No settlement history records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- MARK AS COLLECTED MODAL -->
    <div class="modal-overlay" id="markCollectedModal">
        <div class="modal-wrapper">
            <h3><i class="fas fa-hand-holding-usd" style="color: #10b981;"></i> Confirm Staff Cash Settlement</h3>
            <p style="font-size: 13px; color: var(--slate-600); margin-bottom: 20px;">
                Mark cash received by staff as collected. This clears the staff member's uncollected balance to <strong>৳0</strong> without affecting customer booking invoices.
            </p>

            <form method="POST">
                <input type="hidden" name="staff_name" id="modal_staff_name">

                <div class="form-group">
                    <label>Staff Member Name</label>
                    <input type="text" id="modal_staff_name_display" class="form-control" readonly style="font-weight: 800; color: var(--dark); background: #e2e8f0;">
                </div>

                <div class="form-group">
                    <label>Total Cash Uncollected Amount (৳)</label>
                    <input type="text" id="modal_uncollected_display" class="form-control" readonly style="font-weight: 800; color: #d97706; background: #fffbe6; font-size: 16px;">
                </div>

                <div class="form-group">
                    <label for="settlement_note">Settlement Note / Reference (Optional)</label>
                    <input type="text" name="settlement_note" id="settlement_note" class="form-control" placeholder="e.g. Office counter cash handover, Bkash transfer, etc.">
                </div>

                <div class="modal-actions-footer">
                    <button type="button" class="btn-cancel-modal" onclick="closeModal('markCollectedModal')">Cancel</button>
                    <button type="submit" name="mark_staff_collected_submit" class="btn-confirm-modal">Confirm Settlement & Clear Balance</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openMarkCollectedModal(staffName, uncollectedAmount) {
            document.getElementById('markCollectedModal').style.display = 'flex';
            document.getElementById('modal_staff_name').value = staffName;
            document.getElementById('modal_staff_name_display').value = staffName;
            document.getElementById('modal_uncollected_display').value = '৳' + parseFloat(uncollectedAmount).toLocaleString();
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        window.addEventListener('click', function(e) {
            const modal = document.getElementById('markCollectedModal');
            if (e.target === modal) modal.style.display = 'none';
        });

        /* TABLE FILTER BY STAFF NAME AND SEARCH QUERY */
        function filterPaymentTable() {
            const staffValue = document.getElementById('staffFilterSelect').value.toLowerCase();
            const searchValue = document.getElementById('tableSearchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#paymentsTable tbody tr');

            rows.forEach(row => {
                const rowStaff = (row.getAttribute('data-staff') || '').toLowerCase();
                const rowText = row.innerText.toLowerCase();

                const matchesStaff = (staffValue === "" || rowStaff === staffValue);
                const matchesSearch = (searchValue === "" || rowText.includes(searchValue));

                if (row.cells.length > 1) {
                    row.style.display = (matchesStaff && matchesSearch) ? '' : 'none';
                }
            });
        }

        document.getElementById('tableSearchInput')?.addEventListener('keyup', filterPaymentTable);
    </script>
</body>
</html>
