<?php
header('Content-Type: application/json');
include 'config/config.php';

$start_raw = trim($_GET['start_date'] ?? '');
$end_raw = trim($_GET['end_date'] ?? '');

$start_time = strtotime(urldecode($start_raw));
$end_time = strtotime(urldecode($end_raw));

if (!$start_time || !$end_time) {
    echo json_encode([]);
    exit();
}

$start_date = date("Y-m-d", $start_time);
$end_date = date("Y-m-d", $end_time);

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
