<?php

include "config.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit;
}

/* POST */
$id = $_POST['booking_id'];
$advance = $_POST['advance'];
$due = $_POST['due'];
$discount = $_POST['discount'] ?? 0;
$payment_method = $conn->real_escape_string($_POST['payment_method'] ?? '');
$note = $conn->real_escape_string($_POST['note'] ?? '');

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
$admin_email = $_SESSION['admin_email'] ?? 'Admin';
$conn->query("
UPDATE resort_booking
SET
status='confirmed',
advance='$advance',
due='$due',
discount='$discount',
payment_method='$payment_method',
note='$note',
confirmed_by='$admin_email'
WHERE id='$id'
");

/* CUSTOMER */
$name = $row['name'];

$phone = preg_replace(
'/[^0-9]/',
'',
$row['phone']
);

$total = $row['total'];

if(substr($phone,0,2) != '88'){
    $phone = '88'.$phone;
}

$discount_msg = "";
if ($discount > 0) {
    $discount_msg = "\nDiscount: $discount Tk";
}

/* SMS */
$message = "Dear $name,

Your resort booking is confirmed.

Total: $total Tk
Advance: $advance Tk$discount_msg
Due: $due Tk

Bondhu Travel";

/* API */
$api_key = "4z7S4EpRSCfhzRCZaVht";

/* YOUR APPROVED SENDER ID */
$senderid = "Bondhu";

/* SEND */
$url = "http://bulksmsbd.net/api/smsapi";

$postData = [

    'api_key' => $api_key,
    'type' => 'text',
    'number' => $phone,
    'senderid' => $senderid,
    'message' => $message

];

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, $url);

curl_setopt($ch, CURLOPT_POST, true);

curl_setopt(
$ch,
CURLOPT_POSTFIELDS,
http_build_query($postData)
);

curl_setopt(
$ch,
CURLOPT_RETURNTRANSFER,
true
);

$response = curl_exec($ch);

curl_close($ch);

/* REDIRECT */
header("Location: bookings.php");

exit;
?>