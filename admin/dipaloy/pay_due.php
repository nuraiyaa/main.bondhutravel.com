<?php
include "config.php";
require_once __DIR__ . '/gateway_helper.php';

if (!isset($_SESSION['dipaloy_admin_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['booking_id'] ?? 0);
    $paid_amount = (float)($_POST['payment_amount'] ?? 0);
    $payment_method = trim($conn->real_escape_string($_POST['payment_method'] ?? 'Cash'));
    $payment_note = trim($conn->real_escape_string($_POST['payment_note'] ?? ''));

    if ($id <= 0 || $paid_amount <= 0) {
        header("Location: bookings.php?err=invalid_payment");
        exit();
    }

    $res = $conn->query("SELECT * FROM resort_booking WHERE id = $id LIMIT 1");
    $row = $res ? $res->fetch_assoc() : null;

    if (!$row) {
        header("Location: bookings.php?err=booking_not_found");
        exit();
    }

    $current_advance = (float)($row['advance'] ?? 0);
    $current_due = (float)($row['due'] ?? 0);

    $new_advance = $current_advance + $paid_amount;
    $new_due = max(0, $current_due - $paid_amount);

    $existing_note = $row['note'] ?? '';
    $timestamp_note = "[" . date('d M Y, h:i A') . "] Received ৳" . number_format($paid_amount) . " via " . $payment_method . ($payment_note ? " - " . $payment_note : "");
    $combined_note = $existing_note ? ($existing_note . "\n" . $timestamp_note) : $timestamp_note;
    $combined_note_esc = $conn->real_escape_string($combined_note);

    $conn->query("
        UPDATE resort_booking 
        SET advance = '$new_advance', 
            due = '$new_due', 
            payment_method = '$payment_method',
            note = '$combined_note_esc',
            resort_id = 2
        WHERE id = $id
    ");

    // Prepare updated row data for SMS
    $row['advance'] = $new_advance;
    $row['due'] = $new_due;
    $row['resort_id'] = defined('RESORT_ID') ? RESORT_ID : 2;

    // Send corresponding SMS template
    if ($new_due <= 0) {
        send_booking_lifecycle_sms($conn, 'sms_template_full_payment', $row, [
            'paid_amount' => $paid_amount,
            'advance'     => $new_advance,
            'due'         => $new_due,
            'total'       => $row['total']
        ]);
    } else {
        send_booking_lifecycle_sms($conn, 'sms_template_partial_payment', $row, [
            'paid_amount' => $paid_amount,
            'advance'     => $new_advance,
            'due'         => $new_due,
            'total'       => $row['total']
        ]);
    }
}

header("Location: bookings.php?msg=payment_recorded");
exit();
