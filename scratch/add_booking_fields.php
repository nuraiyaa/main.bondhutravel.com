<?php
include "c:/xampp/htdocs/bondhutravel/admin/resort/config.php";

echo "Altering resort_booking table...\n";

// Add discount
$res1 = $conn->query("ALTER TABLE resort_booking ADD COLUMN discount DECIMAL(10,2) DEFAULT 0.00 AFTER due");
echo "Discount column: " . ($res1 ? "Added" : "Error/Already Exists: " . $conn->error) . "\n";

// Add payment_method
$res2 = $conn->query("ALTER TABLE resort_booking ADD COLUMN payment_method VARCHAR(100) DEFAULT NULL AFTER discount");
echo "Payment Method column: " . ($res2 ? "Added" : "Error/Already Exists: " . $conn->error) . "\n";

// Add note
$res3 = $conn->query("ALTER TABLE resort_booking ADD COLUMN note TEXT DEFAULT NULL AFTER payment_method");
echo "Note column: " . ($res3 ? "Added" : "Error/Already Exists: " . $conn->error) . "\n";

// Add refund_amount
$res4 = $conn->query("ALTER TABLE resort_booking ADD COLUMN refund_amount DECIMAL(10,2) DEFAULT 0.00 AFTER note");
echo "Refund Amount column: " . ($res4 ? "Added" : "Error/Already Exists: " . $conn->error) . "\n";

// Add refund_note
$res5 = $conn->query("ALTER TABLE resort_booking ADD COLUMN refund_note TEXT DEFAULT NULL AFTER refund_amount");
echo "Refund Note column: " . ($res5 ? "Added" : "Error/Already Exists: " . $conn->error) . "\n";

echo "Migration finished.\n";
?>
