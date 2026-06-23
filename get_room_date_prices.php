<?php
header('Content-Type: application/json');
include 'config/config.php';

$start_date = isset($_GET['start_date']) ? $mysqli->real_escape_string($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? $mysqli->real_escape_string($_GET['end_date']) : '';

if (empty($start_date) || empty($end_date)) {
    echo json_encode([]);
    exit();
}

$query = "SELECT * FROM room_date_prices WHERE date >= '$start_date' AND date < '$end_date'";
$res = $mysqli->query($query);

$prices = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $roomId = $row['room_id'];
        $date = $row['date'];
        $price = (int)$row['price'];
        
        if (!isset($prices[$roomId])) {
            $prices[$roomId] = [];
        }
        $prices[$roomId][$date] = $price;
    }
}

echo json_encode($prices);
?>
