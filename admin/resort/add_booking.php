<?php
ob_start();
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

date_default_timezone_set("Asia/Dhaka");
$admin_email = $_SESSION['admin_email'] ?? 'Admin';

// =========================================================================
// SELF-HEALING DATABASE SCHEMA (PREVENTS 500 ERRORS ON UNMIGRATED SERVERS)
// =========================================================================
try {
    @$conn->query("ALTER TABLE resort_booking MODIFY COLUMN rooms TEXT NULL");

    $existingCols = [];
    $colRes = $conn->query("SHOW COLUMNS FROM resort_booking");
    if ($colRes) {
        while ($colRow = $colRes->fetch_assoc()) {
            $existingCols[] = $colRow['Field'];
        }
    }
    
    $colsToAdd = [
        'booking_id'      => "VARCHAR(50) NULL",
        'coupon_code'     => "VARCHAR(50) NULL",
        'coupon_discount' => "DECIMAL(10,2) DEFAULT 0.00",
        'resort_discount' => "DECIMAL(10,2) DEFAULT 0.00",
        'tax_amount'      => "DECIMAL(10,2) DEFAULT 0.00",
        'subtotal'        => "DECIMAL(10,2) DEFAULT 0.00",
        'advance'         => "DECIMAL(10,2) DEFAULT 0.00",
        'due'             => "DECIMAL(10,2) DEFAULT 0.00",
        'discount'        => "DECIMAL(10,2) DEFAULT 0.00",
        'payment_method'  => "VARCHAR(100) DEFAULT NULL",
        'note'            => "TEXT DEFAULT NULL",
        'confirmed_by'    => "VARCHAR(100) DEFAULT NULL"
    ];

    foreach ($colsToAdd as $colName => $colDef) {
        if (!in_array($colName, $existingCols)) {
            @$conn->query("ALTER TABLE resort_booking ADD COLUMN `$colName` $colDef");
        }
    }

    @$conn->query("
        CREATE TABLE IF NOT EXISTS resort_booking_rooms (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            room_id INT NOT NULL,
            KEY idx_booking_room (booking_id, room_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (Throwable $e) {
    // Graceful skip
}

// =========================================================================
// FETCH ACTIVE ROOMS FOR SELECTION
// =========================================================================
function get_admin_room_thumb($room_id, $image_field) {
    $base_dir = __DIR__ . "/../../assets/images/rooms/";
    if (!empty($image_field) && file_exists($base_dir . $image_field)) {
        return "../../assets/images/rooms/" . htmlspecialchars($image_field);
    }
    if (file_exists($base_dir . "{$room_id}/1.webp")) {
        return "../../assets/images/rooms/{$room_id}/1.webp";
    }
    if (file_exists($base_dir . "{$room_id}.webp")) {
        return "../../assets/images/rooms/{$room_id}.webp";
    }
    return "../../assets/images/placeholder.jpg";
}

$rooms_res = $conn->query("
    SELECT id, resort_id, name, price, weekday_price, weekend_price, max_guest, bed_type, image, status 
    FROM rooms 
    WHERE status = 1 
    ORDER BY id ASC
");
$active_rooms = [];
if ($rooms_res) {
    while ($r = $rooms_res->fetch_assoc()) {
        $active_rooms[] = $r;
    }
}

// =========================================================================
// PROCESS NEW BOOKING CREATION
// =========================================================================
$success_msg = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['create_booking']) || isset($_POST['name']))) {
    $name = trim($conn->real_escape_string($_POST['name'] ?? ''));
    $phone = trim($conn->real_escape_string($_POST['phone'] ?? ''));
    $guests = max(1, (int)($_POST['guests'] ?? 1));
    $checkin = trim($conn->real_escape_string($_POST['checkin'] ?? ''));
    $checkout = trim($conn->real_escape_string($_POST['checkout'] ?? ''));
    
    $status = in_array($_POST['status'] ?? '', ['pending', 'confirmed']) ? $_POST['status'] : 'confirmed';
    $subtotal = max(0, (float)($_POST['subtotal'] ?? 0));
    $resort_discount = max(0, (float)($_POST['resort_discount'] ?? 0));
    $coupon_code = trim($conn->real_escape_string($_POST['coupon_code'] ?? ''));
    $coupon_discount = max(0, (float)($_POST['coupon_discount'] ?? 0));
    $tax_amount = max(0, (float)($_POST['tax_amount'] ?? 0));
    $discount = max(0, (float)($_POST['discount'] ?? 0));
    $total = max(0, (float)($_POST['total'] ?? 0));
    $advance = max(0, (float)($_POST['advance'] ?? 0));
    $due = max(0, (float)($_POST['due'] ?? 0));
    $payment_method = trim($conn->real_escape_string($_POST['payment_method'] ?? 'Cash'));
    $note = trim($conn->real_escape_string($_POST['note'] ?? ''));
    $send_sms = isset($_POST['send_sms']);
    
    // Auto-calculate total and due if total is 0 but subtotal is present
    if ($total <= 0 && $subtotal > 0) {
        $total = max(0, $subtotal - ($resort_discount + $coupon_discount + $discount) + $tax_amount);
        $due = max(0, $total - $advance);
    }
    
    $room_ids = $_POST['rooms'] ?? [];
    if (!is_array($room_ids)) {
        $room_ids = [];
    }

    if (empty($name) || empty($phone) || empty($checkin) || empty($checkout)) {
        $error_msg = "Please fill in all required guest information and dates.";
    } elseif (empty($room_ids)) {
        $error_msg = "Please select at least one Room / Cottage for this reservation.";
    } elseif ($checkout <= $checkin) {
        $error_msg = "Check-out date must be strictly after Check-in date.";
    } else {
        try {
            // Generate clean human-readable booking_id
            $datePart = date('ymd');
            $randomNum = rand(1000, 9999);
            $booking_id_val = "BT-{$datePart}-{$randomNum}";

            // Compile room description string for strict MySQL compatibility
            $room_names_array = [];
            $safe_room_ids = array_map('intval', $room_ids);
            if (!empty($safe_room_ids)) {
                $ids_in = implode(',', $safe_room_ids);
                $r_query = $conn->query("SELECT id, name, price FROM rooms WHERE id IN ($ids_in)");
                if ($r_query) {
                    while ($rq = $r_query->fetch_assoc()) {
                        $room_names_array[] = $rq['name'] . " (৳" . number_format($rq['price']) . ")";
                    }
                }
            }
            $rooms_text_val = $conn->real_escape_string(implode(", ", $room_names_array));
            $confirmed_by_val = ($status === 'confirmed') ? "'$admin_email'" : "NULL";

            // Safe INSERT into resort_booking
            $insert_sql = "
                INSERT INTO resort_booking (
                    booking_id, name, phone, guests, checkin, checkout, rooms,
                    subtotal, resort_discount, coupon_code, coupon_discount, tax_amount,
                    total, status, advance, due, discount, payment_method, note, confirmed_by
                ) VALUES (
                    '$booking_id_val', '$name', '$phone', '$guests', '$checkin', '$checkout', '$rooms_text_val',
                    '$subtotal', '$resort_discount', '$coupon_code', '$coupon_discount', '$tax_amount',
                    '$total', '$status', '$advance', '$due', '$discount', '$payment_method', '$note', $confirmed_by_val
                )
            ";

            if ($conn->query($insert_sql)) {
                $new_booking_pk = $conn->insert_id;

                // Insert into resort_booking_rooms pivot
                foreach ($safe_room_ids as $r_id) {
                    $conn->query("INSERT INTO resort_booking_rooms (booking_id, room_id) VALUES ('$new_booking_pk', '$r_id')");
                }

                // Send SMS if confirmed and requested
                if ($status === 'confirmed' && $send_sms) {
                    try {
                        $phone_processed = preg_replace('/[^0-9]/', '', $phone);
                        if (substr($phone_processed, 0, 2) != '88') {
                            $phone_processed = '88' . $phone_processed;
                        }

                        $total_disc = $resort_discount + $coupon_discount + $discount;
                        $discount_msg = ($total_disc > 0) ? "\nDiscount: " . number_format($total_disc) . " Tk" : "";

                        $sms_msg = "Dear {$name},\n\nYour resort reservation ({$booking_id_val}) is confirmed by Bondhu Travel.\n\nCheck-in: {$checkin}\nCheck-out: {$checkout}\nTotal: " . number_format($total) . " Tk\nAdvance: " . number_format($advance) . " Tk{$discount_msg}\nDue: " . number_format($due) . " Tk\n\nThank you for choosing Bondhu Travel!";

                        $api_key = "4z7S4EpRSCfhzRCZaVht";
                        $senderid = "Bondhu";
                        $url = "http://bulksmsbd.net/api/smsapi";

                        $postData = [
                            'api_key' => $api_key,
                            'type' => 'text',
                            'number' => $phone_processed,
                            'senderid' => $senderid,
                            'message' => $sms_msg
                        ];

                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, $url);
                        curl_setopt($ch, CURLOPT_POST, true);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                        @curl_exec($ch);
                        curl_close($ch);
                    } catch (Throwable $smsEx) {
                        // Non-blocking
                    }
                }

                $_SESSION['success_msg'] = "Reservation #{$booking_id_val} created successfully!";
                if (!headers_sent()) {
                    header("Location: bookings.php?msg=created");
                }
                echo "<script>window.location.href = 'bookings.php?msg=created';</script>";
                exit();
            } else {
                $error_msg = "Database Error: " . $conn->error;
            }
        } catch (Throwable $ex) {
            $error_msg = "Error creating booking: " . $ex->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Reservation | Bondhu Travel Admin</title>

    <!-- Google Fonts & FontAwesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <!-- Flatpickr Datepicker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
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
            --radius-md: 12px;
            --radius-lg: 18px;
            --radius-xl: 24px;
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
            padding: 28px 32px 60px 32px;
            max-width: 1540px;
            margin: 0 auto;
        }

        /* Header Row */
        .page-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 28px;
        }

        .header-title-area h1 {
            font-size: 26px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 6px 0;
            display: flex;
            align-items: center;
            gap: 12px;
            letter-spacing: -0.5px;
        }

        .header-title-area p {
            color: var(--slate-500);
            font-size: 14px;
            margin: 0;
        }

        .header-tag {
            background: var(--primary-light);
            color: var(--primary);
            font-size: 12px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-cta {
            padding: 10px 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-cta-outline {
            background: #fff;
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
        }

        .btn-cta-outline:hover {
            background: var(--slate-50);
            border-color: var(--slate-300);
            color: var(--dark);
        }

        /* Alerts */
        .alert-box {
            padding: 16px 20px;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-danger {
            background: var(--danger-light);
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background: var(--success-light);
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        /* Two-Column Grid */
        .booking-grid {
            display: grid;
            grid-template-columns: 1.55fr 1fr;
            gap: 28px;
            align-items: start;
        }

        @media(max-width: 1080px) {
            .booking-grid {
                grid-template-columns: 1fr;
            }
            .sticky-summary {
                position: static !important;
                top: 0 !important;
            }
        }

        @media(max-width: 768px) {
            .page-container {
                padding: 12px 4px;
            }
            .page-header-row {
                flex-direction: column;
                align-items: stretch;
                gap: 14px;
            }
            .header-title-area h1 {
                font-size: 20px;
            }
            .header-title-area p {
                font-size: 13px;
            }
            .panel-card, .summary-card {
                padding: 16px 14px;
                border-radius: 16px;
            }
            .rooms-grid {
                grid-template-columns: 1fr;
            }
            .btn-cta-primary {
                width: 100%;
                justify-content: center;
            }
        }

        /* Cards */
        .panel-card {
            background: #fff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-subtle);
            padding: 26px;
            margin-bottom: 24px;
            transition: border-color 0.2s;
        }

        .panel-card:hover {
            border-color: var(--slate-300);
        }

        .card-heading {
            font-size: 17px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 20px 0;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--slate-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-heading .title-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-heading .title-left i {
            color: var(--primary);
            font-size: 18px;
        }

        /* Form Controls */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-bottom: 18px;
        }

        @media(max-width: 640px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 700;
            color: var(--slate-700);
        }

        .form-group label small {
            font-weight: 500;
            color: var(--slate-400);
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--slate-400);
            font-size: 15px;
            pointer-events: none;
        }

        .field-input, .field-select, .field-textarea {
            width: 100%;
            box-sizing: border-box;
            height: 46px;
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 0 14px;
            outline: none;
            font-size: 14px;
            font-family: inherit;
            color: var(--slate-800);
            background: #fff;
            transition: all 0.2s ease;
        }

        .input-wrap .field-input {
            padding-left: 42px;
        }

        .field-textarea {
            height: auto;
            min-height: 90px;
            padding: 12px 14px;
            resize: vertical;
        }

        .field-input:focus, .field-select:focus, .field-textarea:focus {
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        /* Stay Duration Pill */
        .nights-pill {
            background: var(--primary-light);
            color: var(--primary);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Room Cards Grid */
        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 16px;
            margin-top: 14px;
        }

        .room-card-label {
            position: relative;
            background: var(--slate-50);
            border: 2px solid var(--slate-200);
            border-radius: var(--radius-md);
            overflow: hidden;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
        }

        .room-card-label:hover {
            border-color: var(--slate-300);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.04);
        }

        .room-card-label.selected {
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .room-card-label.booked {
            opacity: 0.55;
            cursor: not-allowed;
            filter: grayscale(0.6);
            pointer-events: none;
            background: #f1f5f9;
        }

        .room-card-image {
            height: 120px;
            width: 100%;
            background: #e2e8f0;
            position: relative;
            overflow: hidden;
        }

        .room-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }

        .room-card-label:hover .room-card-image img {
            transform: scale(1.05);
        }

        .room-card-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(4px);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 6px;
        }

        .room-select-checkbox {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 22px;
            height: 22px;
            accent-color: var(--primary);
            cursor: pointer;
            z-index: 2;
        }

        .room-card-body {
            padding: 12px 14px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .room-card-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 4px;
            line-height: 1.3;
        }

        .room-card-specs {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            color: var(--slate-500);
            margin-bottom: 10px;
        }

        .room-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 8px;
            border-top: 1px dashed var(--slate-200);
        }

        .room-card-price {
            font-size: 15px;
            font-weight: 800;
            color: var(--primary);
        }

        .room-card-price small {
            font-size: 11px;
            font-weight: 500;
            color: var(--slate-400);
        }

        .avail-status-tag {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 6px;
        }

        .avail-status-tag.available {
            background: var(--success-light);
            color: var(--success);
        }

        .avail-status-tag.booked {
            background: var(--danger-light);
            color: var(--danger);
        }

        /* Sticky Summary Card */
        .sticky-summary {
            position: sticky;
            top: 24px;
        }

        .summary-card {
            background: #fff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-card);
            padding: 26px;
        }

        .summary-room-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 16px;
            min-height: 28px;
        }

        .summary-chip {
            background: var(--primary-light);
            color: var(--primary);
            font-size: 12px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .summary-chip .chip-remove {
            cursor: pointer;
            opacity: 0.7;
        }

        .summary-chip .chip-remove:hover {
            opacity: 1;
        }

        .bill-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            font-size: 14px;
            color: var(--slate-600);
        }

        .bill-row strong {
            color: var(--dark);
        }

        .bill-divider {
            height: 1px;
            background: var(--slate-200);
            margin: 16px 0;
        }

        .total-display-box {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            border-radius: var(--radius-md);
            padding: 18px 20px;
            color: #fff;
            margin: 18px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .total-display-box .lbl {
            font-size: 13px;
            font-weight: 600;
            color: var(--slate-300);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .total-display-box .val {
            font-size: 26px;
            font-weight: 800;
            color: #38bdf8;
        }

        .quick-pay-chips {
            display: flex;
            gap: 8px;
            margin-top: 6px;
        }

        .quick-pay-btn {
            background: var(--slate-100);
            border: 1px solid var(--slate-200);
            border-radius: 8px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-700);
            cursor: pointer;
            transition: all 0.2s;
        }

        .quick-pay-btn:hover {
            background: var(--primary-light);
            border-color: var(--primary);
            color: var(--primary);
        }

        .coupon-box {
            display: flex;
            gap: 8px;
        }

        .btn-apply-coupon {
            background: var(--slate-800);
            color: #fff;
            border: none;
            border-radius: var(--radius-md);
            padding: 0 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
            white-space: nowrap;
        }

        .btn-apply-coupon:hover {
            background: var(--dark);
        }

        .coupon-feedback {
            font-size: 12px;
            margin-top: 5px;
            font-weight: 600;
            display: none;
        }

        .btn-submit-booking {
            width: 100%;
            height: 52px;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: var(--radius-md);
            font-size: 16px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
            transition: all 0.2s ease;
            margin-top: 20px;
        }

        .btn-submit-booking:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.4);
        }

        .sms-switch-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 600;
            color: var(--slate-700);
            cursor: pointer;
            margin-top: 14px;
            background: var(--slate-50);
            padding: 10px 14px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
        }

        .sms-switch-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }

        .tag-suggestions {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
        }

        .tag-pill {
            background: var(--slate-100);
            color: var(--slate-600);
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s;
        }

        .tag-pill:hover {
            background: var(--primary-light);
            color: var(--primary);
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'header.php'; ?>

<div class="main">
    <div class="page-container">
        
        <!-- Header -->
        <div class="page-header-row">
            <div class="header-title-area">
                <h1>
                    <i class="fa-solid fa-calendar-plus" style="color: var(--primary);"></i>
                    Create New Reservation
                    <span class="header-tag"><i class="fa-solid fa-shield-check"></i> Direct Admin Booking</span>
                </h1>
                <p>Register customer reservations directly into Bondhu Travel database with instant availability validation</p>
            </div>
            <div>
                <a href="bookings.php" class="btn-cta btn-cta-outline">
                    <i class="fa-solid fa-arrow-left"></i> Back to All Bookings
                </a>
            </div>
        </div>

        <!-- Alert messages -->
        <?php if (!empty($error_msg)): ?>
            <div class="alert-box alert-danger">
                <i class="fa-solid fa-circle-exclamation" style="font-size: 18px;"></i>
                <div>
                    <strong>Action Required:</strong> <?php echo htmlspecialchars($error_msg); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_msg)): ?>
            <div class="alert-box alert-success">
                <i class="fa-solid fa-circle-check" style="font-size: 18px;"></i>
                <div>
                    <strong>Success:</strong> <?php echo htmlspecialchars($success_msg); ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form start -->
        <form method="POST" id="bookingForm" autocomplete="off">
            <input type="hidden" name="create_booking" value="1">
            <div class="booking-grid">
                
                <!-- LEFT COLUMN: Guest & Room Info -->
                <div>
                    
                    <!-- 1. Guest Information Card -->
                    <div class="panel-card">
                        <div class="card-heading">
                            <div class="title-left">
                                <i class="fa-solid fa-user-tag"></i>
                                <span>Guest Details</span>
                            </div>
                            <span style="font-size: 12px; font-weight: 600; color: var(--slate-400);">* Required</span>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Full Name *</label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-user"></i>
                                    <input type="text" name="name" id="name" class="field-input" placeholder="e.g. Nur Hossain" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone Number * <small>(BD Mobile)</small></label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-phone"></i>
                                    <input type="text" name="phone" id="phone" class="field-input" placeholder="e.g. 01712345678" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="guests">Total Guests</label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-users"></i>
                                    <input type="number" name="guests" id="guests" class="field-input" min="1" max="50" value="<?php echo htmlspecialchars($_POST['guests'] ?? '2'); ?>" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="guest_email">Email Address <small>(Optional)</small></label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-envelope"></i>
                                    <input type="email" id="guest_email" class="field-input" placeholder="guest@example.com">
                                </div>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="note">Special Requests & Remarks <small>(Internal & Voucher Note)</small></label>
                            <textarea name="note" id="note" class="field-textarea" placeholder="Add room preferences, sea-view requirements, decorations, or guest demands..."><?php echo htmlspecialchars($_POST['note'] ?? ''); ?></textarea>
                            <div class="tag-suggestions">
                                <span class="tag-pill" onclick="appendNote('Sea-Facing Room')">+ Sea-Facing</span>
                                <span class="tag-pill" onclick="appendNote('Honeymoon Bed Decoration')">+ Honeymoon Decor</span>
                                <span class="tag-pill" onclick="appendNote('Late Check-in')">+ Late Check-in</span>
                                <span class="tag-pill" onclick="appendNote('Extra Mattress Needed')">+ Extra Mattress</span>
                                <span class="tag-pill" onclick="appendNote('Airport / Ship Pickup')">+ Pickup Required</span>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Stay Dates & Room Selection Card -->
                    <div class="panel-card">
                        <div class="card-heading">
                            <div class="title-left">
                                <i class="fa-solid fa-calendar-days"></i>
                                <span>Stay Schedule & Room Inventory</span>
                            </div>
                            <div class="nights-pill" id="nightsBadge">
                                <i class="fa-solid fa-moon"></i>
                                <span id="nightsText">1 Night</span>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="checkin">Check-in Date *</label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-calendar-arrow-down"></i>
                                    <input type="text" name="checkin" id="checkin" class="field-input" placeholder="Select check-in date" required value="<?php echo htmlspecialchars($_POST['checkin'] ?? date('Y-m-d')); ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="checkout">Check-out Date *</label>
                                <div class="input-wrap">
                                    <i class="fa-solid fa-calendar-arrow-up"></i>
                                    <input type="text" name="checkout" id="checkout" class="field-input" placeholder="Select check-out date" required value="<?php echo htmlspecialchars($_POST['checkout'] ?? date('Y-m-d', strtotime('+1 day'))); ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Room Selector Header -->
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; margin-bottom: 6px;">
                            <label style="font-size: 13px; font-weight: 700; color: var(--slate-700); margin: 0;">
                                Select Rooms / Cottages * <small>(Click card to select)</small>
                            </label>
                            <span id="selectedRoomsCountText" style="font-size: 12px; font-weight: 700; color: var(--primary);">0 Selected</span>
                        </div>

                        <!-- Rooms Cards Grid -->
                        <?php if (!empty($active_rooms)): ?>
                            <div class="rooms-grid">
                                <?php foreach ($active_rooms as $room): 
                                    $thumbSrc = get_admin_room_thumb($room['id'], $room['image']);
                                ?>
                                    <label class="room-card-label" id="room_card_<?php echo $room['id']; ?>">
                                        <div class="room-card-image">
                                            <img src="<?php echo $thumbSrc; ?>" alt="<?php echo htmlspecialchars($room['name']); ?>" onerror="this.onerror=null;this.src='../../assets/images/placeholder.jpg';">
                                            <span class="room-card-badge">#<?php echo $room['id']; ?></span>
                                            <input type="checkbox" name="rooms[]" value="<?php echo $room['id']; ?>" class="room-select-checkbox room-cb" data-id="<?php echo $room['id']; ?>" data-name="<?php echo htmlspecialchars($room['name']); ?>" data-price="<?php echo $room['price']; ?>" <?php if (isset($_POST['rooms']) && in_array($room['id'], $_POST['rooms'])) echo 'checked'; ?>>
                                        </div>
                                        <div class="room-card-body">
                                            <div>
                                                <div class="room-card-name"><?php echo htmlspecialchars($room['name']); ?></div>
                                                <div class="room-card-specs">
                                                    <span><i class="fa-solid fa-user-group"></i> Max <?php echo (int)($room['max_guest'] ?? 2); ?></span>
                                                    <span><i class="fa-solid fa-bed"></i> <?php echo htmlspecialchars($room['bed_type'] ?? 'Double Bed'); ?></span>
                                                </div>
                                            </div>
                                            <div class="room-card-footer">
                                                <div class="room-card-price">
                                                    ৳<?php echo number_format($room['price']); ?><small>/night</small>
                                                </div>
                                                <span class="avail-status-tag available" id="avail_tag_<?php echo $room['id']; ?>">
                                                    <i class="fa-solid fa-circle-check"></i> Available
                                                </span>
                                            </div>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div style="background: var(--warning-light); border: 1px dashed var(--warning); padding: 20px; border-radius: 12px; text-align: center; color: var(--slate-700); margin-top: 15px;">
                                <i class="fa-solid fa-triangle-exclamation" style="font-size: 24px; color: var(--warning); margin-bottom: 8px;"></i>
                                <p style="margin: 0; font-weight: 700;">No active rooms found in the inventory database.</p>
                                <p style="margin: 4px 0 0 0; font-size: 13px;"><a href="rooms.php" style="color: var(--primary); font-weight: 700;">Click here to add rooms</a> first.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

                <!-- RIGHT COLUMN: Sticky Billing & Summary -->
                <div class="sticky-summary">
                    <div class="summary-card">
                        
                        <div class="card-heading">
                            <div class="title-left">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                                <span>Reservation Billing</span>
                            </div>
                            <span class="badge" style="background: var(--primary-light); color: var(--primary); font-weight: 700; padding: 4px 10px; border-radius: 8px; font-size: 12px;">Auto Calculate</span>
                        </div>

                        <!-- Status Selector -->
                        <div class="form-group">
                            <label for="status">Booking Confirmation Status</label>
                            <select name="status" id="status" class="field-select" style="font-weight: 700;">
                                <option value="confirmed" selected>Confirmed (Reserved & Locked)</option>
                                <option value="pending">Pending (Awaiting Deposit)</option>
                            </select>
                        </div>

                        <!-- Selected Rooms Preview Chips -->
                        <div>
                            <label style="display:block; margin-bottom: 6px; font-size: 12px; font-weight: 700; color: var(--slate-500); text-transform: uppercase;">Selected Rooms</label>
                            <div class="summary-room-chips" id="selectedRoomsChips">
                                <span style="font-size: 13px; color: var(--slate-400); font-style: italic;">No rooms selected yet</span>
                            </div>
                        </div>

                        <div class="bill-divider"></div>

                        <!-- Subtotal -->
                        <div class="form-group">
                            <div class="bill-row" style="margin-bottom: 4px;">
                                <span>Room Subtotal</span>
                                <span id="subtotalDisplay" style="font-weight: 700; color: var(--dark);">৳0.00</span>
                            </div>
                            <input type="number" name="subtotal" id="subtotal" class="field-input" value="<?php echo htmlspecialchars($_POST['subtotal'] ?? '0'); ?>" step="0.01">
                        </div>

                        <!-- Coupon Code Verification -->
                        <div class="form-group">
                            <label for="coupon_code">Coupon Code <small>(Optional Promo)</small></label>
                            <div class="coupon-box">
                                <div class="input-wrap" style="flex: 1;">
                                    <i class="fa-solid fa-ticket"></i>
                                    <input type="text" name="coupon_code" id="coupon_code" class="field-input" placeholder="e.g. BONDHU20" value="<?php echo htmlspecialchars($_POST['coupon_code'] ?? ''); ?>" style="text-transform: uppercase;">
                                </div>
                                <button type="button" class="btn-apply-coupon" id="btnApplyCoupon" onclick="verifyCoupon()">
                                    Apply
                                </button>
                            </div>
                            <div id="couponFeedback" class="coupon-feedback"></div>
                            <input type="hidden" name="coupon_discount" id="coupon_discount" value="<?php echo htmlspecialchars($_POST['coupon_discount'] ?? '0'); ?>">
                        </div>

                        <!-- Discount & Tax Row -->
                        <div class="form-row" style="margin-bottom: 12px;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="resort_discount">Resort / Flat Discount (৳)</label>
                                <input type="number" name="resort_discount" id="resort_discount" class="field-input" value="<?php echo htmlspecialchars($_POST['resort_discount'] ?? '0'); ?>" step="0.01">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="tax_amount">Tax / Service Charge (৳)</label>
                                <input type="number" name="tax_amount" id="tax_amount" class="field-input" value="<?php echo htmlspecialchars($_POST['tax_amount'] ?? '0'); ?>" step="0.01">
                            </div>
                        </div>

                        <!-- Grand Total Display Box -->
                        <div class="total-display-box">
                            <div>
                                <div class="lbl">Grand Total</div>
                                <small style="color: var(--slate-400); font-size: 11px;">Inclusive of all charges</small>
                            </div>
                            <div class="val" id="grandTotalDisplay">৳0</div>
                        </div>
                        <input type="hidden" name="total" id="total" value="<?php echo htmlspecialchars($_POST['total'] ?? '0'); ?>">
                        <input type="hidden" name="discount" id="discount" value="0">

                        <!-- Advance Payment -->
                        <div class="form-group">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                <label for="advance" style="margin: 0;">Advance Received (৳)</label>
                                <div class="quick-pay-chips">
                                    <button type="button" class="quick-pay-btn" onclick="setAdvancePercent(0.2)">20%</button>
                                    <button type="button" class="quick-pay-btn" onclick="setAdvancePercent(0.5)">50%</button>
                                    <button type="button" class="quick-pay-btn" onclick="setAdvancePercent(1.0)">Full</button>
                                </div>
                            </div>
                            <input type="number" name="advance" id="advance" class="field-input" value="<?php echo htmlspecialchars($_POST['advance'] ?? '0'); ?>" step="0.01" style="font-weight: 700; color: var(--success);">
                        </div>

                        <!-- Due Balance -->
                        <div class="form-group">
                            <label for="due">Outstanding Balance (Due Amount ৳)</label>
                            <input type="number" name="due" id="due" class="field-input" value="<?php echo htmlspecialchars($_POST['due'] ?? '0'); ?>" step="0.01" readonly style="font-weight: 800; background: var(--slate-50); color: var(--warning);">
                        </div>

                        <!-- Payment Method -->
                        <div class="form-group">
                            <label for="payment_method">Payment Channel *</label>
                            <select name="payment_method" id="payment_method" class="field-select" required>
                                <option value="bKash" selected>bKash (Mobile Financial Services)</option>
                                <option value="Nagad">Nagad</option>
                                <option value="Rocket">Rocket</option>
                                <option value="Cash">Cash at Counter</option>
                                <option value="Bank Transfer">Bank Wire / Deposit</option>
                                <option value="Card">POS / Credit Card</option>
                                <option value="Other">Other / Complimentary</option>
                            </select>
                        </div>

                        <!-- SMS Notification Toggle -->
                        <label class="sms-switch-label">
                            <input type="checkbox" name="send_sms" id="send_sms" checked>
                            <span>
                                <i class="fa-solid fa-comment-sms" style="color: var(--primary); margin-right: 4px;"></i>
                                Send Instant SMS Confirmation to Guest
                            </span>
                        </label>

                        <!-- Submit Button -->
                        <button type="submit" name="create_booking" class="btn-submit-booking" id="btnSubmit">
                            <i class="fa-solid fa-calendar-check"></i>
                            <span>Complete & Confirm Booking</span>
                        </button>

                    </div>
                </div>

            </div>
        </form>

    </div>
