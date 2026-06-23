<?php

include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

/* POST DATA */
$id             = (int) $_POST['booking_id'];
$advance        = (float) $_POST['advance'];
$discount       = (float) $_POST['discount'];
$due            = (float) $_POST['due'];
$payment_method = $conn->real_escape_string(trim($_POST['payment_method']));
$note           = $conn->real_escape_string(trim($_POST['note'] ?? ''));

/* CURRENT ADMIN */
$confirmed_by = $conn->real_escape_string($_SESSION['admin_name'] ?? $_SESSION['admin']);

/* GET BOOKING */
$res = $conn->query("SELECT * FROM boat_bookings WHERE id='$id'");
$row = $res->fetch_assoc();

if(!$row){
    die("Booking not found");
}

$phone = trim($row['phone']);
$name  = $row['name'];
$total = $row['total'];

/* PHONE FORMAT FIX */
if(substr($phone, 0, 1) == '0'){
    $phone = '88' . $phone;
}

/* UPDATE BOOKING — now saves the note */
$conn->query("
    UPDATE boat_bookings
    SET
        status         = 'Confirmed',
        advance        = '$advance',
        discount       = '$discount',
        due            = '$due',
        payment_method = '$payment_method',
        confirmed_by   = '$confirmed_by',
        note           = '$note'
    WHERE id = '$id'
");

/* SMS MESSAGE */
$sms_message = "Dear $name,

Your booking has been confirmed.

Total: $total Tk
Advance: $advance Tk
Due: $due Tk

-Bondhu Travel";

/* ========================= 
   BULKSMSBD API
   ========================= */

$api_key  = "4z7S4EpRSCfhzRCZaVht";
$senderid = ""; // put approved sender id here

/* PHONE FORMAT */
$phone = preg_replace('/[^0-9]/', '', $phone);
if(substr($phone, 0, 2) != '88'){
    $phone = '88' . $phone;
}

$url  = "http://bulksmsbd.net/api/smsapi";
$url .= "?api_key=" . $api_key;
$url .= "&type=text";
$url .= "&number=" . $phone;
$url .= "&senderid=" . $senderid;
$url .= "&message=" . urlencode($sms_message);

/* SEND SMS (suppress errors) */
@file_get_contents($url);

/* REDIRECT */
header("Location: bookings.php?confirm_success=1");
exit;
?>
