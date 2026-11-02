<?php
include "config.php";
require_once __DIR__ . '/gateway_helper.php';

if(!isset($_SESSION['dipaloy_admin_id']) && !isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['booking_id'];
    $refund_amount = (float)$_POST['refund_amount'];
    $refund_note = $conn->real_escape_string($_POST['refund_note'] ?? '');

    /* GET BOOKING */
    $res = $conn->query("
    SELECT *
    FROM resort_booking
    WHERE id='$id'
    ");

    $row = $res->fetch_assoc();

    if(!$row){
        die("Booking not found");
    }

    /* UPDATE */
    $conn->query("
    UPDATE resort_booking
    SET
    status='refunded',
    refund_amount='$refund_amount',
    refund_note='$refund_note',
    resort_id=2
    WHERE id='$id'
    ");

    /* SEND REFUND SMS */
    $row['refund_amount'] = $refund_amount;
    $row['resort_id'] = defined('RESORT_ID') ? RESORT_ID : 2;
    send_booking_lifecycle_sms($conn, 'sms_template_refund', $row, [
        'refund_amount' => $refund_amount
    ]);
}

/* REDIRECT */
header("Location: bookings.php?msg=refunded");
exit;
?>
