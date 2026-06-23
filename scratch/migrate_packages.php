<?php
include __DIR__ . '/../config/config.php';

echo "Starting package bookings migration...\n";

// 1. Add columns
$columns = [
    "advance decimal(10,2) DEFAULT 0.00",
    "discount decimal(10,2) DEFAULT 0.00",
    "due decimal(10,2) DEFAULT 0.00",
    "payment_method varchar(50) DEFAULT NULL",
    "confirmed_by varchar(150) DEFAULT NULL",
    "note text DEFAULT NULL",
    "seat_number varchar(255) DEFAULT NULL",
    "refund_amount decimal(10,2) DEFAULT 0.00",
    "refund_method varchar(50) DEFAULT NULL",
    "refund_note text DEFAULT NULL"
];

foreach ($columns as $col) {
    $col_name = explode(" ", $col)[0];
    $q = "ALTER TABLE bookings ADD COLUMN $col";
    if ($mysqli->query($q)) {
        echo "Column '$col_name' added successfully.\n";
    } else {
        echo "Error adding '$col_name': " . $mysqli->error . "\n";
    }
}

echo "Migration finished.\n";
?>
