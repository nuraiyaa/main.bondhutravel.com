<?php
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

$target = $conn->real_escape_string($_GET['group_id'] ?? $_GET['id'] ?? '');

if(!empty($target)){
    $conn->query("
        UPDATE boat_bookings
        SET status='Cancelled'
        WHERE booking_group_id='$target' OR id='$target'
    ");
}

header("Location: bookings.php");
exit;
?>