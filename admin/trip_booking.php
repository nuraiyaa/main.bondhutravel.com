<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}
include '../config/config.php';

/* SCHEMA MIGRATIONS */
$mysqli->query("ALTER TABLE `trips` ADD COLUMN IF NOT EXISTS `bus_seat_plan` VARCHAR(50) DEFAULT 'standard_2x2'");
$mysqli->query("ALTER TABLE `trip_bookings` ADD COLUMN IF NOT EXISTS `is_female` TINYINT(1) DEFAULT 0");
$mysqli->query("ALTER TABLE `trip_bookings` ADD COLUMN IF NOT EXISTS `booking_type` VARCHAR(20) DEFAULT 'Standard'");
$mysqli->query("
    CREATE TABLE IF NOT EXISTS `trip_booking_payments` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `booking_id` INT NOT NULL,
        `amount` DECIMAL(10,2) NOT NULL,
        `payment_method` VARCHAR(50) NOT NULL,
        `received_by` VARCHAR(100) NOT NULL,
        `note` VARCHAR(255) NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(`booking_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

/* RESOLVE LOGGED-IN ADMIN NAME & ROLE FROM DB */
$admin_session_email = $mysqli->real_escape_string($_SESSION['admin'] ?? '');
if (!isset($_SESSION['admin_name']) || empty($_SESSION['admin_name'])) {
    $admin_query = $mysqli->query("SELECT name, role FROM admin WHERE email='$admin_session_email'");
    if($admin_query && $admin_query->num_rows > 0) {
        $admin_data = $admin_query->fetch_assoc();
        $_SESSION['admin_name'] = !empty($admin_data['name']) ? $admin_data['name'] : $_SESSION['admin'];
        $_SESSION['admin_role'] = !empty($admin_data['role']) ? $admin_data['role'] : 'staff';
    }
}
$current_admin_name = !empty($_SESSION['admin_name']) ? $_SESSION['admin_name'] : ($_SESSION['admin'] ?? 'Admin');
$current_admin_role = strtolower($_SESSION['admin_role'] ?? 'staff');
$is_superadmin = ($current_admin_role === 'superadmin');

/* CLEANUP LEGACY EMAIL NAMES IN DATABASE FOR DISPLAY */
$mysqli->query("UPDATE trip_bookings SET confirmed_by = 'Nur Hossan' WHERE LOWER(confirmed_by) IN ('alistu987', 'alistu987@gmail.com')");
$mysqli->query("UPDATE trip_bookings SET confirmed_by = 'Khairul Kobir' WHERE LOWER(confirmed_by) IN ('khairulkobir360', 'khairulkobir360@gmail.com')");
$mysqli->query("UPDATE trip_bookings SET confirmed_by = 'NK Fishing' WHERE LOWER(confirmed_by) IN ('nkfishing.tek', 'nkfishing.tek@gmail.com')");
$mysqli->query("UPDATE trip_booking_payments SET received_by = 'Nur Hossan' WHERE LOWER(received_by) IN ('alistu987', 'alistu987@gmail.com')");
$mysqli->query("UPDATE trip_booking_payments SET received_by = 'Khairul Kobir' WHERE LOWER(received_by) IN ('khairulkobir360', 'khairulkobir360@gmail.com')");
$mysqli->query("UPDATE trip_booking_payments SET received_by = 'NK Fishing' WHERE LOWER(received_by) IN ('nkfishing.tek', 'nkfishing.tek@gmail.com')");

/* AUTO-SYNC INITIAL ADVANCE PAYMENTS INTO LEDGER */
$unmigrated_payments = $mysqli->query("
    SELECT tb.id, tb.advance, tb.payment_method, tb.confirmed_by, tb.created_at
    FROM trip_bookings tb
    LEFT JOIN (
        SELECT booking_id, SUM(amount) as paid_sum 
        FROM trip_booking_payments 
        GROUP BY booking_id
    ) tbp ON tb.id = tbp.booking_id
    WHERE tb.advance > 0 AND (tbp.paid_sum IS NULL OR tbp.paid_sum = 0)
");
if ($unmigrated_payments && $unmigrated_payments->num_rows > 0) {
    while ($ub = $unmigrated_payments->fetch_assoc()) {
        $ub_id = intval($ub['id']);
        $ub_adv = floatval($ub['advance']);
        $ub_method = !empty($ub['payment_method']) ? $mysqli->real_escape_string($ub['payment_method']) : 'Cash';
        $ub_by = !empty($ub['confirmed_by']) ? $mysqli->real_escape_string($ub['confirmed_by']) : 'Admin';
        $ub_date = !empty($ub['created_at']) ? $ub['created_at'] : date('Y-m-d H:i:s');
        
        $mysqli->query("
            INSERT INTO trip_booking_payments (booking_id, amount, payment_method, received_by, note, created_at)
            VALUES ($ub_id, $ub_adv, '$ub_method', '$ub_by', 'Initial Booking Advance', '$ub_date')
        ");
    }
}

/* RE-SYNC ALL BOOKING ADVANCE & DUE SUMS FROM PAYMENTS LEDGER */
$mysqli->query("
    UPDATE trip_bookings tb
    INNER JOIN (
        SELECT booking_id, SUM(amount) as paid_sum 
        FROM trip_booking_payments 
        GROUP BY booking_id
    ) tbp ON tb.id = tbp.booking_id
    SET tb.advance = tbp.paid_sum,
        tb.due = GREATEST(0, (
            CASE 
                WHEN tb.booking_type = 'Couple' THEN (CEIL(tb.persons / 2) * (SELECT COALESCE(couple_price, price) FROM trips WHERE id = tb.trip_id))
                ELSE (tb.persons * (SELECT price FROM trips WHERE id = tb.trip_id))
            END
        ) - tbp.paid_sum - COALESCE(tb.discount, 0))
");

$success_msg = $_SESSION['booking_success'] ?? "";
$error_msg = $_SESSION['booking_error'] ?? "";
unset($_SESSION['booking_success'], $_SESSION['booking_error']);

/* APPROVE WITH ADVANCE & SEAT NUMBER */
if(isset($_POST['approve_submit'])){
    $id = intval($_POST['booking_id']);
    $advance = floatval($_POST['advance']);
    $discount = floatval($_POST['discount'] ?? 0);
    $payment_method = $mysqli->real_escape_string($_POST['payment_method']);
    $note = trim($mysqli->real_escape_string($_POST['note'] ?? ''));
    $seat_number = trim($mysqli->real_escape_string($_POST['seat_number'] ?? ''));
    $is_female = intval($_POST['is_female'] ?? 0);

    /* GET BOOKING */
    $booking = $mysqli->query("
        SELECT tb.*, t.price, t.couple_price, t.title
        FROM trip_bookings tb
        LEFT JOIN trips t ON tb.trip_id=t.id
        WHERE tb.id=$id
    ")->fetch_assoc();

    if ($booking) {
        $is_couple = (($booking['booking_type'] ?? '') === 'Couple' && floatval($booking['couple_price'] ?? 0) > 0);
        $total = $is_couple ? (ceil($booking['persons'] / 2) * floatval($booking['couple_price'])) : ($booking['persons'] * floatval($booking['price']));
        $confirmed_by = $current_admin_name; // Store full admin name instead of email
        
        /* LOG INITIAL ADVANCE IN PAYMENTS TABLE IF NOT YET RECORDED */
        $chk_pay_count = $mysqli->query("SELECT COUNT(*) as cnt FROM trip_booking_payments WHERE booking_id=$id")->fetch_assoc()['cnt'] ?? 0;
        
        if ($chk_pay_count == 0 && $advance > 0) {
            $mysqli->query("
                INSERT INTO trip_booking_payments (booking_id, amount, payment_method, received_by, note)
                VALUES ($id, $advance, '$payment_method', '$confirmed_by', 'Initial Booking Advance')
            ");
        } else if ($chk_pay_count == 1 && $advance > 0) {
            // Only initial advance payment exists so far, safe to update amount
            $chk_pay = $mysqli->query("SELECT id FROM trip_booking_payments WHERE booking_id=$id AND note='Initial Booking Advance'")->fetch_assoc();
            if ($chk_pay) {
                $p_id = intval($chk_pay['id']);
                $mysqli->query("
                    UPDATE trip_booking_payments 
                    SET amount=$advance, payment_method='$payment_method', received_by='$confirmed_by'
                    WHERE id=$p_id
                ");
            }
        }

        // Recalculate total payments from ledger
        $sum_res = $mysqli->query("SELECT SUM(amount) as total FROM trip_booking_payments WHERE booking_id = $id")->fetch_assoc();
        $total_advance = floatval($sum_res['total'] ?? $advance);

        $due = $total - $total_advance - $discount;
        if($due < 0){
            $due = 0;
        }

        /* UPDATE */
        $mysqli->query("
            UPDATE trip_bookings
            SET
                status='Approved',
                advance='$total_advance',
                discount='$discount',
                due='$due',
                payment_method='$payment_method',
                confirmed_by='$confirmed_by',
                note='$note',
                seat_number='$seat_number',
                is_female='$is_female'
            WHERE id='$id'
        ");

        /* SMS */
        $mobile = $booking['mobile'];
        $message = "Dear " . $booking['name'] . ", Your booking for " . $booking['title'] . " is confirmed. Seat(s): " . ($seat_number ? $seat_number : "N/A") . ". Advance: " . $advance . " Tk, Due: " . $due . " Tk - Bondhu Travel";
        // SMS API call here if integrated

        $_SESSION['booking_success'] = "Booking #" . $id . " approved successfully!";
    } else {
        $_SESSION['booking_error'] = "Booking not found.";
    }

    $trip_redirect = intval($_GET['trip_id'] ?? 0);
    header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
    exit;
}

/* CREATE BOOKING FROM ADMIN */
if(isset($_POST['create_booking_submit'])){
    $trip_id = intval($_POST['trip_id']);
    $name = $mysqli->real_escape_string(trim($_POST['name']));
    $mobile = $mysqli->real_escape_string(trim($_POST['mobile']));
    $persons = intval($_POST['persons']);
    $seat_number = $mysqli->real_escape_string(trim($_POST['seat_number'] ?? ''));
    $is_female = intval($_POST['is_female'] ?? 0);
    $booking_type = $mysqli->real_escape_string($_POST['booking_type'] ?? 'Standard');
    if(!in_array($booking_type, ['Standard', 'Couple'])) {
        $booking_type = 'Standard';
    }
    $advance = floatval($_POST['advance'] ?? 0);
    $discount = floatval($_POST['discount'] ?? 0);
    $payment_method = $mysqli->real_escape_string($_POST['payment_method']);
    $note = trim($mysqli->real_escape_string($_POST['note'] ?? ''));
    $status = $mysqli->real_escape_string($_POST['status'] ?? 'Approved');

    /* GET TRIP DETAILS */
    $trip = $mysqli->query("SELECT * FROM trips WHERE id=$trip_id")->fetch_assoc();

    if($trip) {
        // Seat count check
        $booked = $mysqli->query("
            SELECT SUM(persons) as total 
            FROM trip_bookings 
            WHERE trip_id=$trip_id AND status='Approved'
        ")->fetch_assoc();
        $booked_seats = $booked['total'] ?? 0;
        $available_seats = $trip['total_seats'] - $booked_seats;

        $is_couple = ($booking_type === 'Couple' && floatval($trip['couple_price'] ?? 0) > 0);
        if ($is_couple) {
            if ($persons < 2) {
                $required_seats = 2;
            } else {
                if ($persons % 2 !== 0) $persons += 1;
                $required_seats = $persons;
            }
            $couples_count = ceil($required_seats / 2);
            $total = $couples_count * floatval($trip['couple_price']);
        } else {
            $required_seats = $persons;
            $total = $persons * floatval($trip['price']);
        }

        if ($required_seats > $available_seats) {
            $_SESSION['booking_error'] = "Not enough seats available! Required: " . $required_seats . ", Remaining: " . $available_seats;
        } else {
            $due = $total - $advance - $discount;
            if ($due < 0) {
                $due = 0;
            }
            $confirmed_by = ($status == 'Approved') ? $current_admin_name : null;
            $confirmed_by_val = $confirmed_by ? "'$confirmed_by'" : "NULL";

            /* INSERT */
            $insert = $mysqli->query("
                INSERT INTO trip_bookings 
                (trip_id, name, persons, mobile, status, advance, discount, due, payment_method, confirmed_by, note, seat_number, is_female, booking_type)
                VALUES 
                ($trip_id, '$name', $required_seats, '$mobile', '$status', $advance, $discount, $due, '$payment_method', $confirmed_by_val, '$note', '$seat_number', $is_female, '$booking_type')
            ");

            if ($insert) {
                $new_b_id = $mysqli->insert_id;
                if ($advance > 0 && $new_b_id > 0) {
                    $rec_by = !empty($confirmed_by) ? $confirmed_by : $current_admin_name;
                    $mysqli->query("
                        INSERT INTO trip_booking_payments (booking_id, amount, payment_method, received_by, note)
                        VALUES ($new_b_id, $advance, '$payment_method', '$rec_by', 'Initial Booking Advance')
                    ");
                }
                $_SESSION['booking_success'] = "Booking created successfully!";
            } else {
                $_SESSION['booking_error'] = "Database error: " . $mysqli->error;
            }
        }
    } else {
        $_SESSION['booking_error'] = "Invalid trip selected.";
    }

    $trip_redirect = intval($_GET['trip_id'] ?? $trip_id);
    header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
    exit;
}

/* UPDATE / EDIT SEAT FOR EXISTING BOOKING */
if(isset($_POST['update_seat_submit'])){
    $booking_id = intval($_POST['edit_seat_booking_id']);
    $seat_number = trim($mysqli->real_escape_string($_POST['seat_number'] ?? ''));
    $is_female = intval($_POST['is_female'] ?? 0);

    $booking = $mysqli->query("SELECT id, name, trip_id FROM trip_bookings WHERE id=$booking_id")->fetch_assoc();
    if($booking) {
        $mysqli->query("
            UPDATE trip_bookings 
            SET seat_number='$seat_number', is_female='$is_female' 
            WHERE id=$booking_id
        ");
        $_SESSION['booking_success'] = "Seat updated successfully for " . htmlspecialchars($booking['name']) . "! New Seat(s): " . ($seat_number ? $seat_number : "N/A");
    } else {
        $_SESSION['booking_error'] = "Booking not found.";
    }

    $trip_redirect = intval($_GET['trip_id'] ?? 0);
    header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
    exit;
}

/* ADD PARTIAL PAYMENT INSTALLMENT */
if(isset($_POST['add_partial_payment_submit'])){
    $booking_id = intval($_POST['payment_booking_id']);
    $amount = floatval($_POST['payment_amount']);
    $payment_method = $mysqli->real_escape_string($_POST['payment_method']);
    $note = trim($mysqli->real_escape_string($_POST['payment_note'] ?? ''));
    $received_by = $current_admin_name; // Store full admin name instead of email

    $booking = $mysqli->query("
        SELECT tb.*, t.price, t.couple_price 
        FROM trip_bookings tb 
        LEFT JOIN trips t ON tb.trip_id = t.id 
        WHERE tb.id = $booking_id
    ")->fetch_assoc();

    if ($booking && $amount > 0) {
        // Check if initial advance exists in trip_booking_payments, if missing, record it FIRST
        $existing_payments = $mysqli->query("SELECT COUNT(*) as cnt FROM trip_booking_payments WHERE booking_id = $booking_id")->fetch_assoc()['cnt'] ?? 0;
        $existing_adv = floatval($booking['advance']);
        if ($existing_payments == 0 && $existing_adv > 0) {
            $prev_by = !empty($booking['confirmed_by']) ? $mysqli->real_escape_string($booking['confirmed_by']) : $received_by;
            $prev_method = !empty($booking['payment_method']) ? $mysqli->real_escape_string($booking['payment_method']) : 'Cash';
            $mysqli->query("
                INSERT INTO trip_booking_payments (booking_id, amount, payment_method, received_by, note)
                VALUES ($booking_id, $existing_adv, '$prev_method', '$prev_by', 'Initial Booking Advance')
            ");
        }

        // Insert partial payment installment
        $mysqli->query("
            INSERT INTO trip_booking_payments (booking_id, amount, payment_method, received_by, note)
            VALUES ($booking_id, $amount, '$payment_method', '$received_by', '$note')
        ");

        // Calculate total payments so far
        $sum_res = $mysqli->query("SELECT SUM(amount) as total FROM trip_booking_payments WHERE booking_id = $booking_id")->fetch_assoc();
        $total_advance = floatval($sum_res['total'] ?? 0);

        $is_couple = (($booking['booking_type'] ?? '') === 'Couple' && floatval($booking['couple_price'] ?? 0) > 0);
        $package_total = floatval($is_couple ? (ceil($booking['persons'] / 2) * floatval($booking['couple_price'])) : ($booking['persons'] * floatval($booking['price'])));
        $discount = floatval($booking['discount']);
        $new_due = $package_total - $total_advance - $discount;
        if ($new_due < 0) $new_due = 0;

        // Auto update status if fully paid or approved
        $new_status = ($new_due == 0 && $booking['status'] == 'Pending') ? 'Approved' : $booking['status'];

        $mysqli->query("
            UPDATE trip_bookings 
            SET advance = '$total_advance', due = '$new_due', status = '$new_status', confirmed_by = IF(confirmed_by IS NULL OR confirmed_by = '', '$received_by', confirmed_by)
            WHERE id = $booking_id
        ");

        $_SESSION['booking_success'] = "Partial payment of ৳" . number_format($amount) . " received successfully by " . $received_by . "! Remaining Due: ৳" . number_format($new_due);
    } else {
        $_SESSION['booking_error'] = "Invalid payment amount or booking.";
    }

    $trip_redirect = intval($_GET['trip_id'] ?? 0);
    header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
    exit;
}

/* EDIT PARTIAL PAYMENT INSTALLMENT (SUPER ADMIN ONLY) */
if(isset($_POST['edit_partial_payment_submit'])){
    if (!$is_superadmin) {
        $_SESSION['booking_error'] = "Permission Denied: Only Super Admin can edit payment installments.";
        $trip_redirect = intval($_GET['trip_id'] ?? 0);
        header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
        exit;
    }
    $p_id = intval($_POST['edit_payment_id']);
    $b_id = intval($_POST['edit_payment_booking_id']);
    $amount = floatval($_POST['edit_payment_amount']);
    $payment_method = $mysqli->real_escape_string($_POST['edit_payment_method']);
    $note = trim($mysqli->real_escape_string($_POST['edit_payment_note'] ?? ''));

    if ($p_id > 0 && $b_id > 0 && $amount >= 0) {
        $mysqli->query("
            UPDATE trip_booking_payments 
            SET amount = $amount, payment_method = '$payment_method', note = '$note'
            WHERE id = $p_id AND booking_id = $b_id
        ");

        // Recalculate advance & due for booking
        $b_info = $mysqli->query("SELECT tb.*, t.price, t.couple_price FROM trip_bookings tb LEFT JOIN trips t ON tb.trip_id = t.id WHERE tb.id = $b_id")->fetch_assoc();
        if ($b_info) {
            $sum_res = $mysqli->query("SELECT SUM(amount) as total FROM trip_booking_payments WHERE booking_id = $b_id")->fetch_assoc();
            $total_advance = floatval($sum_res['total'] ?? 0);
            $is_couple = (($b_info['booking_type'] ?? '') === 'Couple' && floatval($b_info['couple_price'] ?? 0) > 0);
            $package_total = floatval($is_couple ? (ceil($b_info['persons'] / 2) * floatval($b_info['couple_price'])) : ($b_info['persons'] * floatval($b_info['price'])));
            $discount = floatval($b_info['discount']);
            $new_due = $package_total - $total_advance - $discount;
            if ($new_due < 0) $new_due = 0;

            $mysqli->query("UPDATE trip_bookings SET advance = '$total_advance', due = '$new_due' WHERE id = $b_id");
        }
        $_SESSION['booking_success'] = "Payment installment updated successfully!";
    } else {
        $_SESSION['booking_error'] = "Invalid payment update request.";
    }
    $trip_redirect = intval($_GET['trip_id'] ?? 0);
    header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
    exit;
}

/* DELETE PARTIAL PAYMENT INSTALLMENT (SUPER ADMIN ONLY) */
if(isset($_GET['action']) && $_GET['action'] == 'delete_payment' && isset($_GET['payment_id'])){
    if (!$is_superadmin) {
        $_SESSION['booking_error'] = "Permission Denied: Only Super Admin can delete payment installments.";
        $trip_redirect = intval($_GET['trip_id'] ?? 0);
        header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
        exit;
    }
    $p_id = intval($_GET['payment_id']);
    $p_info = $mysqli->query("SELECT * FROM trip_booking_payments WHERE id = $p_id")->fetch_assoc();
    if ($p_info) {
        $b_id = intval($p_info['booking_id']);
        $mysqli->query("DELETE FROM trip_booking_payments WHERE id = $p_id");

        // Recalculate advance & due for booking
        $b_info = $mysqli->query("SELECT tb.*, t.price, t.couple_price FROM trip_bookings tb LEFT JOIN trips t ON tb.trip_id = t.id WHERE tb.id = $b_id")->fetch_assoc();
        if ($b_info) {
            $sum_res = $mysqli->query("SELECT SUM(amount) as total FROM trip_booking_payments WHERE booking_id = $b_id")->fetch_assoc();
            $total_advance = floatval($sum_res['total'] ?? 0);
            $is_couple = (($b_info['booking_type'] ?? '') === 'Couple' && floatval($b_info['couple_price'] ?? 0) > 0);
            $package_total = floatval($is_couple ? (ceil($b_info['persons'] / 2) * floatval($b_info['couple_price'])) : ($b_info['persons'] * floatval($b_info['price'])));
            $discount = floatval($b_info['discount']);
            $new_due = $package_total - $total_advance - $discount;
            if ($new_due < 0) $new_due = 0;

            $mysqli->query("UPDATE trip_bookings SET advance = '$total_advance', due = '$new_due' WHERE id = $b_id");
        }
        $_SESSION['booking_success'] = "Payment installment deleted successfully.";
    }
    $trip_redirect = intval($_GET['trip_id'] ?? 0);
    header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
    exit;
}

/* REFUND TRIP BOOKING */
if(isset($_POST['refund_submit'])){
    $booking_id = intval($_POST['refund_booking_id']);
    $refund_amount = floatval($_POST['refund_amount']);
    $refund_method = $mysqli->real_escape_string($_POST['refund_method']);
    $refund_note = trim($mysqli->real_escape_string($_POST['refund_note'] ?? ''));

    // Verify booking
    $booking = $mysqli->query("SELECT * FROM trip_bookings WHERE id=$booking_id")->fetch_assoc();
    if ($booking && $booking['status'] == 'Approved') {
        /* UPDATE */
        $mysqli->query("
            UPDATE trip_bookings
            SET
                status='Refunded',
                refund_amount='$refund_amount',
                refund_method='$refund_method',
                refund_note='$refund_note'
            WHERE id='$booking_id'
        ");
        $_SESSION['booking_success'] = "Booking #" . $booking_id . " refunded and seats released successfully!";
    } else {
        $_SESSION['booking_error'] = "Booking cannot be refunded.";
    }

    header("Location: trip_booking.php");
    exit;
}

/* ENSURE TRIP_EXPENSES TABLE EXISTS */
$mysqli->query("
    CREATE TABLE IF NOT EXISTS `trip_expenses` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `trip_id` INT DEFAULT 0,
      `sector` VARCHAR(255) NOT NULL,
      `cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      `created_by` VARCHAR(150) NOT NULL,
      `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

/* CREATE TRIP EXPENSE HANDLER */
if (isset($_POST['create_expense_submit'])) {
    $expense_trip_id = intval($_POST['expense_trip_id'] ?? 0);
    $sector = $mysqli->real_escape_string(trim($_POST['sector'] ?? ''));
    $cost = floatval($_POST['cost'] ?? 0);
    $created_by = ucfirst(explode('@', $_SESSION['admin'] ?? 'Staff')[0]);

    if (!empty($sector) && $cost > 0) {
        $ins = $mysqli->query("
            INSERT INTO trip_expenses (trip_id, sector, cost, created_by)
            VALUES ($expense_trip_id, '$sector', $cost, '$created_by')
        ");
        if ($ins) {
            $_SESSION['booking_success'] = "Expense of ৳" . number_format($cost) . " for '$sector' added successfully!";
        } else {
            $_SESSION['booking_error'] = "Failed to add expense: " . $mysqli->error;
        }
    } else {
        $_SESSION['booking_error'] = "Please provide valid expense sector and cost amount.";
    }

    $trip_redirect = intval($_GET['trip_id'] ?? $expense_trip_id);
    header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
    exit;
}

/* DELETE TRIP EXPENSE HANDLER */
if (isset($_GET['action']) && $_GET['action'] == 'delete_expense') {
    $exp_id = intval($_GET['expense_id'] ?? 0);
    if ($exp_id > 0) {
        $mysqli->query("DELETE FROM trip_expenses WHERE id=$exp_id");
        $_SESSION['booking_success'] = "Expense record deleted successfully.";
    }
    $trip_redirect = intval($_GET['trip_id'] ?? 0);
    header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
    exit;
}

/* REJECT GET ACTION */
if(isset($_GET['action']) && $_GET['action'] == 'reject'){
    $id = intval($_GET['id']);
    $mysqli->query("
        UPDATE trip_bookings
        SET status='Rejected'
        WHERE id=$id
    ");
    $_SESSION['booking_success'] = "Booking #" . $id . " marked as Rejected.";
    $trip_redirect = intval($_GET['trip_id'] ?? 0);
    header("Location: trip_booking.php" . ($trip_redirect > 0 ? "?trip_id=$trip_redirect" : ""));
    exit;
}

/* FILTER */
$trip_filter = intval($_GET['trip_id'] ?? 0);

/* TRIP FILTER SQL CLAUSES */
$booking_where = ($trip_filter > 0) ? "WHERE tb.trip_id = $trip_filter" : "";
$stat_where = ($trip_filter > 0) ? "WHERE trip_id = $trip_filter" : "";
$expense_where = ($trip_filter > 0) ? "WHERE trip_id = $trip_filter" : "";

/* BOOKING LIST QUERY */
$query = "
    SELECT tb.*, t.title, t.price, t.couple_price
    FROM trip_bookings tb
    LEFT JOIN trips t ON tb.trip_id = t.id
    $booking_where
    ORDER BY tb.id DESC
";
$result = $mysqli->query($query);

/* BOOKING COUNT STATS (Dynamic by Trip Event Filter) */
$total = $mysqli->query("SELECT COUNT(*) as total FROM trip_bookings $stat_where")->fetch_assoc()['total'] ?? 0;
$pending = $mysqli->query("SELECT COUNT(*) as total FROM trip_bookings WHERE status='Pending' " . ($trip_filter > 0 ? "AND trip_id = $trip_filter" : ""))->fetch_assoc()['total'] ?? 0;
$approved = $mysqli->query("SELECT COUNT(*) as total FROM trip_bookings WHERE status='Approved' " . ($trip_filter > 0 ? "AND trip_id = $trip_filter" : ""))->fetch_assoc()['total'] ?? 0;
$rejected = $mysqli->query("SELECT COUNT(*) as total FROM trip_bookings WHERE status='Rejected' " . ($trip_filter > 0 ? "AND trip_id = $trip_filter" : ""))->fetch_assoc()['total'] ?? 0;
$refunded = $mysqli->query("SELECT COUNT(*) as total FROM trip_bookings WHERE status='Refunded' " . ($trip_filter > 0 ? "AND trip_id = $trip_filter" : ""))->fetch_assoc()['total'] ?? 0;

/* FINANCIAL STATS (Dynamic by Trip Event Filter) */
// Total Booking Money: Sum of total money for Approved bookings (supporting Couple package)
$total_booking_money = $mysqli->query("
    SELECT SUM(
        CASE 
            WHEN tb.booking_type = 'Couple' AND t.couple_price > 0 THEN CEIL(tb.persons / 2) * t.couple_price
            ELSE tb.persons * t.price
        END
    ) as total 
    FROM trip_bookings tb 
    LEFT JOIN trips t ON tb.trip_id = t.id 
    WHERE tb.status = 'Approved' " . ($trip_filter > 0 ? "AND tb.trip_id = $trip_filter" : "")
)->fetch_assoc()['total'] ?? 0;

// Total Advance Paid
$advance_paid = $mysqli->query("
    SELECT SUM(advance) as total 
    FROM trip_bookings 
    WHERE status != 'Rejected' " . ($trip_filter > 0 ? "AND trip_id = $trip_filter" : "")
)->fetch_assoc()['total'] ?? 0;

// Total Due Amount
$due_amount = $mysqli->query("
    SELECT SUM(due) as total 
    FROM trip_bookings 
    WHERE status = 'Approved' " . ($trip_filter > 0 ? "AND trip_id = $trip_filter" : "")
)->fetch_assoc()['total'] ?? 0;

// Total Expenses
$total_expenses = $mysqli->query("
    SELECT SUM(cost) as total 
    FROM trip_expenses 
    $expense_where
")->fetch_assoc()['total'] ?? 0;

// Net Profit / Balance
$net_profit = $total_booking_money - $total_expenses;

/* BUILD REAL-TIME BOOKED SEATS MAP FOR ALL TRIPS */
$trip_seat_data = [];
$all_trips_res = $mysqli->query("SELECT id, title, total_seats, bus_seat_plan FROM trips");
while($tr_item = $all_trips_res->fetch_assoc()) {
    $tr_id = intval($tr_item['id']);
    $b_query = $mysqli->query("
        SELECT id, seat_number, is_female, status 
        FROM trip_bookings 
        WHERE trip_id = $tr_id AND status IN ('Approved', 'Pending') AND seat_number IS NOT NULL AND seat_number != ''
    ");
    $booked_map = [];
    while($b_row = $b_query->fetch_assoc()) {
        $seats = array_map('trim', explode(',', $b_row['seat_number']));
        $is_fem = intval($b_row['is_female'] ?? 0);
        $booking_id = intval($b_row['id']);
        foreach($seats as $st) {
            if(!empty($st)) {
                $booked_map[$st] = [
                    'status' => 'booked',
                    'gender' => $is_fem ? 'female' : 'male',
                    'booking_id' => $booking_id,
                    'b_status' => $b_row['status']
                ];
            }
        }
    }
    $trip_seat_data[$tr_id] = [
        'total_seats' => intval($tr_item['total_seats'] > 0 ? $tr_item['total_seats'] : 41),
        'layout' => !empty($tr_item['bus_seat_plan']) ? $tr_item['bus_seat_plan'] : 'standard_2x2',
        'booked' => $booked_map
    ];
}

/* BUILD PARTIAL PAYMENT INSTALLMENTS MAP FOR ALL BOOKINGS */
$booking_payments_map = [];
$p_res = $mysqli->query("SELECT * FROM trip_booking_payments ORDER BY id ASC");
while($p_row = $p_res->fetch_assoc()) {
    $b_id = intval($p_row['booking_id']);
    if (!isset($booking_payments_map[$b_id])) {
        $booking_payments_map[$b_id] = [];
    }
    $booking_payments_map[$b_id][] = [
        'id' => intval($p_row['id']),
        'amount' => floatval($p_row['amount']),
        'payment_method' => htmlspecialchars($p_row['payment_method']),
        'received_by' => htmlspecialchars($p_row['received_by']),
        'note' => htmlspecialchars($p_row['note'] ?? ''),
        'date' => date('d M Y, h:i A', strtotime($p_row['created_at']))
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip Bookings - Bondhu Travel</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* 3D BUS SIMULATION PLAN STYLES */
        .bus-simulation-container {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 20px;
            border: 2px solid #e2e8f0;
            padding: 20px 16px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.05), inset 0 2px 4px rgba(255,255,255,0.8);
            margin: 15px 0;
            position: relative;
            max-width: 360px;
            margin-left: auto;
            margin-right: auto;
            user-select: none;
        }

        .bus-head-area {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 14px;
            margin-bottom: 16px;
            border-bottom: 2px dashed #cbd5e1;
        }

        .bus-driver-seat {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #f1f5f9;
            border: 2px solid #94a3b8;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            font-size: 16px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .bus-entry-door {
            font-size: 11px;
            font-weight: 800;
            color: #64748b;
            background: #f8fafc;
            padding: 4px 10px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .bus-seats-grid {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .bus-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .bus-side-left, .bus-side-right {
            display: flex;
            gap: 6px;
        }

        .bus-aisle {
            width: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            color: #cbd5e1;
            font-weight: 800;
            letter-spacing: 0.5px;
        }

        .seat-box-3d {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            position: relative;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 3px 6px rgba(0,0,0,0.04);
            border: 2px solid transparent;
        }

        .seat-box-3d::before {
            content: '';
            position: absolute;
            top: 3px;
            width: 55%;
            height: 5px;
            border-radius: 3px;
            background: currentColor;
            opacity: 0.25;
        }

        /* Seat States */
        .seat-box-3d.available {
            background: #ffffff;
            border-color: #10b981;
            color: #059669;
        }

        .seat-box-3d.available:hover {
            transform: translateY(-2px) scale(1.06);
            box-shadow: 0 6px 14px rgba(16, 185, 129, 0.25);
            background: #ecfdf5;
        }

        .seat-box-3d.booked {
            background: #e2e8f0;
            border-color: #cbd5e1;
            color: #64748b;
            cursor: not-allowed;
            opacity: 0.8;
        }

        .seat-box-3d.female-booked {
            background: #fce7f3;
            border-color: #f472b6;
            color: #db2777;
            cursor: not-allowed;
        }

        .seat-box-3d.selected {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            border-color: #1d4ed8;
            color: #ffffff !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.4);
        }

        .seat-box-3d.selected::before {
            background: #ffffff;
            opacity: 0.7;
        }

        .bus-legend-bar {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px solid #e2e8f0;
            flex-wrap: wrap;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 700;
            color: #475569;
        }

        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 4px;
        }

        .legend-dot.available { border: 2px solid #10b981; background: #ffffff; }
        .legend-dot.booked { background: #cbd5e1; }
        .legend-dot.female { background: #fce7f3; border: 1px solid #f472b6; }
        .legend-dot.selected { background: #2563eb; }
    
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

        .header-actions-flex {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Filter styling */
        .filter-select {
            padding: 10px 16px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            background: #ffffff;
            font-family: inherit;
            font-size: 13.5px;
            color: var(--slate-700);
            outline: none;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
        }

        /* Button style */
        .btn-book {
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            padding: 10px 20px;
            border-radius: var(--radius-md);
            text-decoration: none;
            font-weight: 700;
            font-size: 13.5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
            transition: all 0.25s ease;
        }

        .btn-book:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.25);
            background: linear-gradient(135deg, var(--primary-hover), #172554);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .stat-details h4 {
            margin: 0 0 6px 0;
            font-size: 12px;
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
            width: 44px;
            height: 44px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .stat-icon.blue { background: var(--primary-light); color: var(--primary); }
        .stat-icon.orange { background: var(--warning-light); color: var(--warning); }
        .stat-icon.green { background: var(--success-light); color: var(--success); }
        .stat-icon.red { background: var(--danger-light); color: var(--danger); }
        .stat-icon.cyan { background: var(--info-light); color: var(--info); }

        /* Container Card */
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

        /* Search Box */
        .search-box-container {
            display: flex;
            align-items: center;
            background: #ffffff;
            padding: 8px 14px;
            border-radius: 12px;
            border: 1px solid var(--slate-200);
            width: 260px;
            transition: all 0.25s ease;
            box-shadow: var(--shadow-sm);
        }

        .search-box-container i {
            color: #94a3b8;
            font-size: 13px;
        }

        .search-box-container input {
            border: none;
            outline: none;
            background: transparent;
            width: 100%;
            margin-left: 8px;
            font-family: inherit;
            font-size: 13px;
            color: var(--slate-800);
        }

        .search-box-container:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        /* Table Responsive */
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
            padding: 16px 18px;
            font-size: 11px;
            font-weight: 800;
            color: var(--slate-600);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-bottom: 1px solid var(--slate-200);
        }

        table.modern-table td {
            padding: 16px 18px;
            font-size: 13.5px;
            color: var(--slate-800);
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        table.modern-table tr:hover {
            background: var(--slate-50);
        }

        /* Avatar */
        .user-meta-flex {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 13px;
        }

        /* Status Badge */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-status.approved { background: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.15); }
        .badge-status.pending { background: var(--warning-light); color: var(--warning); border: 1px solid rgba(245, 158, 11, 0.15); }
        .badge-status.rejected { background: var(--danger-light); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.15); }
        .badge-status.refunded { background: var(--info-light); color: var(--info); border: 1px solid rgba(14, 165, 233, 0.15); }

        /* Action elements & Flex layout */
        .actions {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            min-width: 250px;
        }

        .btn-action-small {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5.5px;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 11.5px;
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 1px 2.5px rgba(0, 0, 0, 0.06);
        }

        .btn-action-small:hover {
            transform: translateY(-1.5px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
        }

        .btn-action-small:active {
            transform: translateY(0);
            box-shadow: none;
        }

        .btn-action-small i {
            font-size: 11px;
        }

        .btn-action-small.btn-approve {
            background: #10b981;
            color: #ffffff;
            border-color: #059669;
        }

        .btn-action-small.btn-approve:hover {
            background: #059669;
            color: #ffffff;
        }

        .btn-action-small.btn-reject {
            background: #ef4444;
            color: #ffffff;
            border-color: #dc2626;
        }

        .btn-action-small.btn-reject:hover {
            background: #dc2626;
            color: #ffffff;
        }

        .btn-action-small.btn-edit-seat {
            background: #3b82f6;
            color: #ffffff;
            border-color: #2563eb;
        }

        .btn-action-small.btn-edit-seat:hover {
            background: #2563eb;
            color: #ffffff;
        }

        .btn-action-small.btn-refund {
            background: #ea580c;
            color: #ffffff;
            border-color: #c2410c;
        }

        .btn-action-small.btn-refund:hover {
            background: #c2410c;
            color: #ffffff;
        }

        .btn-action-small.btn-add-payment {
            background: #10b981;
            color: #ffffff;
            border-color: #059669;
        }

        .btn-action-small.btn-add-payment:hover {
            background: #059669;
            color: #ffffff;
        }

        .btn-action-small.btn-history {
            background: #6366f1;
            color: #ffffff;
            border-color: #4f46e5;
        }

        .btn-action-small.btn-history:hover {
            background: #4f46e5;
            color: #ffffff;
        }

        .btn-action-small.btn-invoice {
            background: #475569;
            color: #ffffff;
            border-color: #334155;
        }

        .btn-action-small.btn-invoice:hover {
            background: #334155;
            color: #ffffff;
        }

        /* Modal Redesign */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.4);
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
            max-width: 450px;
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--slate-200);
            animation: modalPopup 0.25s ease;
            box-sizing: border-box;
            max-height: 90vh;
            overflow-y: auto;
        }

        @keyframes modalPopup {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .modal-wrapper h3 {
            margin: 0 0 20px 0;
            font-size: 18px;
            font-weight: 800;
            color: var(--dark);
            border-bottom: 1px solid var(--slate-100);
            padding-bottom: 12px;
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
            transition: all 0.25s ease;
            box-sizing: border-box;
            width: 100%;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
            background: #ffffff;
        }

        .form-row-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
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
            transition: all 0.2s ease;
        }

        .btn-cancel-modal:hover {
            background: var(--slate-200);
        }

        .btn-confirm-modal {
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            border: none;
            padding: 10px 18px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
        }

        .btn-confirm-modal:hover {
            background: linear-gradient(135deg, var(--primary-hover), #172554);
        }

        /* Invoice styling details */
        .invoice-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(5px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10000;
            padding: 20px;
        }

        .invoice-container {
            width: 100%;
            max-width: 800px;
            background: #ffffff;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            animation: modalPopup 0.25s ease;
            max-height: 90vh;
            overflow-y: auto;
            border: 1px solid var(--slate-200);
        }

        .invoice-header-box {
            background: linear-gradient(135deg, #090d16, #0f172a);
            color: #ffffff;
            padding: 30px;
        }

        .invoice-header-box h1 {
            margin: 0 0 5px 0;
            font-size: 26px;
            font-weight: 800;
            letter-spacing: 0.5px;
        }

        .invoice-header-box p {
            margin: 0;
            font-size: 13px;
            color: #94a3b8;
            line-height: 1.5;
        }

        .invoice-body-box {
            padding: 30px;
        }

        .invoice-meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .invoice-details-card {
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 16px;
        }

        .invoice-details-card h4 {
            margin: 0 0 10px 0;
            font-size: 13px;
            font-weight: 800;
            color: var(--dark);
            text-transform: uppercase;
        }

        .invoice-details-card p {
            margin: 4px 0;
            font-size: 13.5px;
            color: var(--slate-700);
        }

        .invoice-summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .invoice-summary-table th {
            background: var(--slate-100);
            padding: 12px 14px;
            font-size: 11px;
            font-weight: 800;
            color: var(--slate-600);
            text-transform: uppercase;
        }

        .invoice-summary-table td {
            padding: 14px;
            border-bottom: 1px solid var(--slate-200);
            font-size: 14px;
        }

        .invoice-calculation-flex {
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
        }

        .calculation-card {
            width: 300px;
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            padding: 15px;
            border-radius: var(--radius-md);
        }

        .calculation-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 13px;
            color: var(--slate-700);
        }

        .calculation-row.grand-total {
            font-size: 16px;
            font-weight: 800;
            color: var(--success);
            border-top: 1px dashed var(--slate-200);
            padding-top: 8px;
            margin-top: 8px;
            margin-bottom: 0;
        }

        .invoice-actions-footer {
            padding: 20px 30px;
            background: var(--slate-50);
            border-top: 1px solid var(--slate-200);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        /* Print utilities */
        @media print {
            body * { visibility: hidden; }
            #invoicePrintArea, #invoicePrintArea * { visibility: visible; }
            #invoicePrintArea { position: absolute; left: 0; top: 0; width: 100%; }
            .invoice-actions-footer { display: none; }
        }

        /* Alert styling */
        .alert {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid transparent;
        }

        .alert-success { background: var(--success-light); color: var(--success); border-color: rgba(16, 185, 129, 0.15); }
        .alert-danger { background: var(--danger-light); color: var(--danger); border-color: rgba(239, 68, 68, 0.15); }
    </style>
</head>
<body>

    <!-- SIDEBAR & HEADER -->
    <?php include 'sidebar.php'; ?>
    <?php include 'header.php'; ?>

    <div class="main">

        <!-- HEADER TOP BAR -->
        <div class="top-bar">
            <div class="title-box">
                <h2>Trip Bookings</h2>
                <p>Manage all customer trip reservations, seat numbers, and billing</p>
            </div>

            <div class="header-actions-flex">
                <!-- Trip Filter Dropdown -->
                <form method="GET" id="filterForm">
                    <select name="trip_id" class="filter-select" onchange="this.form.submit()">
                        <option value="">All Trip Events</option>
                        <?php
                        $trips = $mysqli->query("SELECT id, title FROM trips ORDER BY title ASC");
                        while($t = $trips->fetch_assoc()):
                            $selected = ($trip_filter == $t['id']) ? 'selected' : '';
                        ?>
                            <option value="<?= $t['id'] ?>" <?= $selected ?>><?= htmlspecialchars($t['title']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </form>

                <!-- Book Trip & Add Expense Buttons -->
                <button type="button" class="btn-book" onclick="openCreateBookingModal()">
                    <i class="fas fa-plus"></i> Book a Trip
                </button>
                <button type="button" class="btn-book" style="background: linear-gradient(135deg, #ef4444, #b91c1c); box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15);" onclick="openAddExpenseModal()">
                    <i class="fas fa-plus-circle"></i> Add Expense
                </button>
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

        <!-- STATS GRID 1: BOOKING COUNTS -->
        <div class="stats-grid" style="margin-bottom: 20px;">
            <div class="stat-card">
                <div class="stat-details">
                    <h4>Total Bookings</h4>
                    <h3><?= number_format($total) ?></h3>
                </div>
                <div class="stat-icon blue">
                    <i class="fa-solid fa-ticket"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Pending</h4>
                    <h3><?= number_format($pending) ?></h3>
                </div>
                <div class="stat-icon orange">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Approved</h4>
                    <h3><?= number_format($approved) ?></h3>
                </div>
                <div class="stat-icon green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Rejected</h4>
                    <h3><?= number_format($rejected) ?></h3>
                </div>
                <div class="stat-icon red">
                    <i class="fa-solid fa-circle-xmark"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Refunded</h4>
                    <h3><?= number_format($refunded) ?></h3>
                </div>
                <div class="stat-icon cyan">
                    <i class="fa-solid fa-undo"></i>
                </div>
            </div>
        </div>

        <!-- STATS GRID 2: FINANCIAL SUMMARY (DYNAMIC BY TRIP FILTER) -->
        <div class="stats-grid" style="margin-bottom: 35px;">
            <div class="stat-card" style="border-left: 4px solid var(--primary);">
                <div class="stat-details">
                    <h4>Total Booking Money</h4>
                    <h3 style="color: var(--primary);">৳<?= number_format($total_booking_money) ?></h3>
                </div>
                <div class="stat-icon blue">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>

            <div class="stat-card" style="border-left: 4px solid var(--success);">
                <div class="stat-details">
                    <h4>Advance Paid</h4>
                    <h3 style="color: var(--success);">৳<?= number_format($advance_paid) ?></h3>
                </div>
                <div class="stat-icon green">
                    <i class="fa-solid fa-wallet"></i>
                </div>
            </div>

            <div class="stat-card" style="border-left: 4px solid var(--warning);">
                <div class="stat-details">
                    <h4>Due Amount</h4>
                    <h3 style="color: var(--warning);">৳<?= number_format($due_amount) ?></h3>
                </div>
                <div class="stat-icon orange">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
            </div>

            <div class="stat-card" style="border-left: 4px solid var(--danger);">
                <div class="stat-details">
                    <h4>Total Expenses</h4>
                    <h3 style="color: var(--danger);">৳<?= number_format($total_expenses) ?></h3>
                </div>
                <div class="stat-icon red">
                    <i class="fa-solid fa-receipt"></i>
                </div>
            </div>

            <div class="stat-card" style="border-left: 4px solid <?= $net_profit >= 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                <div class="stat-details">
                    <h4>Net Balance</h4>
                    <h3 style="color: <?= $net_profit >= 0 ? 'var(--success)' : 'var(--danger)' ?>;">৳<?= number_format($net_profit) ?></h3>
                </div>
                <div class="stat-icon <?= $net_profit >= 0 ? 'green' : 'red' ?>">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>
        </div>

        <!-- RECENT BOOKINGS TABLE CARD -->
        <div class="card">
            
            <div class="card-header-flex">
                <h3>Recent Trip Bookings</h3>
                
                <div class="search-box-container">
                    <i class="fa-solid fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search bookings...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="modern-table" id="bookingTable">
                    <thead>
                        <tr>
                            <th style="width: 50px;">SL</th>
                            <th>Customer</th>
                            <th>Trip Package</th>
                            <th>Seats</th>
                            <th>Seat No</th>
                            <th>Mobile</th>
                            <th>Total</th>
                            <th>Paid</th>
                            <th>Due</th>
                            <th>Discount</th>
                            <th>Payment</th>
                            <th style="min-width: 180px;">Notes & Refund</th>
                            <th>Confirmed By</th>
                            <th>Status</th>
                            <th style="min-width: 250px;">Actions</th>
                            <th style="min-width: 95px;">Invoice</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sl = 1;
                        if ($result && $result->num_rows > 0):
                            while($row = $result->fetch_assoc()):
                                $isCouple = (($row['booking_type'] ?? '') === 'Couple' && !empty($row['couple_price']) && floatval($row['couple_price']) > 0);
                                $totalPrice = $isCouple ? (ceil($row['persons'] / 2) * floatval($row['couple_price'])) : ($row['persons'] * floatval($row['price']));
                                $firstLetter = strtoupper(substr($row['name'] ?? 'C', 0, 1));
                        ?>
                        <tr>
                            <td style="color: var(--slate-600); font-weight: 600;"><?= $sl++ ?></td>
                            <td>
                                <div class="user-meta-flex">
                                    <div class="user-avatar-circle"><?= $firstLetter ?></div>
                                    <strong style="color: var(--dark);"><?= htmlspecialchars($row['name']) ?></strong>
                                </div>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['title'] ?? 'N/A') ?>
                                <?php if($isCouple): ?>
                                    <br><span style="font-size: 11px; font-weight: 700; color: #db2777; background: #fce7f3; padding: 2px 8px; border-radius: 12px; display: inline-flex; align-items: center; gap: 4px; margin-top: 4px; border: 1px solid #f472b6;">
                                        <i class="fas fa-heart"></i> Couple Package
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight: 700; color: var(--slate-700);">
                                <?= htmlspecialchars($row['persons']) ?>
                                <?php if($isCouple): ?>
                                    <small style="display: block; color: #db2777; font-weight: 700; font-size: 11px;">(<?= ceil($row['persons'] / 2) ?> Couple)</small>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight: 700; color: var(--primary);"><?= !empty($row['seat_number']) ? htmlspecialchars($row['seat_number']) : '-' ?></td>
                            <td><?= htmlspecialchars($row['mobile']) ?></td>
                            <td style="font-weight: 700; color: var(--dark);">৳<?= number_format($totalPrice) ?></td>
                            <td style="font-weight: 700; color: var(--success);">৳<?= number_format($row['advance']) ?></td>
                            <td style="font-weight: 700; color: <?= $row['due'] > 0 ? '#ef4444' : 'var(--slate-600)' ?>;">৳<?= number_format($row['due']) ?></td>
                            <td style="color: var(--slate-600);">৳<?= number_format($row['discount']) ?></td>
                            <td style="font-weight: 600; color: var(--slate-700);"><?= !empty($row['payment_method']) ? htmlspecialchars($row['payment_method']) : '-' ?></td>
                            <td>
                                <?php if(!empty($row['note'])): ?>
                                    <div class="note-item">
                                        <span style="font-size: 10px; color: var(--slate-600); font-weight: 700; text-transform: uppercase; display: block; line-height: 1.2;">Booking Note:</span>
                                        <span style="display: inline-block; max-width: 200px; word-break: break-word; font-size: 12.5px;"><?= htmlspecialchars($row['note']) ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if($row['status'] == 'Refunded'): ?>
                                    <div class="note-item" style="margin-top: 5px; border-top: 1px dashed var(--slate-200); padding-top: 4px;">
                                        <span style="font-size: 10px; color: var(--info); font-weight: 800; text-transform: uppercase; display: block; line-height: 1.2;">Refund Details:</span>
                                        <small style="display: block; color: var(--info); font-weight: 700; font-size: 11.5px;">৳<?= number_format($row['refund_amount']) ?> via <?= htmlspecialchars($row['refund_method']) ?></small>
                                        <?php if(!empty($row['refund_note'])): ?>
                                            <span style="display: inline-block; max-width: 200px; word-break: break-word; color: var(--slate-700); font-style: italic; font-size: 12px;">
                                                "<?= htmlspecialchars($row['refund_note']) ?>"
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if(empty($row['note']) && $row['status'] != 'Refunded'): ?>
                                    <span style="color: var(--slate-600);">-</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight: 600; color: var(--slate-700);"><?= !empty($row['confirmed_by']) ? htmlspecialchars($row['confirmed_by']) : '-' ?></td>
                            <td>
                                <span class="badge-status <?= strtolower($row['status']) ?>">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <?php if($row['status'] == 'Pending'): ?>
                                        <button type="button" class="btn-action-small btn-approve" 
                                                onclick="openApproveModal(<?= $row['id'] ?>, <?= $totalPrice ?>, <?= $row['trip_id'] ?>, '<?= htmlspecialchars($row['seat_number'] ?? '', ENT_QUOTES) ?>', <?= intval($row['is_female'] ?? 0) ?>, <?= floatval($row['advance']) ?>, <?= floatval($row['due']) ?>)">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                        <a href="?action=reject&id=<?= $row['id'] ?>" class="btn-action-small btn-reject" 
                                           onclick="return confirm('Reject this booking request?')">
                                            <i class="fas fa-times"></i> Reject
                                        </a>
                                    <?php elseif($row['status'] == 'Approved'): ?>
                                        <button type="button" class="btn-action-small btn-edit-seat" 
                                                onclick="openEditSeatModal(<?= $row['id'] ?>, <?= $row['trip_id'] ?>, '<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['seat_number'] ?? '', ENT_QUOTES) ?>', <?= intval($row['is_female'] ?? 0) ?>)">
                                            <i class="fas fa-chair"></i> Edit Seat
                                        </button>
                                        <button type="button" class="btn-action-small btn-refund" 
                                                onclick="openRefundModal(<?= $row['id'] ?>, <?= $row['advance'] ?>)">
                                            <i class="fas fa-undo"></i> Refund
                                        </button>
                                    <?php else: ?>
                                        <span style="font-size: 12px; color: var(--slate-600); font-weight: 700;">-</span>
                                    <?php endif; ?>

                                    <?php if($row['status'] != 'Rejected' && $row['status'] != 'Refunded'): ?>
                                        <?php if($row['due'] > 0): ?>
                                            <button type="button" class="btn-action-small btn-add-payment" 
                                                    onclick="openAddPaymentModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>', <?= $totalPrice ?>, <?= $row['advance'] ?>, <?= $row['due'] ?>)">
                                                <i class="fas fa-plus-circle"></i> Add Payment
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn-action-small btn-history" 
                                                onclick="openPaymentHistoryModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>')">
                                            <i class="fas fa-history"></i> History
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <button type="button" class="btn-action-small btn-invoice"
                                        onclick="openInvoice(
                                            '<?= $row['id'] ?>',
                                            '<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>',
                                            '<?= htmlspecialchars($row['mobile'], ENT_QUOTES) ?>',
                                            '<?= htmlspecialchars($row['title'], ENT_QUOTES) ?>',
                                            '<?= $row['persons'] ?>',
                                            '<?= number_format($totalPrice) ?>',
                                            '<?= number_format($row['advance']) ?>',
                                            '<?= number_format($row['due']) ?>',
                                            '<?= number_format($row['discount']) ?>',
                                            '<?= htmlspecialchars($row['payment_method'], ENT_QUOTES) ?>',
                                            '<?= $row['status'] ?>',
                                            '<?= htmlspecialchars($row['seat_number'] ?? '', ENT_QUOTES) ?>'
                                        )">
                                    <i class="fas fa-file-invoice"></i> Invoice
                                </button>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                        <tr>
                            <td colspan="14" style="text-align: center; color: var(--slate-600); padding: 30px;">
                                No trip bookings found
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

        <!-- TRIP EXPENSES LOG TABLE CARD -->
        <div class="card" style="margin-bottom: 35px;">
            <div class="card-header-flex">
                <h3>
                    <i class="fa-solid fa-receipt" style="color: var(--danger);"></i>
                    Trip Expenses Log <?= ($trip_filter > 0) ? '(Filtered Event)' : '(All Events)' ?>
                </h3>
                <button type="button" class="btn-book" style="background: linear-gradient(135deg, #ef4444, #b91c1c);" onclick="openAddExpenseModal()">
                    <i class="fas fa-plus-circle"></i> Add Trip Expense
                </button>
            </div>

            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">SL</th>
                            <th>Trip Event</th>
                            <th>Expense Sector</th>
                            <th>Cost Amount</th>
                            <th>Expense By (Auto)</th>
                            <th>Date & Time</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $exp_query = "
                            SELECT te.*, t.title as trip_title
                            FROM trip_expenses te
                            LEFT JOIN trips t ON te.trip_id = t.id
                            " . ($trip_filter > 0 ? "WHERE te.trip_id = $trip_filter" : "") . "
                            ORDER BY te.id DESC
                        ";
                        $exp_res = $mysqli->query($exp_query);
                        $exp_sl = 1;

                        if ($exp_res && $exp_res->num_rows > 0):
                            while($e_row = $exp_res->fetch_assoc()):
                        ?>
                            <tr>
                                <td style="color: var(--slate-600); font-weight: 600;"><?= $exp_sl++ ?></td>
                                <td>
                                    <strong style="color: var(--dark);">
                                        <?= !empty($e_row['trip_title']) ? htmlspecialchars($e_row['trip_title']) : 'General / All Trips' ?>
                                    </strong>
                                </td>
                                <td>
                                    <span style="background: var(--slate-100); padding: 4px 10px; border-radius: 6px; font-weight: 700; font-size: 13px; color: var(--slate-700);">
                                        <?= htmlspecialchars($e_row['sector']) ?>
                                    </span>
                                </td>
                                <td style="font-weight: 800; color: var(--danger); font-size: 14.5px;">৳<?= number_format($e_row['cost'], 2) ?></td>
                                <td>
                                    <span style="font-weight: 700; color: var(--slate-700);">
                                        <i class="fas fa-user-circle" style="color: var(--primary);"></i> <?= htmlspecialchars($e_row['created_by']) ?>
                                    </span>
                                </td>
                                <td style="font-size: 12.5px; color: var(--slate-600);"><?= date('d M Y, h:i A', strtotime($e_row['created_at'])) ?></td>
                                <td>
                                    <a href="?action=delete_expense&expense_id=<?= $e_row['id'] ?><?= ($trip_filter > 0 ? '&trip_id=' . $trip_filter : '') ?>" 
                                       class="btn-action-small btn-reject" 
                                       onclick="return confirm('Delete this expense entry?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--slate-600); padding: 25px;">
                                    No trip expenses logged for this selection.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- ADD EXPENSE MODAL -->
    <div class="modal-overlay" id="addExpenseModal">
        <div class="modal-wrapper">
            <h3>💸 Add New Trip Expense</h3>
            <form method="POST">
                <input type="hidden" name="create_expense_submit" value="1">

                <div class="form-group">
                    <label for="expense_trip_id">Trip Event *</label>
                    <select name="expense_trip_id" id="expense_trip_id" class="form-control" required>
                        <option value="0">General / All Trips</option>
                        <?php
                        $trips_exp = $mysqli->query("SELECT id, title FROM trips ORDER BY title ASC");
                        while($te = $trips_exp->fetch_assoc()):
                            $sel = ($trip_filter == $te['id']) ? 'selected' : '';
                        ?>
                            <option value="<?= $te['id'] ?>" <?= $sel ?>><?= htmlspecialchars($te['title']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sector">Expense Sector *</label>
                    <input type="text" name="sector" id="sector" class="form-control" list="sector_options" placeholder="e.g., Bus Rent, Food, Hotel, Guide Fee" required>
                    <datalist id="sector_options">
                        <option value="Bus / Transport Rent">
                        <option value="Food & Dining">
                        <option value="Resort / Hotel Booking">
                        <option value="Tour Guide Fee">
                        <option value="Entry Tickets & Pass">
                        <option value="Fuel / Gas">
                        <option value="Boat / Launch Rent">
                        <option value="Marketing & Promotion">
                        <option value="Miscellaneous / Others">
                    </datalist>
                </div>

                <div class="form-group">
                    <label for="cost">Expense Cost Amount (BDT) *</label>
                    <input type="number" name="cost" id="cost" class="form-control" min="1" step="0.01" placeholder="Enter amount in BDT" required>
                </div>

                <div class="form-group">
                    <label>Expense By (Auto-Filled)</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars(ucfirst(explode('@', $_SESSION['admin'] ?? 'Staff')[0])) ?>" readonly style="background: #e2e8f0; font-weight: 700; color: var(--slate-700);">
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                    <button type="button" class="btn-action-small btn-reject" onclick="closeAddExpenseModal()">Cancel</button>
                    <button type="submit" class="btn-confirm-modal">Save Expense</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 1. APPROVE BOOKING MODAL -->
    <div class="modal-overlay" id="approveModal">
        <div class="modal-wrapper" style="max-width: 480px;">
            <h3><i class="fas fa-check-circle" style="color: var(--success);"></i> Confirm Approve Booking</h3>
            <form method="POST">
                <input type="hidden" name="booking_id" id="booking_id">
                <input type="hidden" id="booking_trip_id">
                <input type="hidden" id="total_price">

                <!-- 3D BUS SEAT PLAN SIMULATION -->
                <div class="form-group">
                    <label><i class="fas fa-bus" style="color: var(--primary);"></i> 3D Bus Seat Selection</label>
                    <div id="approve_bus_container" class="bus-simulation-container"></div>
                </div>

                <div class="form-group">
                    <label for="seat_number">Assigned Seat Number(s)</label>
                    <input type="text" name="seat_number" id="seat_number" class="form-control" placeholder="Click available seats on 3D Plan" readonly style="font-weight: 700; color: var(--primary); background: #ffffff;">
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; user-select: none; font-size: 13px; font-weight: 700; color: #db2777; background: #fce7f3; padding: 8px 12px; border-radius: 8px;">
                        <input type="checkbox" name="is_female" id="approve_is_female" value="1" style="width: 16px; height: 16px; accent-color: #ec4899;">
                        <span>🩷 Mark as Female Passenger Booking</span>
                    </label>
                </div>

                <div class="form-group">
                    <label for="advance">Advance Amount Paid (৳)</label>
                    <input type="number" name="advance" id="advance" class="form-control" min="0" step="0.01" required>
                </div>

                <div class="form-row-2col">
                    <div class="form-group">
                        <label for="discountInput">Discount Given (৳)</label>
                        <input type="number" name="discount" id="discountInput" class="form-control" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label for="due">Remaining Due (৳)</label>
                        <input type="text" name="due" id="due" class="form-control" readonly style="font-weight: 700;">
                    </div>
                </div>

                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select name="payment_method" id="payment_method" class="form-control" required>
                        <option value="">Select Gateway</option>
                        <option value="Cash">Cash</option>
                        <option value="Bkash">Bkash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Bank">Bank</option>
                        <option value="Others">Others</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="note">Note (Optional)</label>
                    <textarea name="note" id="note" class="form-control" rows="2" placeholder="Internal booking notes..."></textarea>
                </div>

                <div class="modal-actions-footer">
                    <button type="button" class="btn-cancel-modal" onclick="closeModal('approveModal')">Cancel</button>
                    <button type="submit" name="approve_submit" class="btn-confirm-modal">Confirm Approve</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 2. CREATE BOOKING MODAL -->
    <div class="modal-overlay" id="createBookingModal">
        <div class="modal-wrapper" style="max-width: 520px;">
            <h3><i class="fas fa-plus-circle" style="color: var(--primary);"></i> Book a Trip Package</h3>
            <form method="POST" id="createBookingForm">
                
                <div class="form-group">
                    <label for="create_trip_id">Select Trip Package *</label>
                    <select name="trip_id" id="create_trip_id" class="form-control" onchange="onTripSelectChange()" required>
                        <option value="">Select Package</option>
                        <?php
                        // Fetch available trips
                        $trips_list = $mysqli->query("SELECT id, title, price, couple_price, total_seats FROM trips ORDER BY id DESC");
                        while($tr = $trips_list->fetch_assoc()):
                            // Check seats
                            $bk = $mysqli->query("SELECT SUM(persons) as total FROM trip_bookings WHERE trip_id={$tr['id']} AND status='Approved'")->fetch_assoc();
                            $bk_seats = $bk['total'] ?? 0;
                            $av_seats = $tr['total_seats'] - $bk_seats;
                            if($av_seats < 0) $av_seats = 0;
                        ?>
                            <option value="<?= $tr['id'] ?>" data-price="<?= $tr['price'] ?>" data-couple-price="<?= $tr['couple_price'] ?? 0 ?>" data-available="<?= $av_seats ?>">
                                <?= htmlspecialchars($tr['title']) ?> (৳<?= number_format($tr['price']) ?> <?= !empty($tr['couple_price']) && floatval($tr['couple_price']) > 0 ? '| Couple: ৳' . number_format($tr['couple_price']) : '' ?>) - <?= $av_seats ?> Seats Left
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group" id="create_booking_type_group">
                    <label for="create_booking_type">Booking Package Type *</label>
                    <select name="booking_type" id="create_booking_type" class="form-control" onchange="calculateCreateTotal()">
                        <option value="Standard">Standard Package (Per Person)</option>
                        <option value="Couple">Couple Package 💕 (2 Persons / 2 Seats Included)</option>
                    </select>
                </div>

                <!-- 3D BUS SEAT PLAN SIMULATION -->
                <div class="form-group" id="create_bus_wrapper" style="display: none;">
                    <label><i class="fas fa-bus" style="color: var(--primary);"></i> 3D Bus Seat Selection</label>
                    <div id="create_bus_container" class="bus-simulation-container"></div>
                </div>

                <div class="form-group">
                    <label for="create_name">Customer Name *</label>
                    <input type="text" name="name" id="create_name" class="form-control" required>
                </div>

                <div class="form-row-2col">
                    <div class="form-group">
                        <label for="create_mobile">Mobile Number *</label>
                        <input type="text" name="mobile" id="create_mobile" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="create_persons">Number of Persons *</label>
                        <input type="number" name="persons" id="create_persons" class="form-control" min="1" value="1" oninput="calculateCreateTotal()" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="create_seat">Selected Seat Number(s)</label>
                    <input type="text" name="seat_number" id="create_seat" class="form-control" placeholder="Click seats on 3D Plan above" readonly style="font-weight: 700; color: var(--primary); background: #ffffff;">
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; user-select: none; font-size: 13px; font-weight: 700; color: #db2777; background: #fce7f3; padding: 8px 12px; border-radius: 8px;">
                        <input type="checkbox" name="is_female" id="create_is_female" value="1" style="width: 16px; height: 16px; accent-color: #ec4899;">
                        <span>🩷 Mark as Female Passenger Booking</span>
                    </label>
                </div>

                <div class="form-row-2col">
                    <div class="form-group">
                        <label for="create_advance">Advance Paid (৳)</label>
                        <input type="number" name="advance" id="create_advance" class="form-control" min="0" value="0" oninput="calculateCreateTotal()">
                    </div>
                    <div class="form-group">
                        <label for="create_discount">Discount Given (৳)</label>
                        <input type="number" name="discount" id="create_discount" class="form-control" min="0" value="0" oninput="calculateCreateTotal()">
                    </div>
                </div>

                <div class="form-row-2col">
                    <div class="form-group">
                        <label>Total Price (৳)</label>
                        <input type="text" id="create_total_display" class="form-control" value="৳0" readonly style="font-weight: 700; color: var(--primary);">
                    </div>
                    <div class="form-group">
                        <label>Remaining Due (৳)</label>
                        <input type="text" id="create_due_display" class="form-control" value="৳0" readonly style="font-weight: 700; color: var(--danger);">
                    </div>
                </div>

                <div class="form-row-2col">
                    <div class="form-group">
                        <label for="create_payment">Payment Gateway</label>
                        <select name="payment_method" id="create_payment" class="form-control" required>
                            <option value="">Select Gateway</option>
                            <option value="Cash">Cash</option>
                            <option value="Bkash">Bkash</option>
                            <option value="Nagad">Nagad</option>
                            <option value="Bank">Bank</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="create_status">Status</label>
                        <select name="status" id="create_status" class="form-control">
                            <option value="Approved">Approved</option>
                            <option value="Pending">Pending</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="create_note">Internal Note</label>
                    <textarea name="note" id="create_note" class="form-control" rows="2"></textarea>
                </div>

                <div class="modal-actions-footer">
                    <button type="button" class="btn-cancel-modal" onclick="closeModal('createBookingModal')">Cancel</button>
                    <button type="submit" name="create_booking_submit" class="btn-confirm-modal">Create Booking</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 3. REFUND BOOKING MODAL -->
    <div class="modal-overlay" id="refundModal">
        <div class="modal-wrapper">
            <h3>Process Refund</h3>
            <form method="POST">
                <input type="hidden" name="refund_booking_id" id="refund_booking_id">

                <div class="form-group">
                    <label for="refund_amount">Refund Amount</label>
                    <input type="number" name="refund_amount" id="refund_amount" class="form-control" min="0" step="0.01" required>
                    <small style="color: var(--slate-600); margin-top: 4px; display: block;">
                        Maximum refund allowed: <span style="font-weight: 700;" id="max_refund_label">৳0</span>
                    </small>
                </div>

                <div class="form-group">
                    <label for="refund_method">Refund Payment Method</label>
                    <select name="refund_method" id="refund_method" class="form-control" required>
                        <option value="">Select Gateway</option>
                        <option value="Cash">Cash</option>
                        <option value="Bkash">Bkash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Bank">Bank</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="refund_note">Refund Note / Reason</label>
                    <textarea name="refund_note" id="refund_note" class="form-control" rows="3" placeholder="State reason for refund..." required></textarea>
                </div>

                <div class="modal-actions-footer">
                    <button type="button" class="btn-cancel-modal" onclick="closeModal('refundModal')">Cancel</button>
                    <button type="submit" name="refund_submit" class="btn-confirm-modal" style="background: linear-gradient(135deg, var(--info), #0369a1);">Process Refund</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 4. EDIT SEAT MODAL -->
    <div class="modal-overlay" id="editSeatModal">
        <div class="modal-wrapper" style="max-width: 480px;">
            <h3><i class="fas fa-chair" style="color: #3b82f6;"></i> Change / Edit Seat Assignment</h3>
            <form method="POST">
                <input type="hidden" name="edit_seat_booking_id" id="edit_seat_booking_id">

                <div class="form-group">
                    <label>Customer Name</label>
                    <input type="text" id="edit_seat_customer_name" class="form-control" readonly style="font-weight: 700; background: #f1f5f9; color: var(--dark);">
                </div>

                <!-- 3D BUS SEAT PLAN SIMULATION -->
                <div class="form-group">
                    <label><i class="fas fa-bus" style="color: var(--primary);"></i> 3D Bus Seat Selection</label>
                    <div id="edit_bus_container" class="bus-simulation-container"></div>
                </div>

                <div class="form-group">
                    <label for="edit_seat_number">Selected Seat Number(s)</label>
                    <input type="text" name="seat_number" id="edit_seat_number" class="form-control" placeholder="Click available seats on 3D Plan" readonly style="font-weight: 700; color: var(--primary); background: #ffffff;">
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; user-select: none; font-size: 13px; font-weight: 700; color: #db2777; background: #fce7f3; padding: 8px 12px; border-radius: 8px;">
                        <input type="checkbox" name="is_female" id="edit_is_female" value="1" style="width: 16px; height: 16px; accent-color: #ec4899;">
                        <span>🩷 Mark as Female Passenger Booking</span>
                    </label>
                </div>

                <div class="modal-actions-footer">
                    <button type="button" class="btn-cancel-modal" onclick="closeModal('editSeatModal')">Cancel</button>
                    <button type="submit" name="update_seat_submit" class="btn-confirm-modal" style="background: linear-gradient(135deg, #3b82f6, #1d4ed8);">Save Seat Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 5. ADD PARTIAL PAYMENT MODAL -->
    <div class="modal-overlay" id="addPaymentModal">
        <div class="modal-wrapper" style="max-width: 480px;">
            <h3><i class="fas fa-credit-card" style="color: #10b981;"></i> Receive Partial Payment / Installment</h3>
            <form method="POST">
                <input type="hidden" name="payment_booking_id" id="payment_booking_id">

                <div class="form-group">
                    <label>Customer Name</label>
                    <input type="text" id="payment_customer_name" class="form-control" readonly style="font-weight: 700; background: #f1f5f9; color: var(--dark);">
                </div>

                <div class="form-row-2col">
                    <div class="form-group">
                        <label>Already Paid</label>
                        <input type="text" id="payment_paid_display" class="form-control" readonly style="font-weight: 700; color: var(--success); background: #f1f5f9;">
                    </div>
                    <div class="form-group">
                        <label>Current Remaining Due</label>
                        <input type="text" id="payment_due_display" class="form-control" readonly style="font-weight: 700; color: #ef4444; background: #f1f5f9;">
                    </div>
                </div>

                <div class="form-group">
                    <label for="payment_amount">Installment Amount Received (৳) *</label>
                    <input type="number" name="payment_amount" id="payment_amount" class="form-control" min="1" step="0.01" placeholder="e.g. 300" required>
                </div>

                <div class="form-group">
                    <label for="payment_method_select">Payment Gateway / Method *</label>
                    <select name="payment_method" id="payment_method_select" class="form-control" required>
                        <option value="Bkash">Bkash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Cash" selected>Cash</option>
                        <option value="Bank">Bank</option>
                        <option value="Others">Others</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Payment Received By (Staff Auto-Tracked)</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($current_admin_name) ?>" readonly style="font-weight: 700; background: #e2e8f0; color: var(--slate-700);">
                </div>

                <div class="form-group">
                    <label for="payment_note">Payment Note (Optional)</label>
                    <input type="text" name="payment_note" id="payment_note" class="form-control" placeholder="e.g. 2nd installment, Counter Cash, etc.">
                </div>

                <div class="modal-actions-footer">
                    <button type="button" class="btn-cancel-modal" onclick="closeModal('addPaymentModal')">Cancel</button>
                    <button type="submit" name="add_partial_payment_submit" class="btn-confirm-modal" style="background: linear-gradient(135deg, #10b981, #059669);">Confirm Payment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 6. PAYMENT HISTORY MODAL -->
    <div class="modal-overlay" id="paymentHistoryModal">
        <div class="modal-wrapper" style="max-width: 650px;">
            <h3><i class="fas fa-history" style="color: #6366f1;"></i> Installment Payment Ledger</h3>
            <p style="font-size: 13px; color: var(--slate-600); margin-bottom: 15px;">
                Payment history breakdown for <strong id="history_customer_name" style="color: var(--dark);"></strong>
            </p>

            <div id="payment_history_table_container" style="max-height: 320px; overflow-y: auto;">
                <!-- Rendered by JS -->
            </div>

            <div class="modal-actions-footer" style="margin-top: 20px;">
                <button type="button" class="btn-cancel-modal" onclick="closeModal('paymentHistoryModal')">Close</button>
            </div>
        </div>
    </div>

    <!-- 7. EDIT PAYMENT INSTALLMENT MODAL (SUPER ADMIN ONLY) -->
    <div class="modal-overlay" id="editPaymentModal">
        <div class="modal-wrapper">
            <h3><i class="fas fa-edit" style="color: #3b82f6;"></i> Edit Payment Installment</h3>
            <p style="font-size: 13px; color: var(--slate-600); margin-bottom: 20px;">
                Modify recorded payment installment details (Super Admin Only).
            </p>

            <form method="POST">
                <input type="hidden" name="edit_payment_id" id="edit_payment_id">
                <input type="hidden" name="edit_payment_booking_id" id="edit_payment_booking_id">

                <div class="form-group">
                    <label for="edit_payment_amount">Installment Amount Received (৳) *</label>
                    <input type="number" name="edit_payment_amount" id="edit_payment_amount" class="form-control" min="0" step="0.01" placeholder="e.g. 300" required>
                </div>

                <div class="form-group">
                    <label for="edit_payment_method">Payment Gateway / Method *</label>
                    <select name="edit_payment_method" id="edit_payment_method" class="form-control" required>
                        <option value="Bkash">Bkash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Cash">Cash</option>
                        <option value="Bank">Bank</option>
                        <option value="Others">Others</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_payment_note">Payment Note (Optional)</label>
                    <input type="text" name="edit_payment_note" id="edit_payment_note" class="form-control" placeholder="e.g. 2nd installment, Counter Cash, etc.">
                </div>

                <div class="modal-actions-footer">
                    <button type="button" class="btn-cancel-modal" onclick="closeModal('editPaymentModal')">Cancel</button>
                    <button type="submit" name="edit_partial_payment_submit" class="btn-confirm-modal" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">Update Installment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 8. INVOICE MODAL -->
    <div class="invoice-modal-overlay" id="invoiceModal">
        <div class="invoice-container" id="invoicePrintArea">
            
            <div class="invoice-header-box">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h1>BONDHU TRAVEL</h1>
                        <p>Tour & Travel Agency</p>
                    </div>
                    <div style="text-align: right; font-size: 13px; line-height: 1.6; color: #cbd5e1;">
                        Mobile: +8801816-974779<br>
                        Email: info@bondhutravel.com<br>
                        Website: www.bondhutravel.com
                    </div>
                </div>
            </div>

            <div class="invoice-body-box">
                <div class="invoice-meta-grid">
                    <div class="invoice-details-card">
                        <h4>Customer Information</h4>
                        <p><strong>Name:</strong> <span id="inv_name"></span></p>
                        <p><strong>Mobile:</strong> <span id="inv_mobile"></span></p>
                    </div>

                    <div class="invoice-details-card">
                        <h4>Invoice Reference</h4>
                        <p><strong>Invoice ID:</strong> #<span id="inv_id"></span></p>
                        <p><strong>Booking Status:</strong> <span id="inv_status" style="font-weight: 700; text-transform: uppercase;"></span></p>
                        <p><strong>Date:</strong> <?= date('d M Y') ?></p>
                    </div>
                </div>

                <table class="invoice-summary-table">
                    <thead>
                        <tr>
                            <th>Trip Package Details</th>
                            <th style="text-align: center; width: 100px;">Persons</th>
                            <th style="text-align: right; width: 120px;">Seat No</th>
                            <th style="text-align: right; width: 150px;">Total Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td id="inv_trip" style="font-weight: 700; color: var(--dark);"></td>
                            <td id="inv_person" style="text-align: center; font-weight: 700;"></td>
                            <td id="inv_seat" style="text-align: right; font-weight: 700; color: var(--primary);"></td>
                            <td style="text-align: right; font-weight: 700; color: var(--dark);">৳<span id="inv_total"></span></td>
                        </tr>
                    </tbody>
                </table>

                <div id="inv_payment_ledger_container" style="margin-top: 20px;"></div>

                <div class="invoice-calculation-flex">
                    <div class="calculation-card">
                        <div class="calculation-row">
                            <span>Subtotal</span>
                            <strong>৳<span id="inv_total2"></span></strong>
                        </div>
                        <div class="calculation-row">
                            <span>Discount Given</span>
                            <strong>- ৳<span id="inv_discount"></span></strong>
                        </div>
                        <div class="calculation-row">
                            <span>Paid Advance</span>
                            <strong style="color: var(--success);">৳<span id="inv_advance"></span></strong>
                        </div>
                        <div class="calculation-row grand-total">
                            <span>Balance Due</span>
                            <span>৳<span id="inv_due"></span></span>
                        </div>
                        <div class="calculation-row" style="margin-top: 10px; border-top: 1px dashed var(--slate-200); padding-top: 8px;">
                            <span>Payment Method</span>
                            <strong id="inv_payment"></strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="invoice-actions-footer">
                <button type="button" class="btn-cancel-modal" onclick="closeInvoice()">Close</button>
                <button type="button" class="btn-confirm-modal" onclick="downloadInvoice()">
                    <i class="fas fa-print"></i> Print Invoice
                </button>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT ACTIONS & 3D BUS SIMULATION ENGINE -->
    <script>
        // TRIP SEAT DATA INJECTED FROM BACKEND
        const TRIP_SEAT_DATA = <?= json_encode($trip_seat_data) ?>;
        const BOOKING_PAYMENTS_DATA = <?= json_encode($booking_payments_map) ?>;
        const IS_SUPERADMIN = <?= $is_superadmin ? 'true' : 'false' ?>;

        /* RENDER PARTIAL PAYMENT HISTORY LEDGER TABLE */
        function renderPaymentHistoryTable(bookingId, containerId, isInvoiceView = false) {
            const container = document.getElementById(containerId);
            if (!container) return;

            const payments = BOOKING_PAYMENTS_DATA[bookingId] || [];

            if (payments.length === 0) {
                container.innerHTML = `<div style="padding: 10px; text-align: center; color: var(--slate-600); font-size: 12.5px; font-style: italic;">No payment installments recorded yet.</div>`;
                return;
            }

            const showActions = !isInvoiceView && IS_SUPERADMIN;

            let html = `
                <table class="invoice-summary-table" style="margin-top: 5px; font-size: 12px;">
                    <thead>
                        <tr>
                            <th style="width: 30px;">#</th>
                            <th>Date & Time</th>
                            <th>Gateway</th>
                            <th>Received By</th>
                            <th style="text-align: right;">Amount</th>
                            ${showActions ? '<th style="text-align: center; width: 120px;">Actions</th>' : ''}
                        </tr>
                    </thead>
                    <tbody>
            `;

            payments.forEach((p, idx) => {
                const escapedMethod = (p.payment_method || '').replace(/'/g, "\\'");
                const escapedNote = (p.note || '').replace(/'/g, "\\'");
                html += `
                    <tr>
                        <td style="font-weight: 700; color: var(--slate-600);">${idx + 1}</td>
                        <td>
                            <div style="font-weight: 700; color: var(--dark);">${p.date}</div>
                            ${p.note ? `<small style="color: var(--slate-600); font-size: 11px;">${p.note}</small>` : ''}
                        </td>
                        <td><span class="badge-status approved" style="padding: 2px 8px; font-size: 10px;">${p.payment_method}</span></td>
                        <td style="font-weight: 700; color: var(--slate-700);">${p.received_by}</td>
                        <td style="text-align: right; font-weight: 800; color: var(--success);">৳${parseFloat(p.amount).toLocaleString()}</td>
                        ${showActions ? `
                            <td style="text-align: center; white-space: nowrap;">
                                <button type="button" class="btn-action-small" style="background: #3b82f6; color: #ffffff; padding: 3px 7px; font-size: 10.5px;" onclick="openEditPaymentModal(${p.id}, ${bookingId}, ${p.amount}, '${escapedMethod}', '${escapedNote}')" title="Edit Installment">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?action=delete_payment&payment_id=${p.id}" class="btn-action-small btn-reject" onclick="return confirm('Delete this payment installment?')" style="padding: 3px 7px; font-size: 10.5px;" title="Delete Installment">
                                    <i class="fas fa-trash-alt"></i> Delete
                                </a>
                            </td>
                        ` : ''}
                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
            `;

            container.innerHTML = html;
        }

        function openEditPaymentModal(paymentId, bookingId, amount, method, note) {
            document.getElementById('editPaymentModal').style.display = 'flex';
            document.getElementById('edit_payment_id').value = paymentId;
            document.getElementById('edit_payment_booking_id').value = bookingId;
            document.getElementById('edit_payment_amount').value = amount;
            document.getElementById('edit_payment_method').value = method;
            document.getElementById('edit_payment_note').value = note || '';
        }

        /* MODAL OPEN FOR ADDING PARTIAL PAYMENT */
        function openAddPaymentModal(id, customerName, totalPrice, advancePaid, dueAmount) {
            document.getElementById('addPaymentModal').style.display = 'flex';
            document.getElementById('payment_booking_id').value = id;
            document.getElementById('payment_customer_name').value = customerName;
            document.getElementById('payment_paid_display').value = '৳' + parseFloat(advancePaid).toLocaleString();
            document.getElementById('payment_due_display').value = '৳' + parseFloat(dueAmount).toLocaleString();
            document.getElementById('payment_amount').value = '';
            document.getElementById('payment_amount').max = dueAmount;
            document.getElementById('payment_note').value = '';
        }

        /* MODAL OPEN FOR PAYMENT HISTORY */
        function openPaymentHistoryModal(id, customerName) {
            document.getElementById('paymentHistoryModal').style.display = 'flex';
            document.getElementById('history_customer_name').innerText = customerName;
            renderPaymentHistoryTable(id, 'payment_history_table_container', false);
        }

        /* SEAT CODE NORMALIZER (CONVERTS LEGACY FORMAT 1A, 1B TO A1, A2) */
        function normalizeSeatCode(seatCode) {
            if (!seatCode) return '';
            seatCode = String(seatCode).trim().toUpperCase();

            // Check if it's legacy pattern like "1A", "2B", "10D", "11A"
            const legacyMatch = seatCode.match(/^(\d+)([A-E])$/);
            if (legacyMatch) {
                const rowNum = parseInt(legacyMatch[1]);
                const colLetter = legacyMatch[2];
                const rowLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P'];
                const rLetter = rowLetters[rowNum - 1] || ('R' + rowNum);

                let colNum = 1;
                if (colLetter === 'A') colNum = 1;
                else if (colLetter === 'B') colNum = 2;
                else if (colLetter === 'C') colNum = 3;
                else if (colLetter === 'D') colNum = (rowNum >= 10 ? 4 : 3);
                else if (colLetter === 'E') colNum = (rowNum >= 10 ? 5 : 4);

                return `${rLetter}${colNum}`;
            }
            return seatCode;
        }

        function getBookInfo(seatCode, bookedMap) {
            if (!bookedMap) return null;
            if (bookedMap[seatCode]) return bookedMap[seatCode];
            for (let key in bookedMap) {
                if (normalizeSeatCode(key) === seatCode) {
                    return bookedMap[key];
                }
            }
            return null;
        }

        /* 3D BUS SEAT SIMULATION RENDERER */
        function renderBusSeatSimulation(containerId, tripId, targetInputId, currentBookingId = null, isCreateModal = false) {
            const container = document.getElementById(containerId);
            if (!container) return;

            container.innerHTML = '';
            const tripData = TRIP_SEAT_DATA[tripId] || { total_seats: 41, layout: 'standard_2x2', booked: {} };
            const totalSeats = tripData.total_seats || 41;
            const bookedMap = tripData.booked || {};

            // Header (Driver Seat & Door)
            const headArea = document.createElement('div');
            headArea.className = 'bus-head-area';
            headArea.innerHTML = `
                <div class="bus-driver-seat" title="Driver Wheel">
                    <i class="fas fa-dharmachakra"></i>
                </div>
                <div class="bus-entry-door">
                    <i class="fas fa-door-open" style="color: var(--primary);"></i> Entry Door
                </div>
            `;
            container.appendChild(headArea);

            const grid = document.createElement('div');
            grid.className = 'bus-seats-grid';

            // Currently selected seats array (normalized to A1, A2 format)
            const currentInput = document.getElementById(targetInputId);
            let selectedSeats = (currentInput?.value || '')
                .split(',')
                .map(s => normalizeSeatCode(s))
                .filter(Boolean);

            if (currentInput && selectedSeats.length > 0) {
                currentInput.value = selectedSeats.join(', ');
            }

            const rowsCount = Math.max(1, Math.ceil((totalSeats - 5) / 4));
            const rowLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P'];

            function createSeatElement(seatCode) {
                const seatBox = document.createElement('div');
                seatBox.className = 'seat-box-3d';
                seatBox.innerText = seatCode;
                seatBox.setAttribute('data-seat', seatCode);

                const bookInfo = getBookInfo(seatCode, bookedMap);
                const isBooked = bookInfo && (currentBookingId === null || parseInt(bookInfo.booking_id) !== parseInt(currentBookingId));

                if (isBooked) {
                    if (bookInfo.gender === 'female') {
                        seatBox.classList.add('female-booked');
                        seatBox.title = `${seatCode} - Booked by Female`;
                    } else {
                        seatBox.classList.add('booked');
                        seatBox.title = `${seatCode} - Booked`;
                    }
                } else {
                    if (selectedSeats.includes(seatCode)) {
                        seatBox.classList.add('selected');
                    } else {
                        seatBox.classList.add('available');
                    }

                    seatBox.onclick = function() {
                        if (selectedSeats.includes(seatCode)) {
                            selectedSeats = selectedSeats.filter(s => s !== seatCode);
                            seatBox.classList.remove('selected');
                            seatBox.classList.add('available');
                        } else {
                            selectedSeats.push(seatCode);
                            seatBox.classList.remove('available');
                            seatBox.classList.add('selected');
                        }

                        // Sort seats naturally (A1, A2, A3, A4, B1...)
                        selectedSeats.sort((a, b) => a.localeCompare(b, undefined, { numeric: true, sensitivity: 'base' }));

                        const updatedVal = selectedSeats.join(', ');
                        if (currentInput) currentInput.value = updatedVal;

                        // If in create modal, update persons count and recalculate total
                        if (isCreateModal) {
                            const personsInput = document.getElementById('create_persons');
                            if (personsInput) {
                                personsInput.value = Math.max(1, selectedSeats.length);
                                calculateCreateTotal();
                            }
                        }
                    };
                }

                return seatBox;
            }

            // Render Rows A to Row N (A1, A2 | A3, A4 format)
            const isBusinessLayout = (tripData.layout === 'business' || tripData.layout === 'executive_2x1');

            for (let r = 1; r <= rowsCount; r++) {
                const rLetter = rowLetters[r - 1] || ('R' + r);
                const rowDiv = document.createElement('div');
                rowDiv.className = 'bus-row';

                const sideLeft = document.createElement('div');
                sideLeft.className = 'bus-side-left';
                [`${rLetter}1`, `${rLetter}2`].forEach(code => {
                    sideLeft.appendChild(createSeatElement(code));
                });

                const aisle = document.createElement('div');
                aisle.className = 'bus-aisle';
                aisle.innerText = 'AISLE';

                const sideRight = document.createElement('div');
                sideRight.className = 'bus-side-right';
                const rightCodes = isBusinessLayout ? [`${rLetter}3`] : [`${rLetter}3`, `${rLetter}4`];
                rightCodes.forEach(code => {
                    sideRight.appendChild(createSeatElement(code));
                });

                rowDiv.appendChild(sideLeft);
                rowDiv.appendChild(aisle);
                rowDiv.appendChild(sideRight);
                grid.appendChild(rowDiv);
            }

            // Render Back Row (e.g. Row J: J1, J2, J3, J4, J5)
            const backLetter = rowLetters[rowsCount] || 'J';
            const backRowDiv = document.createElement('div');
            backRowDiv.className = 'bus-row';

            const backContainer = document.createElement('div');
            backContainer.style.display = 'flex';
            backContainer.style.gap = '6px';
            backContainer.style.width = '100%';
            backContainer.style.justifyContent = 'space-between';

            [1, 2, 3, 4, 5].forEach(num => {
                backContainer.appendChild(createSeatElement(`${backLetter}${num}`));
            });

            backRowDiv.appendChild(backContainer);
            grid.appendChild(backRowDiv);
            container.appendChild(grid);

            // Legend Footer
            const legend = document.createElement('div');
            legend.className = 'bus-legend-bar';
            legend.innerHTML = `
                <div class="legend-item"><div class="legend-dot available"></div> Available</div>
                <div class="legend-item"><div class="legend-dot booked"></div> Booked</div>
                <div class="legend-item"><div class="legend-dot female"></div> Booked by Female</div>
                <div class="legend-item"><div class="legend-dot selected"></div> Selected</div>
            `;
            container.appendChild(legend);
        }

        /* MODAL OPEN/CLOSE CONTROLS */
        function openApproveModal(id, total, tripId, seatNumber = '', isFemale = 0, advancePaid = 0, dueAmount = 0) {
            document.getElementById('approveModal').style.display = 'flex';
            document.getElementById('booking_id').value = id;
            document.getElementById('booking_trip_id').value = tripId;
            document.getElementById('total_price').value = total;
            document.getElementById('advance').value = advancePaid > 0 ? advancePaid : '';
            document.getElementById('discountInput').value = '0';
            document.getElementById('due').value = dueAmount > 0 ? dueAmount : total;
            document.getElementById('seat_number').value = seatNumber;
            document.getElementById('approve_is_female').checked = (parseInt(isFemale) === 1);

            // Render 3D Bus Seats
            renderBusSeatSimulation('approve_bus_container', tripId, 'seat_number', id, false);
        }

        function openEditSeatModal(id, tripId, customerName, seatNumber = '', isFemale = 0) {
            document.getElementById('editSeatModal').style.display = 'flex';
            document.getElementById('edit_seat_booking_id').value = id;
            document.getElementById('edit_seat_customer_name').value = customerName;
            document.getElementById('edit_seat_number').value = seatNumber;
            document.getElementById('edit_is_female').checked = (parseInt(isFemale) === 1);

            // Render 3D Bus Seats for this booking (passing currentBookingId = id so own seats are selectable)
            renderBusSeatSimulation('edit_bus_container', tripId, 'edit_seat_number', id, false);
        }

        function openCreateBookingModal() {
            document.getElementById('createBookingModal').style.display = 'flex';
            document.getElementById('createBookingForm').reset();
            document.getElementById('create_bus_wrapper').style.display = 'none';
            document.getElementById('create_bus_container').innerHTML = '';
            calculateCreateTotal();
        }

        function onTripSelectChange() {
            const select = document.getElementById('create_trip_id');
            const tripId = select.value;
            const busWrapper = document.getElementById('create_bus_wrapper');

            if (tripId && tripId !== '0') {
                busWrapper.style.display = 'block';
                document.getElementById('create_seat').value = '';
                renderBusSeatSimulation('create_bus_container', tripId, 'create_seat', null, true);
            } else {
                busWrapper.style.display = 'none';
                document.getElementById('create_bus_container').innerHTML = '';
            }
            calculateCreateTotal();
        }

        function openRefundModal(id, advance) {
            document.getElementById('refundModal').style.display = 'flex';
            document.getElementById('refund_booking_id').value = id;
            document.getElementById('refund_amount').value = advance;
            document.getElementById('refund_amount').max = advance;
            document.getElementById('max_refund_label').innerText = "৳" + parseFloat(advance).toLocaleString();
            document.getElementById('refund_note').value = '';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        /* APPROVAL DUE CALCULATION */
        function calculateDue() {
            const total = parseFloat(document.getElementById('total_price').value) || 0;
            const advance = parseFloat(document.getElementById('advance').value) || 0;
            const discount = parseFloat(document.getElementById('discountInput').value) || 0;
            
            let due = total - advance - discount;
            if(due < 0) {
                due = 0;
            }
            document.getElementById('due').value = due.toFixed(2);
        }

        document.getElementById('advance')?.addEventListener('input', calculateDue);
        document.getElementById('discountInput')?.addEventListener('input', calculateDue);

        /* CREATE BOOKING DYNAMIC CALCULATION */
        function calculateCreateTotal() {
            const select = document.getElementById('create_trip_id');
            const selectedOption = select.options[select.selectedIndex];
            
            if(!selectedOption || select.value === "") {
                document.getElementById('create_total_display').value = "৳0";
                document.getElementById('create_due_display').value = "৳0";
                return;
            }

            const price = parseFloat(selectedOption.getAttribute('data-price')) || 0;
            const couplePrice = parseFloat(selectedOption.getAttribute('data-couple-price')) || 0;
            const available = parseInt(selectedOption.getAttribute('data-available')) || 0;
            const bookingType = document.getElementById('create_booking_type')?.value || 'Standard';
            const quantity = parseInt(document.getElementById('create_persons').value) || 1;
            const advance = parseFloat(document.getElementById('create_advance').value) || 0;
            const discount = parseFloat(document.getElementById('create_discount').value) || 0;

            const label = document.querySelector('label[for="create_persons"]');
            let requiredSeats = quantity;
            let total = 0;

            if (bookingType === 'Couple' && couplePrice > 0) {
                if(label) label.innerText = "Number of Persons (Seats) *";
                if (quantity < 2) quantity = 2;
                if (quantity % 2 !== 0) quantity += 1;
                document.getElementById('create_persons').value = quantity;
                requiredSeats = quantity;
                const coupleCount = Math.ceil(quantity / 2);
                total = coupleCount * couplePrice;
            } else {
                if(label) label.innerText = "Number of Persons *";
                requiredSeats = quantity;
                total = quantity * price;
            }

            // Warn if requiredSeats > available
            if (requiredSeats > available) {
                document.getElementById('create_persons').style.borderColor = 'var(--danger)';
            } else {
                document.getElementById('create_persons').style.borderColor = 'var(--slate-200)';
            }

            let due = total - advance - discount;
            if (due < 0) {
                due = 0;
            }

            document.getElementById('create_total_display').value = "৳" + total.toLocaleString();
            document.getElementById('create_due_display').value = "৳" + due.toLocaleString();
        }

        /* INVOICE VIEWER */
        function openInvoice(id, name, mobile, trip, persons, total, advance, due, discount, payment, status, seat) {
            document.getElementById('invoiceModal').style.display = 'flex';
            document.getElementById('inv_id').innerText = id;
            document.getElementById('inv_name').innerText = name;
            document.getElementById('inv_mobile').innerText = mobile;
            document.getElementById('inv_trip').innerText = trip;
            document.getElementById('inv_person').innerText = persons;
            document.getElementById('inv_seat').innerText = seat ? seat : '-';
            document.getElementById('inv_total').innerText = total;
            document.getElementById('inv_total2').innerText = total;
            document.getElementById('inv_advance').innerText = advance;
            document.getElementById('inv_due').innerText = due;
            document.getElementById('inv_discount').innerText = discount;
            document.getElementById('inv_payment').innerText = payment ? payment : '-';
            document.getElementById('inv_status').innerText = status;

            // Render Payment Ledger Table inside Invoice
            renderPaymentHistoryTable(id, 'inv_payment_ledger_container', true);
        }

        function closeInvoice() {
            document.getElementById('invoiceModal').style.display = 'none';
        }

        function downloadInvoice() {
            window.print();
        }

        function openAddExpenseModal() {
            document.getElementById('addExpenseModal').style.display = 'flex';
        }

        function closeAddExpenseModal() {
            document.getElementById('addExpenseModal').style.display = 'none';
        }

        /* CLICK OUTSIDE MODALS TO CLOSE */
        window.addEventListener('click', function(e) {
            const approveModal = document.getElementById('approveModal');
            const createModal = document.getElementById('createBookingModal');
            const refundModal = document.getElementById('refundModal');
            const invoiceModal = document.getElementById('invoiceModal');
            const expenseModal = document.getElementById('addExpenseModal');
            const editSeatModal = document.getElementById('editSeatModal');
            const addPaymentModal = document.getElementById('addPaymentModal');
            const paymentHistoryModal = document.getElementById('paymentHistoryModal');
            const editPaymentModal = document.getElementById('editPaymentModal');

            if (e.target === approveModal) approveModal.style.display = 'none';
            if (e.target === createModal) createModal.style.display = 'none';
            if (e.target === refundModal) refundModal.style.display = 'none';
            if (e.target === invoiceModal) invoiceModal.style.display = 'none';
            if (e.target === expenseModal) expenseModal.style.display = 'none';
            if (e.target === editSeatModal) editSeatModal.style.display = 'none';
            if (e.target === addPaymentModal) addPaymentModal.style.display = 'none';
            if (e.target === paymentHistoryModal) paymentHistoryModal.style.display = 'none';
            if (e.target === editPaymentModal) editPaymentModal.style.display = 'none';
        });

        /* SEARCH FILTER */
        document.getElementById('searchInput')?.addEventListener('keyup', function() {
            const value = this.value.toLowerCase();
            const rows = document.querySelectorAll('#bookingTable tbody tr');
            
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                if (row.cells.length > 1) {
                    row.style.display = text.includes(value) ? '' : 'none';
                }
            });
        });
    </script>
</body>
</html>