</div>

<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
    // Sidebar Toggle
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

    // Flatpickr Setup
    const checkinPicker = flatpickr("#checkin", {
        dateFormat: "Y-m-d",
        minDate: "today",
        onChange: function(selectedDates, dateStr) {
            if (dateStr) {
                const nextDay = new Date(selectedDates[0]);
                nextDay.setDate(nextDay.getDate() + 1);
                checkoutPicker.set("minDate", nextDay);
                
                // If checkout is now before checkin, advance it
                const curOut = checkoutPicker.selectedDates[0];
                if (!curOut || curOut <= selectedDates[0]) {
                    checkoutPicker.setDate(nextDay, true);
                }
            }
            updateAvailabilityAndCalculate();
        }
    });

    const checkoutPicker = flatpickr("#checkout", {
        dateFormat: "Y-m-d",
        minDate: "today",
        onChange: function() {
            updateAvailabilityAndCalculate();
        }
    });

    // Helper to append preset notes
    function appendNote(tag) {
        const noteArea = document.getElementById('note');
        if (noteArea.value.trim() === '') {
            noteArea.value = tag;
        } else if (!noteArea.value.includes(tag)) {
            noteArea.value += ', ' + tag;
        }
        noteArea.focus();
    }

    // Check Availability via AJAX
    function updateAvailabilityAndCalculate() {
        const checkinVal = document.getElementById('checkin').value;
        const checkoutVal = document.getElementById('checkout').value;

        if (!checkinVal || !checkoutVal) {
            calculateStayAndBill();
            return;
        }

        fetch(`get_available_rooms.php?checkin=${encodeURIComponent(checkinVal)}&checkout=${encodeURIComponent(checkoutVal)}`)
            .then(res => res.json())
            .then(bookedIds => {
                if (!Array.isArray(bookedIds)) bookedIds = [];

                document.querySelectorAll('.room-card-label').forEach(card => {
                    const cb = card.querySelector('.room-cb');
                    const roomId = parseInt(cb.value);
                    const availTag = document.getElementById('avail_tag_' + roomId);

                    if (bookedIds.includes(roomId)) {
                        // Booked
                        card.classList.add('booked');
                        cb.disabled = true;
                        if (cb.checked) {
                            cb.checked = false;
                            card.classList.remove('selected');
                        }
                        if (availTag) {
                            availTag.className = 'avail-status-tag booked';
                            availTag.innerHTML = '<i class="fa-solid fa-lock"></i> Booked';
                        }
                    } else {
                        // Available
                        card.classList.remove('booked');
                        cb.disabled = false;
                        if (availTag) {
                            availTag.className = 'avail-status-tag available';
                            availTag.innerHTML = '<i class="fa-solid fa-circle-check"></i> Available';
                        }
                    }
                });

                calculateStayAndBill();
            })
            .catch(err => {
                console.error("Error fetching room availability:", err);
                calculateStayAndBill();
            });
    }

    // Handle Room Selection Clicks
    document.querySelectorAll('.room-cb').forEach(cb => {
        cb.addEventListener('change', function() {
            const card = document.getElementById('room_card_' + this.value);
            if (card) {
                if (this.checked) {
                    card.classList.add('selected');
                } else {
                    card.classList.remove('selected');
                }
            }
            calculateStayAndBill();
        });
    });

    // Calculate Nights, Subtotal, Grand Total, and Due
    function calculateStayAndBill() {
        const checkinVal = document.getElementById('checkin').value;
        const checkoutVal = document.getElementById('checkout').value;
        
        let nights = 1;
        if (checkinVal && checkoutVal) {
            const inDate = new Date(checkinVal + "T00:00:00");
            const outDate = new Date(checkoutVal + "T00:00:00");
            if (outDate > inDate) {
                nights = Math.round((outDate - inDate) / (1000 * 60 * 60 * 24));
            }
        }
        
        // Update Nights Badge
        document.getElementById('nightsText').innerText = nights + ' Night' + (nights > 1 ? 's' : '');

        // Gather Selected Rooms
        const checkedRooms = Array.from(document.querySelectorAll('.room-cb:checked'));
        const chipsContainer = document.getElementById('selectedRoomsChips');
        chipsContainer.innerHTML = '';

        let roomRateSum = 0;

        if (checkedRooms.length === 0) {
            chipsContainer.innerHTML = '<span style="font-size: 13px; color: var(--slate-400); font-style: italic;">No rooms selected yet</span>';
            document.getElementById('selectedRoomsCountText').innerText = '0 Selected';
        } else {
            document.getElementById('selectedRoomsCountText').innerText = `${checkedRooms.length} Selected`;
            checkedRooms.forEach(cb => {
                const name = cb.dataset.name;
                const price = parseFloat(cb.dataset.price) || 0;
                roomRateSum += price;

                const chip = document.createElement('span');
                chip.className = 'summary-chip';
                chip.innerHTML = `${name} <i class="fa-solid fa-xmark chip-remove" onclick="uncheckRoom(${cb.value})"></i>`;
                chipsContainer.appendChild(chip);
            });
        }

        // Subtotal = (Rate of selected rooms) * nights
        const computedSubtotal = roomRateSum * nights;
        document.getElementById('subtotal').value = computedSubtotal.toFixed(2);
        document.getElementById('subtotalDisplay').innerText = '৳' + computedSubtotal.toLocaleString();

        updateFinalDue();
    }

    function uncheckRoom(roomId) {
        const cb = document.querySelector(`.room-cb[value="${roomId}"]`);
        if (cb) {
            cb.checked = false;
            const card = document.getElementById('room_card_' + roomId);
            if (card) card.classList.remove('selected');
            calculateStayAndBill();
        }
    }

    // Live Coupon Verification
    function verifyCoupon() {
        const codeInput = document.getElementById('coupon_code');
        const code = codeInput.value.trim();
        const subtotal = parseFloat(document.getElementById('subtotal').value) || 0;
        const feedback = document.getElementById('couponFeedback');

        if (!code) {
            feedback.style.display = 'block';
            feedback.style.color = 'var(--danger)';
            feedback.innerText = 'Please enter a coupon code first.';
            return;
        }

        feedback.style.display = 'block';
        feedback.style.color = 'var(--slate-500)';
        feedback.innerText = 'Validating coupon...';

        fetch(`check_coupon.php?code=${encodeURIComponent(code)}&subtotal=${encodeURIComponent(subtotal)}`)
            .then(res => res.json())
            .then(data => {
                if (data.valid) {
                    feedback.style.color = 'var(--success)';
                    feedback.innerText = data.message;
                    document.getElementById('coupon_discount').value = data.discount;
                } else {
                    feedback.style.color = 'var(--danger)';
                    feedback.innerText = data.message;
                    document.getElementById('coupon_discount').value = 0;
                }
                updateFinalDue();
            })
            .catch(err => {
                feedback.style.color = 'var(--danger)';
                feedback.innerText = 'Unable to check coupon at this moment.';
            });
    }

    // Set Quick Advance Percentage
    function setAdvancePercent(pct) {
        const total = parseFloat(document.getElementById('total').value) || 0;
        const advVal = Math.round(total * pct);
        document.getElementById('advance').value = advVal;
        updateFinalDue();
    }

    // Compute Grand Total and Outstanding Due
    function updateFinalDue() {
        const subtotal = parseFloat(document.getElementById('subtotal').value) || 0;
        const resortDiscount = parseFloat(document.getElementById('resort_discount').value) || 0;
        const couponDiscount = parseFloat(document.getElementById('coupon_discount').value) || 0;
        const taxAmount = parseFloat(document.getElementById('tax_amount').value) || 0;

        const totalDiscounts = resortDiscount + couponDiscount;
        const grandTotal = Math.max(0, subtotal - totalDiscounts + taxAmount);

        document.getElementById('total').value = grandTotal.toFixed(2);
        document.getElementById('grandTotalDisplay').innerText = '৳' + grandTotal.toLocaleString();

        const advance = parseFloat(document.getElementById('advance').value) || 0;
        const due = Math.max(0, grandTotal - advance);
        document.getElementById('due').value = due.toFixed(2);
    }

    // Input listeners for real-time recalculations
    ['subtotal', 'resort_discount', 'tax_amount', 'advance'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', updateFinalDue);
        }
    });

    // Form Validation Guard
    document.getElementById('bookingForm').addEventListener('submit', function(e) {
        const checkedCount = document.querySelectorAll('.room-cb:checked').length;
        if (checkedCount === 0) {
            e.preventDefault();
            alert('Please select at least one Room or Cottage before submitting.');
            return false;
        }

        const btn = document.getElementById('btnSubmit');
        btn.style.pointerEvents = 'none';
        btn.style.opacity = '0.75';
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Creating Reservation...';
    });

    // Initial Trigger on load
    updateAvailabilityAndCalculate();
</script>

</body>
</html>
