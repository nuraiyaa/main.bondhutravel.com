<?php
include "c:/xampp/htdocs/bondhutravel/admin/config.php";
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

echo "Starting migrations...\n";

// Helper to check if a column exists
function columnExists($mysqli, $table, $column) {
    $res = $mysqli->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $res && $res->num_rows > 0;
}

// 1. Rooms Table
if (!columnExists($mysqli, 'rooms', 'weekday_price')) {
    $mysqli->query("ALTER TABLE rooms ADD COLUMN weekday_price INT NULL AFTER price");
    echo "Added rooms.weekday_price\n";
}
if (!columnExists($mysqli, 'rooms', 'weekend_price')) {
    $mysqli->query("ALTER TABLE rooms ADD COLUMN weekend_price INT NULL AFTER weekday_price");
    echo "Added rooms.weekend_price\n";
}

// 2. Resorts Table
if (!columnExists($mysqli, 'resorts', 'tax')) {
    $mysqli->query("ALTER TABLE resorts ADD COLUMN tax INT DEFAULT 0 AFTER discount");
    echo "Added resorts.tax\n";
}

// 3. Resort Booking Table
if (!columnExists($mysqli, 'resort_booking', 'coupon_code')) {
    $mysqli->query("ALTER TABLE resort_booking ADD COLUMN coupon_code VARCHAR(50) NULL AFTER rooms");
    echo "Added resort_booking.coupon_code\n";
}
if (!columnExists($mysqli, 'resort_booking', 'coupon_discount')) {
    $mysqli->query("ALTER TABLE resort_booking ADD COLUMN coupon_discount DECIMAL(10,2) DEFAULT 0.00 AFTER coupon_code");
    echo "Added resort_booking.coupon_discount\n";
}
if (!columnExists($mysqli, 'resort_booking', 'resort_discount')) {
    $mysqli->query("ALTER TABLE resort_booking ADD COLUMN resort_discount DECIMAL(10,2) DEFAULT 0.00 AFTER coupon_discount");
    echo "Added resort_booking.resort_discount\n";
}
if (!columnExists($mysqli, 'resort_booking', 'tax_amount')) {
    $mysqli->query("ALTER TABLE resort_booking ADD COLUMN tax_amount DECIMAL(10,2) DEFAULT 0.00 AFTER resort_discount");
    echo "Added resort_booking.tax_amount\n";
}
if (!columnExists($mysqli, 'resort_booking', 'subtotal')) {
    $mysqli->query("ALTER TABLE resort_booking ADD COLUMN subtotal DECIMAL(10,2) DEFAULT 0.00 AFTER tax_amount");
    echo "Added resort_booking.subtotal\n";
}

// 4. Coupons Table (NEW)
$mysqli->query("
CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    type ENUM('percentage', 'fixed') DEFAULT 'percentage',
    value DECIMAL(10,2) NOT NULL,
    min_amount DECIMAL(10,2) DEFAULT 0.00,
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");
echo "Verified coupons table\n";

// 5. Room Date Prices Table (NEW)
$mysqli->query("
CREATE TABLE IF NOT EXISTS room_date_prices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    date DATE NOT NULL,
    price INT NOT NULL,
    UNIQUE KEY room_date (room_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");
echo "Verified room_date_prices table\n";

echo "Migration complete!\n";
?>
