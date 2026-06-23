<?php
include "config.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['booking_id'];
    $refund_amount = $_POST['refund_amount'];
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
    refund_note='$refund_note'
    WHERE id='$id'
    ");

    // Optional: Send refund notification SMS here if required in the future
}

/* REDIRECT */
header("Location: bookings.php");
exit;
?>
