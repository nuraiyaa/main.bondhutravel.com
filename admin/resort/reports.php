<?php
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

date_default_timezone_set("Asia/Dhaka");
$admin_email = $_SESSION['admin_email'] ?? 'Admin';

/*
|--------------------------------------------------------------------------
| FILTERS & PRESETS
|--------------------------------------------------------------------------
*/
$preset       = $_GET['preset'] ?? '';
$status       = $_GET['status'] ?? 'all';
$room_id      = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;
$checkin_from = $_GET['checkin_from'] ?? '';
$checkin_to   = $_GET['checkin_to'] ?? '';
$payment      = $_GET['payment'] ?? 'all';
$search       = trim($_GET['search'] ?? '');

// Handle Quick Date Presets
if ($preset === 'today') {
    $checkin_from = date('Y-m-d');
    $checkin_to   = date('Y-m-d');
} elseif ($preset === 'yesterday') {
    $checkin_from = date('Y-m-d', strtotime('-1 day'));
    $checkin_to   = date('Y-m-d', strtotime('-1 day'));
} elseif ($preset === 'this_week') {
    $checkin_from = date('Y-m-d', strtotime('monday this week'));
    $checkin_to   = date('Y-m-d', strtotime('sunday this week'));
} elseif ($preset === 'this_month') {
    $checkin_from = date('Y-m-01');
    $checkin_to   = date('Y-m-t');
} elseif ($preset === 'last_month') {
    $checkin_from = date('Y-m-01', strtotime('first day of last month'));
    $checkin_to   = date('Y-m-t', strtotime('last day of last month'));
} elseif ($preset === 'this_year') {
    $checkin_from = date('Y-01-01');
    $checkin_to   = date('Y-12-31');
}

$whereConditions = ["(rb.resort_id = 1 OR rb.resort_id IS NULL OR rb.resort_id = 0)"];

if ($status !== 'all' && !empty($status)) {
    $statusEsc = $conn->real_escape_string($status);
    $whereConditions[] = "rb.status = '$statusEsc'";
}

if (!empty($checkin_from)) {
    $fromEsc = $conn->real_escape_string($checkin_from);
    $whereConditions[] = "rb.checkin >= '$fromEsc'";
}

if (!empty($checkin_to)) {
    $toEsc = $conn->real_escape_string($checkin_to);
    $whereConditions[] = "rb.checkin <= '$toEsc'";
}

if ($room_id > 0) {
    $whereConditions[] = "EXISTS (SELECT 1 FROM resort_booking_rooms rbr_sub WHERE rbr_sub.booking_id = rb.id AND rbr_sub.room_id = '$room_id')";
}

if ($payment === 'paid') {
    $whereConditions[] = "(rb.due <= 0 OR rb.due IS NULL) AND rb.status = 'confirmed'";
} elseif ($payment === 'due') {
    $whereConditions[] = "rb.due > 0 AND rb.status = 'confirmed'";
}

if (!empty($search)) {
    $searchEsc = $conn->real_escape_string($search);
    $whereConditions[] = "(rb.name LIKE '%$searchEsc%' OR rb.phone LIKE '%$searchEsc%' OR rb.id = '$searchEsc')";
}

$whereClause = "";
if (count($whereConditions) > 0) {
    $whereClause = "WHERE " . implode(" AND ", $whereConditions);
}

/*
|--------------------------------------------------------------------------
| FETCH ALL ACTIVE ROOMS FOR FILTER DROPDOWN
|--------------------------------------------------------------------------
*/
$roomsListRes = $conn->query("SELECT id, name FROM rooms WHERE status = 1 ORDER BY id ASC");
$allRoomsList = [];
if ($roomsListRes) {
    while ($rm = $roomsListRes->fetch_assoc()) {
        $allRoomsList[] = $rm;
    }
}

/*
|--------------------------------------------------------------------------
| EXPORT CSV / EXCEL ACTION
|--------------------------------------------------------------------------
*/
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportQuery = "
        SELECT rb.*, GROUP_CONCAT(r.name SEPARATOR ', ') as room_names
        FROM resort_booking rb
        LEFT JOIN resort_booking_rooms rbr ON rb.id = rbr.booking_id
        LEFT JOIN rooms r ON rbr.room_id = r.id
        $whereClause
        GROUP BY rb.id
        ORDER BY rb.id DESC
    ";
    $exportRes = $conn->query($exportQuery);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=resort_report_' . date('Y-m-d_His') . '.csv');

    $output = fopen('php://output', 'w');
    // UTF-8 BOM for proper Excel rendering
    fputs($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'Booking ID', 'Customer Name', 'Phone', 'Rooms Booked', 'Guests',
        'Check-In Date', 'Check-Out Date', 'Total Stay Nights',
        'Subtotal (BDT)', 'Coupon Code', 'Coupon Discount (BDT)', 'Total Bill (BDT)',
        'Advance Paid (BDT)', 'Due Balance (BDT)', 'Payment Method', 'Booking Status',
        'Booking Date'
    ]);

    if ($exportRes) {
        while ($row = $exportRes->fetch_assoc()) {
            $nights = max(1, round((strtotime($row['checkout']) - strtotime($row['checkin'])) / 86400));
            fputcsv($output, [
                '#' . $row['id'],
                $row['name'],
                $row['phone'],
                $row['room_names'] ?: 'Cottage/Room',
                $row['guests'],
                $row['checkin'],
                $row['checkout'],
                $nights,
                $row['subtotal'],
                $row['coupon_code'] ?: 'None',
                $row['coupon_discount'],
                $row['total'],
                $row['advance'] ?? 0,
                $row['due'] ?? 0,
                $row['payment_method'] ?: 'Cash / Transfer',
                ucfirst($row['status']),
                $row['created_at']
            ]);
        }
    }
    fclose($output);
    exit();
}

