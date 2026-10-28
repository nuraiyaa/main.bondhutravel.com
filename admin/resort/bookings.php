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
| DIRECT QUICK ACTIONS (APPROVE / REJECT VIA GET)
|--------------------------------------------------------------------------
*/
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    $conn->query("UPDATE resort_booking 
                  SET status='confirmed', confirmed_by='$admin_email' 
                  WHERE id='$id'");
    header("Location: bookings.php?msg=approved");
    exit();
}

if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    $conn->query("UPDATE resort_booking 
                  SET status='cancelled' 
                  WHERE id='$id'");
    header("Location: bookings.php?msg=cancelled");
    exit();
}

/*
|--------------------------------------------------------------------------
| FILTERS & SEARCH PARAMETERS
|--------------------------------------------------------------------------
*/
$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit  = 20;
$offset = ($page - 1) * $limit;

$whereConditions = [];

// Status / Date Filter
if ($filter === 'today') {
    $whereConditions[] = "DATE(created_at) = CURDATE()";
} elseif ($filter === 'month') {
    $whereConditions[] = "MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
} elseif ($filter === 'checkin_today') {
    $whereConditions[] = "checkin = CURDATE()";
} elseif (in_array($filter, ['pending', 'confirmed', 'cancelled', 'refunded'])) {
    $filterEsc = $conn->real_escape_string($filter);
    $whereConditions[] = "status = '$filterEsc'";
}

// Search Filter (ID, Name, Phone)
if (!empty($search)) {
    $searchEsc = $conn->real_escape_string($search);
    $cleanNumeric = preg_replace('/[^0-9]/', '', $search);
    
    if (!empty($cleanNumeric) && is_numeric($search)) {
        $whereConditions[] = "(id = '$searchEsc' OR phone LIKE '%$searchEsc%')";
    } else {
        $whereConditions[] = "(name LIKE '%$searchEsc%' OR phone LIKE '%$searchEsc%' OR id = '$searchEsc')";
    }
}

$whereClause = "";
if (count($whereConditions) > 0) {
    $whereClause = "WHERE " . implode(" AND ", $whereConditions);
}

