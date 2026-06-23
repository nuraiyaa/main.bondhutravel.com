<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config/config.php';

header('Content-Type: application/json');

$destination = $_GET['destination'] ?? '';
$checkin = $_GET['checkin'] ?? '';

if(empty($destination) || empty($checkin)){
    echo json_encode([
        'rooms' => [],
        'full' => false
    ]);
    exit;
}

/* NORMALIZE */
$destination = strtoupper(trim($destination));
$checkin = date('Y-m-d', strtotime($checkin));

/* ALL ROOMS */
$allRooms = ['1','2','3','4','5','6','7','8','9','10','11','12'];

/* FULL DAY BLOCK CHECK */
$blockCheck = $conn->prepare("
    SELECT id
    FROM full_day_blocks
    WHERE UPPER(destination)=?
    AND block_date=?
");

$blockCheck->bind_param("ss", $destination, $checkin);
$blockCheck->execute();
$blockCheck->store_result();

/* IF FULLY BLOCKED */
if($blockCheck->num_rows > 0){

    echo json_encode([
        'rooms' => $allRooms,
        'full' => true
    ]);

    exit;
}

/* BOOKED ROOMS */
$stmt = $conn->prepare("
    SELECT room_no
    FROM boat_bookings
    WHERE UPPER(destination)=?
    AND checkin=?
    AND status = 'Confirmed'
");

$stmt->bind_param("ss", $destination, $checkin);
$stmt->execute();

$stmt->bind_result($room_no);

$bookedRooms = [];

while($stmt->fetch()){
    $bookedRooms[] = (string)$room_no;
}

/* UNIQUE */
$bookedRooms = array_unique($bookedRooms);

/* FULL CHECK */
$isFull = count($bookedRooms) >= 12;

echo json_encode([
    'rooms' => array_values($bookedRooms),
    'full' => $isFull
]);