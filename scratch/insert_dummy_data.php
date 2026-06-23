<?php
include "c:/xampp/htdocs/bondhutravel/admin/config.php";
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

echo "Updating dummy test data...\n";

// Set some weekday/weekend prices for rooms
$mysqli->query("UPDATE rooms SET weekday_price = price - 300, weekend_price = price + 500 WHERE resort_id = 1");
echo "Set weekday and weekend prices for resort 1 rooms.\n";

// Set global resort tax rate to 15% for resort 1
$mysqli->query("UPDATE resorts SET tax = 15 WHERE id = 1");
echo "Set tax rate to 15% for resort 1.\n";

// Add a test coupon
$mysqli->query("INSERT INTO coupons (code, type, value, min_amount, status) VALUES ('BONDHU20', 'percentage', 20.00, 2000.00, 1) ON DUPLICATE KEY UPDATE value=20.00, min_amount=2000.00, status=1");
$mysqli->query("INSERT INTO coupons (code, type, value, min_amount, status) VALUES ('SAVE500', 'fixed', 500.00, 1500.00, 1) ON DUPLICATE KEY UPDATE value=500.00, min_amount=1500.00, status=1");
echo "Inserted test coupons BONDHU20 (20%) and SAVE500 (500 BDT).\n";

// Add a custom date override for room 1 for a week from now
$override_date = date("Y-m-d", strtotime("+3 days"));
$mysqli->query("INSERT INTO room_date_prices (room_id, date, price) VALUES (1, '$override_date', 9999) ON DUPLICATE KEY UPDATE price=9999");
echo "Set custom date override of 9,999 BDT for Room 1 on $override_date\n";

echo "Dummy data setup complete!\n";
?>
