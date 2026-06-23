<?php
include __DIR__ . '/../config/config.php';

echo "Starting migration...\n";

// 1. Alter status enum
$q1 = "ALTER TABLE trip_bookings MODIFY COLUMN status enum('Pending','Approved','Rejected','Refunded') DEFAULT 'Pending'";
if ($mysqli->query($q1)) {
    echo "1. Status column enum altered successfully.\n";
} else {
    echo "1. Error altering status column: " . $mysqli->error . "\n";
}

// 2. Add seat_number
$q2 = "ALTER TABLE trip_bookings ADD COLUMN seat_number varchar(255) DEFAULT NULL";
if ($mysqli->query($q2)) {
    echo "2. seat_number column added successfully.\n";
} else {
    echo "2. Error adding seat_number: " . $mysqli->error . "\n";
}

// 3. Add refund_amount
$q3 = "ALTER TABLE trip_bookings ADD COLUMN refund_amount decimal(10,2) DEFAULT 0.00";
if ($mysqli->query($q3)) {
    echo "3. refund_amount column added successfully.\n";
} else {
    echo "3. Error adding refund_amount: " . $mysqli->error . "\n";
}

// 4. Add refund_method
$q4 = "ALTER TABLE trip_bookings ADD COLUMN refund_method varchar(50) DEFAULT NULL";
if ($mysqli->query($q4)) {
    echo "4. refund_method column added successfully.\n";
} else {
    echo "4. Error adding refund_method: " . $mysqli->error . "\n";
}

// 5. Add refund_note
$q5 = "ALTER TABLE trip_bookings ADD COLUMN refund_note text DEFAULT NULL";
if ($mysqli->query($q5)) {
    echo "5. refund_note column added successfully.\n";
} else {
    echo "5. Error adding refund_note: " . $mysqli->error . "\n";
}

echo "Migration finished.\n";
?>
