<?php
require_once('config/config.php');

/* MIGRATION */
$mysqli->query("ALTER TABLE `trip_bookings` ADD COLUMN IF NOT EXISTS `booking_type` VARCHAR(20) DEFAULT 'Standard'");

$trip_id = intval($_POST['trip_id'] ?? 0);
$name = mysqli_real_escape_string($mysqli, trim($_POST['name'] ?? ''));
$persons_input = intval($_POST['persons'] ?? 1);
$mobile = mysqli_real_escape_string($mysqli, trim($_POST['mobile'] ?? ''));
$booking_type = mysqli_real_escape_string($mysqli, $_POST['booking_type'] ?? 'Standard');
if(!in_array($booking_type, ['Standard', 'Couple'])) {
    $booking_type = 'Standard';
}

/* CALCULATE SEATS */
if ($booking_type === 'Couple') {
    if ($persons_input < 2) {
        $required_seats = 2;
    } else {
        if ($persons_input % 2 !== 0) $persons_input += 1;
        $required_seats = $persons_input;
    }
} else {
    $required_seats = $persons_input;
}

/* CHECK TRIP */
$trip = mysqli_fetch_assoc(mysqli_query($mysqli,
    "SELECT total_seats FROM trips WHERE id='$trip_id'"
));

if(!$trip){
    echo json_encode(["status"=>"error","message"=>"Invalid trip"]);
    exit;
}

/* AVAILABLE SEATS */
$total = $trip['total_seats'];

$booked = mysqli_fetch_assoc(mysqli_query($mysqli,
    "SELECT SUM(persons) as total FROM trip_bookings WHERE trip_id='$trip_id' AND status='Approved'"
));

$booked_seats = $booked['total'] ?? 0;
$available = $total - $booked_seats;

/* VALIDATION */
if($required_seats > $available){
    echo json_encode(["status"=>"error","message"=>"Not enough seats available. Required: $required_seats, Remaining: $available"]);
    exit;
}

/* INSERT */
$insert = mysqli_query($mysqli,
"INSERT INTO trip_bookings (trip_id, name, persons, mobile, booking_type, status)
VALUES ('$trip_id', '$name', '$required_seats', '$mobile', '$booking_type', 'Pending')"
);

if($insert) {
    echo json_encode([
        "status"=>"success",
        "available"=>$available - $required_seats
    ]);
} else {
    echo json_encode(["status"=>"error","message"=>"Database error: " . mysqli_error($mysqli)]);
}