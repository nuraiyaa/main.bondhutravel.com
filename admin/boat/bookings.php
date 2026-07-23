<?php 
include "config.php";
error_reporting(E_ALL);
ini_set('display_errors', 1);

if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$conn->set_charset("utf8mb4");

// Ensure required columns exist (safe migration)
$conn->query("ALTER TABLE boat_bookings ADD COLUMN IF NOT EXISTS note TEXT NULL DEFAULT NULL");
$conn->query("ALTER TABLE boat_bookings ADD COLUMN IF NOT EXISTS booking_group_id VARCHAR(50) NULL DEFAULT NULL AFTER id");
$conn->query("ALTER TABLE boat_bookings ADD INDEX IF NOT EXISTS idx_group_id (booking_group_id)");

// Fill missing booking_group_id for existing rows
$conn->query("UPDATE boat_bookings SET booking_group_id = CONCAT('B-', id) WHERE booking_group_id IS NULL OR booking_group_id = ''");

// Auto-group rows with identical customer name, phone, checkin, destination created at the same minute
$conn->query("
    UPDATE boat_bookings b1
    INNER JOIN boat_bookings b2 
    ON b1.phone = b2.phone 
    AND b1.checkin = b2.checkin 
    AND b1.destination = b2.destination
    AND b1.name = b2.name
    AND ABS(TIMESTAMPDIFF(SECOND, b1.created_at, b2.created_at)) < 60
    SET b1.booking_group_id = CONCAT('GRP-', DATE_FORMAT(b2.created_at, '%Y%m%d%H%i%s'), '-', b2.phone)
    WHERE b1.booking_group_id LIKE 'B-%' AND b2.booking_group_id LIKE 'B-%'
");

// ===== FULL DAY BLOCK =====
if(isset($_POST['block_full_day'])){
    $block_destination = trim($_POST['block_destination']);
    $block_date = trim($_POST['block_date']);

    if($block_destination && $block_date){
        $check = $conn->query("
            SELECT id FROM full_day_blocks
            WHERE destination='$block_destination'
            AND block_date='$block_date'
        ");

        if($check->num_rows == 0){
            $conn->query("
                INSERT INTO full_day_blocks(destination, block_date)
                VALUES('$block_destination','$block_date')
            ");
        }
    }
}

// ===== UNBLOCK FULL DAY =====
if(isset($_POST['unblock_full_day'])){
    $block_id = (int)$_POST['block_id'];
    $conn->query("DELETE FROM full_day_blocks WHERE id=$block_id");
}

// ===== PAGINATION =====
$limit = 12;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;
$destinations = $conn->query("SELECT DISTINCT destination FROM boat_bookings");

// ===== FILTER =====
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$date   = $_GET['date'] ?? '';
$agent_code = $_GET['agent_code'] ?? '';
$where = "WHERE 1";

if($search){
    $search = $conn->real_escape_string($search);
    $where .= " AND (name LIKE '%$search%' OR phone LIKE '%$search%')";
}

if($status){
    $status = $conn->real_escape_string($status);
    $where .= " AND status='$status'";
}

if($date){
    $date = $conn->real_escape_string($date);
    $where .= " AND DATE(checkin)='$date'";
}

$destination = $_GET['destination'] ?? '';
if($destination){
    $destination = $conn->real_escape_string($destination);
    $where .= " AND destination='$destination'";
}

if($agent_code){
    $agent_code = $conn->real_escape_string($agent_code);
    $where .= " AND agent_code LIKE '%$agent_code%'";
}

// ===== TOTAL COUNT (Grouped) =====
$totalQuery = $conn->query("SELECT COUNT(DISTINCT booking_group_id) as total FROM boat_bookings $where");
$totalRows = $totalQuery ? ($totalQuery->fetch_assoc()['total'] ?? 0) : 0;
$totalPages = ceil($totalRows / $limit);

// ===== MAIN GROUPED QUERY =====
$query = "
    SELECT 
        booking_group_id,
        MIN(id) as primary_id,
        GROUP_CONCAT(id ORDER BY id ASC) as all_ids,
        MIN(name) as name,
        MIN(phone) as phone,
        MIN(agent_code) as agent_code,
        MIN(destination) as destination,
        MIN(checkin) as checkin,
        SUM(person) as total_guests,
        SUM(total) as grand_total,
        SUM(advance) as grand_advance,
        SUM(discount) as grand_discount,
        SUM(due) as grand_due,
        MIN(status) as status,
        MIN(payment_method) as payment_method,
        MIN(confirmed_by) as confirmed_by,
        MIN(note) as note,
        MIN(refund_amount) as refund_amount,
        MIN(refund_method) as refund_method,
        MIN(refund_note) as refund_note,
        GROUP_CONCAT(CONCAT(room_name, ' (', ac_option, ') [No: ', room_no, ']') ORDER BY room_no ASC SEPARATOR '||') as rooms_list
    FROM boat_bookings
    $where
    GROUP BY booking_group_id
    ORDER BY primary_id DESC
    LIMIT $start, $limit
";
$result = $conn->query($query);

// ===== STATS =====
$stat_total = $conn->query("SELECT COUNT(DISTINCT booking_group_id) as t FROM boat_bookings")->fetch_assoc()['t'] ?? 0;
$stat_confirmed = $conn->query("SELECT COUNT(DISTINCT booking_group_id) as t FROM boat_bookings WHERE status='Confirmed'")->fetch_assoc()['t'] ?? 0;
$stat_pending = $conn->query("SELECT COUNT(DISTINCT booking_group_id) as t FROM boat_bookings WHERE status='Pending'")->fetch_assoc()['t'] ?? 0;
$stat_revenue_query = $conn->query("SELECT SUM(total) as t FROM boat_bookings WHERE status='Confirmed'");
$stat_revenue = $stat_revenue_query ? ($stat_revenue_query->fetch_assoc()['t'] ?? 0) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boat Bookings - Admin Panel</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-light: rgba(37, 99, 235, 0.1);
            --success: #10b981;
            --success-hover: #059669;
            --warning: #f59e0b;
            --danger: #ef4444;
            --danger-hover: #dc2626;
            --dark: #0f172a;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            --radius-sm: 6px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
            background: #f4f7fa;
            color: var(--slate-800);
        }

        .content {
            margin-left: 270px;
            padding: 30px;
            width: calc(100% - 270px);
            box-sizing: border-box;
            overflow-x: hidden;
            transition: all 0.35s ease;
        }

        /* Responsive Sidebar Toggle */
        @media(max-width: 991px) {
            .content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-title-box h2 {
            margin: 0 0 5px 0;
            font-size: 26px;
            font-weight: 800;
            color: var(--dark);
        }

        .page-title-box p {
            margin: 0;
            font-size: 14px;
            color: var(--slate-600);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid var(--slate-200);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-icon.blue { background: rgba(37, 99, 235, 0.1); color: var(--primary); }
        .stat-icon.green { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .stat-icon.yellow { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .stat-icon.purple { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }

        .stat-details h4 {
            margin: 0 0 6px 0;
            font-size: 13px;
            color: var(--slate-600);
            font-weight: 500;
        }

        .stat-details h3 {
            margin: 0;
            font-size: 22px;
            color: var(--slate-800);
            font-weight: 700;
        }

        /* Layout Cards */
        .management-row {
            display: grid;
            grid-template-columns: 2.2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        @media(max-width: 1200px) {
            .management-row {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 24px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--slate-200);
            box-sizing: border-box;
        }

        .card-title {
            margin: 0 0 20px 0;
            font-size: 16px;
            font-weight: 700;
            color: var(--slate-800);
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid var(--slate-100);
            padding-bottom: 12px;
        }

        /* Form Inputs */
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 12px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group label {
            font-size: 12px;
            font-weight: 600;
            color: var(--slate-600);
        }

        .form-control {
            padding: 10px 12px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            font-family: inherit;
            font-size: 14px;
            color: var(--slate-800);
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            box-sizing: border-box;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
            background: #ffffff;
        }

        /* Buttons */
        .btn {
            padding: 10px 18px;
            border-radius: var(--radius-md);
            border: none;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary);
            color: #ffffff;
        }

        .btn-primary:hover {
            background: var(--primary-hover);
        }

        .btn-danger {
            background: var(--danger);
            color: #ffffff;
        }

        .btn-danger:hover {
            background: var(--danger-hover);
        }

        .btn-secondary {
            background: var(--slate-100);
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
        }

        .btn-secondary:hover {
            background: var(--slate-200);
        }

        /* Alerts */
        .alert {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 600;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        /* Table CSS */
        .table-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--slate-200);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table.modern-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.modern-table th {
            background: var(--slate-50);
            padding: 16px 14px;
            font-size: 13px;
            font-weight: 700;
            color: var(--slate-700);
            border-bottom: 1px solid var(--slate-200);
            white-space: nowrap;
        }

        table.modern-table td {
            padding: 14px;
            font-size: 14px;
            color: var(--slate-800);
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        table.modern-table tr:hover {
            background: var(--slate-50);
        }

        /* Badges */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-status.confirmed {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .badge-status.pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .badge-status.cancelled {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .badge-status.refunded {
            background: rgba(14, 165, 233, 0.1);
            color: #0ea5e9;
            border: 1px solid rgba(14, 165, 233, 0.2);
        }

        .btn-action.refund { background: #0ea5e9; }
        .btn-action.refund:hover { background: #0284c7; }

        .badge-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-pill.blue { background: rgba(37, 99, 235, 0.08); color: var(--primary); }
        .badge-pill.green { background: rgba(16, 185, 129, 0.08); color: var(--success); }
        .badge-pill.red { background: rgba(239, 68, 68, 0.08); color: var(--danger); }
        .badge-pill.amber { background: rgba(245, 158, 11, 0.08); color: var(--warning); }
        .badge-pill.cyan { background: rgba(6, 182, 212, 0.08); color: #0891b2; }

        /* Actions styles */
        .actions-col {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 12px;
            border-radius: var(--radius-sm);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            border: none;
            color: white;
            gap: 4px;
        }

        .btn-action.confirm { background: var(--success); }
        .btn-action.confirm:hover { background: var(--success-hover); }
        .btn-action.cancel { background: var(--danger); }
        .btn-action.cancel:hover { background: var(--danger-hover); }
        .btn-action.invoice { background: var(--primary); }
        .btn-action.invoice:hover { background: var(--primary-hover); }

        /* Modals */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(8px);
            z-index: 1000;
            display: none;
            justify-content: center;
            align-items: center;
            padding: 20px;
            box-sizing: border-box;
            overflow-y: auto;
        }

        .modal-card {
            background: #ffffff;
            width: 100%;
            max-width: 680px;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            animation: modalSlideUp 0.3s ease-out;
            position: relative;
            border: 1px solid var(--slate-200);
            overflow: hidden;
            box-sizing: border-box;
        }

        .modal-card.confirm-modal-size {
            max-width: 480px;
        }

        .modal-card.create-booking-modal-size {
            max-width: 820px;
        }

        .rooms-section-wrapper {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 20px;
        }

        .rooms-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
        }

        .rooms-section-header h4 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-add-room {
            background: var(--primary);
            color: #ffffff;
            border: none;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .btn-add-room:hover {
            background: var(--primary-hover);
        }

        .room-selection-row {
            background: #ffffff;
            border: 1px solid var(--slate-200);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 12px;
            position: relative;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }

        .room-row-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .room-row-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--slate-700);
        }

        .btn-remove-room {
            background: #fee2e2;
            color: var(--danger);
            border: 1px solid #fca5a5;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
        }

        .btn-remove-room:hover {
            background: #ef4444;
            color: #ffffff;
        }

        .room-row-grid {
            display: grid;
            grid-template-columns: 2.2fr 1fr 1fr 1fr 1fr;
            gap: 10px;
        }

        @media(max-width: 768px) {
            .room-row-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        .modal-header {
            background: var(--slate-800);
            padding: 20px 24px;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }

        .modal-close {
            background: rgba(255, 255, 255, 0.15);
            border: none;
            color: #ffffff;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.2s;
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .modal-body {
            padding: 24px;
            max-height: 80vh;
            overflow-y: auto;
            box-sizing: border-box;
        }

        .modal-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }

        @media(max-width: 576px) {
            .modal-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: center;
            padding: 20px;
            gap: 6px;
        }

        .pagination-link {
            padding: 8px 14px;
            border-radius: var(--radius-md);
            background: var(--slate-100);
            color: var(--slate-700);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            border: 1px solid var(--slate-200);
            transition: all 0.2s;
        }

        .pagination-link:hover {
            background: var(--slate-200);
        }

        .pagination-link.active {
            background: var(--primary);
            color: #ffffff;
            border-color: var(--primary);
        }

        /* Invoice Modal CSS Override */
        .invoice-modal {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.85);
            backdrop-filter: blur(12px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10000;
            padding: 30px;
            overflow-y: auto;
        }

        .invoice-container {
            width: 100%;
            max-width: 900px;
            background: #ffffff;
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-xl);
            position: relative;
            animation: modalSlideUp 0.35s ease;
        }

        .invoice-top {
            background: linear-gradient(135deg, #0f172a, #1e293b);
            color: #fff;
            padding: 40px;
            position: relative;
        }

        .invoice-brand h1 {
            margin: 0;
            font-size: 32px;
            font-weight: 800;
        }

        .invoice-brand p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 14px;
            line-height: 1.6;
        }

        .invoice-contact {
            position: absolute;
            right: 40px;
            top: 40px;
            text-align: right;
            font-size: 14px;
            line-height: 1.8;
        }

        @media(max-width: 768px) {
            .invoice-contact {
                position: static;
                text-align: left;
                margin-top: 20px;
            }
        }

        .invoice-body {
            padding: 35px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 20px;
        }

        .info-card h3 {
            margin: 0 0 12px 0;
            color: var(--dark);
            font-size: 16px;
            border-bottom: 1px solid var(--slate-200);
            padding-bottom: 8px;
        }

        .info-card p {
            margin: 8px 0;
            font-size: 14px;
        }

        .invoiceTable {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .invoiceTable th {
            background: var(--dark);
            color: #ffffff;
            padding: 12px 16px;
            text-align: left;
            font-size: 13px;
        }

        .invoiceTable td {
            padding: 16px;
            border-bottom: 1px solid var(--slate-200);
            font-size: 14px;
            vertical-align: top;
        }

        .summaryBox {
            width: 100%;
            max-width: 360px;
            margin-left: auto;
            background: var(--slate-50);
            border-radius: var(--radius-md);
            padding: 20px;
            border: 1px solid var(--slate-200);
            box-sizing: border-box;
        }

        .sumRow {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--slate-200);
            font-size: 14px;
        }

        .sumRow:last-of-type {
            border-bottom: none;
        }

        .grandTotal {
            margin-top: 15px;
            background: var(--dark);
            color: #ffffff;
            border-radius: var(--radius-sm);
            padding: 12px;
            text-align: center;
            font-size: 20px;
            font-weight: 800;
        }

        .terms {
            margin-top: 30px;
            background: var(--slate-50);
            border-radius: var(--radius-md);
            padding: 20px;
            border: 1px dashed var(--slate-300);
        }

        .terms h4 {
            margin: 0 0 10px 0;
            font-size: 15px;
        }

        .terms ul {
            margin: 0;
            padding-left: 20px;
            font-size: 13px;
            line-height: 1.8;
            color: var(--slate-600);
        }

        .invoiceFooter {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            border-top: 1px solid var(--slate-200);
            padding-top: 20px;
        }

        .invoice-thanks {
            font-size: 14px;
            color: var(--slate-600);
        }

        .invoice-actions {
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>

    <!-- Sidebar Inclusion -->
    <?php include "includes/sidebar.php"; ?>
    <!-- Header Inclusion -->
    <?php include "includes/header.php"; ?>

    <div class="content">
        
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-title-box">
                <h2>📋 Houseboat Booking Management</h2>
                <p>Track payments, block calendar dates, and register new houseboat reservations</p>
            </div>
            <button type="button" id="openAdminBooking" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create Booking
            </button>
        </div>

        <!-- Success/Error Feedback Alerts -->
        <?php if(isset($_SESSION['booking_success'])){ ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo $_SESSION['booking_success']; unset($_SESSION['booking_success']); ?></span>
            </div>
        <?php } ?>

        <?php if(isset($_GET['confirm_success'])){ ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span>Booking confirmed successfully! Note has been saved.</span>
            </div>
        <?php } ?>

        <?php if(isset($_SESSION['booking_error'])){ ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo $_SESSION['booking_error']; unset($_SESSION['booking_error']); ?></span>
            </div>
        <?php } ?>

        <!-- Stats Grid Panel -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-details">
                    <h4>Total Bookings</h4>
                    <h3><?php echo number_format($stat_total); ?></h3>
                </div>
                <div class="stat-icon blue">
                    <i class="fas fa-calendar-alt"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-details">
                    <h4>Confirmed Bookings</h4>
                    <h3><?php echo number_format($stat_confirmed); ?></h3>
                </div>
                <div class="stat-icon green">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-details">
                    <h4>Pending Bookings</h4>
                    <h3><?php echo number_format($stat_pending); ?></h3>
                </div>
                <div class="stat-icon yellow">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-details">
                    <h4>Total Revenue</h4>
                    <h3>৳<?php echo number_format($stat_revenue); ?></h3>
                </div>
                <div class="stat-icon purple">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
            </div>
        </div>

        <!-- Filters and Full Day Block Cards -->
        <div class="management-row">
            
            <!-- Filters Card -->
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-filter text-primary"></i> Filter Bookings
                </div>
                <form method="GET">
                    <div class="filters-grid">
                        <div class="form-group">
                            <label>Search Customer</label>
                            <input type="text" name="search" class="form-control" placeholder="Name or Phone" value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="form-group">
                            <label>Check-in Date</label>
                            <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date); ?>">
                        </div>
                        <div class="form-group">
                            <label>Agent Code</label>
                            <input type="text" name="agent_code" class="form-control" placeholder="Code" value="<?php echo htmlspecialchars($agent_code); ?>">
                        </div>
                        <div class="form-group">
                            <label>Destination</label>
                            <select name="destination" class="form-control">
                                <option value="">All Destinations</option>
                                <?php 
                                // Reset pointer
                                $destinations->data_seek(0);
                                while($d = $destinations->fetch_assoc()){ 
                                ?>
                                    <option value="<?php echo htmlspecialchars($d['destination']); ?>" 
                                    <?php echo ($destination == $d['destination']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($d['destination']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="">All Statuses</option>
                                <option value="Pending" <?php echo ($status=='Pending')?'selected':''; ?>>Pending</option>
                                <option value="Confirmed" <?php echo ($status=='Confirmed')?'selected':''; ?>>Confirmed</option>
                                <option value="Cancelled" <?php echo ($status=='Cancelled')?'selected':''; ?>>Cancelled</option>
                                <option value="Refunded" <?php echo ($status=='Refunded')?'selected':''; ?>>Refunded</option>
                            </select>
                        </div>
                        <div class="form-group" style="display: flex; flex-direction: row; gap: 8px;">
                            <button type="submit" class="btn btn-primary" style="flex: 1;"><i class="fas fa-search"></i></button>
                            <?php if($search || $date || $agent_code || $destination || $status){ ?>
                                <a href="bookings.php" class="btn btn-secondary" title="Reset Filters"><i class="fas fa-sync-alt"></i></a>
                            <?php } ?>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Full Day Block Card -->
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-ban text-danger"></i> Block Calendar Date
                </div>
                <form method="POST">
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <div class="form-group">
                            <select name="block_destination" class="form-control" required>
                                <option value="">Select Destination</option>
                                <option value="TANGUAR HAOR">TANGUAR HAOR</option>
                                <option value="PODMA">PODMA</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <input type="date" name="block_date" class="form-control" required>
                        </div>
                        <button type="submit" name="block_full_day" class="btn btn-danger" style="width: 100%;">
                            <i class="fas fa-lock"></i> Block Full Day
                        </button>
                    </div>
                </form>
            </div>

            <!-- Blocked Dates List Card -->
            <div class="card" style="margin-top: 20px;">
                <div class="card-title">
                    <i class="fas fa-list text-primary"></i> Blocked Dates List
                </div>
                <div style="max-height: 250px; overflow-y: auto; border: 1px solid var(--slate-200); border-radius: 8px;">
                    <table class="modern-table" style="font-size: 12px; width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: var(--slate-50); border-bottom: 1px solid var(--slate-200);">
                                <th style="padding: 8px; font-weight: 700; text-align: left; font-size: 11px; text-transform: uppercase;">Destination</th>
                                <th style="padding: 8px; font-weight: 700; text-align: left; font-size: 11px; text-transform: uppercase;">Date</th>
                                <th style="padding: 8px; font-weight: 700; text-align: center; font-size: 11px; text-transform: uppercase;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $blocked_list = $conn->query("SELECT * FROM full_day_blocks ORDER BY block_date DESC");
                            if ($blocked_list && $blocked_list->num_rows > 0) {
                                while($b_row = $blocked_list->fetch_assoc()) {
                            ?>
                                <tr style="border-bottom: 1px solid var(--slate-100);">
                                    <td style="padding: 8px;"><?php echo htmlspecialchars($b_row['destination']); ?></td>
                                    <td style="padding: 8px; font-weight: 600; white-space: nowrap;"><?php echo htmlspecialchars($b_row['block_date']); ?></td>
                                    <td style="padding: 8px; text-align: center;">
                                        <form method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to unblock this date?');">
                                            <input type="hidden" name="block_id" value="<?php echo $b_row['id']; ?>">
                                            <button type="submit" name="unblock_full_day" class="btn btn-danger" style="padding: 4px 8px; font-size: 10px; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px; margin: 0; background: var(--danger); border: none; color: white; cursor: pointer;">
                                                <i class="fas fa-unlock"></i> Unblock
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='3' style='text-align:center; padding: 12px; color: var(--slate-600);'>No blocked dates found.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Bookings Table List -->
        <div class="table-card">
            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Room Name</th>
                            <th>Customer Details</th>
                            <th>Agent</th>
                            <th>Destination</th>
                            <th>Check-in</th>
                            <th>Guests</th>
                            <th>Financial Summary</th>
                            <th>Method</th>
                            <th>Notes & Conf. By</th>
                            <th>Actions</th>
                            <th>Invoice</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()){ 
                                $grp_id = $row['booking_group_id'];
                                $rooms_array = explode('||', $row['rooms_list']);
                                $rooms_display = implode(', ', $rooms_array);
                        ?>
                            <tr>
                                <td><strong>#<?php echo $row['primary_id']; ?></strong></td>
                                <td>
                                    <?php foreach($rooms_array as $r_item) { ?>
                                        <div style="margin-bottom: 4px;">
                                            <span class="badge-pill blue"><?php echo htmlspecialchars($r_item); ?></span>
                                        </div>
                                    <?php } ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                                    <br><span style="color:var(--slate-600); font-size:12px;"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($row['phone']); ?></span>
                                </td>
                                <td>
                                    <?php 
                                    if(!empty($row['agent_code'])){
                                        echo "<span class='badge-pill cyan'>".htmlspecialchars($row['agent_code'])."</span>";
                                    } else {
                                        echo "<span style='color:#cbd5e1;'>—</span>";
                                    }
                                    ?>
                                </td>
                                <td><span style="font-weight: 600; font-size: 13px;"><?php echo htmlspecialchars($row['destination']); ?></span></td>
                                <td><span style="white-space: nowrap; font-weight: 500;"><i class="far fa-calendar-alt text-primary"></i> <?php echo htmlspecialchars($row['checkin']); ?></span></td>
                                <td><strong><?php echo htmlspecialchars($row['total_guests']); ?></strong></td>
                                <td>
                                    <div style="font-size: 13px;">
                                        Total: <strong style="color:var(--primary);">৳<?php echo number_format($row['grand_total']); ?></strong>
                                        <?php if($row['grand_advance'] > 0){ ?>
                                            <br>Paid: <strong style="color:var(--success);">৳<?php echo number_format($row['grand_advance']); ?></strong>
                                        <?php } ?>
                                        <?php if($row['grand_discount'] > 0){ ?>
                                            <br>Disc: <strong style="color:var(--warning);">৳<?php echo number_format($row['grand_discount']); ?></strong>
                                        <?php } ?>
                                        <?php if($row['grand_due'] > 0){ ?>
                                            <br>Due: <strong style="color:var(--danger);">৳<?php echo number_format($row['grand_due']); ?></strong>
                                        <?php } ?>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    if(!empty($row['payment_method'])){
                                        echo "<span class='badge-pill green'>".htmlspecialchars($row['payment_method'])."</span>";
                                    } else {
                                        echo "<span style='color:#cbd5e1;'>—</span>";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    if(!empty($row['confirmed_by'])){
                                        echo "<span class='badge-pill amber' title='Confirmed By'>".htmlspecialchars($row['confirmed_by'])."</span>";
                                    } else {
                                        echo "<span style='color:#cbd5e1;'>—</span>";
                                    }
                                    ?>
                                    
                                    <?php if(!empty($row['note'])){ ?>
                                        <div style="margin-top: 6px; font-size: 12.5px; color: var(--slate-800); white-space: pre-wrap; word-break: break-word; border-top: 1px dashed var(--slate-200); padding-top: 4px;">
                                            <span style="font-size: 10px; color: var(--slate-600); font-weight: 700; text-transform: uppercase; display: block; line-height: 1.2;">Booking Note:</span>
                                            <?php echo htmlspecialchars($row['note']); ?>
                                        </div>
                                    <?php } ?>

                                    <?php if($row['status'] === 'Refunded'){ ?>
                                        <div style="margin-top: 6px; font-size: 12px; color: #0ea5e9; border-top: 1px dashed var(--slate-200); padding-top: 4px;">
                                            <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; display: block; line-height: 1.2;">Refund Details:</span>
                                            <small style="display: block; font-weight: 700; font-size: 11.5px;">৳<?php echo number_format($row['refund_amount']); ?> via <?php echo htmlspecialchars($row['refund_method']); ?></small>
                                            <?php if(!empty($row['refund_note'])){ ?>
                                                <span style="display: block; font-style: italic; color: var(--slate-700); margin-top: 2px; white-space: pre-wrap; word-break: break-word;">
                                                    "<?php echo htmlspecialchars($row['refund_note']); ?>"
                                                </span>
                                            <?php } ?>
                                        </div>
                                    <?php } ?>
                                </td>
                                <td>
                                    <div class="actions-col">
                                        <?php 
                                        $raw_status = trim($row['status']);
                                        if($raw_status === 'Confirmed'){
                                            echo "<span class='badge-status confirmed' style='margin-bottom: 5px;'><i class='fas fa-check-circle'></i> Confirmed</span>";
                                            echo "<button type='button' class='btn-action refund refundBtn' data-id='".htmlspecialchars($grp_id)."' data-name='".htmlspecialchars($row['name'])."' data-advance='".$row['grand_advance']."' title='Refund Booking'><i class='fas fa-undo-alt'></i> Refund</button>";
                                        } elseif($raw_status === 'Cancelled'){
                                            echo "<span class='badge-status cancelled'><i class='fas fa-times-circle'></i> Cancelled</span>";
                                        } elseif($raw_status === 'Refunded'){
                                            echo "<span class='badge-status refunded'><i class='fas fa-undo'></i> Refunded</span>";
                                            if ($row['refund_amount'] > 0) {
                                                echo "<div style='font-size: 11px; margin-top: 4px; color: var(--slate-600);'>Ref: <strong>৳".number_format($row['refund_amount'])."</strong></div>";
                                            }
                                        } else {
                                        ?>
                                            <button type="button" class="btn-action confirm confirmBtn" data-id="<?php echo htmlspecialchars($grp_id); ?>" data-total="<?php echo $row['grand_total']; ?>" title="Confirm Booking">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <a href="cancel_booking.php?group_id=<?php echo urlencode($grp_id); ?>" onclick="return confirm('Cancel this booking?')" class="btn-action cancel" title="Cancel Booking">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php } ?>
                                    </div>
                                </td>
                                <td>
                                    <button type="button" class="btn-action invoice invoiceBtn" 
                                        data-id="<?php echo $row['primary_id']; ?>"
                                        data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                        data-phone="<?php echo htmlspecialchars($row['phone']); ?>"
                                        data-agent="<?php echo !empty($row['agent_code']) ? htmlspecialchars($row['agent_code']) : '---'; ?>"
                                        data-rooms="<?php echo htmlspecialchars($rooms_display); ?>"
                                        data-checkin="<?php echo htmlspecialchars($row['checkin']); ?>"
                                        data-person="<?php echo htmlspecialchars($row['total_guests']); ?>"
                                        data-price="0"
                                        data-total="<?php echo htmlspecialchars($row['grand_total']); ?>"
                                        data-destination="<?php echo htmlspecialchars($row['destination']); ?>"
                                        data-advance="<?php echo htmlspecialchars($row['grand_advance']); ?>"
                                        data-due="<?php echo htmlspecialchars($row['grand_due']); ?>"
                                        data-discount="<?php echo htmlspecialchars($row['grand_discount']); ?>"
                                        data-payment="<?php echo htmlspecialchars($row['payment_method']); ?>"
                                        data-confirmed="<?php echo htmlspecialchars($row['confirmed_by']); ?>"
                                        title="Print Invoice">
                                        <i class="fas fa-file-invoice"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='12' style='text-align:center; padding:30px; color:var(--slate-600);'>No bookings found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if($totalPages > 1){ ?>
                <div class="pagination-container">
                    <?php for($i=1; $i<=$totalPages; $i++){ ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&date=<?php echo urlencode($date); ?>&destination=<?php echo urlencode($destination); ?>&agent_code=<?php echo urlencode($agent_code); ?>" 
                           class="pagination-link <?php echo ($i==$page)?'active':''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php } ?>
                </div>
            <?php } ?>

        </div>
    </div>

    <!-- CREATE BOOKING MODAL -->
    <div class="modal-overlay" id="adminBookingModal">
        <div class="modal-card create-booking-modal-size">
            <div class="modal-header">
                <h3>➕ Create New Houseboat Booking</h3>
                <button type="button" class="modal-close" id="closeAdminBookingModal">✕</button>
            </div>
            <form method="POST" action="admin_create_booking.php" id="adminBookingForm">
                <div class="modal-body">
                    <!-- Customer & Tour Info -->
                    <div class="modal-grid">
                        <div class="form-group">
                            <label>Customer Name *</label>
                            <input type="text" name="name" id="admin_name" class="form-control" placeholder="Full Name" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number *</label>
                            <input type="text" name="phone" id="admin_phone" class="form-control" placeholder="01XXXXXXXXX" required>
                        </div>
                        <div class="form-group">
                            <label>Destination *</label>
                            <select name="destination" class="form-control" required>
                                <option value="TANGUAR HAOR">TANGUAR HAOR</option>
                                <option value="PODMA">PODMA</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Check-in Date *</label>
                            <input type="date" name="checkin" id="admin_checkin" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Agent Code (Optional)</label>
                            <input type="text" name="agent_code" class="form-control" placeholder="Agent Code">
                        </div>
                    </div>

                    <!-- Dynamic Rooms Selection Section -->
                    <div class="rooms-section-wrapper">
                        <div class="rooms-section-header">
                            <h4><i class="fas fa-bed text-primary"></i> Selected Room(s)</h4>
                            <button type="button" id="btnAddRoomRow" class="btn-add-room">
                                <i class="fas fa-plus"></i> Add Another Room
                            </button>
                        </div>
                        <div id="rooms_container">
                            <!-- Dynamic room rows populated via JS -->
                        </div>
                    </div>

                    <!-- Financial & Status Grid -->
                    <div class="modal-grid">
                        <div class="form-group">
                            <label>Combined Total Price (BDT)</label>
                            <input type="number" id="admin_total" class="form-control" style="background:var(--slate-100); font-weight:700; color:var(--primary);" readonly value="0">
                        </div>
                        <div class="form-group">
                            <label>Booking Status *</label>
                            <select name="status" id="admin_status" class="form-control" required>
                                <option value="Confirmed" selected>Confirmed</option>
                                <option value="Pending">Pending</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Payment Method (If Confirmed)</label>
                            <select name="payment_method" class="form-control">
                                <option value="">Select Payment Method</option>
                                <option value="Bkash">Bkash</option>
                                <option value="Nagad">Nagad</option>
                                <option value="Bank">Bank Transfer</option>
                                <option value="Cash">Cash</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Advance Payment Paid (BDT)</label>
                            <input type="number" name="advance" id="admin_advance" class="form-control" value="0" min="0">
                        </div>
                        <div class="form-group">
                            <label>Discount Amount (BDT)</label>
                            <input type="number" name="discount" id="admin_discount" class="form-control" value="0" min="0">
                        </div>
                        <div class="form-group">
                            <label>Due Amount (Auto BDT)</label>
                            <input type="number" id="admin_due" class="form-control" style="background:var(--slate-100); font-weight:700; color:var(--danger);" readonly value="0">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label>Private Booking Notes</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Write any specific request or notes here..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px;">
                        <i class="fas fa-save"></i> Save Houseboat Booking
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- CONFIRM BOOKING MODAL -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal-card confirm-modal-size">
            <div class="modal-header">
                <h3>✔ Confirm Pending Booking</h3>
                <button type="button" class="modal-close" id="closeConfirmModal">✕</button>
            </div>
            <form method="POST" action="confirm_booking.php">
                <input type="hidden" name="booking_id" id="booking_id">
                <div class="modal-body">
                    <div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 20px;">
                        <div class="form-group">
                            <label>Advance Paid Amount (BDT) *</label>
                            <input type="number" name="advance" id="advanceInput" class="form-control" placeholder="Enter advance amount" required>
                        </div>
                        <div class="form-group">
                            <label>Discount Allowed (BDT)</label>
                            <input type="number" name="discount" id="discountInput" class="form-control" value="0">
                        </div>
                        <div class="form-group">
                            <label>Due Amount (BDT)</label>
                            <input type="number" name="due" id="dueInput" class="form-control" style="background:var(--slate-100);" readonly required>
                        </div>
                        <div class="form-group">
                            <label>Payment Method *</label>
                            <select name="payment_method" class="form-control" required>
                                <option value="">Select Method</option>
                                <option value="Bkash">📱 Bkash</option>
                                <option value="Nagad">📱 Nagad</option>
                                <option value="Bank">🏦 Bank Transfer</option>
                                <option value="Cash">💵 Cash</option>
                                <option value="Others">🔄 Others</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Notes (Optional)</label>
                            <textarea name="note" class="form-control" rows="2" placeholder="Write payment notes..."></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px;">
                        <i class="fas fa-check-circle"></i> Confirm & Send SMS Notification
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- REFUND BOOKING MODAL -->
    <div class="modal-overlay" id="refundModal">
        <div class="modal-card confirm-modal-size">
            <div class="modal-header">
                <h3>🔄 Refund Confirmed Booking</h3>
                <button type="button" class="modal-close" id="closeRefundModal">✕</button>
            </div>
            <form method="POST" action="admin_refund_booking.php">
                <input type="hidden" name="booking_id" id="refund_booking_id">
                <div class="modal-body">
                    <div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 20px;">
                        <div class="form-group">
                            <label>Customer Name</label>
                            <input type="text" id="refund_customer_name" class="form-control" style="background:var(--slate-100);" readonly>
                        </div>
                        <div class="form-group">
                            <label>Advance Paid (BDT)</label>
                            <input type="number" id="refund_advance_paid" class="form-control" style="background:var(--slate-100);" readonly>
                        </div>
                        <div class="form-group">
                            <label>Refund Amount (BDT) *</label>
                            <input type="number" name="refund_amount" id="refundAmountInput" class="form-control" placeholder="Enter refund amount" required>
                        </div>
                        <div class="form-group">
                            <label>Refund Payment Method *</label>
                            <select name="refund_method" class="form-control" required>
                                <option value="">Select Method</option>
                                <option value="Bkash">📱 Bkash</option>
                                <option value="Nagad">📱 Nagad</option>
                                <option value="Bank">🏦 Bank Transfer</option>
                                <option value="Cash">💵 Cash</option>
                                <option value="Others">🔄 Others</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Refund Notes / Reason *</label>
                            <textarea name="refund_note" class="form-control" rows="2" placeholder="Write refund reason..." required></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; background: #0ea5e9; border: none;">
                        <i class="fas fa-check-circle"></i> Confirm Refund
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- INVOICE MODAL -->
    <div class="invoice-modal" id="invoiceModal">
        <div class="invoice-container" id="invoiceArea">
            <button class="modal-close" id="closeInvoice" style="position: absolute; top: 20px; right: 20px; z-index: 100; background: var(--danger); font-size: 16px;">✕</button>
            
            <div class="invoice-top">
                <div class="invoice-brand">
                    <h1>Musafir The Phoenix House Boat</h1>
                    <p>Luxury House Boat in Tanguar Haor & Podma River</p>
                </div>
                <div class="invoice-contact">
                    📞 +8801816-974779<br>
                    📧 info.musafir@bondhutravel.com<br>
                    🌐 www.bondhutravel.com
                </div>
            </div>

            <div class="invoice-body">
                <div class="info-grid">
                    <div class="info-card">
                        <h3>Invoice Details</h3>
                        <p><strong>Invoice No:</strong> <span id="inv_id"></span></p>
                        <p><strong>Date:</strong> <span id="inv_date"></span></p>
                    </div>
                    <div class="info-card">
                        <h3>Customer Information</h3>
                        <p><strong>Name:</strong> <span id="inv_name"></span></p>
                        <p><strong>Phone:</strong> <span id="inv_phone"></span></p>
                        <p><strong>Agent Code:</strong> <span id="inv_agent"></span></p>
                    </div>
                </div>

                <table class="invoiceTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Item Description</th>
                            <th>Rate / Person</th>
                            <th>Guests</th>
                            <th>Total Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1</td>
                            <td>
                                <strong>Room:</strong> <span id="inv_room"></span><br>
                                <strong>Check-in:</strong> <span id="inv_checkin"></span><br>
                                <strong>Destination:</strong> <span id="inv_destination"></span>
                            </td>
                            <td>৳<span id="inv_price"></span></td>
                            <td><span id="inv_person"></span></td>
                            <td>৳<span id="inv_total"></span></td>
                        </tr>
                    </tbody>
                </table>

                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 20px;">
                    <div class="terms" style="flex: 1; min-width: 280px; margin-top: 0;">
                        <h4>Terms & Conditions</h4>
                        <ul>
                            <li>Booking deposit money is non-refundable.</li>
                            <li>At least 50% payment is required for confirmation.</li>
                            <li>Please carry a valid National ID card or passport.</li>
                            <li>Standard check-in time: 8:00 AM.</li>
                        </ul>
                    </div>

                    <div class="summaryBox">
                        <div class="sumRow">
                            <span>Subtotal</span>
                            <strong>৳<span id="inv_subtotal"></span></strong>
                        </div>
                        <div class="sumRow">
                            <span>Advance Paid</span>
                            <strong style="color:var(--success);">৳<span id="inv_advance"></span></strong>
                        </div>
                        <div class="sumRow">
                            <span>Discount Allowed</span>
                            <strong style="color:var(--warning);">৳<span id="inv_discount"></span></strong>
                        </div>
                        <div class="sumRow" style="border-bottom: none;">
                            <span>Remaining Due</span>
                            <strong style="color:var(--danger);">৳<span id="inv_due"></span></strong>
                        </div>
                        <div style="margin-top: 10px; font-size:12px; color:var(--slate-600); border-top:1px solid var(--slate-200); padding-top:8px;">
                            <p style="margin: 4px 0;"><strong>Method:</strong> <span id="inv_payment"></span></p>
                            <p style="margin: 4px 0;"><strong>Confirmed By:</strong> <span id="inv_confirmed"></span></p>
                        </div>
                        <div class="grandTotal">
                            TOTAL: ৳<span id="inv_grand"></span>
                        </div>
                    </div>
                </div>

                <div class="invoiceFooter">
                    <div class="invoice-thanks">
                        Thank you for choosing <strong>Musafir House Boat</strong>. We hope you enjoy your premium stay!
                    </div>
                    <div class="invoice-actions">
                        <button class="btn btn-primary" id="downloadInvoice">
                            <i class="fas fa-download"></i> Download Invoice
                        </button>
                        <button class="btn btn-secondary" id="closeInvoice2">
                            Close
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <script>
        // Modal toggles
        const adminBookingModal = document.getElementById('adminBookingModal');
        const openAdminBooking = document.getElementById('openAdminBooking');
        const closeAdminBookingModal = document.getElementById('closeAdminBookingModal');

        openAdminBooking.onclick = function() {
            roomsContainer.innerHTML = '';
            roomRowCounter = 0;
            addRoomRow(); // Initialize with 1 room row
            
            const today = new Date().toISOString().split('T')[0];
            const checkinEl = document.getElementById('admin_checkin');
            if (checkinEl) checkinEl.value = today;
            
            const statusEl = document.getElementById('admin_status');
            if (statusEl) statusEl.value = 'Confirmed';

            adminAdvanceInput.value = '0';
            adminDiscountInput.value = '0';
            calculateAdminBooking();
            adminBookingModal.style.display = 'flex';
        }

        closeAdminBookingModal.onclick = function() {
            adminBookingModal.style.display = 'none';
        }

        const refundModal = document.getElementById('refundModal');
        const closeRefundModal = document.getElementById('closeRefundModal');

        // Close when clicking outside modal
        window.addEventListener('click', function(e) {
            if(e.target === adminBookingModal) {
                adminBookingModal.style.display = 'none';
            }
            if(e.target === document.getElementById('confirmModal')) {
                document.getElementById('confirmModal').style.display = 'none';
            }
            if(e.target === refundModal) {
                refundModal.style.display = 'none';
            }
        });

        // Dynamic Multi-Room Management inside Create Booking Modal
        const roomsContainer = document.getElementById('rooms_container');
        const btnAddRoomRow = document.getElementById('btnAddRoomRow');
        const adminTotalInput = document.getElementById('admin_total');
        const adminAdvanceInput = document.getElementById('admin_advance');
        const adminDiscountInput = document.getElementById('admin_discount');
        const adminDueInput = document.getElementById('admin_due');

        // Room options array generated from DB
        const roomOptionsData = [
            <?php
            $db_rooms = $conn->query("SELECT * FROM boat_rooms ORDER BY room_no ASC");
            if ($db_rooms) {
                while($r = $db_rooms->fetch_assoc()){
                    echo "{
                        room_no: " . $r['room_no'] . ",
                        name: " . json_encode($r['room_name']) . ",
                        type: " . json_encode($r['type']) . ",
                        capacity: " . (int)$r['max_person'] . ",
                        price: " . (int)$r['price'] . ",
                        non_ac_price: " . (int)$r['non_ac_price'] . "
                    },";
                }
            }
            ?>
        ];

        let roomRowCounter = 0;

        function createRoomRowHTML(index) {
            let optionsHTML = '<option value="">-- Select Room --</option>';
            roomOptionsData.forEach(r => {
                optionsHTML += `<option value="${r.room_no}" data-price="${r.price}" data-non-ac-price="${r.non_ac_price}" data-capacity="${r.capacity}">
                    ${r.name} (${r.type}, max ${r.capacity}) | AC: ৳${r.price.toLocaleString()} / Non-AC: ৳${r.non_ac_price.toLocaleString()}
                </option>`;
            });

            return `
                <div class="room-selection-row" data-index="${index}">
                    <div class="room-row-header">
                        <span class="room-row-title"><i class="fas fa-ship text-primary"></i> Room <span class="room-number-label">#${index + 1}</span></span>
                        <button type="button" class="btn-remove-room btnRemoveRoom" title="Remove Room">
                            <i class="fas fa-trash-alt"></i> Remove
                        </button>
                    </div>
                    <div class="room-row-grid">
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:11px;">Select Room *</label>
                            <select name="rooms[${index}][room_no]" class="form-control room-select" required>
                                ${optionsHTML}
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:11px;">AC Option *</label>
                            <select name="rooms[${index}][ac_option]" class="form-control ac-select" required>
                                <option value="AC" selected>With AC</option>
                                <option value="Non-AC">Without AC</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:11px;">Guests *</label>
                            <input type="number" name="rooms[${index}][person]" class="form-control person-input" min="1" value="1" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:11px;">Rate/Person *</label>
                            <input type="number" name="rooms[${index}][price]" class="form-control price-input" value="0" min="0" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:11px;">Subtotal (BDT)</label>
                            <input type="number" class="form-control subtotal-input" style="background:var(--slate-100); font-weight:600;" readonly value="0">
                        </div>
                    </div>
                </div>
            `;
        }

        function attachRoomRowEvents(row) {
            const roomSelect = row.querySelector('.room-select');
            const acSelect = row.querySelector('.ac-select');
            const personInput = row.querySelector('.person-input');
            const priceInput = row.querySelector('.price-input');
            const subtotalInput = row.querySelector('.subtotal-input');
            const btnRemove = row.querySelector('.btnRemoveRoom');

            function updateRowPrice() {
                const opt = roomSelect.options[roomSelect.selectedIndex];
                if (opt && opt.value) {
                    const isAc = (acSelect.value === 'AC');
                    const defaultPrice = isAc ? (parseInt(opt.getAttribute('data-price')) || 0) : (parseInt(opt.getAttribute('data-non-ac-price')) || 0);
                    priceInput.value = defaultPrice;
                }
            }

            function calcRowSubtotal() {
                const person = parseInt(personInput.value) || 0;
                const price = parseInt(priceInput.value) || 0;
                subtotalInput.value = person * price;
                calculateAdminBooking();
            }

            roomSelect.addEventListener('change', function() {
                const opt = this.options[this.selectedIndex];
                if (opt && opt.value) {
                    const cap = parseInt(opt.getAttribute('data-capacity')) || 1;
                    personInput.value = cap;
                    updateRowPrice();
                } else {
                    priceInput.value = 0;
                    personInput.value = 1;
                }
                calcRowSubtotal();
            });

            acSelect.addEventListener('change', function() {
                updateRowPrice();
                calcRowSubtotal();
            });

            personInput.addEventListener('input', calcRowSubtotal);
            priceInput.addEventListener('input', calcRowSubtotal);

            btnRemove.addEventListener('click', function() {
                row.remove();
                renumberRoomRows();
                calculateAdminBooking();
            });
        }

        function renumberRoomRows() {
            const rows = roomsContainer.querySelectorAll('.room-selection-row');
            rows.forEach((row, i) => {
                const label = row.querySelector('.room-number-label');
                if (label) label.textContent = `#${i + 1}`;

                const btnRemove = row.querySelector('.btnRemoveRoom');
                if (btnRemove) {
                    btnRemove.style.display = (rows.length === 1) ? 'none' : 'inline-flex';
                }
            });
        }

        function addRoomRow() {
            const index = roomRowCounter++;
            const div = document.createElement('div');
            div.innerHTML = createRoomRowHTML(index);
            const row = div.firstElementChild;
            roomsContainer.appendChild(row);
            attachRoomRowEvents(row);
            renumberRoomRows();
            calculateAdminBooking();
        }

        if (btnAddRoomRow) {
            btnAddRoomRow.addEventListener('click', addRoomRow);
        }

        function calculateAdminBooking() {
            let combinedTotal = 0;
            const subtotals = roomsContainer.querySelectorAll('.subtotal-input');
            subtotals.forEach(inp => {
                combinedTotal += (parseInt(inp.value) || 0);
            });

            adminTotalInput.value = combinedTotal;

            const advance = parseInt(adminAdvanceInput.value) || 0;
            const discount = parseInt(adminDiscountInput.value) || 0;

            let due = combinedTotal - advance - discount;
            if (due < 0) due = 0;

            adminDueInput.value = due;
        }

        adminAdvanceInput.addEventListener('input', calculateAdminBooking);
        adminDiscountInput.addEventListener('input', calculateAdminBooking);
        
        // Confirm Modal Javascript
        const confirmModal = document.getElementById('confirmModal');
        const closeConfirmModal = document.getElementById('closeConfirmModal');
        const confirmBtns = document.querySelectorAll('.confirmBtn');

        confirmBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const bookingId = this.dataset.id;
                const total = parseInt(this.dataset.total) || 0;

                document.getElementById('booking_id').value = bookingId;

                const advanceInput = document.getElementById('advanceInput');
                const discountInput = document.getElementById('discountInput');
                const dueInput = document.getElementById('dueInput');

                advanceInput.value = '';
                discountInput.value = '0';
                dueInput.value = total;

                function calculateDue() {
                    const advance = parseInt(advanceInput.value) || 0;
                    const discount = parseInt(discountInput.value) || 0;
                    let due = total - advance - discount;
                    if(due < 0) due = 0;
                    dueInput.value = due;
                }

                advanceInput.oninput = calculateDue;
                discountInput.oninput = calculateDue;
                
                confirmModal.style.display = 'flex';
            });
        });

        closeConfirmModal.onclick = function() {
            confirmModal.style.display = 'none';
        }

        // Refund Modal Javascript
        const refundBtns = document.querySelectorAll('.refundBtn');

        refundBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const bookingId = this.dataset.id;
                const customerName = this.dataset.name;
                const advancePaid = parseFloat(this.dataset.advance) || 0;

                document.getElementById('refund_booking_id').value = bookingId;
                document.getElementById('refund_customer_name').value = customerName;
                document.getElementById('refund_advance_paid').value = advancePaid;
                document.getElementById('refundAmountInput').value = advancePaid; // Default refund amount is full advance

                refundModal.style.display = 'flex';
            });
        });

        closeRefundModal.onclick = function() {
            refundModal.style.display = 'none';
        }

        // Invoice Modal JavaScript
        const invoiceModal = document.getElementById('invoiceModal');
        const closeInvoice = document.getElementById('closeInvoice');
        const closeInvoice2 = document.getElementById('closeInvoice2');
        const invoiceBtns = document.querySelectorAll('.invoiceBtn');

        invoiceBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const persons = parseInt(this.dataset.person) || 0;
                const grandTotal = parseInt(this.dataset.total) || 0;
                const roomText = this.dataset.rooms || (this.dataset.room ? (this.dataset.room + ' (' + (this.dataset.ac || 'AC') + ')') : 'Houseboat Room');

                invoiceModal.style.display = 'flex';
                document.body.style.overflow = 'hidden';

                document.getElementById('inv_id').innerText = 'INV-' + this.dataset.id;
                document.getElementById('inv_date').innerText = new Date().toLocaleDateString();
                document.getElementById('inv_name').innerText = this.dataset.name;
                document.getElementById('inv_phone').innerText = this.dataset.phone;
                document.getElementById('inv_agent').innerText = this.dataset.agent;
                document.getElementById('inv_room').innerText = roomText;
                document.getElementById('inv_checkin').innerText = this.dataset.checkin;
                document.getElementById('inv_destination').innerText = this.dataset.destination;
                
                document.getElementById('inv_person').innerText = persons;
                
                const avgPrice = (persons > 0 && grandTotal > 0) ? Math.round(grandTotal / persons) : (parseInt(this.dataset.price) || 0);
                document.getElementById('inv_price').innerText = avgPrice > 0 ? avgPrice.toLocaleString() : '0';
                
                document.getElementById('inv_total').innerText = grandTotal.toLocaleString();
                document.getElementById('inv_subtotal').innerText = grandTotal.toLocaleString();
                document.getElementById('inv_grand').innerText = grandTotal.toLocaleString();

                document.getElementById('inv_advance').innerText = this.dataset.advance ? Number(this.dataset.advance).toLocaleString() : '0';
                document.getElementById('inv_discount').innerText = this.dataset.discount ? Number(this.dataset.discount).toLocaleString() : '0';
                document.getElementById('inv_due').innerText = this.dataset.due ? Number(this.dataset.due).toLocaleString() : '0';
                
                document.getElementById('inv_payment').innerText = this.dataset.payment || '-';
                document.getElementById('inv_confirmed').innerText = this.dataset.confirmed || '-';
            });
        });

        const closeInvoiceModal = function() {
            invoiceModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        closeInvoice.onclick = closeInvoiceModal;
        closeInvoice2.onclick = closeInvoiceModal;

        // html2canvas Invoice PDF/Image Download
        document.getElementById('downloadInvoice').onclick = function() {
            const invoiceArea = document.getElementById('invoiceArea');
            // Temporarily hide close buttons during canvas capture
            const closeBtn = document.getElementById('closeInvoice');
            closeBtn.style.display = 'none';

            html2canvas(invoiceArea, {
                scale: 3,
                useCORS: true,
                logging: false,
                backgroundColor: "#ffffff"
            }).then(canvas => {
                closeBtn.style.display = 'flex'; // Restore close button
                const link = document.createElement('a');
                link.download = 'Musafir-Houseboat-Invoice.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
            }).catch(err => {
                closeBtn.style.display = 'flex';
                console.error("html2canvas capture error:", err);
            });
        };
    </script>
</body>
</html>