/*
|--------------------------------------------------------------------------
| DYNAMIC FILTERED STATS & FINANCIAL AUDIT
|--------------------------------------------------------------------------
*/
$statsQuery = "
    SELECT 
        COUNT(DISTINCT rb.id) as total_bookings,
        SUM(CASE WHEN rb.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_count,
        SUM(CASE WHEN rb.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN rb.status = 'cancelled' OR rb.status = 'refunded' THEN 1 ELSE 0 END) as cancelled_count,
        SUM(CASE WHEN rb.status = 'confirmed' THEN rb.total ELSE 0 END) as gross_revenue,
        SUM(CASE WHEN rb.status = 'confirmed' THEN rb.advance ELSE 0 END) as total_advance,
        SUM(CASE WHEN rb.status = 'confirmed' THEN rb.due ELSE 0 END) as total_due,
        SUM(rb.guests) as total_guests
    FROM resort_booking rb
    $whereClause
";
$statsRes = $conn->query($statsQuery);
$stats = $statsRes ? $statsRes->fetch_assoc() : [];

$reportTotalBookings = (int)($stats['total_bookings'] ?? 0);
$reportConfirmed     = (int)($stats['confirmed_count'] ?? 0);
$reportPending       = (int)($stats['pending_count'] ?? 0);
$reportCancelled     = (int)($stats['cancelled_count'] ?? 0);
$reportGrossRevenue  = (float)($stats['gross_revenue'] ?? 0);
$reportAdvance       = (float)($stats['total_advance'] ?? 0);
$reportDue           = (float)($stats['total_due'] ?? 0);
$reportGuests        = (int)($stats['total_guests'] ?? 0);

/*
|--------------------------------------------------------------------------
| FETCH REPORT DATA ROWS
|--------------------------------------------------------------------------
*/
$mainReportQuery = "
    SELECT rb.*, GROUP_CONCAT(r.name SEPARATOR ', ') as room_names
    FROM resort_booking rb
    LEFT JOIN resort_booking_rooms rbr ON rb.id = rbr.booking_id
    LEFT JOIN rooms r ON rbr.room_id = r.id
    $whereClause
    GROUP BY rb.id
    ORDER BY rb.id DESC
";
$reportResult = $conn->query($mainReportQuery);

/*
|--------------------------------------------------------------------------
| REVENUE BY ROOM TYPE (FOR CHART)
|--------------------------------------------------------------------------
*/
$roomRevenueQuery = "
    SELECT r.name, COALESCE(SUM(rb.total), 0) as room_rev, COUNT(rb.id) as booking_cnt
    FROM rooms r
    LEFT JOIN resort_booking_rooms rbr ON r.id = rbr.room_id
    LEFT JOIN resort_booking rb ON rbr.booking_id = rb.id AND rb.status = 'confirmed'
    WHERE r.status = 1 AND (r.resort_id = 1 OR r.resort_id IS NULL OR r.resort_id = 0)
    GROUP BY r.id
    ORDER BY room_rev DESC
    LIMIT 6
";
$roomRevRes = $conn->query($roomRevenueQuery);
$chartRoomLabels = [];
$chartRoomRevenue = [];
if ($roomRevRes) {
    while ($rRow = $roomRevRes->fetch_assoc()) {
        $chartRoomLabels[] = $rRow['name'];
        $chartRoomRevenue[] = (float)$rRow['room_rev'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking & Revenue Reports - Bondhu Travel Admin</title>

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
            --radius-lg: 16px;
            --radius-md: 12px;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 6px 20px -3px rgba(15, 23, 42, 0.06);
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

        .reports-container {
            padding: 30px;
            max-width: 1560px;
            margin: 0 auto;
            box-sizing: border-box;
        }

        /* =======================================================
           HEADER & EXPORT BAR
           ======================================================= */
        .report-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .report-title-area h1 {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 6px 0;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .report-title-area p {
            color: var(--slate-600);
            font-size: 14px;
            margin: 0;
            font-weight: 500;
        }

        .report-export-buttons {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-export-csv {
            background: #10b981;
            color: #fff;
            padding: 10px 18px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 13.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.25);
            transition: all 0.2s;
        }

        .btn-export-csv:hover {
            background: #059669;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(16, 185, 129, 0.35);
        }

        .btn-print-report {
            background: var(--dark);
            color: #fff;
            padding: 10px 18px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 13.5px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.2);
            transition: all 0.2s;
        }

        .btn-print-report:hover {
            background: #1e293b;
            transform: translateY(-1px);
        }

        /* =======================================================
           DATE RANGE PRESETS BAR
           ======================================================= */
        .preset-strip {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #fff;
            padding: 6px;
            border-radius: 14px;
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
            margin-bottom: 22px;
            overflow-x: auto;
            scrollbar-width: thin;
        }

        .preset-tag-label {
            font-size: 12px;
            font-weight: 800;
            color: var(--slate-400);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 0 12px;
            white-space: nowrap;
        }

        .preset-link {
            padding: 7px 14px;
            border-radius: 9px;
            text-decoration: none;
            color: var(--slate-600);
            font-weight: 700;
            font-size: 12.5px;
            white-space: nowrap;
            transition: all 0.2s;
        }

        .preset-link:hover {
            background: var(--slate-100);
            color: var(--dark);
        }

        .preset-link.active {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.3);
        }

        /* =======================================================
           FILTER QUERY BUILDER CARD
           ======================================================= */
        .filter-card-custom {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
            padding: 22px 24px;
            margin-bottom: 25px;
        }

        .filter-grid-layout {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) auto;
            gap: 16px;
            align-items: flex-end;
        }

        .filter-field {
            display: flex;
            flex-direction: column;
        }

        .filter-field label {
            display: block;
            margin-bottom: 6px;
            color: var(--slate-600);
            font-weight: 800;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .filter-field input, .filter-field select {
            width: 100%;
            height: 44px;
            border: 1px solid var(--slate-200);
            border-radius: 10px;
            padding: 0 14px;
            outline: none;
            font-size: 13.5px;
            color: var(--slate-800);
            background: var(--slate-50);
            font-family: inherit;
            font-weight: 600;
            box-sizing: border-box;
            transition: all 0.2s;
        }

        .filter-field input:focus, .filter-field select:focus {
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.1);
        }

        .filter-actions-group {
            display: flex;
            gap: 8px;
        }

        .btn-apply-filter {
            height: 44px;
            padding: 0 20px;
            border: none;
            background: var(--primary);
            color: #fff;
            border-radius: 10px;
            font-weight: 800;
            font-size: 13.5px;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .btn-apply-filter:hover {
            background: var(--primary-dark);
        }

        .btn-reset-filter {
            height: 44px;
            padding: 0 16px;
            border: 1px solid var(--slate-200);
            background: #fff;
            color: var(--slate-600);
            border-radius: 10px;
            font-weight: 700;
            font-size: 13.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .btn-reset-filter:hover {
            background: var(--slate-100);
            color: var(--dark);
        }

        /* =======================================================
           DYNAMIC FINANCIAL & METRIC CARDS (FILTERED)
           ======================================================= */
        .stats-cards-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .report-metric-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 20px;
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            transition: all 0.2s;
        }

        .report-metric-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .metric-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .metric-title {
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--slate-400);
            margin: 0 0 4px 0;
        }

        .metric-amount {
            font-size: 26px;
            font-weight: 900;
            color: var(--dark);
            margin: 0;
            letter-spacing: -0.5px;
            line-height: 1.1;
        }

        .metric-icon-bubble {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .bubble-blue { background: #e0f2fe; color: #0284c7; }
        .bubble-green { background: #dcfce7; color: #16a34a; }
        .bubble-amber { background: #fef3c7; color: #d97706; }
        .bubble-red { background: #fee2e2; color: #dc2626; }
        .bubble-purple { background: #f3e8ff; color: #9333ea; }

        .metric-footer-note {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--slate-400);
            margin-top: 8px;
        }

        /* =======================================================
           VISUAL CHARTS SECTION
           ======================================================= */
        .analytics-charts-grid {
            display: grid;
            grid-template-columns: 1fr 1.6fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .chart-card {
            background: #fff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
            padding: 20px;
        }

        .chart-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .chart-card-header h3 {
            font-size: 15px;
            font-weight: 800;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chart-card-header h3 i {
            color: var(--primary);
        }

        .chart-box-canvas {
            position: relative;
            height: 230px;
            width: 100%;
        }

        /* =======================================================
           DETAILED REPORTS TABLE (AUDIT READY)
           ======================================================= */
        .report-table-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .report-table-header {
            padding: 18px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            border-bottom: 1px solid var(--slate-200);
        }

        .report-table-header h2 {
            font-size: 17px;
            font-weight: 800;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .records-count-badge {
            background: var(--slate-100);
            color: var(--slate-700);
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 800;
        }

        .table-responsive-wrapper {
            overflow-x: auto;
            width: 100%;
        }

        table.report-grid-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.report-grid-table thead {
            background: var(--slate-50);
            border-bottom: 1px solid var(--slate-200);
        }

        table.report-grid-table thead th {
            padding: 13px 18px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--slate-600);
            white-space: nowrap;
        }

        table.report-grid-table tbody tr {
            border-bottom: 1px solid var(--slate-100);
            transition: background 0.15s;
        }

        table.report-grid-table tbody tr:hover {
            background: #f8fafc;
        }

        table.report-grid-table tbody td {
            padding: 14px 18px;
            font-size: 13px;
            vertical-align: middle;
        }

        .row-id {
            font-weight: 800;
            color: var(--primary);
        }

        .guest-cell-name {
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 2px 0;
        }

        .guest-cell-contact {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: var(--slate-400);
            font-weight: 600;
        }

        .room-names-pill {
            font-weight: 700;
            color: var(--slate-700);
            font-size: 12.5px;
            max-width: 200px;
            line-height: 1.4;
        }

        .dates-cell {
            font-size: 12px;
            font-weight: 700;
            color: var(--dark);
            white-space: nowrap;
        }

        .dates-cell small {
            display: block;
            color: var(--slate-400);
            font-size: 10.5px;
            font-weight: 600;
        }

        .amount-cell-bold {
            font-size: 14px;
            font-weight: 900;
            color: var(--dark);
        }

        .due-indicator {
            display: block;
            font-size: 11px;
            color: var(--danger);
            font-weight: 800;
        }

        .due-cleared {
            display: block;
            font-size: 11px;
            color: var(--success);
            font-weight: 700;
        }

        .status-badge-report {
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 800;
            text-transform: capitalize;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .status-badge-report.confirmed { background: #dcfce7; color: #16a34a; }
        .status-badge-report.pending { background: #fef3c7; color: #d97706; }
        .status-badge-report.cancelled { background: #fee2e2; color: #dc2626; }
        .status-badge-report.refunded { background: #f1f5f9; color: #64748b; }

        /* Table footer row with summary totals */
        table.report-grid-table tfoot {
            background: #f1f5f9;
            border-top: 2px solid var(--slate-200);
        }

        table.report-grid-table tfoot td {
            padding: 14px 18px;
            font-weight: 800;
            color: var(--dark);
            font-size: 13.5px;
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
            padding: 9px 0;
            border-bottom: 1px solid var(--slate-100);
            font-size: 13.5px;
        }

        .modal-detail-row strong { color: var(--dark); }
        .modal-detail-row span:first-child { color: var(--slate-600); }

        /* =======================================================
           PRINT / PDF EXCLUSIVE STYLES
           ======================================================= */
        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
            }

            .sidebar, .topbar, .report-export-buttons, .preset-strip, 
            .filter-card-custom, .analytics-charts-grid, .btn-apply-filter,
            .dash-modal-overlay, #toggle-btn {
                display: none !important;
            }

            .main {
                margin: 0 !important;
                padding: 0 !important;
            }

            .reports-container {
                padding: 0 !important;
                max-width: 100% !important;
            }

            .print-only-header {
                display: block !important;
                margin-bottom: 20px;
                border-bottom: 2px solid #000;
                padding-bottom: 15px;
            }

            .report-table-card {
                border: 1px solid #000 !important;
                box-shadow: none !important;
            }

            table.report-grid-table th, table.report-grid-table td {
                border: 1px solid #ddd !important;
                padding: 8px 10px !important;
                font-size: 11px !important;
            }
        }

        .print-only-header {
            display: none;
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .analytics-charts-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .reports-container {
                padding: 12px 4px;
            }

            .filter-grid-layout {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .filter-card {
                padding: 16px 14px;
                border-radius: 16px;
            }

            .quick-presets-strip {
                overflow-x: auto;
                width: 100%;
                padding-bottom: 4px;
            }

            .stats-cards-row {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-box {
                padding: 16px 12px;
            }

            .stat-val {
                font-size: 20px;
            }

            .chart-card {
                padding: 16px 14px;
                border-radius: 16px;
            }

            .report-table-card {
                padding: 16px 14px;
                border-radius: 16px;
            }
        }

        @media (max-width: 480px) {
            .stats-cards-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'header.php'; ?>

<div class="main">
    <div class="reports-container">

        <!-- PRINT ONLY OFFICIAL HEADER -->
        <div class="print-only-header">
            <h2 style="margin:0; font-size:24px;">Bondhu Travel - Resort Booking & Revenue Audit Report</h2>
            <p style="margin:4px 0 0 0; font-size:12px; color:#555;">
                Generated by: <?= htmlspecialchars($admin_email) ?> | Date: <?= date("d F Y, h:i A") ?> | Filter: Status: <?= strtoupper($status) ?>, Dates: <?= $checkin_from ?: 'Any' ?> to <?= $checkin_to ?: 'Any' ?>
            </p>
        </div>

        <!-- TOP BAR: TITLE & EXPORT BUTTONS -->
        <div class="report-header-row">
            <div class="report-title-area">
                <h1>
                    <i class="fa fa-chart-pie" style="color: var(--primary);"></i>
                    <span>Booking & Financial Reports</span>
                </h1>
                <p>Audited performance, revenue statements & operational analytics</p>
            </div>

            <div class="report-export-buttons">
                <!-- Direct CSV / Excel Download with Active Filters -->
                <?php
                $queryParams = $_GET;
                $queryParams['export'] = 'csv';
                $exportUrl = '?' . http_build_query($queryParams);
                ?>
                <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn-export-csv" title="Export this report to Excel/CSV">
                    <i class="fa fa-file-excel"></i>
                    <span>Export to CSV / Excel</span>
                </a>

                <!-- Dedicated Print / PDF Trigger -->
                <button onclick="window.print()" class="btn-print-report" title="Print or save as PDF">
                    <i class="fa fa-print"></i>
                    <span>Print / Save PDF</span>
                </button>
            </div>
        </div>

        <!-- QUICK DATE RANGE PRESET STRIP -->
        <div class="preset-strip">
            <span class="preset-tag-label"><i class="fa fa-clock"></i> Quick Range:</span>
            <a href="?status=<?= urlencode($status) ?>" class="preset-link <?= empty($preset) && empty($checkin_from) ? 'active' : '' ?>">All Time</a>
            <a href="?preset=today&status=<?= urlencode($status) ?>" class="preset-link <?= $preset === 'today' ? 'active' : '' ?>">Today</a>
            <a href="?preset=yesterday&status=<?= urlencode($status) ?>" class="preset-link <?= $preset === 'yesterday' ? 'active' : '' ?>">Yesterday</a>
            <a href="?preset=this_week&status=<?= urlencode($status) ?>" class="preset-link <?= $preset === 'this_week' ? 'active' : '' ?>">This Week</a>
            <a href="?preset=this_month&status=<?= urlencode($status) ?>" class="preset-link <?= $preset === 'this_month' ? 'active' : '' ?>">This Month</a>
            <a href="?preset=last_month&status=<?= urlencode($status) ?>" class="preset-link <?= $preset === 'last_month' ? 'active' : '' ?>">Last Month</a>
            <a href="?preset=this_year&status=<?= urlencode($status) ?>" class="preset-link <?= $preset === 'this_year' ? 'active' : '' ?>">This Year</a>
        </div>

        <!-- ADVANCED FILTER CARD -->
        <div class="filter-card-custom">
            <form method="GET" class="filter-grid-layout">
                
                <!-- Status Filter -->
                <div class="filter-field">
                    <label>Booking Status</label>
                    <select name="status">
                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Statuses</option>
                        <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                        <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending Verification</option>
                        <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        <option value="refunded" <?= $status === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                    </select>
                </div>

                <!-- Room / Cottage Filter -->
                <div class="filter-field">
                    <label>Specific Cottage / Room</label>
                    <select name="room_id">
                        <option value="0">All Cottages & Rooms</option>
                        <?php foreach ($allRoomsList as $rm): ?>
                            <option value="<?= $rm['id'] ?>" <?= $room_id == $rm['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($rm['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Checkin From -->
                <div class="filter-field">
                    <label>Check-in From</label>
                    <input type="date" name="checkin_from" value="<?= htmlspecialchars($checkin_from) ?>">
                </div>

                <!-- Checkin To -->
                <div class="filter-field">
                    <label>Check-in To</label>
                    <input type="date" name="checkin_to" value="<?= htmlspecialchars($checkin_to) ?>">
                </div>

                <!-- Payment Status -->
                <div class="filter-field">
                    <label>Payment State</label>
                    <select name="payment">
                        <option value="all" <?= $payment === 'all' ? 'selected' : '' ?>>All Payments</option>
                        <option value="due" <?= $payment === 'due' ? 'selected' : '' ?>>Has Due Balance</option>
                        <option value="paid" <?= $payment === 'paid' ? 'selected' : '' ?>>Fully Cleared</option>
                    </select>
                </div>

                <!-- Keyword Search -->
                <div class="filter-field">
                    <label>Guest / Phone Search</label>
                    <input type="text" name="search" placeholder="Name or 017..." value="<?= htmlspecialchars($search) ?>">
                </div>

                <!-- Filter Actions -->
                <div class="filter-actions-group">
                    <button type="submit" class="btn-apply-filter">
                        <i class="fa fa-filter"></i>
                        <span>Apply</span>
                    </button>
                    <a href="reports.php" class="btn-reset-filter" title="Reset Filters">
                        <i class="fa fa-rotate-left"></i>
                    </a>
                </div>

            </form>
        </div>

        <!-- DYNAMIC FILTERED FINANCIAL & KPI SUMMARY CARDS -->
        <div class="stats-cards-row">
            
            <!-- GROSS REVENUE -->
            <div class="report-metric-card">
                <div class="metric-top">
                    <div>
                        <div class="metric-title">Filtered Revenue</div>
                        <h2 class="metric-amount">৳<?= number_format($reportGrossRevenue) ?></h2>
                    </div>
                    <div class="metric-icon-bubble bubble-green">
                        <i class="fa-solid fa-bangladeshi-taka-sign"></i>
                    </div>
                </div>
                <div class="metric-footer-note">
                    <span style="color: #10b981;">Confirmed Gross Total</span>
                </div>
            </div>

            <!-- TOTAL ADVANCE COLLECTED -->
            <div class="report-metric-card">
                <div class="metric-top">
                    <div>
                        <div class="metric-title">Advance Received</div>
                        <h2 class="metric-amount">৳<?= number_format($reportAdvance) ?></h2>
                    </div>
                    <div class="metric-icon-bubble bubble-blue">
                        <i class="fa-solid fa-hand-holding-dollar"></i>
                    </div>
                </div>
                <div class="metric-footer-note">
                    <span>Cash / Bank Deposits</span>
                </div>
            </div>

            <!-- TOTAL DUE TO COLLECT -->
            <div class="report-metric-card">
                <div class="metric-top">
                    <div>
                        <div class="metric-title">Remaining Due</div>
                        <h2 class="metric-amount" style="color: <?= $reportDue > 0 ? '#ef4444' : 'inherit' ?>;">
                            ৳<?= number_format($reportDue) ?>
                        </h2>
                    </div>
                    <div class="metric-icon-bubble bubble-red">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                </div>
                <div class="metric-footer-note">
                    <span style="color: <?= $reportDue > 0 ? '#ef4444' : 'inherit' ?>;">Due upon Check-in / Checkout</span>
                </div>
            </div>

            <!-- FILTERED BOOKINGS COUNT -->
            <div class="report-metric-card">
                <div class="metric-top">
                    <div>
                        <div class="metric-title">Total Bookings</div>
                        <h2 class="metric-amount"><?= number_format($reportTotalBookings) ?></h2>
                    </div>
                    <div class="metric-icon-bubble bubble-purple">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                </div>
                <div class="metric-footer-note">
                    <span><?= $reportConfirmed ?> Confirmed • <?= $reportPending ?> Pending</span>
                </div>
            </div>

            <!-- TOTAL GUESTS HOSTED -->
            <div class="report-metric-card">
                <div class="metric-top">
                    <div>
                        <div class="metric-title">Guests Hosted</div>
                        <h2 class="metric-amount"><?= number_format($reportGuests) ?></h2>
                    </div>
                    <div class="metric-icon-bubble bubble-amber">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>
                <div class="metric-footer-note">
                    <span>Total travelers accommodated</span>
                </div>
            </div>

        </div>

        <!-- VISUAL ANALYTICS CHARTS (DONUT & BAR CHART) -->
        <div class="analytics-charts-grid">
            
            <!-- STATUS DISTRIBUTION DONUT -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <h3><i class="fa fa-chart-pie"></i> Status Breakdown</h3>
                    <span style="font-size: 12px; color: var(--slate-400); font-weight: 700;"><?= $reportTotalBookings ?> Bookings</span>
                </div>
                <div class="chart-box-canvas">
                    <canvas id="statusDonutChart"></canvas>
                </div>
            </div>

            <!-- REVENUE BY ROOM TYPE BAR CHART -->
            <div class="chart-card">
                <div class="chart-card-header">
                    <h3><i class="fa fa-chart-column"></i> Revenue by Cottage / Room Type</h3>
                    <span style="font-size: 12px; color: var(--slate-400); font-weight: 700;">Top Performers</span>
                </div>
                <div class="chart-box-canvas">
                    <canvas id="roomRevenueBarChart"></canvas>
                </div>
            </div>

        </div>

        <!-- DETAILED REPORT TABLE -->
        <div class="report-table-card">
            <div class="report-table-header">
                <h2>
                    <i class="fa fa-table-list" style="color: var(--primary);"></i>
                    <span>Booking Audit Log</span>
                </h2>
                <div class="records-count-badge">
                    <span>Showing <strong><?= $reportResult ? $reportResult->num_rows : 0 ?></strong> Records</span>
                </div>
            </div>

            <div class="table-responsive-wrapper">
                <table class="report-grid-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Customer Info</th>
                            <th>Cottage / Rooms</th>
                            <th>Stay Period</th>
                            <th>Guests</th>
                            <th>Total Bill</th>
                            <th>Advance</th>
                            <th>Due Balance</th>
                            <th>Status</th>
                            <th>Booked At</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sumTotal = 0;
                        $sumAdvance = 0;
                        $sumDue = 0;
                        
                        if ($reportResult && $reportResult->num_rows > 0): 
                            while ($row = $reportResult->fetch_assoc()):
                                $nights = max(1, round((strtotime($row['checkout']) - strtotime($row['checkin'])) / 86400));
                                $sumTotal += (float)$row['total'];
                                $sumAdvance += (float)($row['advance'] ?? 0);
                                $sumDue += (float)($row['due'] ?? 0);

                                $cleanPhone = preg_replace('/[^0-9]/', '', $row['phone']);
                                if (substr($cleanPhone, 0, 2) !== '88' && strlen($cleanPhone) === 11) {
                                    $waPhone = '88' . $cleanPhone;
                                } else {
                                    $waPhone = $cleanPhone;
                                }
                        ?>
                            <tr>
                                <td>
                                    <span class="row-id">#<?= $row['id'] ?></span>
                                </td>
                                <td>
                                    <div class="guest-cell-name"><?= htmlspecialchars($row['name']) ?></div>
                                    <div class="guest-cell-contact">
                                        <span><?= htmlspecialchars($row['phone']) ?></span>
                                        <a href="https://wa.me/<?= $waPhone ?>?text=Hello%20<?= urlencode($row['name']) ?>,%20regarding%20your%20Bondhu%20Travel%20Resort%20booking%20#<?= $row['id'] ?>" 
                                           target="_blank" 
                                           style="color:#16a34a; font-size:13px;" 
                                           title="Chat on WhatsApp">
                                            <i class="fa-brands fa-whatsapp"></i>
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <div class="room-names-pill">
                                        <?= htmlspecialchars($row['room_names'] ?: 'Room Selection') ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="dates-cell">
                                        <?= date("d M", strtotime($row['checkin'])) ?> → <?= date("d M Y", strtotime($row['checkout'])) ?>
                                        <small><?= $nights ?> Night<?= $nights > 1 ? 's' : '' ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-weight:700;"><i class="fa fa-user"></i> <?= $row['guests'] ?></span>
                                </td>
                                <td>
                                    <div class="amount-cell-bold">৳<?= number_format($row['total']) ?></div>
                                </td>
                                <td>
                                    <span style="font-weight:700; color:#059669;">৳<?= number_format($row['advance'] ?? 0) ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($row['due']) && (float)$row['due'] > 0): ?>
                                        <span class="due-indicator">৳<?= number_format($row['due']) ?></span>
                                    <?php else: ?>
                                        <span class="due-cleared"><i class="fa fa-check"></i> Cleared</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge-report <?= $row['status'] ?>">
                                        <?php if ($row['status'] == 'confirmed'): ?>
                                            <i class="fa fa-check"></i> Confirmed
                                        <?php elseif ($row['status'] == 'pending'): ?>
                                            <i class="fa fa-clock"></i> Pending
                                        <?php elseif ($row['status'] == 'cancelled'): ?>
                                            <i class="fa fa-xmark"></i> Cancelled
                                        <?php else: ?>
                                            <?= ucfirst($row['status']) ?>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td style="font-size:12px; color:var(--slate-400); white-space:nowrap;">
                                    <?= date("d M Y", strtotime($row['created_at'])) ?>
                                </td>
                                <td style="text-align: right;">
                                    <button class="btn-reset-filter" 
                                            style="height:32px; padding:0 12px; font-size:12px;" 
                                            onclick='openReportModal(<?= json_encode($row) ?>, "<?= htmlspecialchars($row['room_names'] ?: 'Room') ?>")' 
                                            title="View Full Booking Breakdown">
                                        <i class="fa fa-eye"></i> View
                                    </button>
                                </td>
                            </tr>
                        <?php 
                            endwhile; 
                        else: 
                        ?>
                            <tr>
                                <td colspan="11" style="text-align:center; padding:60px 20px; color:var(--slate-400);">
                                    <i class="fa fa-chart-column" style="font-size:40px; margin-bottom:12px; display:block; opacity:0.4;"></i>
                                    <h3 style="font-size:18px; font-weight:800; color:var(--dark); margin:0 0 6px 0;">No Report Data Available</h3>
                                    <p style="margin:0; font-size:13.5px;">No bookings match your selected criteria. Try adjusting the date range or status filters.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if ($reportResult && $reportResult->num_rows > 0): ?>
                        <tfoot>
                            <tr>
                                <td colspan="5" style="text-align:right;">Total Summary of Filtered Results:</td>
                                <td>৳<?= number_format($sumTotal) ?></td>
                                <td style="color:#059669;">৳<?= number_format($sumAdvance) ?></td>
                                <td style="color:#ef4444;">৳<?= number_format($sumDue) ?></td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- =========================================================
     REPORT DETAILS MODAL
     ========================================================= -->
<div class="dash-modal-overlay" id="reportModal">
    <div class="dash-modal-box">
        <span class="dash-modal-close" onclick="closeReportModal()">&times;</span>
        <h3 style="font-size: 20px; font-weight: 800; margin: 0 0 16px 0; color: var(--dark);" id="modalReportTitle">Booking Audit Details</h3>

        <div id="modalReportDetailsBody">
            <!-- Dynamically populated via JS -->
        </div>

        <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
            <a href="#" id="modalReportWhatsApp" target="_blank" class="btn-export-csv" style="background:#16a34a; box-shadow:none;">
                <i class="fa-brands fa-whatsapp"></i> Chat WhatsApp
            </a>
            <button class="btn-print-report" onclick="closeReportModal()">Close</button>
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

    // Chart.js - Status Breakdown Donut Chart
    const statusCtx = document.getElementById('statusDonutChart').getContext('2d');
    const confirmedCount = <?= $reportConfirmed ?>;
    const pendingCount = <?= $reportPending ?>;
    const cancelledCount = <?= $reportCancelled ?>;

    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Confirmed', 'Pending', 'Cancelled / Refunded'],
            datasets: [{
                data: [confirmedCount, pendingCount, cancelledCount],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        usePointStyle: true,
                        font: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: '700' }
                    }
                }
            },
            cutout: '70%'
        }
    });

    // Chart.js - Revenue by Room Type Bar Chart
    const roomCtx = document.getElementById('roomRevenueBarChart').getContext('2d');
    const roomLabels = <?= json_encode($chartRoomLabels) ?>;
    const roomRevenue = <?= json_encode($chartRoomRevenue) ?>;

    new Chart(roomCtx, {
        type: 'bar',
        data: {
            labels: roomLabels,
            datasets: [{
                label: 'Gross Revenue (৳)',
                data: roomRevenue,
                backgroundColor: '#0284c7',
                borderRadius: 8,
                barPercentage: 0.6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0f172a',
                    callbacks: {
                        label: function(context) {
                            return 'Revenue: ৳' + context.parsed.y.toLocaleString();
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
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        callback: function(val) { return '৳' + val.toLocaleString(); },
                        font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '600' },
                        color: '#64748b'
                    }
                }
            }
        }
    });

    // Modal Details Logic
    const reportModal = document.getElementById("reportModal");
    const modalBody = document.getElementById("modalReportDetailsBody");
    const modalTitle = document.getElementById("modalReportTitle");
    const modalWhatsApp = document.getElementById("modalReportWhatsApp");

    function openReportModal(data, roomNames) {
        modalTitle.innerText = `Audit Record #${data.id} - ${data.name}`;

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
                <span>Rooms Reserved:</span>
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
                <span>Total Guests:</span>
                <strong>${data.guests} person(s)</strong>
            </div>
            <div class="modal-detail-row">
                <span>Gross Total Bill:</span>
                <strong style="color:var(--primary); font-size:16px;">৳${parseFloat(data.total).toLocaleString()}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Advance Paid:</span>
                <strong style="color:var(--success);">৳${parseFloat(data.advance || 0).toLocaleString()}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Outstanding Due:</span>
                <strong style="color:var(--danger);">৳${parseFloat(data.due || 0).toLocaleString()}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Payment Method:</span>
                <span>${data.payment_method || 'Cash / Online Transfer'}</span>
            </div>
            <div class="modal-detail-row">
                <span>Status:</span>
                <strong style="text-transform:capitalize;">${data.status}</strong>
            </div>
            <div class="modal-detail-row">
                <span>Confirmed By:</span>
                <span>${data.confirmed_by || 'System / Admin'}</span>
            </div>
            <div class="modal-detail-row">
                <span>Booking Created At:</span>
                <span>${data.created_at}</span>
            </div>
            ${data.note ? `
            <div style="margin-top:12px; background:#f8fafc; padding:10px; border-radius:8px; font-size:12px; border:1px solid #e2e8f0;">
                <strong>Admin Notes:</strong>
                <p style="margin:4px 0 0 0; color:#475569;">${data.note}</p>
            </div>` : ''}
        `;

        modalBody.innerHTML = html;
        reportModal.style.display = "flex";
    }

    function closeReportModal() {
        reportModal.style.display = "none";
    }

    reportModal.onclick = (e) => {
        if (e.target.id === "reportModal") {
            closeReportModal();
        }
    };
</script>

</body>
</html>