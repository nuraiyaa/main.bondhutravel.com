<?php
include 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['dipaloy_admin_id']) && !isset($_SESSION['admin_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$checkin = trim($_GET['checkin'] ?? '');
$checkout = trim($_GET['checkout'] ?? '');

$booked_room_ids = [];

if (!empty($checkin) && !empty($checkout)) {
    try {
        // Ensure table exists safely
        $tableCheck = $conn->query("SHOW TABLES LIKE 'resort_booking_rooms'");
        if ($tableCheck && $tableCheck->num_rows > 0) {
            $checkinEsc = $conn->real_escape_string($checkin);
            $checkoutEsc = $conn->real_escape_string($checkout);
            
            $query = "
                SELECT DISTINCT rbr.room_id
                FROM resort_booking_rooms rbr
                INNER JOIN resort_booking rb ON rb.id = rbr.booking_id
                WHERE rb.status = 'confirmed'
                AND (
                    '$checkinEsc' < rb.checkout
                    AND
                    '$checkoutEsc' > rb.checkin
                )
            ";
            
            $res = $conn->query($query);
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $booked_room_ids[] = (int)$row['room_id'];
                }
            }
        }
    } catch (Throwable $t) {
        // Log or suppress to keep JSON valid
    }
}

echo json_encode(array_values(array_unique($booked_room_ids)));
exit();
