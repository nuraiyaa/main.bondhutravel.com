<?php
include "c:/xampp/htdocs/bondhutravel/admin/resort/config.php";

$res = $conn->query("DESCRIBE resort_booking");
if ($res) {
    while($row = $res->fetch_assoc()) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
} else {
    echo "Error: " . $conn->error;
}
?>
