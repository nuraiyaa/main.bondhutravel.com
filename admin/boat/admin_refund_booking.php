<?php
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $target = $conn->real_escape_string(trim($_POST['group_id'] ?? $_POST['booking_id'] ?? ''));
    $refund_amount = isset($_POST['refund_amount']) ? (float)$_POST['refund_amount'] : 0.0;
    $refund_method = trim($_POST['refund_method'] ?? '');
    $refund_note = trim($_POST['refund_note'] ?? '');

    if(!empty($target)){
        $conn->query("
            UPDATE boat_bookings 
            SET status = 'Refunded', 
                refund_amount = '$refund_amount', 
                refund_method = '$refund_method', 
                refund_note = '$refund_note' 
            WHERE booking_group_id = '$target' OR id = '$target'
        ");
        $_SESSION['booking_success'] = "Booking successfully refunded!";
    }
}

header("Location: bookings.php");
exit;
?>
