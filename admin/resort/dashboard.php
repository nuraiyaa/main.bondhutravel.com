<?php
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Guarantee schema is initialized
if (function_exists('init_multi_resort_system')) {
    init_multi_resort_system($conn);
}

// Self-healing columns check
$resortBookingCols = [];
$chkRes = @$conn->query("SHOW COLUMNS FROM resort_booking");
if ($chkRes) {
    while ($c = $chkRes->fetch_assoc()) {
        $resortBookingCols[] = $c['Field'];
    }
}
if (!in_array('resort_id', $resortBookingCols)) {
    @$conn->query("ALTER TABLE resort_booking ADD COLUMN resort_id INT DEFAULT 1");
    @$conn->query("UPDATE resort_booking SET resort_id = 1 WHERE resort_id IS NULL OR resort_id = 0");
}
if (!in_array('refund_amount', $resortBookingCols)) {
    @$conn->query("ALTER TABLE resort_booking ADD COLUMN refund_amount DECIMAL(10,2) DEFAULT 0.00");
}
if (!in_array('refund_note', $resortBookingCols)) {
    @$conn->query("ALTER TABLE resort_booking ADD COLUMN refund_note TEXT NULL");
}
if (!in_array('advance', $resortBookingCols)) {
    @$conn->query("ALTER TABLE resort_booking ADD COLUMN advance DECIMAL(10,2) DEFAULT 0.00");
}
if (!in_array('due', $resortBookingCols)) {
    @$conn->query("ALTER TABLE resort_booking ADD COLUMN due DECIMAL(10,2) DEFAULT 0.00");
}

date_default_timezone_set("Asia/Dhaka");
$admin_email = $_SESSION['admin_email'] ?? 'Admin';

/*
|--------------------------------------------------------------------------
| INLINE QUICK ACTIONS (APPROVE / REJECT)
|--------------------------------------------------------------------------
*/
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    @$conn->query("UPDATE resort_booking SET status='confirmed', confirmed_by='$admin_email' WHERE id='$id'");
    header("Location: dashboard.php" . (isset($_GET['filter']) ? "?filter=" . urlencode($_GET['filter']) : ""));
    exit();
}

if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    @$conn->query("UPDATE resort_booking SET status='cancelled' WHERE id='$id'");
    header("Location: dashboard.php" . (isset($_GET['filter']) ? "?filter=" . urlencode($_GET['filter']) : ""));
    exit();
}

/*
|--------------------------------------------------------------------------
| FILTER PERIODS
|--------------------------------------------------------------------------
*/
$filter = $_GET['filter'] ?? 'all';
$conds = ["(resort_id = 1 OR resort_id IS NULL OR resort_id = 0)"];

if ($filter == 'today') {
    $conds[] = "DATE(created_at) = CURDATE()";
} elseif ($filter == 'week') {
    $conds[] = "YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($filter == 'month') {
    $conds[] = "MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
} elseif ($filter == 'year') {
    $conds[] = "YEAR(created_at) = YEAR(CURDATE())";
}
$where = "WHERE " . implode(" AND ", $conds);

/*
|--------------------------------------------------------------------------
| CORE METRICS & KPIS
|--------------------------------------------------------------------------
*/
try {
    $totalBookings = (int)($conn->query("SELECT COUNT(*) as total FROM resort_booking $where")->fetch_assoc()['total'] ?? 0);
} catch (Throwable $e) { $totalBookings = 0; }

