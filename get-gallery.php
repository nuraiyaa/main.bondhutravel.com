<?php
include 'config/config.php';

$id = $mysqli->real_escape_string($_GET['room_id'] ?? '');

if (isset($_GET['room_date_prices'])) {
    $res = $mysqli->query("
    SELECT * FROM room_date_prices WHERE room_id = '$id' ORDER BY date ASC
    ");
} else {
    $res = $mysqli->query("
    SELECT * FROM room_gallery WHERE room_id = '$id'
    ");
}

$data = [];

if ($res) {
    while($row = $res->fetch_assoc()){
        $data[] = $row;
    }
}

echo json_encode($data);
?>