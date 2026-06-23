<?php
include 'config.php';
header('Content-Type: application/json');

if(!isset($_SESSION['admin_id'])){
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$checkin = $_GET['checkin'] ?? '';
$checkout = $_GET['checkout'] ?? '';

$booked_room_ids = [];

if (!empty($checkin) && !empty($checkout)) {
    $checkin = $conn->real_escape_string($checkin);
    $checkout = $conn->real_escape_string($checkout);
    
    $query = "
        SELECT rbr.room_id
        FROM resort_booking_rooms rbr
        INNER JOIN resort_booking rb ON rb.id = rbr.booking_id
        WHERE rb.status = 'confirmed'
        AND (
            '$checkin' < rb.checkout
            AND
            '$checkout' > rb.checkin
        )
    ";
    
    $res = $conn->query($query);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $booked_room_ids[] = (int)$row['room_id'];
        }
    }
}

echo json_encode($booked_room_ids);
?>
