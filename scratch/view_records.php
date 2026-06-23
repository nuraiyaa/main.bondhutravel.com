<?php
include "c:/xampp/htdocs/bondhutravel/admin/config.php";
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

echo "--- RESORTS ---\n";
$resorts = $mysqli->query("SELECT * FROM resorts");
while ($r = $resorts->fetch_assoc()) {
    print_r($r);
}

echo "\n--- ROOMS ---\n";
$rooms = $mysqli->query("SELECT id, resort_id, name, price, status FROM rooms");
while ($rm = $rooms->fetch_assoc()) {
    print_r($rm);
}
?>