try {
    $pendingBookings = (int)($conn->query("
        SELECT COUNT(*) as total FROM resort_booking 
        " . ($where ? $where . " AND" : "WHERE") . " status = 'pending'
    ")->fetch_assoc()['total'] ?? 0);
} catch (Throwable $e) { $pendingBookings = 0; }

try {
    $confirmedBookings = (int)($conn->query("
        SELECT COUNT(*) as total FROM resort_booking 
        " . ($where ? $where . " AND" : "WHERE") . " status = 'confirmed'
    ")->fetch_assoc()['total'] ?? 0);
} catch (Throwable $e) { $confirmedBookings = 0; }

try {
    $cancelledBookings = (int)($conn->query("
        SELECT COUNT(*) as total FROM resort_booking 
        " . ($where ? $where . " AND" : "WHERE") . " status = 'cancelled'
    ")->fetch_assoc()['total'] ?? 0);
} catch (Throwable $e) { $cancelledBookings = 0; }

try {
    $refundedBookings = (int)($conn->query("
        SELECT COUNT(*) as total FROM resort_booking 
        " . ($where ? $where . " AND" : "WHERE") . " status = 'refunded'
    ")->fetch_assoc()['total'] ?? 0);
} catch (Throwable $e) { $refundedBookings = 0; }

$rejectedBookings = $cancelledBookings + $refundedBookings;

try {
    $totalCustomers = (int)($conn->query("
        SELECT COUNT(DISTINCT phone) as total FROM resort_booking $where
    ")->fetch_assoc()['total'] ?? 0);
} catch (Throwable $e) { $totalCustomers = 0; }

// FINANCIAL AGGREGATIONS
$totalEarnings  = 0.0;
$totalCollected = 0.0;
$totalDue       = 0.0;
$totalRefunded  = 0.0;

try {
    $financialQuery = $conn->query("
        SELECT 
            SUM(CASE 
                WHEN status = 'confirmed' THEN total 
                WHEN status = 'refunded' THEN GREATEST(0, advance - COALESCE(refund_amount, 0))
                ELSE 0 
            END) as total_revenue,
            SUM(CASE 
                WHEN status = 'confirmed' THEN advance 
                WHEN status = 'refunded' THEN GREATEST(0, advance - COALESCE(refund_amount, 0))
                ELSE 0 
            END) as collected_amount,
            SUM(CASE 
                WHEN status = 'confirmed' THEN GREATEST(0, due) 
                ELSE 0 
            END) as due_amount,
            SUM(CASE 
                WHEN status = 'refunded' THEN COALESCE(refund_amount, 0)
                ELSE 0
            END) as refunded_amount
        FROM resort_booking 
        $where
    ");
    $finData = $financialQuery ? $financialQuery->fetch_assoc() : null;
    $totalEarnings  = (float)($finData['total_revenue'] ?? 0);
    $totalCollected = (float)($finData['collected_amount'] ?? 0);
    $totalDue       = (float)($finData['due_amount'] ?? 0);
    $totalRefunded  = (float)($finData['refunded_amount'] ?? 0);
} catch (Throwable $e) {
    try {
        $simpleFin = $conn->query("SELECT SUM(total) as rev, SUM(advance) as adv FROM resort_booking $where");
        if ($simpleFin && ($s = $simpleFin->fetch_assoc())) {
            $totalEarnings = (float)($s['rev'] ?? 0);
            $totalCollected = (float)($s['adv'] ?? 0);
        }
    } catch (Throwable $e2) {}
}

// Total active rooms count
try {
    $totalRoomsCount = (int)($conn->query("SELECT COUNT(*) as total FROM rooms WHERE status = 1 AND (resort_id = 1 OR resort_id IS NULL OR resort_id = 0)")->fetch_assoc()['total'] ?? 12);
} catch (Throwable $e) { $totalRoomsCount = 12; }

// Today's occupancy count
try {
    $occupiedTodayCount = (int)($conn->query("
        SELECT COUNT(DISTINCT rbr.room_id) as total 
        FROM resort_booking_rooms rbr 
        INNER JOIN resort_booking rb ON rb.id = rbr.booking_id 
        WHERE rb.status = 'confirmed' 
        AND (rb.resort_id = 1 OR rb.resort_id IS NULL OR rb.resort_id = 0)
        AND CURDATE() >= rb.checkin 
        AND CURDATE() < rb.checkout
    ")->fetch_assoc()['total'] ?? 0);
} catch (Throwable $e) { $occupiedTodayCount = 0; }

$occupancyRate = $totalRoomsCount > 0 ? round(($occupiedTodayCount / $totalRoomsCount) * 100) : 0;

/*
|--------------------------------------------------------------------------
| TODAY'S OPERATIONS (CHECK-INS & CHECK-OUTS)
|--------------------------------------------------------------------------
*/
try {
    $todayCheckins = $conn->query("
        SELECT rb.*, GROUP_CONCAT(r.name SEPARATOR ', ') as room_names 
        FROM resort_booking rb 
        LEFT JOIN resort_booking_rooms rbr ON rb.id = rbr.booking_id 
        LEFT JOIN rooms r ON rbr.room_id = r.id 
        WHERE rb.checkin = CURDATE() AND rb.status != 'cancelled' AND (rb.resort_id = 1 OR rb.resort_id IS NULL OR rb.resort_id = 0)
        GROUP BY rb.id 
        ORDER BY rb.id DESC
    ");
} catch (Throwable $e) { $todayCheckins = false; }

try {
    $todayCheckouts = $conn->query("
        SELECT rb.*, GROUP_CONCAT(r.name SEPARATOR ', ') as room_names 
        FROM resort_booking rb 
        LEFT JOIN resort_booking_rooms rbr ON rb.id = rbr.booking_id 
        LEFT JOIN rooms r ON rbr.room_id = r.id 
        WHERE rb.checkout = CURDATE() AND rb.status != 'cancelled' AND (rb.resort_id = 1 OR rb.resort_id IS NULL OR rb.resort_id = 0)
        GROUP BY rb.id 
        ORDER BY rb.id DESC
    ");
} catch (Throwable $e) { $todayCheckouts = false; }

/*
|--------------------------------------------------------------------------
| RECENT 7 DAYS TRENDS (FOR CHART.JS)
|--------------------------------------------------------------------------
*/
$chartLabels = [];
$chartRevenue = [];
$chartBookings = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date("Y-m-d", strtotime("-$i days"));
    $label = date("D, d M", strtotime($date));
    $chartLabels[] = $label;

    try {
        $dayData = $conn->query("
            SELECT 
                COUNT(*) as bookings_count,
                COALESCE(SUM(CASE WHEN status = 'confirmed' THEN total ELSE 0 END), 0) as daily_revenue
            FROM resort_booking
            WHERE DATE(created_at) = '$date' AND (resort_id = 1 OR resort_id IS NULL OR resort_id = 0)
        ")->fetch_assoc();
        $chartRevenue[] = (float)($dayData['daily_revenue'] ?? 0);
        $chartBookings[] = (int)($dayData['bookings_count'] ?? 0);
    } catch (Throwable $e) {
        $chartRevenue[] = 0.0;
        $chartBookings[] = 0;
    }
}

/*
|--------------------------------------------------------------------------
| ROOM LIVE STATUS (ALL ACTIVE ROOMS)
|--------------------------------------------------------------------------
*/
try {
    $roomsLiveRes = $conn->query("
        SELECT r.id, r.name, r.price, r.max_guest, r.image, r.status,
        (
            SELECT COUNT(*) 
            FROM resort_booking_rooms rbr 
            INNER JOIN resort_booking rb ON rb.id = rbr.booking_id 
            WHERE rbr.room_id = r.id 
            AND rb.status = 'confirmed' 
            AND CURDATE() >= rb.checkin 
            AND CURDATE() < rb.checkout
        ) as is_occupied_today
        FROM rooms r 
        WHERE r.status = 1 AND (r.resort_id = 1 OR r.resort_id IS NULL OR r.resort_id = 0)
        ORDER BY r.id ASC
        LIMIT 12
    ");
} catch (Throwable $e) { $roomsLiveRes = false; }

/*
|--------------------------------------------------------------------------
| RECENT BOOKINGS (JOINED WITH ROOMS)
|--------------------------------------------------------------------------
*/
$recentWhere = str_replace('resort_id', 'rb.resort_id', $where);
$recentQuery = "
    SELECT rb.*, GROUP_CONCAT(r.name SEPARATOR ', ') as room_names 
    FROM resort_booking rb 
    LEFT JOIN resort_booking_rooms rbr ON rb.id = rbr.booking_id 
    LEFT JOIN rooms r ON rbr.room_id = r.id 
    $recentWhere
    GROUP BY rb.id 
    ORDER BY rb.id DESC 
    LIMIT 15
";
try {
    $recentResult = $conn->query($recentQuery);
} catch (Throwable $e) { $recentResult = false; }

// Helper to find photo on disk
function get_room_thumb($room_id, $db_image) {
    if (file_exists("../../assets/images/rooms/{$room_id}/1.webp")) {
        return "../../assets/images/rooms/{$room_id}/1.webp";
    }
    if (file_exists("../../assets/images/rooms/{$room_id}.webp")) {
        return "../../assets/images/rooms/{$room_id}.webp";
    }
    if (!empty($db_image) && file_exists("../../assets/images/rooms/{$db_image}")) {
        return "../../assets/images/rooms/{$db_image}";
    }
    return "../../assets/images/placeholder.jpg";
}

// Greeting time
$hour = (int)date('H');
$greeting = "Good Morning";
if ($hour >= 12 && $hour < 17) {
    $greeting = "Good Afternoon";
} elseif ($hour >= 17) {
    $greeting = "Good Evening";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resort Dashboard - Bondhu Travel Admin</title>

    <!-- Google Fonts & FontAwesome -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="admin.css">

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --primary: #0284c7;
            --primary-dark: #0369a1;
            --primary-light: #e0f2fe;
            --dark: #0f172a;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-400: #94a3b8;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --success: #10b981;
            --success-light: #ecfdf5;
            --warning: #f59e0b;
            --warning-light: #fef3c7;
            --danger: #ef4444;
            --danger-light: #fee2e2;
            --radius-lg: 18px;
            --radius-md: 12px;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 20px -2px rgba(15, 23, 42, 0.06);
            --shadow-lg: 0 16px 36px -6px rgba(15, 23, 42, 0.1);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f8fafc;
            color: var(--slate-800);
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }

        .dashboard-container {
            padding: 30px;
            max-width: 1560px;
            margin: 0 auto;
            box-sizing: border-box;
        }

        /* =======================================================
           HEADER GREETING & ACTION CONTROLS
           ======================================================= */
        .dash-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 28px;
        }

        .dash-greeting h1 {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 6px 0;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .dash-greeting p {
            color: var(--slate-600);
            font-size: 14px;
            margin: 0;
            font-weight: 500;
        }

        .dash-greeting p i {
            color: var(--primary);
            margin-right: 4px;
        }

        .dash-top-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Filter Pills */
        .period-filters {
            display: flex;
            background: #fff;
            padding: 4px;
            border-radius: 12px;
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
        }

        .filter-link {
            padding: 8px 16px;
            border-radius: 9px;
            text-decoration: none;
            color: var(--slate-600);
            font-weight: 700;
            font-size: 13px;
            transition: all 0.2s ease;
        }

        .filter-link:hover {
            color: var(--dark);
        }

        .filter-link.active {
            background: var(--dark);
            color: #fff;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.2);
        }

        .btn-action-primary {
            background: var(--primary);
            color: #fff;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 13.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(2, 132, 199, 0.25);
            transition: all 0.2s;
        }

        .btn-action-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(2, 132, 199, 0.35);
        }

        /* =======================================================
           ALERT BANNER (PENDING ATTENTION)
           ======================================================= */
        .dash-alert-pulse {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 1px solid #fde68a;
            border-radius: var(--radius-md);
            padding: 14px 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            box-shadow: var(--shadow-sm);
        }

        .alert-left {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 700;
            color: #92400e;
        }

        .alert-pulse-circle {
            width: 10px;
            height: 10px;
            background: #d97706;
            border-radius: 50%;
            box-shadow: 0 0 0 0 rgba(217, 119, 6, 0.7);
            animation: alertPulse 1.6s infinite;
        }

        @keyframes alertPulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(217, 119, 6, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(217, 119, 6, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(217, 119, 6, 0); }
        }

        .alert-btn {
            background: #d97706;
            color: #fff;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 800;
            text-decoration: none;
            transition: background 0.2s;
        }

        .alert-btn:hover { background: #b45309; }

        /* =======================================================
           EXECUTIVE KPI CARDS GRID (ELEVATED SAAS DESIGN)
           ======================================================= */
        .kpi-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .kpi-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 22px;
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
            border-color: #cbd5e1;
        }

        .kpi-top-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .kpi-label {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--slate-400);
            margin: 0 0 4px 0;
        }

        .kpi-value {
            font-size: 30px;
            font-weight: 900;
            color: var(--dark);
            margin: 0;
            letter-spacing: -0.5px;
            line-height: 1.1;
        }

        .kpi-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .kpi-icon-green { background: #dcfce7; color: #16a34a; }
        .kpi-icon-blue { background: #e0f2fe; color: #0284c7; }
        .kpi-icon-amber { background: #fef3c7; color: #d97706; }
        .kpi-icon-purple { background: #f3e8ff; color: #9333ea; }
        .kpi-icon-indigo { background: #e0e7ff; color: #4f46e5; }

        .kpi-subtext {
            font-size: 12px;
            font-weight: 600;
            color: var(--slate-600);
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .kpi-subtext strong {
            color: var(--dark);
        }

        .occupancy-bar {
            width: 100%;
            height: 6px;
            background: #f1f5f9;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 10px;
        }

        .occupancy-fill {
            height: 100%;
            background: linear-gradient(90deg, #10b981, #0284c7);
            border-radius: 10px;
        }

        /* =======================================================
           MIDDLE SECTION: TREND CHART & HOSPITALITY OPERATIONS
           ======================================================= */
        .dash-mid-grid {
            display: grid;
            grid-template-columns: 1.6fr 1fr;
            gap: 24px;
            margin-bottom: 30px;
        }

        .content-panel {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
            padding: 24px;
            box-sizing: border-box;
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .panel-title {
            font-size: 17px;
            font-weight: 800;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .panel-title i {
            color: var(--primary);
        }

        .panel-link {
            font-size: 13px;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .panel-link:hover { text-decoration: underline; }

        /* Chart container */
        .chart-wrapper {
            position: relative;
            height: 270px;
            width: 100%;
        }

        /* Operations Tabs & List */
        .ops-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-height: 270px;
            overflow-y: auto;
        }

        .ops-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            border-radius: var(--radius-md);
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            transition: all 0.2s;
        }

        .ops-item:hover {
            background: #fff;
            border-color: var(--primary);
            box-shadow: var(--shadow-sm);
        }

        .ops-guest {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .ops-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--primary-light);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 14px;
            flex-shrink: 0;
        }

        .ops-guest-name {
            font-size: 13.5px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 2px 0;
        }

        .ops-guest-room {
            font-size: 12px;
            color: var(--slate-600);
            margin: 0;
        }

        .ops-action-tag {
            text-align: right;
        }

        .ops-pill {
            font-size: 11px;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 50px;
            display: inline-block;
        }

        .ops-pill-checkin { background: #ecfdf5; color: #059669; }
        .ops-pill-checkout { background: #fef3c7; color: #b45309; }

        .ops-empty {
            text-align: center;
            padding: 40px 10px;
            color: var(--slate-400);
            font-size: 13px;
        }

        .ops-empty i {
            font-size: 32px;
            margin-bottom: 8px;
            display: block;
            opacity: 0.5;
        }

        /* =======================================================
           ROOM OCCUPANCY LIVE OVERVIEW CAROUSEL/GRID
           ======================================================= */
        .rooms-status-strip {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 14px;
            margin-bottom: 30px;
        }

        .room-status-card {
            background: #fff;
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 12px;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.2s;
        }

        .room-status-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .room-mini-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }

        .room-mini-thumb {
            width: 44px;
            height: 44px;
            border-radius: 8px;
            object-fit: cover;
            background: #0f172a;
        }

        .room-mini-name {
            font-size: 13px;
            font-weight: 800;
            color: var(--dark);
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .room-mini-rate {
            font-size: 11px;
            color: var(--slate-400);
            font-weight: 600;
        }

        .room-live-badge {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11px;
            font-weight: 800;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .room-live-badge.vacant {
            background: #ecfdf5;
            color: #059669;
        }

        .room-live-badge.occupied {
            background: #fef2f2;
            color: #dc2626;
        }

        /* =======================================================
           RECENT BOOKINGS TABLE (EXPANDED & POWERFUL)
           ======================================================= */
        .table-card-elevated {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .table-header-custom {
            padding: 20px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--slate-200);
            background: #fff;
        }

        .table-header-custom h2 {
            font-size: 18px;
            font-weight: 800;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-header-custom h2 i {
            color: var(--primary);
        }

        .table-responsive-custom {
            overflow-x: auto;
            width: 100%;
        }

        table.dash-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.dash-table thead {
            background: var(--slate-50);
            border-bottom: 1px solid var(--slate-200);
        }

        table.dash-table thead th {
            padding: 14px 20px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--slate-600);
            white-space: nowrap;
        }

        table.dash-table tbody tr {
            border-bottom: 1px solid var(--slate-100);
            transition: background 0.15s ease;
        }

        table.dash-table tbody tr:hover {
            background: #f8fafc;
        }

        table.dash-table tbody td {
            padding: 16px 20px;
            font-size: 13.5px;
            vertical-align: middle;
        }

        .booking-id-tag {
            font-weight: 800;
            color: var(--primary);
            font-size: 13px;
        }

        .cust-name {
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 3px 0;
        }

        .cust-contact {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: var(--slate-400);
            font-weight: 600;
        }

        .cust-wa-btn {
            color: #16a34a;
            font-size: 14px;
            text-decoration: none;
            transition: transform 0.2s;
        }

        .cust-wa-btn:hover {
            transform: scale(1.2);
        }

        .room-assigned-names {
            font-weight: 700;
            color: var(--slate-700);
            font-size: 13px;
            max-width: 220px;
            white-space: normal;
            line-height: 1.4;
        }

        .stay-dates-col {
            font-size: 12.5px;
            font-weight: 700;
            color: var(--dark);
        }

        .stay-dates-col small {
            display: block;
            color: var(--slate-400);
            font-size: 11px;
            font-weight: 600;
        }

        .bill-amount-main {
            font-weight: 900;
            color: var(--dark);
            font-size: 14.5px;
        }

        .bill-due-warn {
            display: block;
            font-size: 11px;
            color: var(--danger);
            font-weight: 700;
        }

        /* Status Badges */
        .status-pill {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: capitalize;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-pill.confirmed { background: #dcfce7; color: #16a34a; }
        .status-pill.pending { background: #fef3c7; color: #d97706; }
        .status-pill.cancelled { background: #fee2e2; color: #dc2626; }
        .status-pill.refunded { background: #f1f5f9; color: #64748b; }

        /* Actions buttons inside table */
        .table-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .action-btn-sm {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid var(--slate-200);
            background: #fff;
            color: var(--slate-600);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .action-btn-sm:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: var(--slate-50);
        }

        .action-btn-approve {
            background: #dcfce7;
            border-color: #86efac;
            color: #16a34a;
        }

        .action-btn-approve:hover {
            background: #16a34a;
            color: #fff;
            border-color: #16a34a;
        }

        .action-btn-reject {
            background: #fee2e2;
            border-color: #fca5a5;
            color: #dc2626;
        }

        .action-btn-reject:hover {
            background: #dc2626;
            color: #fff;
            border-color: #dc2626;
        }

        /* MODAL */
        .dash-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
            z-index: 10000;
            padding: 20px;
        }

        .dash-modal-box {
            background: #fff;
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 520px;
            padding: 28px;
            position: relative;
            box-shadow: var(--shadow-lg);
            animation: modalPop 0.25s ease;
        }

        @keyframes modalPop {
            from { opacity: 0; transform: scale(0.96); }
            to { opacity: 1; transform: scale(1); }
        }

        .dash-modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 24px;
            cursor: pointer;
            color: var(--slate-400);
        }

        .dash-modal-close:hover { color: var(--danger); }

        .modal-detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--slate-100);
            font-size: 13.5px;
        }

        .modal-detail-row strong { color: var(--dark); }
        .modal-detail-row span:first-child { color: var(--slate-600); }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .dash-mid-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 12px 4px;
            }

            .dash-header {
                flex-direction: column;
                align-items: stretch;
                gap: 14px;
            }

            .dash-greeting h1 {
                font-size: 20px;
            }

            .kpi-cards-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .kpi-card {
                padding: 16px 14px;
            }

            .kpi-value {
                font-size: 22px;
            }

            .period-filters {
                width: 100%;
                overflow-x: auto;
                justify-content: flex-start;
                padding-bottom: 4px;
            }

            .filter-link {
                padding: 6px 12px;
                font-size: 12px;
                white-space: nowrap;
            }

            .dash-card {
                padding: 16px 14px;
                border-radius: 16px;
            }

            .dash-card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }

            .dash-modal-box {
                padding: 20px 16px;
                max-width: 100%;
            }
        }

        @media (max-width: 500px) {
            .kpi-cards-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'header.php'; ?>

<div class="main">
    <div class="dashboard-container">

        <!-- TOP BAR: GREETING & FILTERS -->
        <div class="dash-header">
            <div class="dash-greeting">
                <h1>
                    <span><?= $greeting ?>, Admin</span>
                    <i class="fa-solid fa-hand" style="font-size: 20px; color: #f59e0b;"></i>
                </h1>
                <p>
                    <i class="fa fa-calendar-day"></i>
                    <span><?= date("l, d F Y") ?></span> • Saint Martin's Resort Real-Time Control Center
                </p>
            </div>

            <div class="dash-top-actions">
                <!-- Date Period Filters -->
                <div class="period-filters">
                    <a href="?filter=all" class="filter-link <?= $filter == 'all' ? 'active' : '' ?>">All Time</a>
                    <a href="?filter=today" class="filter-link <?= $filter == 'today' ? 'active' : '' ?>">Today</a>
                    <a href="?filter=week" class="filter-link <?= $filter == 'week' ? 'active' : '' ?>">This Week</a>
                    <a href="?filter=month" class="filter-link <?= $filter == 'month' ? 'active' : '' ?>">This Month</a>
                    <a href="?filter=year" class="filter-link <?= $filter == 'year' ? 'active' : '' ?>">This Year</a>
                </div>

                <a href="add_booking.php" class="btn-action-primary">
                    <i class="fa fa-plus"></i>
                    <span>New Booking</span>
                </a>
            </div>
        </div>

        <!-- ATTENTION BANNER IF PENDING BOOKINGS EXIST -->
        <?php if ($pendingBookings > 0): ?>
            <div class="dash-alert-pulse">
                <div class="alert-left">
                    <div class="alert-pulse-circle"></div>
                    <span><strong>Action Required:</strong> You have <?= $pendingBookings ?> pending reservation<?= $pendingBookings > 1 ? 's' : '' ?> awaiting verification!</span>
                </div>
                <a href="bookings.php?filter=pending" class="alert-btn">Review Bookings →</a>
            </div>
        <?php endif; ?>

        <!-- KPI METRICS (7 CARDS) -->
        <div class="kpi-cards-grid">
            
            <!-- REVENUE -->
            <div class="kpi-card">
                <div class="kpi-top-row">
                    <div>
                        <div class="kpi-label">Total Revenue</div>
                        <h2 class="kpi-value">৳<?= number_format($totalEarnings) ?></h2>
                    </div>
                    <div class="kpi-icon-box kpi-icon-green">
                        <i class="fa-solid fa-bangladeshi-taka-sign"></i>
                    </div>
                </div>
                <div class="kpi-subtext">
                    <i class="fa-solid fa-circle-check" style="color: #10b981;"></i>
                    <span>Net confirmed revenue</span>
                </div>
            </div>

            <!-- COLLECTED AMOUNT -->
            <div class="kpi-card">
                <div class="kpi-top-row">
                    <div>
                        <div class="kpi-label">Collected Amount</div>
                        <h2 class="kpi-value" style="color: #059669;">৳<?= number_format($totalCollected) ?></h2>
                    </div>
                    <div class="kpi-icon-box" style="background: #ecfdf5; color: #059669;">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                </div>
                <div class="kpi-subtext">
                    <i class="fa-solid fa-circle-arrow-down" style="color: #059669;"></i>
                    <span>Advance &amp; received payments</span>
                </div>
            </div>

            <!-- DUE AMOUNT -->
            <div class="kpi-card">
                <div class="kpi-top-row">
                    <div>
                        <div class="kpi-label">Due Amount</div>
                        <h2 class="kpi-value" style="color: <?= $totalDue > 0 ? '#dc2626' : 'inherit' ?>;">৳<?= number_format($totalDue) ?></h2>
                    </div>
                    <div class="kpi-icon-box" style="background: #fff1f2; color: #e11d48;">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                </div>
                <div class="kpi-subtext">
                    <i class="fa-solid <?= $totalDue > 0 ? 'fa-circle-exclamation' : 'fa-circle-check' ?>" style="color: <?= $totalDue > 0 ? '#dc2626' : '#10b981' ?>;"></i>
                    <span><?= $totalDue > 0 ? 'Outstanding balance to collect' : 'All balances cleared' ?></span>
                </div>
            </div>

            <!-- TOTAL BOOKINGS -->
            <div class="kpi-card">
                <div class="kpi-top-row">
                    <div>
                        <div class="kpi-label">Total Bookings</div>
                        <h2 class="kpi-value"><?= number_format($totalBookings) ?></h2>
                    </div>
                    <div class="kpi-icon-box kpi-icon-blue">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                </div>
                <div class="kpi-subtext">
                    <span>Confirmed rate: <strong><?= $totalBookings > 0 ? round(($confirmedBookings / $totalBookings) * 100) : 0 ?>%</strong></span>
                </div>
            </div>

            <!-- PENDING APPROVALS -->
            <div class="kpi-card">
                <div class="kpi-top-row">
                    <div>
                        <div class="kpi-label">Pending Approval</div>
                        <h2 class="kpi-value" style="color: <?= $pendingBookings > 0 ? '#d97706' : 'inherit' ?>;"><?= $pendingBookings ?></h2>
                    </div>
                    <div class="kpi-icon-box kpi-icon-amber">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                </div>
                <div class="kpi-subtext">
                    <span>Awaiting phone confirmation</span>
                </div>
            </div>

            <!-- TODAY'S OCCUPANCY -->
            <div class="kpi-card">
                <div class="kpi-top-row">
                    <div>
                        <div class="kpi-label">Today's Occupancy</div>
                        <h2 class="kpi-value"><?= $occupiedTodayCount ?> / <?= $totalRoomsCount ?></h2>
                    </div>
                    <div class="kpi-icon-box kpi-icon-indigo">
                        <i class="fa-solid fa-bed"></i>
                    </div>
                </div>
                <div class="occupancy-bar">
                    <div class="occupancy-fill" style="width: <?= min(100, $occupancyRate) ?>%;"></div>
                </div>
                <div class="kpi-subtext">
                    <span><strong><?= $occupancyRate ?>%</strong> rooms occupied today</span>
                </div>
            </div>

            <!-- CUSTOMERS -->
            <div class="kpi-card">
                <div class="kpi-top-row">
                    <div>
                        <div class="kpi-label">Unique Guests</div>
                        <h2 class="kpi-value"><?= number_format($totalCustomers) ?></h2>
                    </div>
                    <div class="kpi-icon-box kpi-icon-purple">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>
                <div class="kpi-subtext">
                    <span>Verified customer profiles</span>
                </div>
            </div>

        </div>

        <!-- MID SECTION: REVENUE & BOOKING CHART + TODAY'S CHECK-INS/OUTS -->
        <div class="dash-mid-grid">
            
            <!-- REVENUE CHART -->
            <div class="content-panel">
                <div class="panel-header">
                    <h3 class="panel-title"><i class="fa fa-chart-line"></i> Revenue & Booking Trends (Last 7 Days)</h3>
                    <span style="font-size: 12px; font-weight: 700; color: var(--slate-400);">Daily Performance</span>
                </div>
                <div class="chart-wrapper">
                    <canvas id="revenueTrendChart"></canvas>
                </div>
            </div>

            <!-- TODAY'S OPERATIONS (CHECK-INS & CHECK-OUTS) -->
            <div class="content-panel">
                <div class="panel-header">
                    <h3 class="panel-title"><i class="fa fa-bell-concierge"></i> Today's Front Desk Pulse</h3>
                    <span style="font-size: 12px; font-weight: 700; color: var(--slate-400);"><?= date("d M Y") ?></span>
                </div>

                <div class="ops-list">
                    <?php 
                    $hasOps = false;
                    if ($todayCheckins && $todayCheckins->num_rows > 0) {
                        $hasOps = true;
                        while ($cin = $todayCheckins->fetch_assoc()) {
                            $initial = strtoupper(substr($cin['name'], 0, 1));
                    ?>
                        <div class="ops-item">
                            <div class="ops-guest">
                                <div class="ops-avatar"><?= $initial ?></div>
                                <div>
                                    <div class="ops-guest-name"><?= htmlspecialchars($cin['name']) ?></div>
                                    <div class="ops-guest-room"><i class="fa fa-bed"></i> <?= htmlspecialchars($cin['room_names'] ?: 'Room') ?></div>
                                </div>
                            </div>
                            <div class="ops-action-tag">
                                <span class="ops-pill ops-pill-checkin"><i class="fa fa-arrow-down"></i> Arriving Today</span>
                                <div style="font-size: 11px; color: var(--slate-400); margin-top: 3px;"><?= $cin['phone'] ?></div>
                            </div>
                        </div>
                    <?php 
                        }
                    } 
                    if ($todayCheckouts && $todayCheckouts->num_rows > 0) {
                        $hasOps = true;
                        while ($cout = $todayCheckouts->fetch_assoc()) {
                            $initial = strtoupper(substr($cout['name'], 0, 1));
                    ?>
                        <div class="ops-item">
                            <div class="ops-guest">
                                <div class="ops-avatar" style="background:#fef3c7; color:#b45309;"><?= $initial ?></div>
                                <div>
                                    <div class="ops-guest-name"><?= htmlspecialchars($cout['name']) ?></div>
                                    <div class="ops-guest-room"><i class="fa fa-bed"></i> <?= htmlspecialchars($cout['room_names'] ?: 'Room') ?></div>
                                </div>
                            </div>
                            <div class="ops-action-tag">
                                <span class="ops-pill ops-pill-checkout"><i class="fa fa-arrow-up"></i> Departing Today</span>
                                <div style="font-size: 11px; color: var(--slate-400); margin-top: 3px;">Due: ৳<?= number_format($cout['due'] ?? 0) ?></div>
                            </div>
                        </div>
                    <?php 
                        }
                    }
                    if (!$hasOps) {
                    ?>
                        <div class="ops-empty">
                            <i class="fa fa-mug-hot"></i>
                            <p>No check-ins or check-outs scheduled for today.</p>
                        </div>
                    <?php } ?>
                </div>
            </div>

        </div>

        <!-- ROOM LIVE OCCUPANCY OVERVIEW -->
        <div class="content-panel" style="margin-bottom: 30px;">
            <div class="panel-header">
                <h3 class="panel-title"><i class="fa fa-hotel"></i> Room Live Availability & Status Today</h3>
                <a href="rooms.php" class="panel-link">Manage Rooms & Rates →</a>
            </div>

            <div class="rooms-status-strip">
                <?php if ($roomsLiveRes && $roomsLiveRes->num_rows > 0): ?>
                    <?php while ($r = $roomsLiveRes->fetch_assoc()): 
                        $thumb = get_room_thumb($r['id'], $r['image']);
                        $isOcc = (int)$r['is_occupied_today'] > 0;
                    ?>
                        <div class="room-status-card">
                            <div class="room-mini-header">
                                <img src="<?= htmlspecialchars($thumb) ?>" class="room-mini-thumb" alt="<?= htmlspecialchars($r['name']) ?>">
                                <div>
                                    <div class="room-mini-name" title="<?= htmlspecialchars($r['name']) ?>"><?= htmlspecialchars($r['name']) ?></div>
                                    <div class="room-mini-rate">৳<?= number_format($r['price']) ?> / night</div>
                                </div>
                            </div>
                            <div class="room-live-badge <?= $isOcc ? 'occupied' : 'vacant' ?>">
                                <span><?= $isOcc ? 'Occupied Today' : 'Available' ?></span>
                                <i class="fa <?= $isOcc ? 'fa-lock' : 'fa-circle-check' ?>"></i>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- RECENT BOOKINGS TABLE (WITH JOINED ROOM NAMES, WHATSAPP & MODAL) -->
        <div class="table-card-elevated">
            <div class="table-header-custom">
                <h2><i class="fa fa-clock-rotate-left"></i> Recent Booking Inquiries & Reservations</h2>
                <a href="bookings.php" class="panel-link">
                    <span>View All (<?= $totalBookings ?>)</span>
                    <i class="fa fa-arrow-right"></i>
                </a>
            </div>

            <div class="table-responsive-custom">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Customer Info</th>
                            <th>Room(s) Booked</th>
                            <th>Stay Dates</th>
                            <th>Guests</th>
                            <th>Total Bill</th>
                            <th>Status</th>
                            <th>Booked Date</th>
                            <th style="text-align: right;">Quick Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentResult && $recentResult->num_rows > 0): ?>
                            <?php while ($b = $recentResult->fetch_assoc()): 
                                $nights = max(1, round((strtotime($b['checkout']) - strtotime($b['checkin'])) / 86400));
                                $cleanPhone = preg_replace('/[^0-9]/', '', $b['phone']);
                                if (substr($cleanPhone, 0, 2) !== '88' && strlen($cleanPhone) === 11) {
                                    $waNumber = '88' . $cleanPhone;
                                } else {
                                    $waNumber = $cleanPhone;
                                }
                            ?>
                                <tr>
                                    <td>
                                        <span class="booking-id-tag">#<?= $b['id'] ?></span>
                                    </td>
                                    <td>
                                        <div class="cust-name"><?= htmlspecialchars($b['name']) ?></div>
                                        <div class="cust-contact">
                                            <span><?= htmlspecialchars($b['phone']) ?></span>
                                            <a href="https://wa.me/<?= $waNumber ?>?text=Hello%20<?= urlencode($b['name']) ?>,%20regarding%20your%20Bondhu%20Travel%20Resort%20booking%20#<?= $b['id'] ?>" 
                                               target="_blank" 
                                               class="cust-wa-btn" 
                                               title="Chat on WhatsApp">
                                                <i class="fa-brands fa-whatsapp"></i>
                                            </a>
                                            <a href="tel:<?= $b['phone'] ?>" style="color:var(--primary); font-size:12px;" title="Call Customer">
                                                <i class="fa-solid fa-phone"></i>
                                            </a>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="room-assigned-names">
                                            <?= htmlspecialchars($b['room_names'] ?: 'Room Selection') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="stay-dates-col">
                                            <?= date("d M", strtotime($b['checkin'])) ?> → <?= date("d M Y", strtotime($b['checkout'])) ?>
                                            <small><?= $nights ?> Night<?= $nights > 1 ? 's' : '' ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span style="font-weight: 700; color: var(--slate-700);"><i class="fa fa-user"></i> <?= $b['guests'] ?></span>
                                    </td>
                                    <td>
                                        <div class="bill-amount-main">৳<?= number_format($b['total']) ?></div>
                                        <?php if (!empty($b['due']) && (float)$b['due'] > 0): ?>
                                            <span class="bill-due-warn">Due: ৳<?= number_format($b['due']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-pill <?= $b['status'] ?>">
                                            <?php if ($b['status'] == 'confirmed'): ?>
                                                <i class="fa fa-check"></i> Confirmed
                                            <?php elseif ($b['status'] == 'pending'): ?>
                                                <i class="fa fa-clock"></i> Pending
                                            <?php elseif ($b['status'] == 'cancelled'): ?>
                                                <i class="fa fa-xmark"></i> Cancelled
                                            <?php else: ?>
                                                <?= ucfirst($b['status']) ?>
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td style="color: var(--slate-400); font-size: 12px; font-weight: 600;">
                                        <?= date("d M Y, h:i A", strtotime($b['created_at'])) ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <div class="table-actions" style="justify-content: flex-end;">
                                            <?php if ($b['status'] == 'pending'): ?>
                                                <a href="?approve=<?= $b['id'] ?>&filter=<?= urlencode($filter) ?>" 
                                                   class="action-btn-sm action-btn-approve" 
                                                   title="Quick Approve / Confirm" 
                                                   onclick="return confirm('Confirm booking #<?= $b['id'] ?>?');">
                                                    <i class="fa fa-check"></i>
                                                </a>
                                                <a href="?reject=<?= $b['id'] ?>&filter=<?= urlencode($filter) ?>" 
                                                   class="action-btn-sm action-btn-reject" 
                                                   title="Cancel Booking" 
                                                   onclick="return confirm('Cancel booking #<?= $b['id'] ?>?');">
                                                    <i class="fa fa-xmark"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <!-- View Details Modal Trigger -->
                                            <button class="action-btn-sm" 
                                                    title="View Full Booking Info"
                                                    onclick='openBookingModal(<?= json_encode($b) ?>, "<?= htmlspecialchars($b['room_names'] ?: 'Standard Room') ?>")'>
                                                <i class="fa fa-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 50px 20px; color: var(--slate-400);">
                                    <i class="fa fa-calendar-xmark" style="font-size: 36px; margin-bottom: 10px; display: block; opacity: 0.5;"></i>
                                    <p style="margin: 0; font-size: 14px; font-weight: 600;">No bookings found for the selected timeframe.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- =========================================================
     BOOKING DETAILS MODAL
     ========================================================= -->
<div class="dash-modal-overlay" id="dashBookingModal">
    <div class="dash-modal-box">
        <span class="dash-modal-close" onclick="closeBookingModal()">&times;</span>
        <h3 style="font-size: 20px; font-weight: 800; margin: 0 0 16px 0; color: var(--dark);" id="modalBookingTitle">Booking Details</h3>

        <div id="modalDetailsBody">
            <!-- Dynamically populated via JS -->
        </div>

        <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
            <a href="#" id="modalWhatsAppLink" target="_blank" class="btn-action-primary" style="background:#16a34a; box-shadow:none;">
                <i class="fa-brands fa-whatsapp"></i> Chat WhatsApp
            </a>
            <button class="btn-action-primary" style="background:var(--dark); box-shadow:none;" onclick="closeBookingModal()">Close</button>
        </div>
    </div>
</div>

<script>
    // Sidebar toggle logic
    const toggleBtn = document.getElementById('toggle-btn');
    const sidebar = document.getElementById('sidebar');
    const topbar = document.querySelector('.topbar');
    const main = document.querySelector('.main');

    if (toggleBtn) {
        toggleBtn.onclick = function() {
            sidebar.classList.toggle('close');
            topbar.classList.toggle('expand');
            main.classList.toggle('expand');
        };
    }

    // Chart.js - Revenue and Bookings 7-Day Trend Chart
    const ctx = document.getElementById('revenueTrendChart').getContext('2d');
    
    const chartLabels = <?= json_encode($chartLabels) ?>;
    const chartRevenue = <?= json_encode($chartRevenue) ?>;
    const chartBookings = <?= json_encode($chartBookings) ?>;

    const revenueGradient = ctx.createLinearGradient(0, 0, 0, 260);
    revenueGradient.addColorStop(0, 'rgba(2, 132, 199, 0.35)');
    revenueGradient.addColorStop(1, 'rgba(2, 132, 199, 0.00)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartLabels,
            datasets: [
                {
                    label: 'Revenue (৳)',
                    data: chartRevenue,
                    borderColor: '#0284c7',
                    backgroundColor: revenueGradient,
                    fill: true,
                    tension: 0.35,
                    borderWidth: 3,
                    pointBackgroundColor: '#0284c7',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    yAxisID: 'y'
                },
                {
                    label: 'Bookings Count',
                    data: chartBookings,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 2,
                    borderDash: [5, 5],
                    pointBackgroundColor: '#10b981',
                    pointRadius: 4,
                    tension: 0.3,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: {
                        boxWidth: 12,
                        usePointStyle: true,
                        font: {
                            family: "'Plus Jakarta Sans', sans-serif",
                            size: 12,
                            weight: '700'
                        }
                    }
                },
                tooltip: {
                    backgroundColor: '#0f172a',
                    titleFont: { family: "'Plus Jakarta Sans', sans-serif", size: 13, weight: '800' },
                    bodyFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: '600' },
                    padding: 12,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            if (context.dataset.yAxisID === 'y') {
                                return 'Revenue: ৳' + context.parsed.y.toLocaleString();
                            }
                            return 'Bookings: ' + context.parsed.y;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '600' },
                        color: '#64748b'
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        callback: function(val) { return '৳' + val.toLocaleString(); },
                        font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '600' },
                        color: '#64748b'
                    }
                },
                y1: {
                    type: 'linear',
                    display: false,
                    position: 'right',
                    grid: { drawOnChartArea: false }
                }
            }
        }
    });

    // Details Modal Logic
    const dashModal = document.getElementById("dashBookingModal");
    const modalBody = document.getElementById("modalDetailsBody");
    const modalTitle = document.getElementById("modalBookingTitle");
    const modalWhatsApp = document.getElementById("modalWhatsAppLink");

    function openBookingModal(data, roomNames) {
        modalTitle.innerText = `Reservation #${data.id} - ${data.name}`;

        let cleanPhone = data.phone.replace(/[^0-9]/g, '');
        if (!cleanPhone.startsWith('88') && cleanPhone.length === 11) {
            cleanPhone = '88' + cleanPhone;
        }
        modalWhatsApp.href = `https://wa.me/${cleanPhone}?text=Hello%20${encodeURIComponent(data.name)},%20regarding%20your%20Bondhu%20Travel%20Resort%20booking%20#${data.id}`;

        let html = `
            <div class="modal-detail-row">
                <span>Guest Name:</span>
                <strong>${data.name}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Phone:</span>
                <strong>${data.phone}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Rooms Booked:</span>
                <strong>${roomNames}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Check-in Date:</span>
                <strong>${data.checkin}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Check-out Date:</span>
                <strong>${data.checkout}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Guests Count:</span>
                <strong>${data.guests} person(s)</strong>
            </div>
            <div class="modal-detail-row">
                <span>Total Amount:</span>
                <strong style="color:var(--primary); font-size:16px;">৳${parseFloat(data.total).toLocaleString()}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Advance Paid:</span>
                <strong>৳${parseFloat(data.advance || 0).toLocaleString()}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Due Balance:</span>
                <strong style="color:var(--danger);">৳${parseFloat(data.due || 0).toLocaleString()}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Booking Status:</span>
                <strong style="text-transform:capitalize;">${data.status}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Created At:</span>
                <span>${data.created_at}</span>
            </div>
            ${data.note ? `
            <div style="margin-top:12px; background:#f8fafc; padding:10px; border-radius:8px; font-size:12px; border:1px solid #e2e8f0;">
                <strong>Admin / Customer Note:</strong>
                <p style="margin:4px 0 0 0; color:#475569;">${data.note}</p>
            </div>` : ''}
        `;

        modalBody.innerHTML = html;
        dashModal.style.display = "flex";
    }

    function closeBookingModal() {
        dashModal.style.display = "none";
    }

    dashModal.onclick = (e) => {
        if (e.target.id === "dashBookingModal") {
            closeBookingModal();
        }
    };
</script>

</body>
</html>