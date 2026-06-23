<?php
require_once('config/config.php');

$trip_id = intval($_POST['trip_id']);
$name = $_POST['name'];
$persons = intval($_POST['persons']);
$mobile = $_POST['mobile'];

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

$booked = $booked['total'] ?? 0;
$available = $total - $booked;

/* VALIDATION */
if($persons > $available){
    echo json_encode(["status"=>"error","message"=>"Not enough seats"]);
    exit;
}

/* INSERT */
mysqli_query($mysqli,
"INSERT INTO trip_bookings (trip_id,name,persons,mobile,status)
VALUES ('$trip_id','$name','$persons','$mobile','Pending')"
);

echo json_encode([
    "status"=>"success",
    "available"=>$available - $persons
]);