/*
|--------------------------------------------------------------------------
| EXPORT CSV ACTION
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
    header('Content-Disposition: attachment; filename=resort_bookings_' . date('Y-m-d_His') . '.csv');

    $output = fopen('php://output', 'w');
    // UTF-8 BOM for Excel
    fputs($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'Booking ID', 'Customer Name', 'Phone', 'Rooms Booked', 'Guests',
        'Check-In Date', 'Check-Out Date', 'Nights',
        'Subtotal (BDT)', 'Discount (BDT)', 'Coupon Code', 'Tax (BDT)', 'Total Bill (BDT)',
        'Advance Paid (BDT)', 'Due Balance (BDT)', 'Payment Method', 'Status',
        'Confirmed By', 'Booking Date'
    ]);

    if ($exportRes) {
        while ($row = $exportRes->fetch_assoc()) {
            $nights = max(1, round((strtotime($row['checkout']) - strtotime($row['checkin'])) / 86400));
            fputcsv($output, [
                '#' . $row['id'],
                $row['name'],
                $row['phone'],
                $row['room_names'] ?: ($row['rooms'] ?: 'Room'),
                $row['guests'],
                $row['checkin'],
                $row['checkout'],
                $nights,
                $row['subtotal'],
                $row['discount'],
                $row['coupon_code'] ?: 'None',
                $row['tax_amount'],
                $row['total'],
                $row['advance'] ?? 0,
                $row['due'] ?? 0,
                $row['payment_method'] ?: 'N/A',
                strtoupper($row['status']),
                $row['confirmed_by'] ?: 'System',
                $row['created_at']
            ]);
        }
    }
    fclose($output);
    exit();
}

/*
|--------------------------------------------------------------------------
| OVERALL SYSTEM KPI METRICS (FOR QUICK INSIGHT)
|--------------------------------------------------------------------------
*/
$statsQuery = $conn->query("
    SELECT 
        COUNT(*) as total_count,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_count,
        SUM(CASE WHEN status IN ('cancelled', 'refunded') THEN 1 ELSE 0 END) as cancelled_count,
        SUM(CASE WHEN status = 'confirmed' THEN advance ELSE 0 END) as total_advance_collected,
        SUM(CASE WHEN status = 'confirmed' THEN due ELSE 0 END) as total_outstanding_due,
        SUM(CASE WHEN status = 'confirmed' THEN total ELSE 0 END) as total_confirmed_volume
    FROM resort_booking
");
$stats = $statsQuery->fetch_assoc() ?? [
    'total_count' => 0,
    'pending_count' => 0,
    'confirmed_count' => 0,
    'cancelled_count' => 0,
    'total_advance_collected' => 0,
    'total_outstanding_due' => 0,
    'total_confirmed_volume' => 0
];

/*
|--------------------------------------------------------------------------
| PAGINATED DATA FETCHING
|--------------------------------------------------------------------------
*/
$countQuery = $conn->query("SELECT COUNT(*) as total FROM resort_booking $whereClause");
$countData  = $countQuery->fetch_assoc();
$totalRows  = (int)($countData['total'] ?? 0);
$totalPages = max(1, ceil($totalRows / $limit));

$listQuery = "
    SELECT *
    FROM resort_booking
    $whereClause
    ORDER BY id DESC
    LIMIT $limit OFFSET $offset
";
$result = $conn->query($listQuery);

$bookings = [];
$bookingIds = [];
if ($result && $result->num_rows > 0) {
    while ($r = $result->fetch_assoc()) {
        $bookings[] = $r;
        $bookingIds[] = (int)$r['id'];
    }
}

// BATCH FETCH ROOMS IN A SINGLE QUERY (OPTIMIZED)
$roomsByBooking = [];
if (!empty($bookingIds)) {
    $idsCsv = implode(',', $bookingIds);
    $roomQuery = $conn->query("
        SELECT rbr.booking_id, rooms.id as room_id, rooms.name, rooms.price
        FROM resort_booking_rooms rbr
        INNER JOIN rooms ON rooms.id = rbr.room_id
        WHERE rbr.booking_id IN ($idsCsv)
    ");
    if ($roomQuery) {
        while ($rm = $roomQuery->fetch_assoc()) {
            $roomsByBooking[$rm['booking_id']][] = $rm;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resort Bookings | Bondhu Travel Admin</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css">

    <style>
        :root {
            --primary: #2563eb;
            --primary-light: #eff6ff;
            --primary-hover: #1d4ed8;
            --dark: #0f172a;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-400: #94a3b8;
            --slate-500: #64748b;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --success: #10b981;
            --success-light: #ecfdf5;
            --warning: #f59e0b;
            --warning-light: #fffbeb;
            --danger: #ef4444;
            --danger-light: #fef2f2;
            --purple: #8b5cf6;
            --purple-light: #f5f3ff;
            --radius-md: 10px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --shadow-subtle: 0 4px 20px rgba(0, 0, 0, 0.03);
            --shadow-card: 0 10px 30px rgba(15, 23, 42, 0.05);
        }

        body {
            background: #f8fafc;
            color: var(--slate-800);
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        .page-container {
            padding: 28px 32px 50px 32px;
            max-width: 1600px;
            margin: 0 auto;
        }

        /* =========================================================
           TOPBAR HEADER & QUICK CTAS
           ========================================================= */
        .page-header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 24px;
        }

        .header-title-area h1 {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 6px 0;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-title-area p {
            color: var(--slate-500);
            font-size: 14px;
            margin: 0;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-cta {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            border: 1px solid transparent;
        }

        .btn-cta-primary {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
        }

        .btn-cta-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.35);
        }

        .btn-cta-secondary {
            background: #ffffff;
            color: var(--slate-700);
            border-color: var(--slate-200);
        }

        .btn-cta-secondary:hover {
            background: var(--slate-50);
            border-color: var(--slate-300);
            color: var(--dark);
        }

        /* ALERT NOTIFICATION TOAST */
        .toast-banner {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            animation: fadeIn 0.3s ease;
        }

        .toast-banner.success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .toast-banner.danger {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* =========================================================
           KPI SUMMARY STRIP
           ========================================================= */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .kpi-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            padding: 20px;
            box-shadow: var(--shadow-subtle);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.2s ease;
        }

        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-card);
            border-color: var(--slate-300);
        }

        .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .kpi-info {
            flex: 1;
            min-width: 0;
        }

        .kpi-info .kpi-label {
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-500);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .kpi-info .kpi-value {
            font-size: 22px;
            font-weight: 800;
            color: var(--dark);
            line-height: 1.2;
        }

        .kpi-info .kpi-sub {
            font-size: 12px;
            color: var(--slate-400);
            margin-top: 3px;
        }

        .icon-blue { background: #eff6ff; color: #2563eb; }
        .icon-amber { background: #fffbeb; color: #d97706; }
        .icon-emerald { background: #ecfdf5; color: #059669; }
        .icon-rose { background: #fef2f2; color: #dc2626; }
        .icon-purple { background: #f5f3ff; color: #7c3aed; }

        /* PULSE BADGE */
        .pulse-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #f59e0b;
            margin-left: 6px;
            box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
            animation: pulse-orange 1.8s infinite;
        }

        @keyframes pulse-orange {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(245, 158, 11, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }

        /* =========================================================
           FILTERS & SEARCH CONTROL PANEL
           ========================================================= */
        .controls-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            padding: 16px 20px;
            margin-bottom: 24px;
            box-shadow: var(--shadow-subtle);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }

        .filter-tabs {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-tab {
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            color: var(--slate-600);
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .filter-tab:hover {
            background: var(--slate-100);
            color: var(--dark);
            border-color: var(--slate-300);
        }

        .filter-tab.active {
            background: var(--primary);
            color: #ffffff;
            border-color: var(--primary);
            box-shadow: 0 3px 10px rgba(37, 99, 235, 0.25);
        }

        .filter-tab .tab-count {
            background: rgba(0, 0, 0, 0.08);
            padding: 2px 7px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
        }

        .filter-tab.active .tab-count {
            background: rgba(255, 255, 255, 0.25);
            color: #fff;
        }

        .search-container {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-grow: 1;
            justify-content: flex-end;
            min-width: 280px;
        }

        .search-form-wrap {
            display: flex;
            align-items: center;
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 2px 4px 2px 14px;
            width: 100%;
            max-width: 360px;
            transition: all 0.2s;
        }

        .search-form-wrap:focus-within {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .search-form-wrap input {
            border: none;
            background: transparent;
            outline: none;
            font-size: 13px;
            font-family: inherit;
            color: var(--dark);
            flex: 1;
            padding: 8px 4px;
        }

        .search-form-wrap button {
            border: none;
            background: var(--primary);
            color: #fff;
            width: 34px;
            height: 34px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.2s;
        }

        .search-form-wrap button:hover {
            background: var(--primary-hover);
        }

        .clear-search-btn {
            color: var(--slate-400);
            font-size: 13px;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 6px;
            border: 1px solid var(--slate-200);
            background: #fff;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-weight: 600;
        }

        .clear-search-btn:hover {
            color: var(--danger);
            border-color: #fecaca;
            background: #fff5f5;
        }

        /* =========================================================
           BOOKINGS DATA TABLE CARD
           ========================================================= */
        .table-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-subtle);
            overflow: hidden;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .bookings-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            text-align: left;
        }

        .bookings-table thead th {
            background: #f8fafc;
            color: var(--slate-500);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 14px 18px;
            border-bottom: 1px solid var(--slate-200);
            white-space: nowrap;
        }

        .bookings-table tbody tr {
            transition: background 0.15s ease;
        }

        .bookings-table tbody tr:hover {
            background: #f8fafc;
        }

        .bookings-table tbody td {
            padding: 16px 18px;
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
            font-size: 13px;
            color: var(--slate-700);
        }

        .bookings-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* TABLE CELLS & BADGES */
        .booking-id-tag {
            font-size: 13px;
            font-weight: 800;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .booking-time-sub {
            font-size: 11px;
            color: var(--slate-400);
            margin-top: 3px;
            white-space: nowrap;
        }

        .new-tag {
            background: #dbeafe;
            color: #1e40af;
            font-size: 10px;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
        }

        .guest-name {
            font-size: 14px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 3px;
        }

        .guest-contact-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 4px;
        }

        .contact-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .btn-whatsapp {
            background: #25d36615;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .btn-whatsapp:hover {
            background: #16a34a;
            color: #ffffff;
            border-color: #16a34a;
        }

        .btn-phone {
            background: var(--slate-100);
            color: var(--slate-600);
            border: 1px solid var(--slate-200);
        }

        .btn-phone:hover {
            background: var(--slate-200);
            color: var(--dark);
        }

        .stay-schedule {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 140px;
        }

        .stay-dates {
            font-weight: 700;
            color: var(--dark);
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .stay-pills {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .pill-nights {
            background: #f1f5f9;
            color: var(--slate-600);
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 4px;
        }

        .pill-guests {
            background: #eff6ff;
            color: #2563eb;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        /* ROOMS LIST IN CELL */
        .rooms-cell-box {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 180px;
            max-width: 260px;
        }

        .room-pill {
            background: #f8fafc;
            border: 1px solid var(--slate-200);
            border-left: 3px solid var(--primary);
            border-radius: 6px;
            padding: 5px 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .room-pill-name {
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-800);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .room-pill-price {
            font-size: 11px;
            font-weight: 800;
            color: var(--primary);
            flex-shrink: 0;
        }

        /* FINANCIAL CELL */
        .finance-cell {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 130px;
        }

        .finance-total {
            font-size: 15px;
            font-weight: 800;
            color: var(--dark);
        }

        .finance-meta {
            font-size: 11px;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .badge-due-warning {
            color: #d97706;
            font-weight: 700;
            background: #fffbeb;
            padding: 1px 6px;
            border-radius: 4px;
            display: inline-block;
            width: fit-content;
        }

        .badge-fully-paid {
            color: #059669;
            font-weight: 700;
            background: #ecfdf5;
            padding: 1px 6px;
            border-radius: 4px;
            display: inline-block;
            width: fit-content;
        }

        .badge-refund-tag {
            color: #7c3aed;
            font-weight: 700;
            background: #f5f3ff;
            padding: 1px 6px;
            border-radius: 4px;
            display: inline-block;
            width: fit-content;
        }

        /* STATUS BADGES */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 800;
            text-transform: capitalize;
            letter-spacing: 0.2px;
        }

        .status-badge.pending {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .status-badge.confirmed {
            background: #d1fae5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        .status-badge.cancelled {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .status-badge.refunded {
            background: #f3e8ff;
            color: #6b21a8;
            border: 1px solid #e9d5ff;
        }

        .confirmed-by-tag {
            font-size: 11px;
            color: var(--slate-400);
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* ROW ACTIONS */
        .actions-group {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .tbl-btn {
            border: 1px solid transparent;
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .tbl-btn-approve {
            background: var(--success);
            color: #ffffff;
        }

        .tbl-btn-approve:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        .tbl-btn-payment {
            background: #ecfdf5;
            color: #059669;
            border-color: #a7f3d0;
        }

        .tbl-btn-payment:hover {
            background: #059669;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .tbl-btn-refund {
            background: #f5f3ff;
            color: #7c3aed;
            border-color: #ddd6fe;
        }

        .tbl-btn-refund:hover {
            background: #7c3aed;
            color: #ffffff;
        }

        .tbl-btn-reject {
            background: #fff5f5;
            color: var(--danger);
            border-color: #fecaca;
        }

        .tbl-btn-reject:hover {
            background: var(--danger);
            color: #ffffff;
        }

        .tbl-btn-invoice {
            background: #f1f5f9;
            color: var(--slate-700);
            border-color: var(--slate-200);
        }

        .tbl-btn-invoice:hover {
            background: var(--slate-800);
            color: #ffffff;
            border-color: var(--slate-800);
        }

        .tbl-btn-view {
            background: #eff6ff;
            color: var(--primary);
            border-color: #bfdbfe;
        }

        .tbl-btn-view:hover {
            background: var(--primary);
            color: #ffffff;
        }

        /* EMPTY STATE */
        .empty-state {
            padding: 60px 20px;
            text-align: center;
        }

        .empty-state-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: var(--slate-100);
            color: var(--slate-400);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 16px auto;
        }

        .empty-state h3 {
            font-size: 18px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 6px 0;
        }

        .empty-state p {
            font-size: 14px;
            color: var(--slate-500);
            margin: 0 0 16px 0;
        }

        /* PAGINATION */
        .table-footer {
            padding: 16px 20px;
            border-top: 1px solid var(--slate-200);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            background: #ffffff;
        }

        .pagination-info {
            font-size: 13px;
            color: var(--slate-500);
            font-weight: 600;
        }

        .pagination-links {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .page-link-btn {
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: 1px solid var(--slate-200);
            background: #ffffff;
            color: var(--slate-700);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .page-link-btn:hover {
            background: var(--slate-50);
            border-color: var(--slate-300);
            color: var(--dark);
        }

        .page-link-btn.active {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
        }

        /* =========================================================
           MODALS (CONFIRM, REFUND, DETAILS, INVOICE)
           ========================================================= */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.65);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            padding: 20px;
            overflow-y: auto;
        }

        .modal-card {
            background: #ffffff;
            border-radius: var(--radius-xl);
            width: 100%;
            max-width: 520px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.2);
            border: 1px solid var(--slate-200);
            animation: modalPopup 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            margin: auto;
            overflow: hidden;
        }

        @keyframes modalPopup {
            from { opacity: 0; transform: scale(0.94) translateY(12px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-header {
            padding: 24px 28px 16px 28px;
            border-bottom: 1px solid var(--slate-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-close-icon {
            background: none;
            border: none;
            color: var(--slate-400);
            font-size: 20px;
            cursor: pointer;
            padding: 4px;
            transition: color 0.15s;
        }

        .modal-close-icon:hover {
            color: var(--dark);
        }

        .modal-body {
            padding: 24px 28px;
        }

        .form-row-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .field-group {
            margin-bottom: 18px;
        }

        .field-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--slate-600);
        }

        .field-input, .field-select, .field-textarea {
            width: 100%;
            height: 46px;
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 0 14px;
            font-family: inherit;
            font-size: 14px;
            color: var(--dark);
            background: var(--slate-50);
            box-sizing: border-box;
            outline: none;
            transition: all 0.2s;
        }

        .field-input:focus, .field-select:focus, .field-textarea:focus {
            background: #ffffff;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .field-input[readonly] {
            background: var(--slate-100);
            color: var(--slate-600);
            cursor: not-allowed;
            font-weight: 700;
        }

        .field-textarea {
            height: 90px;
            padding: 12px 14px;
            resize: vertical;
        }

        .modal-footer {
            padding: 16px 28px 24px 28px;
            display: flex;
            gap: 12px;
            background: var(--slate-50);
            border-top: 1px solid var(--slate-100);
        }

        .btn-modal-cancel {
            flex: 1;
            height: 46px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            background: #ffffff;
            color: var(--slate-700);
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.15s;
        }

        .btn-modal-cancel:hover {
            background: var(--slate-100);
            color: var(--dark);
        }

        .btn-modal-submit {
            flex: 1.4;
            height: 46px;
            border-radius: var(--radius-md);
            border: none;
            background: var(--success);
            color: #ffffff;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
            transition: all 0.15s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-modal-submit:hover {
            background: #059669;
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.35);
        }

        .btn-modal-danger {
            background: var(--danger);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.25);
        }

        .btn-modal-danger:hover {
            background: #dc2626;
            box-shadow: 0 6px 16px rgba(239, 68, 68, 0.35);
        }

        /* =========================================================
           LUXURY INVOICE MODAL
           ========================================================= */
        .invoice-card {
            max-width: 860px;
            background: #ffffff;
            border-radius: var(--radius-xl);
            max-height: 92vh;
            overflow-y: auto;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
        }

        .inv-head-band {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            padding: 36px 40px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 20px;
        }

        .inv-brand-name {
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 6px;
        }

        .inv-brand-sub {
            color: #94a3b8;
            font-size: 13px;
            line-height: 1.5;
        }

        .inv-tag-title {
            text-align: right;
        }

        .inv-tag-title h2 {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: 1px;
            margin: 0;
            color: #38bdf8;
        }

        .inv-tag-title .inv-id-badge {
            font-size: 14px;
            color: #cbd5e1;
            font-weight: 700;
            margin-top: 4px;
        }

        .inv-content {
            padding: 36px 40px;
        }

        .inv-grid-cards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 28px;
        }

        .inv-info-card {
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 20px;
        }

        .inv-info-card h4 {
            margin: 0 0 12px 0;
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--dark);
        }

        .inv-line {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            padding: 6px 0;
            border-bottom: 1px dashed var(--slate-200);
        }

        .inv-line:last-child {
            border-bottom: none;
        }

        .inv-line .lbl { color: var(--slate-500); }
        .inv-line .val { font-weight: 700; color: var(--dark); }

        .inv-table {
            width: 100%;
            border-collapse: collapse;
            border-radius: var(--radius-md);
            overflow: hidden;
            border: 1px solid var(--slate-200);
            margin-bottom: 24px;
        }

        .inv-table th {
            background: #f1f5f9;
            color: var(--slate-700);
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 18px;
            border-bottom: 1px solid var(--slate-200);
        }

        .inv-table td {
            padding: 14px 18px;
            font-size: 13px;
            border-bottom: 1px solid var(--slate-100);
            color: var(--slate-800);
        }

        .inv-total-summary-wrap {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 24px;
        }

        .inv-summary-box {
            width: 320px;
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 18px 20px;
        }

        .inv-summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            padding: 6px 0;
            color: var(--slate-600);
        }

        .inv-summary-row.grand-total {
            border-top: 2px dashed var(--slate-300);
            margin-top: 10px;
            padding-top: 12px;
            font-size: 18px;
            font-weight: 800;
            color: var(--dark);
        }

        .inv-footer-note {
            background: #f8fafc;
            border-radius: var(--radius-md);
            padding: 20px;
            border: 1px solid var(--slate-200);
            text-align: center;
            font-size: 13px;
            color: var(--slate-500);
        }

        .inv-footer-actions {
            padding: 20px 40px;
            background: #ffffff;
            border-top: 1px solid var(--slate-200);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        /* PRINT STYLES */
        @media print {
            body * { visibility: hidden !important; }
            #invoicePrint, #invoicePrint * { visibility: visible !important; }
            #invoicePrint {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                box-shadow: none !important;
                border: none !important;
            }
            .inv-footer-actions, .modal-close-icon { display: none !important; }
        }

        /* RESPONSIVE BREAKPOINTS */
        @media (max-width: 1024px) {
            .page-container { padding: 18px; }
            .inv-head-band, .inv-content { padding: 22px; }
        }

        @media (max-width: 768px) {
            .page-container { padding: 12px 4px; }
            .page-header-row { flex-direction: column; align-items: stretch; gap: 14px; }
            .header-title-area h1 { font-size: 20px; }
            .header-title-area p { font-size: 13px; }
            .header-actions { width: 100%; flex-direction: column; gap: 8px; }
            .btn-action-outline, .btn-action-solid { width: 100%; justify-content: center; }
            .controls-card { flex-direction: column; align-items: stretch; padding: 14px 12px; gap: 12px; }
            .filter-tabs-cluster { overflow-x: auto; width: 100%; flex-wrap: nowrap; -webkit-overflow-scrolling: touch; padding-bottom: 4px; }
            .filter-tab { white-space: nowrap; font-size: 12px; padding: 6px 12px; }
            .search-container { width: 100%; max-width: 100%; }
            .search-form-wrap { max-width: 100%; }
            .inv-modal-box { max-width: 100% !important; border-radius: 16px !important; margin: auto !important; }
            .inv-head-band, .inv-content { padding: 16px 14px; }
            .inv-brand h2 { font-size: 18px; }
            .inv-grid-cards { grid-template-columns: 1fr; }
            .form-row-grid { grid-template-columns: 1fr; }
            .inv-summary-box { width: 100%; }
            .inv-footer-actions { flex-direction: column; gap: 8px; }
            .inv-footer-actions button, .inv-footer-actions a { width: 100%; justify-content: center; }
            .table-card { border-radius: 14px; }
            .bookings-table th, .bookings-table td { padding: 12px 10px; font-size: 13px; }
            .tbl-actions-flex { flex-wrap: wrap; gap: 4px; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'header.php'; ?>

<div class="main">
    <div class="page-container">

        <!-- ==========================================
             PAGE HEADER ROW
             ========================================== -->
        <div class="page-header-row">
            <div class="header-title-area">
                <h1>
                    <i class="fa-solid fa-calendar-check" style="color: var(--primary);"></i>
                    Resort Reservations
                </h1>
                <p>Manage, verify, and audit all beach resort guest bookings in real-time</p>
            </div>
            <div class="header-actions">
                <a href="?export=csv<?php echo !empty($filter) ? '&filter=' . urlencode($filter) : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                   class="btn-cta btn-cta-secondary" title="Export currently filtered list to CSV">
                    <i class="fa-solid fa-file-csv" style="color: #059669;"></i>
                    Export CSV
                </a>
                <a href="add_booking.php" class="btn-cta btn-cta-primary">
                    <i class="fa-solid fa-plus"></i>
                    Add Booking
                </a>
            </div>
        </div>

        <!-- ==========================================
             TOAST NOTIFICATION ALERTS
             ========================================== -->
        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] === 'approved'): ?>
                <div class="toast-banner success">
                    <div><i class="fa-solid fa-circle-check"></i> Booking has been approved and confirmation recorded successfully!</div>
                    <a href="bookings.php" style="color: inherit; text-decoration: none;"><i class="fa-solid fa-xmark"></i></a>
                </div>
            <?php elseif ($_GET['msg'] === 'cancelled'): ?>
                <div class="toast-banner danger">
                    <div><i class="fa-solid fa-circle-xmark"></i> Booking reservation has been marked as cancelled.</div>
                    <a href="bookings.php" style="color: inherit; text-decoration: none;"><i class="fa-solid fa-xmark"></i></a>
                </div>
            <?php elseif ($_GET['msg'] === 'refunded'): ?>
                <div class="toast-banner success">
                    <div><i class="fa-solid fa-rotate-left"></i> Refund details recorded and refund SMS dispatched to guest.</div>
                    <a href="bookings.php" style="color: inherit; text-decoration: none;"><i class="fa-solid fa-xmark"></i></a>
                </div>
            <?php elseif ($_GET['msg'] === 'payment_recorded'): ?>
                <div class="toast-banner success">
                    <div><i class="fa-solid fa-circle-check"></i> Payment recorded successfully and receipt SMS dispatched to customer.</div>
                    <a href="bookings.php" style="color: inherit; text-decoration: none;"><i class="fa-solid fa-xmark"></i></a>
                </div>
            <?php elseif ($_GET['msg'] === 'created'): ?>
                <div class="toast-banner success">
                    <div><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($_SESSION['success_msg'] ?? 'New reservation created and recorded successfully!'); unset($_SESSION['success_msg']); ?></div>
                    <a href="bookings.php" style="color: inherit; text-decoration: none;"><i class="fa-solid fa-xmark"></i></a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- ==========================================
             KPI SUMMARY CARDS
             ========================================== -->
        <div class="kpi-grid">
            <!-- Total Bookings -->
            <div class="kpi-card">
                <div class="kpi-icon icon-blue">
                    <i class="fa-solid fa-hotel"></i>
                </div>
                <div class="kpi-info">
                    <div class="kpi-label">Total Reservations</div>
                    <div class="kpi-value"><?php echo number_format($stats['total_count']); ?></div>
                    <div class="kpi-sub">All-time booking records</div>
                </div>
            </div>

            <!-- Pending Approvals -->
            <div class="kpi-card">
                <div class="kpi-icon icon-amber">
                    <i class="fa-solid fa-clock"></i>
                </div>
                <div class="kpi-info">
                    <div class="kpi-label">
                        Pending Inquiries
                        <?php if ($stats['pending_count'] > 0): ?>
                            <span class="pulse-dot" title="Requires attention"></span>
                        <?php endif; ?>
                    </div>
                    <div class="kpi-value"><?php echo number_format($stats['pending_count']); ?></div>
                    <div class="kpi-sub">Awaiting confirmation</div>
                </div>
            </div>

            <!-- Confirmed Stays -->
            <div class="kpi-card">
                <div class="kpi-icon icon-emerald">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div class="kpi-info">
                    <div class="kpi-label">Confirmed Stays</div>
                    <div class="kpi-value"><?php echo number_format($stats['confirmed_count']); ?></div>
                    <div class="kpi-sub">Active & Verified guests</div>
                </div>
            </div>

            <!-- Advance Collected -->
            <div class="kpi-card">
                <div class="kpi-icon icon-purple">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div class="kpi-info">
                    <div class="kpi-label">Advance Collected</div>
                    <div class="kpi-value">৳<?php echo number_format($stats['total_advance_collected']); ?></div>
                    <div class="kpi-sub">Due: ৳<?php echo number_format($stats['total_outstanding_due']); ?></div>
                </div>
            </div>

            <!-- Cancelled / Refunded -->
            <div class="kpi-card">
                <div class="kpi-icon icon-rose">
                    <i class="fa-solid fa-ban"></i>
                </div>
                <div class="kpi-info">
                    <div class="kpi-label">Cancelled / Refunded</div>
                    <div class="kpi-value"><?php echo number_format($stats['cancelled_count']); ?></div>
                    <div class="kpi-sub">Void or reimbursed</div>
                </div>
            </div>
        </div>

        <!-- ==========================================
             CONTROLS: FILTER TABS & SEARCH
             ========================================== -->
        <div class="controls-card">
            <div class="filter-tabs">
                <a href="?filter=all<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                   class="filter-tab <?php echo ($filter === 'all') ? 'active' : ''; ?>">
                    All <span class="tab-count"><?php echo number_format($stats['total_count']); ?></span>
                </a>
                <a href="?filter=pending<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                   class="filter-tab <?php echo ($filter === 'pending') ? 'active' : ''; ?>">
                    Pending <span class="tab-count"><?php echo number_format($stats['pending_count']); ?></span>
                </a>
                <a href="?filter=confirmed<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                   class="filter-tab <?php echo ($filter === 'confirmed') ? 'active' : ''; ?>">
                    Confirmed <span class="tab-count"><?php echo number_format($stats['confirmed_count']); ?></span>
                </a>
                <a href="?filter=cancelled<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                   class="filter-tab <?php echo ($filter === 'cancelled') ? 'active' : ''; ?>">
                    Cancelled
                </a>
                <a href="?filter=refunded<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                   class="filter-tab <?php echo ($filter === 'refunded') ? 'active' : ''; ?>">
                    Refunded
                </a>
                <a href="?filter=today<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                   class="filter-tab <?php echo ($filter === 'today') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-calendar-day"></i> Today
                </a>
                <a href="?filter=month<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                   class="filter-tab <?php echo ($filter === 'month') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-calendar"></i> This Month
                </a>
            </div>

            <div class="search-container">
                <form method="GET" class="search-form-wrap">
                    <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                    <input type="text" 
                           name="search" 
                           placeholder="Search guest name, phone, or #ID..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" title="Search Bookings">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>

                <?php if (!empty($search) || $filter !== 'all'): ?>
                    <a href="bookings.php" class="clear-search-btn" title="Reset all active filters">
                        <i class="fa-solid fa-xmark"></i> Clear
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- ==========================================
             BOOKINGS DATA TABLE
             ========================================== -->
        <div class="table-card">
            <div class="table-responsive">
                <table class="bookings-table">
                    <thead>
                        <tr>
                            <th>#Booking</th>
                            <th>Guest Info</th>
                            <th>Stay Schedule</th>
                            <th>Rooms Reserved</th>
                            <th>Financials</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bookings)): ?>
                            <?php foreach ($bookings as $row): 
                                $bId = (int)$row['id'];
                                $isToday = (date('Y-m-d', strtotime($row['created_at'])) === date('Y-m-d'));
                                $nights = max(1, round((strtotime($row['checkout']) - strtotime($row['checkin'])) / 86400));
                                $cleanPhone = preg_replace('/[^0-9]/', '', $row['phone']);
                                $waPhone = (substr($cleanPhone, 0, 2) === '88') ? $cleanPhone : '88' . $cleanPhone;
                                $assignedRooms = $roomsByBooking[$bId] ?? [];
                                
                                // WhatsApp prefilled message
                                $waMsg = rawurlencode("Hello " . $row['name'] . ", greetings from Beach Bindhu Resort, Saintmartin! Regarding your Booking #" . $row['id'] . " (Check-in: " . date('d M Y', strtotime($row['checkin'])) . ").");
                            ?>
                            <tr>
                                <!-- #Booking ID & Date -->
                                <td>
                                    <div class="booking-id-tag">
                                        #<?php echo $row['id']; ?>
                                        <?php if ($isToday): ?>
                                            <span class="new-tag">NEW</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="booking-time-sub" title="<?php echo $row['created_at']; ?>">
                                        <i class="fa-regular fa-clock"></i>
                                        <?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?>
                                    </div>
                                </td>

                                <!-- Guest Info & Quick Chat -->
                                <td>
                                    <div class="guest-name"><?php echo htmlspecialchars($row['name']); ?></div>
                                    <div class="guest-contact-actions">
                                        <a href="https://wa.me/<?php echo $waPhone; ?>?text=<?php echo $waMsg; ?>" 
                                           target="_blank" 
                                           class="contact-btn btn-whatsapp" 
                                           title="Chat on WhatsApp">
                                            <i class="fa-brands fa-whatsapp"></i> <?php echo htmlspecialchars($row['phone']); ?>
                                        </a>
                                        <a href="tel:<?php echo htmlspecialchars($row['phone']); ?>" 
                                           class="contact-btn btn-phone" 
                                           title="Direct Phone Call">
                                            <i class="fa-solid fa-phone"></i>
                                        </a>
                                    </div>
                                </td>

                                <!-- Stay Schedule -->
                                <td>
                                    <div class="stay-schedule">
                                        <div class="stay-dates">
                                            <span><?php echo date('d M', strtotime($row['checkin'])); ?></span>
                                            <i class="fa-solid fa-arrow-right" style="font-size: 10px; color: var(--slate-400);"></i>
                                            <span><?php echo date('d M Y', strtotime($row['checkout'])); ?></span>
                                        </div>
                                        <div class="stay-pills">
                                            <span class="pill-nights"><?php echo $nights; ?> <?php echo $nights > 1 ? 'Nights' : 'Night'; ?></span>
                                            <span class="pill-guests"><i class="fa-solid fa-user-group"></i> <?php echo (int)$row['guests']; ?></span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Rooms Reserved -->
                                <td>
                                    <div class="rooms-cell-box">
                                        <?php if (!empty($assignedRooms)): ?>
                                            <?php foreach ($assignedRooms as $rm): ?>
                                                <div class="room-pill">
                                                    <span class="room-pill-name" title="<?php echo htmlspecialchars($rm['name']); ?>">
                                                        <?php echo htmlspecialchars($rm['name']); ?>
                                                    </span>
                                                    <span class="room-pill-price">
                                                        ৳<?php echo number_format($rm['price']); ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php elseif (!empty($row['rooms'])): ?>
                                            <div class="room-pill">
                                                <span class="room-pill-name"><?php echo htmlspecialchars($row['rooms']); ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--slate-400); font-size: 12px; font-style: italic;">
                                                Standard Accommodation
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Financials -->
                                <td>
                                    <div class="finance-cell">
                                        <div class="finance-total">৳<?php echo number_format($row['total']); ?></div>
                                        <div class="finance-meta">
                                            <?php if ($row['status'] === 'confirmed' || $row['status'] === 'refunded'): ?>
                                                <?php if ($row['advance'] > 0): ?>
                                                    <span style="color: var(--slate-600);">Paid: <strong>৳<?php echo number_format($row['advance']); ?></strong></span>
                                                <?php endif; ?>

                                                <?php if ($row['due'] > 0): ?>
                                                    <span class="badge-due-warning">Due: ৳<?php echo number_format($row['due']); ?></span>
                                                <?php else: ?>
                                                    <span class="badge-fully-paid"><i class="fa-solid fa-check"></i> Fully Paid</span>
                                                <?php endif; ?>

                                                <?php if (!empty($row['payment_method'])): ?>
                                                    <span style="color: var(--slate-500);"><i class="fa-regular fa-credit-card"></i> <?php echo htmlspecialchars($row['payment_method']); ?></span>
                                                <?php endif; ?>
                                            <?php elseif ($row['status'] === 'pending'): ?>
                                                <span style="color: var(--slate-500);">Unpaid Inquiry</span>
                                            <?php endif; ?>

                                            <?php if ($row['refund_amount'] > 0): ?>
                                                <span class="badge-refund-tag">Refunded: ৳<?php echo number_format($row['refund_amount']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- Status -->
                                <td>
                                    <span class="status-badge <?php echo htmlspecialchars($row['status']); ?>">
                                        <?php if ($row['status'] === 'pending'): ?>
                                            <i class="fa-solid fa-hourglass-half"></i> Pending
                                        <?php elseif ($row['status'] === 'confirmed'): ?>
                                            <i class="fa-solid fa-circle-check"></i> Confirmed
                                        <?php elseif ($row['status'] === 'cancelled'): ?>
                                            <i class="fa-solid fa-ban"></i> Cancelled
                                        <?php elseif ($row['status'] === 'refunded'): ?>
                                            <i class="fa-solid fa-rotate-left"></i> Refunded
                                        <?php else: ?>
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        <?php endif; ?>
                                    </span>

                                    <?php if (!empty($row['confirmed_by'])): ?>
                                        <div class="confirmed-by-tag" title="Verified by <?php echo htmlspecialchars($row['confirmed_by']); ?>">
                                            <i class="fa-solid fa-user-shield"></i> <?php echo htmlspecialchars(explode('@', $row['confirmed_by'])[0]); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Action Buttons -->
                                <td style="text-align: right;">
                                    <div class="actions-group" style="justify-content: flex-end;">
                                        <!-- If Pending: Confirm or Reject -->
                                        <?php if ($row['status'] === 'pending'): ?>
                                            <button type="button" 
                                                    class="tbl-btn tbl-btn-approve openConfirmModal"
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                                    data-phone="<?php echo htmlspecialchars($row['phone']); ?>"
                                                    data-total="<?php echo $row['total']; ?>">
                                                <i class="fa-solid fa-check"></i> Confirm
                                            </button>
                                            <a href="?reject=<?php echo $row['id']; ?>" 
                                               class="tbl-btn tbl-btn-reject" 
                                               onclick="return confirm('Are you sure you want to cancel booking #<?php echo $row['id']; ?>?');"
                                               title="Reject Booking">
                                                <i class="fa-solid fa-xmark"></i>
                                            </a>
                                        <?php elseif ($row['status'] === 'confirmed'): ?>
                                            <?php if ((float)($row['due'] ?? 0) > 0): ?>
                                                <button type="button" 
                                                        class="tbl-btn tbl-btn-payment openPaymentModal"
                                                        data-id="<?php echo $row['id']; ?>"
                                                        data-booking-id="<?php echo htmlspecialchars($row['booking_id'] ?: $row['id']); ?>"
                                                        data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                                        data-phone="<?php echo htmlspecialchars($row['phone']); ?>"
                                                        data-total="<?php echo $row['total']; ?>"
                                                        data-advance="<?php echo $row['advance']; ?>"
                                                        data-due="<?php echo $row['due']; ?>"
                                                        title="Collect / Record Due Payment">
                                                    <i class="fa-solid fa-money-bill-wave"></i> Due Pay
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" 
                                                    class="tbl-btn tbl-btn-refund openRefundModal"
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-total="<?php echo $row['total']; ?>"
                                                    data-paid="<?php echo $row['advance']; ?>"
                                                    title="Issue Customer Refund">
                                                <i class="fa-solid fa-rotate-left"></i> Refund
                                            </button>
                                            <a href="?reject=<?php echo $row['id']; ?>" 
                                               class="tbl-btn tbl-btn-reject" 
                                               onclick="return confirm('Are you sure you want to cancel confirmed booking #<?php echo $row['id']; ?>?');"
                                               title="Cancel Reservation">
                                                <i class="fa-solid fa-xmark"></i>
                                            </a>
                                        <?php endif; ?>

                                        <!-- Invoice Button -->
                                        <button type="button" 
                                                class="tbl-btn tbl-btn-invoice" 
                                                onclick='openInvoice(
                                                    <?php echo json_encode($row["id"]); ?>,
                                                    <?php echo json_encode($row["name"]); ?>,
                                                    <?php echo json_encode($row["phone"]); ?>,
                                                    <?php echo json_encode($row["guests"]); ?>,
                                                    <?php echo json_encode($row["checkin"]); ?>,
                                                    <?php echo json_encode($row["checkout"]); ?>,
                                                    <?php echo json_encode($row["total"]); ?>,
                                                    <?php echo json_encode($row["status"]); ?>,
                                                    <?php echo json_encode($row["subtotal"] ?? $row["total"]); ?>,
                                                    <?php echo json_encode($row["resort_discount"] ?? 0); ?>,
                                                    <?php echo json_encode($row["coupon_code"] ?? ""); ?>,
                                                    <?php echo json_encode($row["coupon_discount"] ?? 0); ?>,
                                                    <?php echo json_encode($row["tax_amount"] ?? 0); ?>,
                                                    <?php echo json_encode($row["advance"] ?? 0); ?>,
                                                    <?php echo json_encode($row["due"] ?? 0); ?>,
                                                    <?php echo json_encode($row["payment_method"] ?? ""); ?>,
                                                    <?php echo json_encode($assignedRooms); ?>
                                                )'
                                                title="View & Download Invoice">
                                            <i class="fa-solid fa-file-invoice"></i> Invoice
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <div class="empty-state-icon">
                                            <i class="fa-solid fa-calendar-xmark"></i>
                                        </div>
                                        <h3>No Bookings Found</h3>
                                        <p>There are no reservations matching your current search query or filter criteria.</p>
                                        <?php if (!empty($search) || $filter !== 'all'): ?>
                                            <a href="bookings.php" class="btn-cta btn-cta-secondary" style="margin: 0 auto;">
                                                <i class="fa-solid fa-rotate"></i> Reset Filters
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- ==========================================
                 PAGINATION BAR
                 ========================================== -->
            <?php if ($totalRows > 0): ?>
                <div class="table-footer">
                    <div class="pagination-info">
                        Showing <strong><?php echo min($totalRows, $offset + 1); ?></strong> to 
                        <strong><?php echo min($totalRows, $offset + $limit); ?></strong> of 
                        <strong><?php echo number_format($totalRows); ?></strong> bookings
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <div class="pagination-links">
                            <!-- Prev -->
                            <?php if ($page > 1): ?>
                                <a href="?filter=<?php echo urlencode($filter); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo ($page - 1); ?>" 
                                   class="page-link-btn" title="Previous Page">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </a>
                            <?php endif; ?>

                            <!-- Page Numbers -->
                            <?php 
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            for ($i = $startPage; $i <= $endPage; $i++): 
                            ?>
                                <a href="?filter=<?php echo urlencode($filter); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>" 
                                   class="page-link-btn <?php echo ($page == $i) ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>

                            <!-- Next -->
                            <?php if ($page < $totalPages): ?>
                                <a href="?filter=<?php echo urlencode($filter); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo ($page + 1); ?>" 
                                   class="page-link-btn" title="Next Page">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- ==========================================
     CONFIRM BOOKING MODAL
     ========================================== -->
<div class="modal-overlay" id="confirmModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fa-solid fa-circle-check" style="color: var(--success);"></i>
                Confirm Booking Reservation
            </h3>
            <button type="button" class="modal-close-icon" id="closeConfirmModalBtn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="confirm_booking.php">
            <input type="hidden" name="booking_id" id="modalBookingId">

            <div class="modal-body">
                <div style="background: var(--slate-50); border: 1px solid var(--slate-200); border-radius: var(--radius-md); padding: 12px 16px; margin-bottom: 18px;">
                    <div style="font-size: 11px; text-transform: uppercase; font-weight: 800; color: var(--slate-500); margin-bottom: 2px;">Guest Information</div>
                    <div id="modalGuestSummary" style="font-size: 14px; font-weight: 700; color: var(--dark);">Customer Name</div>
                </div>

                <div class="form-row-grid">
                    <div class="field-group">
                        <label>Total Bill (BDT)</label>
                        <input type="text" id="modalTotalAmount" readonly class="field-input">
                    </div>
                    <div class="field-group">
                        <label>Advance Received (BDT)</label>
                        <input type="number" name="advance" id="modalAdvanceInput" value="0" min="0" step="any" required class="field-input">
                    </div>
                </div>

                <div class="form-row-grid">
                    <div class="field-group">
                        <label>Special Discount (BDT)</label>
                        <input type="number" name="discount" id="modalDiscountInput" value="0" min="0" step="any" class="field-input">
                    </div>
                    <div class="field-group">
                        <label>Remaining Due (BDT)</label>
                        <input type="text" name="due" id="modalDueInput" readonly class="field-input" style="font-weight: 800; color: #d97706;">
                    </div>
                </div>

                <div class="field-group">
                    <label>Payment Method</label>
                    <select name="payment_method" id="modalPaymentMethod" class="field-select">
                        <option value="bKash">bKash (Personal / Merchant)</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Rocket">Rocket</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Cash">Cash At Front Desk</option>
                        <option value="Card">Credit / Debit Card</option>
                        <option value="Other">Other Gateway</option>
                    </select>
                </div>

                <div class="field-group" style="margin-bottom: 0;">
                    <label>Internal Note / Remarks</label>
                    <input type="text" name="note" id="modalNoteInput" placeholder="e.g. TrxID, room preference, arrival note..." class="field-input">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-modal-cancel" id="cancelConfirmModalBtn">Cancel</button>
                <button type="submit" class="btn-modal-submit">
                    <i class="fa-solid fa-check"></i>
                    Confirm & Send SMS
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     REFUND BOOKING MODAL
     ========================================== -->
<div class="modal-overlay" id="refundModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fa-solid fa-rotate-left" style="color: var(--purple);"></i>
                Process Customer Refund
            </h3>
            <button type="button" class="modal-close-icon" id="closeRefundModalBtn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="refund_booking.php">
            <input type="hidden" name="booking_id" id="refundBookingId">

            <div class="modal-body">
                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: var(--radius-md); padding: 12px 16px; margin-bottom: 18px; font-size: 13px; color: #92400e;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    Issuing a refund will update this reservation's status to <strong>Refunded</strong> and record the financial reimbursement.
                </div>

                <div class="field-group">
                    <label>Refund Amount (BDT)</label>
                    <input type="number" name="refund_amount" id="refundAmountInput" step="0.01" min="0" required class="field-input">
                </div>

                <div class="field-group" style="margin-bottom: 0;">
                    <label>Refund Reason / Audit Note</label>
                    <textarea name="refund_note" id="refundNoteInput" placeholder="State reason for customer refund, gateway reference, cancellation policy compliance..." required class="field-textarea"></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-modal-cancel" id="cancelRefundModalBtn">Cancel</button>
                <button type="submit" class="btn-modal-submit btn-modal-danger">
                    <i class="fa-solid fa-rotate-left"></i>
                    Record Refund
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     COLLECT DUE PAYMENT MODAL
     ========================================== -->
<div class="modal-overlay" id="paymentModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fa-solid fa-money-bill-wave" style="color: var(--success);"></i>
                Record Due Payment
            </h3>
            <button type="button" class="modal-close-icon" id="closePaymentModalBtn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="pay_due.php">
            <input type="hidden" name="booking_id" id="paymentBookingId">

            <div class="modal-body">
                <div style="background: var(--slate-50); border: 1px solid var(--slate-200); border-radius: var(--radius-md); padding: 12px 16px; margin-bottom: 18px;">
                    <div style="font-size: 11px; text-transform: uppercase; font-weight: 800; color: var(--slate-500); margin-bottom: 2px;">Guest Particulars</div>
                    <div id="paymentGuestSummary" style="font-size: 14px; font-weight: 700; color: var(--dark);">Customer Name</div>
                </div>

                <div class="form-row-grid">
                    <div class="field-group">
                        <label>Total Bill (BDT)</label>
                        <input type="text" id="paymentTotalAmount" readonly class="field-input">
                    </div>
                    <div class="field-group">
                        <label>Advance Paid So Far (BDT)</label>
                        <input type="text" id="paymentAdvanceSoFar" readonly class="field-input">
                    </div>
                </div>

                <div class="form-row-grid">
                    <div class="field-group">
                        <label>Outstanding Due (BDT)</label>
                        <input type="text" id="paymentOutstandingDue" readonly class="field-input" style="font-weight: 800; color: #dc2626;">
                    </div>
                    <div class="field-group">
                        <label>Payment Received Now (BDT) *</label>
                        <input type="number" name="payment_amount" id="paymentAmountInput" step="any" min="1" required class="field-input" style="font-weight: 800; color: #059669;">
                    </div>
                </div>

                <div class="field-group">
                    <label>Payment Channel</label>
                    <select name="payment_method" id="paymentMethodSelect" class="field-select">
                        <option value="bKash">bKash (Personal / Merchant)</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Rocket">Rocket</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Cash">Cash At Front Desk</option>
                        <option value="Card">Credit / Debit Card</option>
                        <option value="Other">Other Gateway</option>
                    </select>
                </div>

                <div class="field-group" style="margin-bottom: 0;">
                    <label>Transaction ID / Audit Note</label>
                    <input type="text" name="payment_note" id="paymentNoteInput" placeholder="e.g. TrxID 9K28FD, front desk cash receipt..." class="field-input">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-modal-cancel" id="cancelPaymentModalBtn">Cancel</button>
                <button type="submit" class="btn-modal-submit" style="background:#059669;">
                    <i class="fa-solid fa-check"></i>
                    Save Payment &amp; Send SMS
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     LUXURY PRINTABLE INVOICE MODAL
     ========================================== -->
<div class="modal-overlay" id="invoiceModal">
    <div class="modal-card invoice-card" id="invoicePrint">
        <!-- TOP BRAND HEADER -->
        <div class="inv-head-band">
            <div>
                <div class="inv-brand-name">
                    <i class="fa-solid fa-umbrella-beach"></i>
                    Beach Bindhu Resort
                </div>
                <div class="inv-brand-sub">
                    Saintmartin Island, Cox's Bazar, Bangladesh<br>
                    Premium Eco-Friendly Sea View Sanctuary<br>
                    Hotline: +880 1850-211813 | info@bondhutravel.com
                </div>
            </div>
            <div class="inv-tag-title">
                <h2>INVOICE</h2>
                <div class="inv-id-badge">Invoice #<span id="inv_id"></span></div>
            </div>
        </div>

        <!-- INVOICE CONTENT -->
        <div class="inv-content">
            <div class="inv-grid-cards">
                <!-- Guest Details -->
                <div class="inv-info-card">
                    <h4><i class="fa-solid fa-user"></i> Guest Particulars</h4>
                    <div class="inv-line">
                        <span class="lbl">Guest Name:</span>
                        <span class="val" id="inv_name">—</span>
                    </div>
                    <div class="inv-line">
                        <span class="lbl">Phone Contact:</span>
                        <span class="val" id="inv_phone">—</span>
                    </div>
                    <div class="inv-line">
                        <span class="lbl">Party Size:</span>
                        <span class="val"><span id="inv_guests">1</span> Guests</span>
                    </div>
                </div>

                <!-- Stay Details -->
                <div class="inv-info-card">
                    <h4><i class="fa-solid fa-calendar-check"></i> Stay Information</h4>
                    <div class="inv-line">
                        <span class="lbl">Check-In:</span>
                        <span class="val" id="inv_checkin">—</span>
                    </div>
                    <div class="inv-line">
                        <span class="lbl">Check-Out:</span>
                        <span class="val" id="inv_checkout">—</span>
                    </div>
                    <div class="inv-line">
                        <span class="lbl">Booking Status:</span>
                        <span class="val" id="inv_status" style="text-transform: capitalize; color: var(--primary);">Confirmed</span>
                    </div>
                </div>
            </div>

            <!-- RESERVED ROOMS / CHARGES TABLE -->
            <table class="inv-table">
                <thead>
                    <tr>
                        <th>Item Description</th>
                        <th style="text-align: right;">Amount (BDT)</th>
                    </tr>
                </thead>
                <tbody id="inv_rooms_tbody">
                    <!-- Dynamically populated -->
                    <tr>
                        <td>Resort Stay Accommodations</td>
                        <td style="text-align: right;">৳<span id="inv_table_subtotal">0</span></td>
                    </tr>
                </tbody>
            </table>

            <!-- SUMMARY LEDGER -->
            <div class="inv-total-summary-wrap">
                <div class="inv-summary-box">
                    <div class="inv-summary-row">
                        <span>Room Subtotal:</span>
                        <strong>৳<span id="inv_sub">0</span></strong>
                    </div>

                    <div class="inv-summary-row" id="inv_resort_discount_row">
                        <span>Resort Discount:</span>
                        <strong style="color: var(--danger);">-৳<span id="inv_resort_discount">0</span></strong>
                    </div>

                    <div class="inv-summary-row" id="inv_coupon_discount_row">
                        <span>Coupon Discount (<span id="inv_coupon_code">N/A</span>):</span>
                        <strong style="color: var(--danger);">-৳<span id="inv_coupon_discount">0</span></strong>
                    </div>

                    <div class="inv-summary-row" id="inv_tax_row">
                        <span>Service Tax:</span>
                        <strong>+৳<span id="inv_tax">0</span></strong>
                    </div>

                    <div class="inv-summary-row grand-total">
                        <span>Total Payable:</span>
                        <span style="color: var(--primary);">৳<span id="inv_total_bill">0</span></span>
                    </div>

                    <div class="inv-summary-row" id="inv_advance_row" style="margin-top: 8px; border-top: 1px solid var(--slate-200); padding-top: 8px;">
                        <span>Advance Paid:</span>
                        <strong style="color: var(--success);">৳<span id="inv_advance_paid">0</span></strong>
                    </div>

                    <div class="inv-summary-row" id="inv_due_row">
                        <span>Balance Due:</span>
                        <strong style="color: #d97706;">৳<span id="inv_due_balance">0</span></strong>
                    </div>
                </div>
            </div>

            <!-- GUEST MESSAGE FOOTER -->
            <div class="inv-footer-note">
                <div style="font-weight: 800; font-size: 15px; color: var(--dark); margin-bottom: 4px;">
                    Thank You For Choosing Beach Bindhu Resort
                </div>
                <div>We wish you a wonderful and rejuvenating stay on Saintmartin Island. For front desk assistance, room service, or tour queries, contact our front reception anytime.</div>
            </div>
        </div>

        <!-- FOOTER ACTIONS -->
        <div class="inv-footer-actions">
            <button type="button" class="btn-cta btn-cta-secondary" onclick="closeInvoice()">
                <i class="fa-solid fa-xmark"></i> Close
            </button>
            <button type="button" class="btn-cta btn-cta-primary" onclick="downloadInvoice()">
                <i class="fa-solid fa-print"></i> Print / Download PDF
            </button>
        </div>
    </div>
</div>

<!-- ==========================================
     FRONTEND JAVASCRIPT CONTROLLERS
     ========================================== -->
<script>
// SIDEBAR COLLAPSE TOGGLE
const toggleBtn = document.getElementById('toggle-btn');
const sidebar = document.getElementById('sidebar');
const topbar = document.querySelector('.topbar');
const main = document.querySelector('.main');

if (toggleBtn) {
    toggleBtn.onclick = function() {
        sidebar.classList.toggle('close');
        if (topbar) topbar.classList.toggle('expand');
        if (main) main.classList.toggle('expand');
    };
}

/* =========================================================
   CONFIRM BOOKING MODAL CONTROLLER
   ========================================================= */
const confirmModal = document.getElementById('confirmModal');
const modalBookingId = document.getElementById('modalBookingId');
const modalGuestSummary = document.getElementById('modalGuestSummary');
const modalTotalAmount = document.getElementById('modalTotalAmount');
const modalAdvanceInput = document.getElementById('modalAdvanceInput');
const modalDiscountInput = document.getElementById('modalDiscountInput');
const modalDueInput = document.getElementById('modalDueInput');
const modalPaymentMethod = document.getElementById('modalPaymentMethod');
const modalNoteInput = document.getElementById('modalNoteInput');

function calculateDue() {
    const total = parseFloat(modalTotalAmount.value) || 0;
    const advance = parseFloat(modalAdvanceInput.value) || 0;
    const discount = parseFloat(modalDiscountInput.value) || 0;
    modalDueInput.value = Math.max(0, total - advance - discount).toFixed(2);
}

document.querySelectorAll('.openConfirmModal').forEach(btn => {
    btn.onclick = () => {
        confirmModal.style.display = 'flex';
        const id = btn.dataset.id;
        const total = parseFloat(btn.dataset.total) || 0;
        const name = btn.dataset.name || 'Customer';
        const phone = btn.dataset.phone || '';

        modalBookingId.value = id;
        modalGuestSummary.innerText = name + ' (' + phone + ') — Booking #' + id;
        modalTotalAmount.value = total.toFixed(2);
        modalAdvanceInput.value = '0';
        modalDiscountInput.value = '0';
        modalDueInput.value = total.toFixed(2);
        modalPaymentMethod.value = 'bKash';
        modalNoteInput.value = '';
        modalAdvanceInput.focus();
    };
});

modalAdvanceInput.addEventListener('input', calculateDue);
modalDiscountInput.addEventListener('input', calculateDue);

document.getElementById('closeConfirmModalBtn').onclick = () => confirmModal.style.display = 'none';
document.getElementById('cancelConfirmModalBtn').onclick = () => confirmModal.style.display = 'none';

/* =========================================================
   REFUND BOOKING MODAL CONTROLLER
   ========================================================= */
const refundModal = document.getElementById('refundModal');
const refundBookingId = document.getElementById('refundBookingId');
const refundAmountInput = document.getElementById('refundAmountInput');
const refundNoteInput = document.getElementById('refundNoteInput');

document.querySelectorAll('.openRefundModal').forEach(btn => {
    btn.onclick = () => {
        refundModal.style.display = 'flex';
        refundBookingId.value = btn.dataset.id;
        refundAmountInput.value = btn.dataset.paid || btn.dataset.total || '0';
        refundNoteInput.value = '';
        refundAmountInput.focus();
    };
});

document.getElementById('closeRefundModalBtn').onclick = () => refundModal.style.display = 'none';
document.getElementById('cancelRefundModalBtn').onclick = () => refundModal.style.display = 'none';

/* =========================================================
   PAYMENT / DUE COLLECTION MODAL CONTROLLER
   ========================================================= */
const paymentModal = document.getElementById('paymentModal');
const paymentBookingId = document.getElementById('paymentBookingId');
const paymentGuestSummary = document.getElementById('paymentGuestSummary');
const paymentTotalAmount = document.getElementById('paymentTotalAmount');
const paymentAdvanceSoFar = document.getElementById('paymentAdvanceSoFar');
const paymentOutstandingDue = document.getElementById('paymentOutstandingDue');
const paymentAmountInput = document.getElementById('paymentAmountInput');
const paymentNoteInput = document.getElementById('paymentNoteInput');

document.querySelectorAll('.openPaymentModal').forEach(btn => {
    btn.onclick = () => {
        paymentModal.style.display = 'flex';
        const id = btn.dataset.id;
        const bookingId = btn.dataset.bookingId || id;
        const name = btn.dataset.name || 'Customer';
        const phone = btn.dataset.phone || '';
        const total = parseFloat(btn.dataset.total) || 0;
        const advance = parseFloat(btn.dataset.advance) || 0;
        const due = parseFloat(btn.dataset.due) || 0;

        paymentBookingId.value = id;
        paymentGuestSummary.innerText = name + ' (' + phone + ') — Booking #' + bookingId;
        paymentTotalAmount.value = total.toFixed(2);
        paymentAdvanceSoFar.value = advance.toFixed(2);
        paymentOutstandingDue.value = due.toFixed(2);
        paymentAmountInput.value = due > 0 ? due.toFixed(2) : '';
        paymentAmountInput.max = due > 0 ? due : '';
        paymentNoteInput.value = '';
        paymentAmountInput.focus();
    };
});

document.getElementById('closePaymentModalBtn').onclick = () => paymentModal.style.display = 'none';
document.getElementById('cancelPaymentModalBtn').onclick = () => paymentModal.style.display = 'none';

/* =========================================================
   LUXURY INVOICE MODAL CONTROLLER
   ========================================================= */
function openInvoice(
    id, name, phone, guests, checkin, checkout, total, status,
    subtotal, resort_discount, coupon_code, coupon_discount, tax_amount,
    advance, due, payment_method, rooms
) {
    const invModal = document.getElementById('invoiceModal');
    invModal.style.display = 'flex';

    document.getElementById('inv_id').innerText = id;
    document.getElementById('inv_name').innerText = name || 'Valued Guest';
    document.getElementById('inv_phone').innerText = phone || 'N/A';
    document.getElementById('inv_guests').innerText = guests || '1';
    document.getElementById('inv_checkin').innerText = checkin || 'N/A';
    document.getElementById('inv_checkout').innerText = checkout || 'N/A';
    document.getElementById('inv_status').innerText = status || 'Confirmed';

    // Rooms Breakdown Table
    const tbody = document.getElementById('inv_rooms_tbody');
    tbody.innerHTML = '';

    if (Array.isArray(rooms) && rooms.length > 0) {
        rooms.forEach(rm => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><strong>${rm.name}</strong> (Beachfront Sanctuary)</td>
                <td style="text-align: right; font-weight: 700;">৳${Number(rm.price).toLocaleString()}</td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>Resort Accommodation & Eco Facilities</td>
            <td style="text-align: right; font-weight: 700;">৳${Number(total).toLocaleString()}</td>
        `;
        tbody.appendChild(tr);
    }

    // Ledger Figures
    const sub = parseFloat(subtotal) || parseFloat(total) || 0;
    document.getElementById('inv_sub').innerText = Number(sub).toLocaleString();

    // Resort Discount
    const resDisc = parseFloat(resort_discount) || 0;
    const resDiscRow = document.getElementById('inv_resort_discount_row');
    document.getElementById('inv_resort_discount').innerText = Number(resDisc).toLocaleString();
    resDiscRow.style.display = (resDisc > 0) ? 'flex' : 'none';

    // Coupon Discount
    const coupDisc = parseFloat(coupon_discount) || 0;
    const coupDiscRow = document.getElementById('inv_coupon_discount_row');
    document.getElementById('inv_coupon_discount').innerText = Number(coupDisc).toLocaleString();
    document.getElementById('inv_coupon_code').innerText = coupon_code ? coupon_code : 'N/A';
    coupDiscRow.style.display = (coupDisc > 0) ? 'flex' : 'none';

    // Tax
    const tax = parseFloat(tax_amount) || 0;
    const taxRow = document.getElementById('inv_tax_row');
    document.getElementById('inv_tax').innerText = Number(tax).toLocaleString();
    taxRow.style.display = (tax > 0) ? 'flex' : 'none';

    // Total Bill
    document.getElementById('inv_total_bill').innerText = Number(total).toLocaleString();

    // Advance & Due
    const adv = parseFloat(advance) || 0;
    const dueBal = parseFloat(due) || 0;
    document.getElementById('inv_advance_paid').innerText = Number(adv).toLocaleString();
    document.getElementById('inv_due_balance').innerText = Number(dueBal).toLocaleString();
}

function closeInvoice() {
    document.getElementById('invoiceModal').style.display = 'none';
}

function downloadInvoice() {
    window.print();
}

/* OUTSIDE MODAL CLICK TO CLOSE */
window.onclick = function(e) {
    if (e.target === confirmModal) confirmModal.style.display = 'none';
    if (e.target === refundModal) refundModal.style.display = 'none';
    if (e.target === paymentModal) paymentModal.style.display = 'none';
    if (e.target === document.getElementById('invoiceModal')) closeInvoice();
};

/* ESC KEY TO CLOSE MODALS */
window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        if (confirmModal) confirmModal.style.display = 'none';
        if (refundModal) refundModal.style.display = 'none';
        if (paymentModal) paymentModal.style.display = 'none';
        closeInvoice();
    }
});
</script>

</body>
</html>