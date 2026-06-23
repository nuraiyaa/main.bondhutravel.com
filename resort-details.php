<?php
include 'config/config.php';

date_default_timezone_set("Asia/Dhaka");

$checkin = $_GET['start_date'] ?? date("Y-m-d");
$checkout = $_GET['end_date'] ?? date("Y-m-d", strtotime("+1 day"));
$resort_id = $_GET['id'] ?? 1;

// Fetch Resort Details
$resort_res = $mysqli->query("SELECT * FROM resorts WHERE id = '$resort_id' LIMIT 1");
$resort = $resort_res->fetch_assoc();
if (!$resort) {
    header("Location: resorts.php");
    exit();
}

$today = date("Y-m-d");
if ($checkin < $today) {
    $checkin = $today;
}
if ($checkout <= $checkin) {
    $checkout = date("Y-m-d", strtotime($checkin . " +1 day"));
}

// Total nights
$diff = (strtotime($checkout) - strtotime($checkin)) / (60*60*24);
$total_night = max(1, $diff);

// Fetch Rooms
$rooms = $mysqli->query("
SELECT *
FROM rooms
WHERE resort_id = '$resort_id'
AND status = 1
");

// Fetch booked room IDs for the selected dates
$booked_room_ids = [];
$booked_query = "
    SELECT rbr.room_id
    FROM resort_booking_rooms rbr
    INNER JOIN resort_booking rb ON rb.id = rbr.booking_id
    WHERE rb.status = 'confirmed'
    AND (
        '$checkin' < rb.checkout
        AND
        '$checkout' > rb.checkin
    )
";
$booked_res = $mysqli->query($booked_query);
if ($booked_res) {
    while ($b_row = $booked_res->fetch_assoc()) {
        $booked_room_ids[] = (int)$b_row['room_id'];
    }
}

// Fetch all room galleries for active rooms of this resort to preload them in JS (fast loading)
$gallery_items = $mysqli->query("
    SELECT rg.* 
    FROM room_gallery rg 
    INNER JOIN rooms r ON rg.room_id = r.id 
    WHERE r.resort_id = '$resort_id' AND r.status = 1
");
$galleries = [];
if ($gallery_items) {
    while ($row = $gallery_items->fetch_assoc()) {
        $galleries[$row['room_id']][] = [
            'type' => $row['type'],
            'file' => $row['file']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($resort['name']) ?> - Bondhu Travel</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <?php include 'head.php'; ?>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --accent: #06b6d4;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #0f172a;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-400: #94a3b8;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            
            --r-lg: 16px;
            --r-xl: 24px;
            --shadow-md: 0 4px 20px -2px rgba(0, 0, 0, 0.08);
            --shadow-xl: 0 20px 40px -5px rgba(15, 23, 42, 0.1);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #fafbfc;
            color: var(--slate-800);
            margin: 0;
            padding: 0;
        }

        /* Hero Banner Section */
        .resort-hero {
            position: relative;
            height: 480px;
            overflow: hidden;
            background: var(--dark);
            color: #fff;
            display: flex;
            align-items: flex-end;
            padding: 50px 0;
        }

        .hero-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.65;
            filter: brightness(0.85);
            transform: scale(1.02);
            transition: transform 8s ease;
        }

        .resort-hero:hover .hero-bg {
            transform: scale(1.05);
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(15, 23, 42, 0.9) 0%, rgba(15, 23, 42, 0.2) 60%, transparent 100%);
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
            padding: 0 20px;
            box-sizing: border-box;
        }

        .resort-tag {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 6px 16px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            display: inline-block;
            margin-bottom: 15px;
            border: 1px solid rgba(255, 255, 255, 0.25);
        }

        .resort-title {
            font-size: 48px;
            font-weight: 800;
            margin: 0 0 10px 0;
            letter-spacing: -1px;
            line-height: 1.1;
        }

        .resort-desc-hero {
            font-size: 16px;
            opacity: 0.85;
            max-width: 700px;
            margin: 0 0 20px 0;
            line-height: 1.6;
        }

        .resort-meta-hero {
            display: flex;
            gap: 24px;
            font-size: 14px;
            font-weight: 600;
        }

        .resort-meta-hero span {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .resort-meta-hero i {
            color: var(--accent);
        }

        /* Date selection control bar */
        .date-bar {
            background: #fff;
            border-bottom: 1px solid var(--slate-200);
            padding: 20px 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.02);
        }

        .date-box-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .date-selectors {
            display: flex;
            align-items: center;
            background: var(--slate-100);
            border-radius: 16px;
            padding: 6px;
            gap: 10px;
            flex-grow: 1;
            max-width: 800px;
        }

        .nav-btn {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            border: none;
            background: #fff;
            color: var(--slate-700);
            font-size: 16px;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .nav-btn:hover {
            background: var(--primary);
            color: #fff;
        }

        .date-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            flex-grow: 1;
        }

        .date-item {
            position: relative;
            background: #fff;
            border-radius: 12px;
            padding: 8px 16px;
            box-shadow: var(--shadow-sm);
        }

        .date-item label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            color: var(--slate-400);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .date-item input {
            border: none;
            background: transparent;
            font-weight: 700;
            font-size: 14px;
            color: var(--dark);
            width: 100%;
            outline: none;
            cursor: pointer;
        }

        .night-badge {
            background: var(--primary);
            color: #fff;
            padding: 10px 18px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            white-space: nowrap;
        }

        .search-btn {
            background: linear-gradient(135deg, var(--dark) 0%, #1e293b 100%);
            color: #fff;
            padding: 14px 28px;
            border-radius: 16px;
            font-weight: 700;
            font-size: 15px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.15);
        }

        .search-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.25);
        }

        /* Main layout split */
        .main-layout {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
            box-sizing: border-box;
        }

        /* Room list on left */
        .room-list-wrap {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .section-header {
            margin-bottom: 5px;
        }

        .section-header h2 {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            margin: 0;
        }

        .section-header p {
            color: var(--slate-600);
            margin: 5px 0 0 0;
            font-size: 15px;
        }

        .room-card {
            background: #fff;
            border-radius: var(--r-xl);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            overflow: hidden;
            display: grid;
            grid-template-columns: 1.2fr 1.8fr;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .room-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
            border-color: var(--slate-300);
        }

        .room-img-wrap {
            position: relative;
            height: 100%;
            min-height: 250px;
        }

        .room-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .discount-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--danger);
            color: #fff;
            padding: 6px 12px;
            border-radius: 50px;
            font-weight: 800;
            font-size: 12px;
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.25);
            z-index: 2;
        }

        .room-info {
            padding: 30px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .room-info h3 {
            font-size: 22px;
            font-weight: 800;
            margin: 0 0 12px 0;
            color: var(--dark);
        }

        .features {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }

        .features span {
            background: var(--slate-100);
            color: var(--slate-700);
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .room-rates-info {
            display: flex;
            gap: 20px;
            background: var(--slate-50);
            padding: 10px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 12px;
            color: var(--slate-600);
        }

        .room-rates-info strong {
            color: var(--dark);
        }

        .room-bottom {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-top: 1px solid var(--slate-100);
            padding-top: 20px;
        }

        .price-box {
            display: flex;
            flex-direction: column;
        }

        .price-box small {
            font-size: 12px;
            color: var(--slate-400);
            font-weight: 600;
        }

        .price-box h4 {
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
            margin: 4px 0 2px 0;
        }

        .price-box p {
            font-size: 11px;
            color: var(--slate-400);
            margin: 0;
            font-weight: 600;
        }

        .action-box {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .details-link-btn {
            background: none;
            border: none;
            color: var(--primary);
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            padding: 0;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: color 0.2s;
        }

        .details-link-btn:hover {
            color: var(--primary-hover);
        }

        .reserve-btn {
            background: var(--dark);
            color: #fff;
            border: none;
            border-radius: 50px;
            padding: 12px 24px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.1);
        }

        .reserve-btn:hover {
            background: var(--primary);
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(37, 99, 235, 0.2);
        }

        .reserve-btn.active {
            background: var(--success);
            color: #fff;
            box-shadow: 0 6px 15px rgba(16, 185, 129, 0.25);
        }

        .reserve-btn.disabled, .reserve-btn[disabled] {
            background: var(--slate-200) !important;
            color: var(--slate-400) !important;
            cursor: not-allowed !important;
            pointer-events: none !important;
            box-shadow: none !important;
            transform: none !important;
        }

        /* Slide-out Cart Drawer */
        .summary-box {
            position: fixed !important;
            top: 0;
            right: 0;
            bottom: 0;
            width: 420px;
            height: 100vh;
            background: #fff;
            z-index: 20010;
            box-shadow: -10px 0 40px rgba(15, 23, 42, 0.15);
            transform: translateX(100%);
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            overflow-y: auto;
            box-sizing: border-box;
            border-left: 1px solid var(--slate-100);
            padding: 30px !important;
            display: flex;
            flex-direction: column;
        }

        .summary-box.open-drawer {
            transform: translateX(0) !important;
        }

        .summary-box h3 {
            font-size: 20px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 15px 0;
        }

        .summary-dates {
            background: var(--slate-50);
            border-radius: 12px;
            padding: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            font-weight: 700;
            color: var(--slate-700);
            margin-bottom: 20px;
            border: 1px dashed var(--slate-200);
        }

        .summary-items {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 20px;
            max-height: 200px;
            overflow-y: auto;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            font-weight: 600;
            color: var(--slate-700);
        }

        .summary-item .remove-room-btn {
            background: none;
            border: none;
            color: var(--danger);
            cursor: pointer;
            padding: 2px;
            font-size: 12px;
        }

        /* Coupon style */
        .coupon-wrap {
            margin-top: 15px;
            margin-bottom: 20px;
        }

        .coupon-box {
            display: flex;
            gap: 10px;
        }

        .coupon-box input {
            flex-grow: 1;
            border: 1px solid var(--slate-300);
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 13px;
            outline: none;
            text-transform: uppercase;
        }

        .coupon-box input:focus {
            border-color: var(--primary);
        }

        .coupon-apply-btn {
            background: var(--dark);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 8px 16px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .coupon-apply-btn:hover { background: var(--primary); }

        .coupon-status {
            font-size: 11px;
            margin-top: 6px;
            font-weight: 700;
        }

        .coupon-status.success { color: var(--success); }
        .coupon-status.error { color: var(--danger); }

        /* Calculation Breakdown sheet */
        .price-breakdown {
            border-top: 1px solid var(--slate-100);
            padding-top: 20px;
            margin-bottom: 25px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .breakdown-row {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            color: var(--slate-600);
            font-weight: 600;
        }

        .breakdown-row.discount {
            color: var(--danger);
        }

        .breakdown-row.total {
            border-top: 2px dashed var(--slate-200);
            padding-top: 15px;
            font-size: 20px;
            font-weight: 800;
            color: var(--dark);
        }

        .checkout-btn {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%);
            color: #fff;
            width: 100%;
            height: 52px;
            border-radius: 16px;
            font-weight: 700;
            font-size: 15px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.2);
        }

        .checkout-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.35);
        }

        /* VIEW DETAILS MODAL */
        .room-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
            z-index: 20020;
            padding: 20px;
        }

        .modal-wrapper {
            background: #fff;
            border-radius: var(--r-xl);
            width: 100%;
            max-width: 800px;
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            animation: modalFadeIn 0.3s ease;
        }

        .modal-header {
            padding: 20px 30px;
            background: var(--dark);
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 22px;
            font-weight: 800;
            margin: 0;
        }

        .close-modal {
            font-size: 28px;
            cursor: pointer;
            color: var(--slate-400);
            transition: color 0.2s;
        }

        .close-modal:hover { color: #fff; }

        .modal-body {
            padding: 30px;
            overflow-y: auto;
            flex-grow: 1;
        }

        /* Gallery in Modal */
        .gallery {
            margin-bottom: 25px;
        }

        .main-media {
            width: 100%;
            height: 380px;
            border-radius: var(--r-lg);
            overflow: hidden;
            background: var(--slate-900);
            position: relative;
        }

        .main-media img, .main-media video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .video-wrapper {
            width: 100%;
            height: 100%;
            position: relative;
        }

        .video-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0,0,0,0.3);
            color: #fff;
            font-size: 48px;
            cursor: pointer;
        }

        .thumbs {
            display: flex;
            gap: 10px;
            margin-top: 12px;
            overflow-x: auto;
            padding-bottom: 5px;
        }

        .thumbs img, .thumbs .video-thumb {
            width: 90px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid transparent;
            overflow: hidden;
            position: relative;
            background: var(--slate-100);
        }

        .thumbs img.active-thumb, .thumbs .video-thumb.active-thumb {
            border-color: var(--primary);
        }

        .video-thumb video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .video-thumb span {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            background: rgba(0,0,0,0.4);
            font-size: 16px;
        }

        .modal-info {
            display: flex;
            gap: 15px;
            font-size: 13px;
            font-weight: 700;
            color: var(--slate-600);
            margin-bottom: 20px;
            background: var(--slate-50);
            padding: 12px 18px;
            border-radius: 12px;
        }

        .modal-section h4 {
            font-size: 16px;
            font-weight: 800;
            color: var(--dark);
            margin: 25px 0 10px 0;
        }

        .modal-section ul {
            padding-left: 20px;
            margin: 0;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .modal-section li {
            font-size: 14px;
            color: var(--slate-700);
            line-height: 1.5;
        }

        /* CHECKOUT MODAL */
        .checkout-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
            z-index: 20030;
            padding: 20px;
        }

        .checkout-box {
            background: #fff;
            border-radius: var(--r-xl);
            width: 100%;
            max-width: 480px;
            box-shadow: var(--shadow-xl);
            padding: 30px;
            position: relative;
            animation: modalFadeIn 0.3s ease;
        }

        .close-checkout {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 24px;
            cursor: pointer;
            color: var(--slate-400);
        }

        .checkout-box h3 {
            font-size: 22px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 20px 0;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-600);
            text-transform: uppercase;
        }

        .form-group input {
            width: 100%;
            height: 48px;
            border-radius: 12px;
            border: 1px solid var(--slate-300);
            padding: 0 14px;
            font-size: 14px;
            outline: none;
            box-sizing: border-box;
        }

        .form-group input:focus {
            border-color: var(--primary);
        }

        .checkout-summary-compact {
            background: var(--slate-50);
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .checkout-summary-compact div {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .checkout-summary-compact div:last-child {
            margin-bottom: 0;
            border-top: 1px solid var(--slate-200);
            padding-top: 8px;
            font-weight: 800;
            color: var(--primary);
        }

        .submit-btn {
            background: var(--success);
            color: #fff;
            border: none;
            border-radius: 16px;
            height: 52px;
            width: 100%;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.2);
        }

        .submit-btn:hover {
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.35);
        }

        /* SUCCESS POPUP */
        .success-popup {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(10px);
            align-items: center;
            justify-content: center;
            z-index: 20040;
        }

        .popup-box {
            background: #fff;
            border-radius: 30px;
            padding: 40px;
            width: 90%;
            max-width: 400px;
            text-align: center;
            box-shadow: var(--shadow-xl);
            animation: modalFadeIn 0.3s ease;
        }

        .success-icon {
            width: 70px;
            height: 70px;
            background: var(--success);
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin: 0 auto 20px auto;
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
        }

        .popup-box h3 {
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 12px 0;
        }

        .popup-box p {
            font-size: 15px;
            color: var(--slate-600);
            line-height: 1.6;
            margin: 0 0 25px 0;
        }

        .ok-btn {
            background: var(--dark);
            color: #fff;
            border: none;
            border-radius: 16px;
            height: 48px;
            width: 100%;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }

        .ok-btn:hover { background: #1e293b; }

        /* MOBILE RESPONSIVE OVERRIDES */
        @media (max-width: 991px) {
            
            .resort-hero {
                height: 350px;
            }
            
            .resort-title {
                font-size: 32px;
            }

            .summary-box {
                top: auto !important;
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                height: auto !important;
                max-height: 85vh !important;
                border-radius: 24px 24px 0 0 !important;
                border-left: none !important;
                box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.15) !important;
                transform: translateY(105%) !important;
                padding: 30px 24px 24px 24px !important;
            }

            .summary-box.open-drawer {
                transform: translateY(0) !important;
            }

            .drawer-handle {
                display: block;
                width: 50px;
                height: 5px;
                background: var(--slate-300);
                border-radius: 10px;
                position: absolute;
                top: 10px;
                left: 50%;
                transform: translateX(-50%);
            }

            .drawer-header {
                padding-bottom: 10px;
                margin-bottom: 15px;
                position: relative;
            }
        }

        @media (max-width: 768px) {
            .date-box-container {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }
            
            .date-selectors {
                max-width: 100%;
            }
            
            .search-btn {
                width: 100%;
                justify-content: center;
                height: 50px;
            }
            
            .modal-wrapper {
                max-height: 95vh;
            }
            
            .main-media {
                height: 250px;
            }
        }

        @media (max-width: 600px) {
            .resort-hero {
                height: 280px;
                padding: 30px 0;
            }
            
            .resort-title {
                font-size: 26px;
            }
            
            .resort-desc-hero {
                font-size: 14px;
                line-height: 1.5;
            }
            
            .resort-meta-hero {
                flex-direction: column;
                gap: 8px;
            }
            
            .room-card {
                grid-template-columns: 1fr;
            }
            
            .room-img-wrap {
                height: 200px;
                min-height: auto;
            }
            
            .room-info {
                padding: 20px;
            }
            
            .room-rates-info {
                flex-direction: column;
                gap: 6px;
                padding: 10px 14px;
            }
            
            .room-bottom {
                flex-direction: column;
                align-items: stretch;
                gap: 15px;
            }
            
            .action-box {
                justify-content: space-between;
            }
            
            .modal-section ul {
                grid-template-columns: 1fr;
            }
            
            .modal-info {
                flex-direction: column;
                gap: 8px;
            }
        }

        /* Universal Side Drawer Overlay */
        .drawer-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 20000;
            animation: fadeInOverlay 0.3s ease;
        }

        @keyframes fadeInOverlay {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .drawer-overlay.active {
            display: block;
        }

        /* Drawer Header */
        .drawer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--slate-100);
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .close-drawer-btn {
            background: none;
            border: none;
            font-size: 28px;
            color: var(--slate-400);
            cursor: pointer;
            padding: 5px;
            transition: color 0.2s;
        }

        .close-drawer-btn:hover {
            color: var(--danger);
        }

        /* Floating Cart Button */
        .floating-cart-btn {
            display: none;
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: var(--dark);
            color: #fff;
            border-radius: 50%;
            z-index: 999;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.25);
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            animation: slideInCartBtn 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes slideInCartBtn {
            from { transform: scale(0) translateY(50px); opacity: 0; }
            to { transform: scale(1) translateY(0); opacity: 1; }
        }

        .floating-cart-btn.visible {
            display: flex;
        }

        .floating-cart-btn:hover {
            background: var(--primary);
            transform: scale(1.08);
            box-shadow: 0 12px 30px rgba(37, 99, 235, 0.35);
        }

        .floating-cart-btn i {
            font-size: 22px;
        }

        .floating-cart-btn .cart-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger);
            color: #fff;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            font-size: 11px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #fff;
        }

    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <!-- HERO SECTION -->
    <section class="resort-hero">
        <img src="assets/images/<?= htmlspecialchars($resort['image']) ?>" class="hero-bg" onerror="this.onerror=null;this.src='assets/images/placeholder.jpg';" fetchpriority="high">
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <span class="resort-tag">Saint Martin's Choice</span>
            <h1 class="resort-title"><?= htmlspecialchars($resort['name']) ?></h1>
            <p class="resort-desc-hero"><?= htmlspecialchars($resort['description']) ?></p>
            
            <div class="resort-meta-hero">
                <span><i class="fa fa-location-dot"></i> <?= htmlspecialchars($resort['location']) ?></span>
                <span><i class="fa fa-star"></i> 4.8 / 5.0 (Review Rating)</span>
                <span><i class="fa fa-percent"></i> <?= $resort['discount'] ?>% Off Active</span>
            </div>
        </div>
    </section>

    <!-- DATE CONTROL SEARCH BAR -->
    <section class="date-bar">
        <div class="date-box-container">
            <div class="date-selectors">
                <button class="nav-btn" id="prevBtn"><i class="fa fa-chevron-left"></i></button>
                
                <div class="date-inputs">
                    <div class="date-item">
                        <label>Check In</label>
                        <input type="text" id="checkin" value="<?= $checkin ?>">
                    </div>
                    <div class="date-item">
                        <label>Check Out</label>
                        <input type="text" id="checkout" value="<?= $checkout ?>">
                    </div>
                </div>
                
                <button class="nav-btn" id="nextBtn"><i class="fa fa-chevron-right"></i></button>
                <div class="night-badge" id="nightCount"><?= $total_night ?> Night<?= $total_night > 1 ? 's' : '' ?></div>
            </div>
            
            <button class="search-btn" id="updateBtn">
                <span>Search Rooms</span>
                <i class="fa fa-arrow-right"></i>
            </button>
        </div>
    </section>

    <!-- MAIN GRID LAYOUT -->
    <div class="main-layout">
        
        <!-- ROOM CARDS GRID -->
        <div class="room-list-wrap">
            <div class="section-header">
                <h2>Select Your Cottage / Room</h2>
                <p>Verify prices and availability for the selected dates</p>
            </div>
            
            <?php if ($rooms->num_rows > 0): ?>
                <?php while ($room = $rooms->fetch_assoc()): ?>
                    <div class="room-card" 
                         data-id="<?= $room['id'] ?>"
                         data-price="<?= $room['price'] ?>"
                         data-weekday-price="<?= $room['weekday_price'] ?? '' ?>"
                         data-weekend-price="<?= $room['weekend_price'] ?? '' ?>"
                         data-room="<?= htmlspecialchars($room['name']) ?>">
                         
                        <div class="room-img-wrap">
                            <img src="assets/images/rooms/<?= htmlspecialchars($room['image']) ?>" onerror="this.onerror=null;this.src='assets/images/placeholder.jpg';" loading="lazy" decoding="async">
                            <?php if ($resort['discount'] > 0): ?>
                                <div class="discount-badge"><?= $resort['discount'] ?>% OFF</div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="room-info">
                            <div>
                                <h3><?= htmlspecialchars($room['name']) ?></h3>
                                <div class="features">
                                    <span><i class="fa fa-bed"></i> <?= htmlspecialchars($room['bed_type'] ?? 'Double Bed') ?></span>
                                    <span><i class="fa fa-user"></i> Max <?= $room['max_guest'] ?> Guests</span>
                                    <span><i class="fa fa-tv"></i> LED TV</span>
                                    <span><i class="fa fa-coffee"></i> Kettle</span>
                                </div>
                                <div class="room-rates-info">
                                    <span>Base: <strong>Tk <?= number_format($room['price']) ?></strong></span>
                                    <span>Weekday: <strong>Tk <?= $room['weekday_price'] ? number_format($room['weekday_price']) : number_format($room['price']) ?></strong></span>
                                    <span>Weekend: <strong>Tk <?= $room['weekend_price'] ? number_format($room['weekend_price']) : number_format($room['price']) ?></strong></span>
                                </div>
                            </div>
                            
                            <div class="room-bottom">
                                <div class="price-box">
                                    <small>Rate for stay</small>
                                    <h4 class="calc-room-price">Tk 0</h4>
                                    <p>Excludes taxes & discount</p>
                                </div>
                                
                                <div class="action-box">
                                    <button class="details-link-btn view-details-btn"
                                            data-id="<?= $room['id'] ?>"
                                            data-name="<?= htmlspecialchars($room['name']) ?>"
                                            data-image="<?= htmlspecialchars($room['image']) ?>"
                                            data-price="<?= $room['price'] ?>"
                                            data-bed="<?= htmlspecialchars($room['bed_type']) ?>"
                                            data-guest="<?= $room['max_guest'] ?>"
                                            data-desc="<?= htmlspecialchars($room['description']) ?>"
                                            data-size="<?= htmlspecialchars($room['size']) ?>"
                                            data-smoking="<?= htmlspecialchars($room['smoking']) ?>"
                                            data-amenities="<?= htmlspecialchars($room['amenities'] ?? 'Sea View,Attached Washroom') ?>"
                                            data-services="<?= htmlspecialchars($room['services'] ?? '24h Room Service,Wifi') ?>"
                                            data-food="<?= htmlspecialchars($room['food'] ?? 'Complimentary Breakfast') ?>">
                                        Details →
                                    </button>
                                    <?php if (in_array((int)$room['id'], $booked_room_ids)): ?>
                                        <button class="reserve-btn disabled" disabled>Not Available</button>
                                    <?php else: ?>
                                        <button class="reserve-btn">Reserve</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card" style="text-align: center; padding: 60px; color: var(--slate-400);">
                    <i class="fa fa-hotel" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <h3>No Rooms Available</h3>
                    <p>There are no active rooms available for the selected dates. Try other dates.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT SIDE: STICKY BILLING SHEET -->
        <div class="summary-box">
            <!-- Mobile drawer header -->
            <div class="drawer-header">
                <div class="drawer-handle"></div>
                <button class="close-drawer-btn" id="closeDrawerBtn">&times;</button>
            </div>
            <h3>Booking Summary</h3>
            
            <div class="summary-dates">
                <span id="sumCheckin"><?= $checkin ?></span>
                <i class="fa fa-arrow-right"></i>
                <span id="sumCheckout"><?= $checkout ?></span>
            </div>
            
            <div class="summary-items" id="roomList">
                <div style="color: var(--slate-400); font-size: 13px; text-align: center; padding: 20px;">No rooms reserved yet.</div>
            </div>
            
            <!-- COUPON INPUT -->
            <div class="coupon-wrap">
                <div class="coupon-box">
                    <input type="text" id="couponCodeInput" placeholder="Enter Coupon Code">
                    <button class="coupon-apply-btn" id="applyCouponBtn">Apply</button>
                </div>
                <div class="coupon-status" id="couponStatus"></div>
            </div>

            <!-- PRICING SHEET -->
            <div class="price-breakdown">
                <div class="breakdown-row">
                    <span>Room Net</span>
                    <span id="netTotal">Tk 0</span>
                </div>
                
                <div class="breakdown-row discount" id="resortDiscountRow" style="display: none;">
                    <span>Resort Discount (<span id="resortDiscountRate"><?= $resort['discount'] ?></span>%)</span>
                    <span>-Tk <span id="resortDiscountVal">0</span></span>
                </div>

                <div class="breakdown-row discount" id="couponDiscountRow" style="display: none;">
                    <span>Coupon Discount (<span id="appliedCouponCode"></span>)</span>
                    <span>-Tk <span id="couponDiscountVal">0</span></span>
                </div>

                <div class="breakdown-row">
                    <span>Tax (<span id="taxRatePercent"><?= $resort['tax'] ?></span>%)</span>
                    <span>+Tk <span id="taxVal">0</span></span>
                </div>

                <div class="breakdown-row total">
                    <span>Total Price</span>
                    <span id="totalPrice">Tk 0</span>
                </div>
            </div>

            <button class="checkout-btn" id="proceedCheckoutBtn">Book Rooms Now</button>
        </div>

    </div>

    <!-- ROOM DETAILS MODAL -->
    <div class="room-modal" id="roomModal">
        <div class="modal-wrapper">
            <div class="modal-header">
                <h2 id="modalTitle">Room Details</h2>
                <span class="close-modal">&times;</span>
            </div>
            
            <div class="modal-body">
                <!-- Gallery slider/thumbnails -->
                <div class="gallery">
                    <div class="main-media">
                        <img id="mainImage">
                        <div class="video-wrapper" id="videoWrapper" style="display:none;">
                            <video id="mainVideo" controls>
                                <source id="mainVideoSrc" type="video/mp4">
                            </video>
                        </div>
                    </div>
                    <div class="thumbs" id="thumbContainer"></div>
                </div>

                <div class="modal-info">
                    <span id="modalBed"></span>
                    <span id="modalGuest"></span>
                    <span id="modalSize"></span>
                    <span id="modalSmoking"></span>
                </div>

                <p id="modalDesc" style="line-height:1.6; color:var(--slate-700); margin-bottom:25px;"></p>

                <div class="modal-section">
                    <h4>Room Amenities</h4>
                    <ul id="amenitiesList"></ul>
                </div>

                <div class="modal-section">
                    <h4>Services & Extras</h4>
                    <ul id="servicesList"></ul>
                </div>

                <div class="modal-section">
                    <h4>Food & Drink</h4>
                    <ul id="foodList"></ul>
                </div>
            </div>
        </div>
    </div>

    <!-- CHECKOUT COMPLETE BOOKING MODAL -->
    <div class="checkout-modal" id="checkoutModal">
        <div class="checkout-box">
            <span class="close-checkout" id="closeCheckout">&times;</span>
            <h3>Confirm Reservation</h3>
            
            <form id="bookingForm">
                <div class="checkout-summary-compact">
                    <div>
                        <span>Dates</span>
                        <span><span id="formCheckin"></span> to <span id="formCheckout"></span></span>
                    </div>
                    <div>
                        <span>Nights</span>
                        <span id="formNights"></span>
                    </div>
                    <div>
                        <span>Total Bill</span>
                        <span id="formTotal"></span>
                    </div>
                </div>

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" id="name" placeholder="Enter your name" required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" id="phone" placeholder="Enter phone number" required>
                </div>

                <div class="form-group">
                    <label>Total Guests</label>
                    <input type="number" id="guests" placeholder="Count of guests" min="1" required>
                </div>

                <button type="submit" class="submit-btn">Complete Reservation</button>
            </form>
        </div>
    </div>

    <!-- SUCCESS CONFIRMATION POPUP -->
    <div class="success-popup" id="successPopup">
        <div class="popup-box">
            <div class="success-icon"><i class="fa fa-check"></i></div>
            <h3>Booking Confirmed!</h3>
            <p>আপনার বুকিং সফলভাবে সম্পন্ন হয়েছে। আমাদের একজন প্রতিনিধি দ্রুত আপনার সাথে যোগাযোগ করবেন।</p>
            <button class="ok-btn" onclick="redirectNow()">Done</button>
        </div>
    </div>

    <!-- Drawer Overlay Backdrop -->
    <div class="drawer-overlay" id="drawerOverlay"></div>

    <!-- Floating Cart Button -->
    <div class="floating-cart-btn" id="floatingCartBtn">
        <i class="fa fa-shopping-cart"></i>
        <span class="cart-badge" id="cartBadge">0</span>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        const resortId = <?= (int)$resort_id ?>;
        const roomGalleries = <?= json_encode($galleries) ?>;
        const taxRate = parseFloat(document.getElementById('taxRatePercent').innerText) || 0;
        const discountRate = parseFloat(document.getElementById('resortDiscountRate').innerText) || 0;
        
        let customDatePrices = {}; // Stores { roomId: { date: price } }
        let selectedRooms = {};
        let couponData = null; // Stores coupon type, value, code
        
        // Initialize Calendar pickers
        let checkinPicker, checkoutPicker;
        document.addEventListener("DOMContentLoaded", () => {
            checkinPicker = flatpickr("#checkin", {
                dateFormat: "Y-m-d",
                minDate: "today",
                onChange: onDateRangeChange
            });

            checkoutPicker = flatpickr("#checkout", {
                dateFormat: "Y-m-d",
                minDate: "today",
                onChange: onDateRangeChange
            });
        });

        // Trigger updates when dates change
        function onDateRangeChange() {
            let inVal = checkinPicker.input.value;
            let outVal = checkoutPicker.input.value;
            
            let inDate = new Date(inVal);
            let outDate = new Date(outVal);
            
            if (outDate <= inDate) {
                outDate.setDate(inDate.getDate() + 1);
                checkoutPicker.setDate(outDate, true);
                outVal = checkoutPicker.input.value;
            }
            
            // Calculate nights
            let diff = Math.round((outDate - inDate) / (1000 * 60 * 60 * 24));
            document.getElementById("nightCount").innerText = diff + " Night" + (diff > 1 ? "s" : "");
            
            document.getElementById("sumCheckin").innerText = inVal;
            document.getElementById("sumCheckout").innerText = outVal;
            
            // Load custom overrides for this date range, then re-calculate
            fetchCustomDatePrices(inVal, outVal);
        }

        // Fetch overrides for rooms
        function fetchCustomDatePrices(start, end) {
            fetch(`get_room_date_prices.php?start_date=${start}&end_date=${end}`)
                .then(res => res.json())
                .then(data => {
                    customDatePrices = data;
                    calculateRoomPrices();
                    updateSummary();
                })
                .catch(err => {
                    console.error("Error loading date overrides:", err);
                    calculateRoomPrices();
                    updateSummary();
                });
        }

        // Day checking helper
        function isWeekendDay(dateStr) {
            const date = new Date(dateStr + "T00:00:00"); // Force local timezone parsing
            const day = date.getDay(); // 0: Sun, 1: Mon, ..., 5: Fri, 6: Sat
            return day === 5 || day === 6; // Friday and Saturday are Bangladesh weekends
        }

        // Loop dates helper
        function getStayDates() {
            let dates = [];
            let startStr = checkinPicker.input.value;
            let endStr = checkoutPicker.input.value;
            
            let current = new Date(startStr + "T00:00:00"); // Force local timezone parsing
            let end = new Date(endStr + "T00:00:00");
            
            while (current < end) {
                let yyyy = current.getFullYear();
                let mm = String(current.getMonth() + 1).padStart(2, '0');
                let dd = String(current.getDate()).padStart(2, '0');
                dates.push(`${yyyy}-${mm}-${dd}`);
                current.setDate(current.getDate() + 1);
            }
            return dates;
        }

        // Calculate and display price for each room card
        function calculateRoomPrices() {
            const dates = getStayDates();
            
            document.querySelectorAll(".room-card").forEach(card => {
                const roomId = card.dataset.id;
                const basePrice = parseFloat(card.dataset.price);
                const wkdayPrice = parseFloat(card.dataset.weekdayPrice) || basePrice;
                const wkendPrice = parseFloat(card.dataset.weekendPrice) || basePrice;
                
                let roomTotal = 0;
                dates.forEach(d => {
                    // Pricing Hierarchy: Custom override -> Weekend -> Weekday -> Base
                    if (customDatePrices[roomId] && customDatePrices[roomId][d]) {
                        roomTotal += parseFloat(customDatePrices[roomId][d]);
                    } else if (isWeekendDay(d)) {
                        roomTotal += wkendPrice;
                    } else {
                        roomTotal += wkdayPrice;
                    }
                });
                
                // Save calculated price for quick lookup
                card.dataset.calculatedPrice = roomTotal;
                
                // Update UI inside card
                card.querySelector(".calc-room-price").innerText = "Tk " + roomTotal.toLocaleString();
            });
        }

        // Reservation state management
        document.querySelectorAll(".room-card").forEach(card => {
            const btn = card.querySelector(".reserve-btn");
            if (btn) {
                btn.onclick = () => {
                    if (btn.disabled || btn.classList.contains("disabled")) return;
                    const roomId = card.dataset.id;
                    const roomName = card.dataset.room;
                    if (selectedRooms[roomId]) {
                        delete selectedRooms[roomId];
                        btn.innerText = "Reserve";
                        btn.classList.remove("active");
                    } else {
                        selectedRooms[roomId] = {
                            name: roomName,
                            price: parseFloat(card.dataset.calculatedPrice)
                        };
                        btn.innerText = "Reserved ✓";
                        btn.classList.add("active");
                        openDrawer();
                    }
                    updateSummary();
                };
            }
        });

        // Update billing summary sheet
        function updateSummary() {
            let roomNetTotal = 0;
            let html = "";
            
            const keys = Object.keys(selectedRooms);
            
            if (keys.length === 0) {
                document.getElementById("roomList").innerHTML = '<div style="color: var(--slate-400); font-size: 13px; text-align: center; padding: 20px;">No rooms reserved yet.</div>';
                document.getElementById("netTotal").innerText = "Tk 0";
                document.getElementById("totalPrice").innerText = "Tk 0";
                document.getElementById("resortDiscountRow").style.display = "none";
                document.getElementById("couponDiscountRow").style.display = "none";
                document.getElementById("taxVal").innerText = "0";
                
                // Hide floating cart button and close drawer
                if (document.getElementById("floatingCartBtn")) {
                    document.getElementById("floatingCartBtn").classList.remove("visible");
                }
                closeDrawer();
                return;
            }
            
            keys.forEach(roomId => {
                const name = selectedRooms[roomId].name;
                // Read current calculated price for the dates selected
                const card = document.querySelector(`.room-card[data-id="${roomId}"]`);
                if (card) {
                    selectedRooms[roomId].price = parseFloat(card.dataset.calculatedPrice);
                }
                
                let roomPrice = selectedRooms[roomId].price;
                roomNetTotal += roomPrice;
                
                html += `
                    <div class="summary-item">
                        <span><strong>${name}</strong></span>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span>Tk ${roomPrice.toLocaleString()}</span>
                            <button class="remove-room-btn" onclick="removeRoom('${roomId}')"><i class="fa-solid fa-trash"></i></button>
                        </div>
                    </div>
                `;
            });
            
            document.getElementById("roomList").innerHTML = html;
            document.getElementById("netTotal").innerText = "Tk " + roomNetTotal.toLocaleString();
            
            // Resort Discount calculation
            let resortDiscountVal = 0;
            if (discountRate > 0) {
                resortDiscountVal = roomNetTotal * (discountRate / 100);
                document.getElementById("resortDiscountVal").innerText = resortDiscountVal.toLocaleString();
                document.getElementById("resortDiscountRow").style.display = "flex";
            } else {
                document.getElementById("resortDiscountRow").style.display = "none";
            }
            
            let amountAfterResortDisc = roomNetTotal - resortDiscountVal;
            
            // Coupon Discount calculation
            let couponDiscountVal = 0;
            if (couponData) {
                if (amountAfterResortDisc < couponData.min_amount) {
                    // Cancel coupon if amount is below minimum
                    couponData = null;
                    document.getElementById("couponStatus").innerText = "Coupon removed: Minimum amount not met.";
                    document.getElementById("couponStatus").className = "coupon-status error";
                    document.getElementById("couponDiscountRow").style.display = "none";
                } else {
                    if (couponData.type === 'percentage') {
                        couponDiscountVal = amountAfterResortDisc * (couponData.value / 100);
                    } else {
                        couponDiscountVal = couponData.value;
                    }
                    document.getElementById("couponDiscountVal").innerText = couponDiscountVal.toLocaleString();
                    document.getElementById("appliedCouponCode").innerText = couponData.code;
                    document.getElementById("couponDiscountRow").style.display = "flex";
                }
            } else {
                document.getElementById("couponDiscountRow").style.display = "none";
            }
            
            let amountAfterCoupon = amountAfterResortDisc - couponDiscountVal;
            if (amountAfterCoupon < 0) amountAfterCoupon = 0;
            
            // Tax calculation
            let taxVal = amountAfterCoupon * (taxRate / 100);
            document.getElementById("taxVal").innerText = taxVal.toLocaleString();
            
            // Grand Total
            let grandTotal = amountAfterCoupon + taxVal;
            document.getElementById("totalPrice").innerText = "Tk " + grandTotal.toLocaleString();
            
            // Update floating cart button
            if (document.getElementById("floatingCartBtn")) {
                document.getElementById("floatingCartBtn").classList.add("visible");
                document.getElementById("cartBadge").innerText = keys.length;
            }
        }

        function removeRoom(roomId) {
            delete selectedRooms[roomId];
            
            const card = document.querySelector(`.room-card[data-id="${roomId}"]`);
            if (card) {
                const btn = card.querySelector(".reserve-btn");
                if (btn) {
                    btn.innerText = "Reserve";
                    btn.classList.remove("active");
                }
            }
            updateSummary();
        }

        // Apply Coupon Action
        document.getElementById("applyCouponBtn").onclick = () => {
            const code = document.getElementById("couponCodeInput").value.trim();
            const netAmount = parseFloat(document.getElementById("netTotal").innerText.replace(/[^\d.]/g, '')) || 0;
            const statusBox = document.getElementById("couponStatus");
            
            if (netAmount <= 0) {
                statusBox.innerText = "Please select a room first.";
                statusBox.className = "coupon-status error";
                return;
            }
            
            if (!code) {
                statusBox.innerText = "Please enter coupon code.";
                statusBox.className = "coupon-status error";
                return;
            }
            
            statusBox.innerText = "Validating...";
            statusBox.className = "coupon-status";
            
            fetch(`check_coupon.php?code=${code}&amount=${netAmount}`)
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        couponData = res;
                        statusBox.innerText = `Coupon '${res.code}' applied successfully!`;
                        statusBox.className = "coupon-status success";
                        updateSummary();
                    } else {
                        couponData = null;
                        statusBox.innerText = res.message;
                        statusBox.className = "coupon-status error";
                        updateSummary();
                    }
                })
                .catch(err => {
                    console.error("Coupon fetch error:", err);
                    statusBox.innerText = "Server error verifying coupon.";
                    statusBox.className = "coupon-status error";
                });
        };

        // Arrow calendar controls
        document.getElementById("prevBtn").onclick = () => {
            let inDate = new Date(checkinPicker.input.value + "T00:00:00");
            const todayDate = new Date();
            todayDate.setHours(0,0,0,0);
            
            if (inDate <= todayDate) return;
            
            let outDate = new Date(checkoutPicker.input.value + "T00:00:00");
            let diff = Math.round((outDate - inDate) / (1000 * 60 * 60 * 24));
            
            inDate.setDate(inDate.getDate() - 1);
            let newOut = new Date(inDate);
            newOut.setDate(inDate.getDate() + diff);
            
            checkinPicker.setDate(inDate, true);
            checkoutPicker.setDate(newOut, true);
        };

        document.getElementById("nextBtn").onclick = () => {
            let inDate = new Date(checkinPicker.input.value + "T00:00:00");
            let outDate = new Date(checkoutPicker.input.value + "T00:00:00");
            let diff = Math.round((outDate - inDate) / (1000 * 60 * 60 * 24));
            
            inDate.setDate(inDate.getDate() + 1);
            let newOut = new Date(inDate);
            newOut.setDate(inDate.getDate() + diff);
            
            checkinPicker.setDate(inDate, true);
            checkoutPicker.setDate(newOut, true);
        };

        document.getElementById("updateBtn").onclick = () => {
            let inVal = checkinPicker.input.value;
            let outVal = checkoutPicker.input.value;
            window.location.href = `resort-details.php?id=${resortId}&start_date=${inVal}&end_date=${outVal}`;
        };

        // Show checkout modal
        document.getElementById("proceedCheckoutBtn").onclick = () => {
            const keys = Object.keys(selectedRooms);
            if (keys.length === 0) {
                alert("Please select at least one room before booking.");
                return;
            }
            
            closeDrawer(); // Close the drawer first
            
            document.getElementById("checkoutModal").style.display = "flex";
            
            // Populate checkout summary details
            document.getElementById("formCheckin").innerText = checkinPicker.input.value;
            document.getElementById("formCheckout").innerText = checkoutPicker.input.value;
            document.getElementById("formNights").innerText = document.getElementById("nightCount").innerText;
            document.getElementById("formTotal").innerText = document.getElementById("totalPrice").innerText;
        };

        // Modal Close Actions
        document.getElementById("closeCheckout").onclick = () => {
            document.getElementById("checkoutModal").style.display = "none";
        };

        // Click outside check
        document.getElementById("checkoutModal").addEventListener("click", function(e) {
            if (e.target.id === "checkoutModal") {
                document.getElementById("checkoutModal").style.display = "none";
            }
        });

        // Drawer open/close helper functions
        function openDrawer() {
            const summaryBox = document.querySelector(".summary-box");
            const overlay = document.getElementById("drawerOverlay");
            if (summaryBox) summaryBox.classList.add("open-drawer");
            if (overlay) overlay.classList.add("active");
        }

        function closeDrawer() {
            const summaryBox = document.querySelector(".summary-box");
            const overlay = document.getElementById("drawerOverlay");
            if (summaryBox) summaryBox.classList.remove("open-drawer");
            if (overlay) overlay.classList.remove("active");
        }

        // Floating Cart click events
        const floatingCartBtn = document.getElementById("floatingCartBtn");
        if (floatingCartBtn) {
            floatingCartBtn.onclick = (e) => {
                openDrawer();
            };
        }

        const closeDrawerBtn = document.getElementById("closeDrawerBtn");
        if (closeDrawerBtn) {
            closeDrawerBtn.onclick = (e) => {
                e.stopPropagation();
                closeDrawer();
            };
        }

        const drawerOverlay = document.getElementById("drawerOverlay");
        if (drawerOverlay) {
            drawerOverlay.onclick = () => {
                closeDrawer();
            };
        }

        // Submit Booking Form
        document.getElementById("bookingForm").onsubmit = function(e) {
            e.preventDefault();
            
            let formData = new FormData();
            formData.append("name", document.getElementById("name").value);
            formData.append("phone", document.getElementById("phone").value);
            formData.append("guests", document.getElementById("guests").value);
            formData.append("checkin", checkinPicker.input.value);
            formData.append("checkout", checkoutPicker.input.value);
            formData.append("resort_id", resortId);
            
            let roomIds = Object.keys(selectedRooms);
            formData.append("rooms", JSON.stringify(roomIds));
            
            // Pass pricing breakdown details
            const netAmount = parseFloat(document.getElementById("netTotal").innerText.replace(/[^\d.]/g, '')) || 0;
            const resDisc = parseFloat(document.getElementById("resortDiscountVal").innerText.replace(/[^\d.]/g, '')) || 0;
            const coupDisc = parseFloat(document.getElementById("couponDiscountVal").innerText.replace(/[^\d.]/g, '')) || 0;
            const taxAmt = parseFloat(document.getElementById("taxVal").innerText.replace(/[^\d.]/g, '')) || 0;
            const grandTotal = parseFloat(document.getElementById("totalPrice").innerText.replace(/[^\d.]/g, '')) || 0;
            
            formData.append("subtotal", netAmount);
            formData.append("resort_discount", resDisc);
            formData.append("coupon_code", couponData ? couponData.code : "");
            formData.append("coupon_discount", coupDisc);
            formData.append("tax_amount", taxAmt);
            formData.append("total", grandTotal);
            
            fetch("save-booking.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.text())
            .then(res => {
                console.log("Response:", res);
                if (res.trim() === "success") {
                    document.getElementById("checkoutModal").style.display = "none";
                    document.getElementById("successPopup").style.display = "flex";
                } else {
                    alert("Booking Error: " + res);
                }
            })
            .catch(err => {
                console.error("Booking error:", err);
                alert("Server error processing your booking.");
            });
        };

        function redirectNow() {
            window.location.href = "resorts.php";
        }

        // ==============================================
        // ROOM DETAILS POPUP / GALLERY JS
        // ==============================================
        const modalTitle = document.getElementById("modalTitle");
        const modalDesc = document.getElementById("modalDesc");
        const modalBed = document.getElementById("modalBed");
        const modalGuest = document.getElementById("modalGuest");
        const modalSize = document.getElementById("modalSize");
        const modalSmoking = document.getElementById("modalSmoking");

        const mainImage = document.getElementById("mainImage");
        const mainVideo = document.getElementById("mainVideo");
        const videoWrapper = document.getElementById("videoWrapper");

        document.querySelectorAll(".view-details-btn").forEach(btn => {
            btn.onclick = () => {
                document.getElementById("roomModal").style.display = "flex";

                modalTitle.innerText = btn.dataset.name;
                modalDesc.innerText = btn.dataset.desc || "No description provided.";

                modalBed.innerHTML = `<i class="fa fa-bed"></i> ${btn.dataset.bed || 'Double Bed'}`;
                modalGuest.innerHTML = `<i class="fa fa-user"></i> Sleeps ${btn.dataset.guest || '2'}`;
                modalSize.innerHTML = `<i class="fa fa-expand"></i> ${btn.dataset.size || '300 sqft'}`;
                modalSmoking.innerHTML = `<i class="fa fa-smoking-ban"></i> ${btn.dataset.smoking || 'Non-Smoking'}`;

                renderList("amenitiesList", btn.dataset.amenities || "");
                renderList("servicesList", btn.dataset.services || "");
                renderList("foodList", btn.dataset.food || "");

                // Initialize media to first image
                changeMedia('image', btn.dataset.image);
                
                // Render gallery thumbs instantly from the preloaded roomGalleries object
                const roomId = btn.dataset.id;
                const data = roomGalleries[roomId] || [];
                
                // Prepend default main image to gallery thumbs
                let html = `<img src="assets/images/rooms/${btn.dataset.image}" class="active-thumb" onclick="changeMedia('image','${btn.dataset.image}', this)" loading="lazy">`;

                data.forEach(item => {
                    if (item.type === "image") {
                        html += `<img src="assets/images/rooms/${item.file}" onclick="changeMedia('image','${item.file}', this)" loading="lazy">`;
                    } else {
                        html += `
                            <div class="video-thumb" onclick="changeMedia('video','${item.file}', this)">
                                <video src="assets/images/rooms/${item.file}" preload="none" muted></video>
                                <span>▶</span>
                            </div>
                        `;
                    }
                });

                document.getElementById("thumbContainer").innerHTML = html;
            };
        });

        function changeMedia(type, file, element) {
            // Remove active style from all thumbs
            if (element) {
                document.querySelectorAll(".thumbs img, .thumbs .video-thumb").forEach(el => {
                    el.classList.remove("active-thumb");
                });
                element.classList.add("active-thumb");
            }
            
            if (type === "image") {
                mainImage.src = "assets/images/rooms/" + file;
                mainImage.style.display = "block";
                videoWrapper.style.display = "none";
                mainVideo.pause();
            } else {
                document.getElementById("mainVideoSrc").src = "assets/images/rooms/" + file;
                mainVideo.load();
                videoWrapper.style.display = "block";
                mainImage.style.display = "none";
            }
        }

        function renderList(id, data) {
            let items = data.split(",");
            let html = "";
            items.forEach(i => {
                if (i.trim()) html += `<li>${i.trim()}</li>`;
            });
            document.getElementById(id).innerHTML = html || "<li>None</li>";
        }

        document.querySelector(".close-modal").onclick = () => {
            document.getElementById("roomModal").style.display = "none";
            mainVideo.pause();
        };

        document.getElementById("roomModal").onclick = (e) => {
            if (e.target.id === "roomModal") {
                document.getElementById("roomModal").style.display = "none";
                mainVideo.pause();
            }
        };

        // Trigger initial calculation on page load
        document.addEventListener("DOMContentLoaded", () => {
            onDateRangeChange();
        });
    </script>
</body>
</html>