<?php
include 'config/config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

$name = $mysqli->real_escape_string($_POST['name'] ?? '');
$phone = $mysqli->real_escape_string($_POST['phone'] ?? '');
$guests = (int)($_POST['guests'] ?? 0);
$checkin = $mysqli->real_escape_string($_POST['checkin'] ?? '');
$checkout = $mysqli->real_escape_string($_POST['checkout'] ?? '');

$subtotal = (float)($_POST['subtotal'] ?? 0);
$resort_discount = (float)($_POST['resort_discount'] ?? 0);
$coupon_code = $mysqli->real_escape_string($_POST['coupon_code'] ?? '');
$coupon_discount = (float)($_POST['coupon_discount'] ?? 0);
$tax_amount = (float)($_POST['tax_amount'] ?? 0);
$total = (float)($_POST['total'] ?? 0);

$room_ids = json_decode($_POST['rooms'] ?? '[]', true);

$sql = "INSERT INTO resort_booking
(name, phone, guests, checkin, checkout, subtotal, resort_discount, coupon_code, coupon_discount, tax_amount, total, status)
VALUES
('$name','$phone','$guests','$checkin','$checkout','$subtotal','$resort_discount','$coupon_code','$coupon_discount','$tax_amount','$total','pending')";

if ($mysqli->query($sql)) {
    $booking_id = $mysqli->insert_id;

    if (is_array($room_ids)) {
        foreach ($room_ids as $room_id) {
            $room_id = (int)$room_id;
            $mysqli->query("
                INSERT INTO resort_booking_rooms
                (booking_id, room_id)
                VALUES
                ('$booking_id','$room_id')
            ");
        }
    }

    echo "success";
} else {
    echo "error: " . $mysqli->error;
}
?>