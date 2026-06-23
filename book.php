<?php
require_once('config/config.php');

$package_id = intval($_POST['package_id']);
$name = $mysqli->real_escape_string($_POST['name']);
$persons = intval($_POST['persons']);
$mobile = $mysqli->real_escape_string($_POST['mobile']);

/* FETCH PACKAGE CAPACITY DYNAMICALLY */
$pkg = mysqli_fetch_assoc(mysqli_query($mysqli,
    "SELECT total_seats FROM packages WHERE id='$package_id'"
));

if(!$pkg){
    echo json_encode([
        "status" => "error",
        "message" => "Invalid package selected"
    ]);
    exit;
}

$total_seats = intval($pkg['total_seats'] ?? 20);

/* RECHECK APPROVED BOOKED SEATS ONLY */
$booked = mysqli_fetch_assoc(mysqli_query($mysqli,
    "SELECT SUM(persons) as total FROM bookings WHERE package_id='$package_id' AND status='Approved'"
));

$booked_seats = $booked['total'] ?? 0;
$available = $total_seats - $booked_seats;

if($persons > $available){
    echo json_encode([
        "status" => "error",
        "message" => "Not enough seats available"
    ]);
    exit;
}

/* INSERT PENDING BOOKING */
$insert = mysqli_query($mysqli,
    "INSERT INTO bookings (package_id, name, persons, mobile, status)
     VALUES ('$package_id', '$name', '$persons', '$mobile', 'Pending')"
);

if ($insert) {
    echo json_encode([
        "status" => "success",
        "available" => $available - $persons
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . mysqli_error($mysqli)
    ]);
}
?>