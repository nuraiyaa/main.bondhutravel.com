<?php
include 'config/config.php';

// Handle error reporting cleanly without dumping unformatted HTML into client JS
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: text/plain; charset=utf-8');

try {
    if (!isset($mysqli) || $mysqli->connect_error) {
        $mysqli = $conn ?? null;
        if (!$mysqli || $mysqli->connect_error) {
            echo "Database connection failed. Please try again.";
            exit();
        }
    }

    // 1. Self-healing schema checks:
    // Modify 'rooms' column to allow NULL or default '' to avoid MySQL strict mode errors
    @$mysqli->query("ALTER TABLE resort_booking MODIFY COLUMN rooms TEXT NULL");

    // Ensure all modern columns exist on live server
    $colsRes = @$mysqli->query("SHOW COLUMNS FROM resort_booking");
    $existingCols = [];
    if ($colsRes) {
        while ($col = $colsRes->fetch_assoc()) {
            $existingCols[] = $col['Field'];
        }
    }

    $neededCols = [
        'resort_id'       => "INT DEFAULT 1",
        'booking_id'      => "VARCHAR(50) NULL",
        'coupon_code'     => "VARCHAR(50) NULL",
        'coupon_discount' => "DECIMAL(10,2) DEFAULT 0.00",
        'resort_discount' => "DECIMAL(10,2) DEFAULT 0.00",
        'tax_amount'      => "DECIMAL(10,2) DEFAULT 0.00",
        'subtotal'        => "DECIMAL(10,2) DEFAULT 0.00",
        'advance'         => "DECIMAL(10,2) DEFAULT 0.00",
        'due'             => "DECIMAL(10,2) DEFAULT 0.00",
        'discount'        => "DECIMAL(10,2) DEFAULT 0.00",
        'payment_method'  => "VARCHAR(100) DEFAULT NULL",
        'note'            => "TEXT DEFAULT NULL",
        'confirmed_by'    => "VARCHAR(100) DEFAULT NULL"
    ];

    foreach ($neededCols as $colName => $colDef) {
        if (!in_array($colName, $existingCols)) {
            @$mysqli->query("ALTER TABLE resort_booking ADD COLUMN `$colName` $colDef");
        }
    }

    // 2. Sanitize POST data
    $name = trim($mysqli->real_escape_string($_POST['name'] ?? ''));
    $phone = trim($mysqli->real_escape_string($_POST['phone'] ?? ''));
    $guests = max(1, (int)($_POST['guests'] ?? 1));
    $checkin = trim($mysqli->real_escape_string($_POST['checkin'] ?? ''));
    $checkout = trim($mysqli->real_escape_string($_POST['checkout'] ?? ''));

    if (empty($name) || empty($phone) || empty($checkin) || empty($checkout)) {
        echo "Please provide your full name, phone number, and valid check-in / check-out dates.";
        exit();
    }

    $subtotal = max(0, (float)($_POST['subtotal'] ?? 0));
    $resort_discount = max(0, (float)($_POST['resort_discount'] ?? 0));
    $coupon_code = trim($mysqli->real_escape_string($_POST['coupon_code'] ?? ''));
    $coupon_discount = max(0, (float)($_POST['coupon_discount'] ?? 0));
    $tax_amount = max(0, (float)($_POST['tax_amount'] ?? 0));
    $total = max(0, (float)($_POST['total'] ?? 0));

    // Handle rooms parameter
    $raw_rooms = $_POST['rooms'] ?? '[]';
    $room_ids = is_array($raw_rooms) ? $raw_rooms : json_decode($raw_rooms, true);
    if (!is_array($room_ids)) {
        $room_ids = [];
    }

    // Unique Booking ID code
    $booking_id_code = 'BT-' . date('ymd') . '-' . rand(1000, 9999);

    // Identify Resort ID
    $resort_id = isset($_POST['resort_id']) ? (int)$_POST['resort_id'] : 0;

    // Build room names text
    $room_names_arr = [];
    $safe_room_ids = [];
    foreach ($room_ids as $r_id) {
        $clean_id = (int)$r_id;
        if ($clean_id > 0) {
            $safe_room_ids[] = $clean_id;
        }
    }

    if (!empty($safe_room_ids)) {
        $ids_str = implode(',', $safe_room_ids);
        $rq = $mysqli->query("SELECT id, resort_id, name, price FROM rooms WHERE id IN ($ids_str)");
        if ($rq) {
            while ($r_row = $rq->fetch_assoc()) {
                $room_names_arr[] = $r_row['name'];
                if ($resort_id <= 0 && !empty($r_row['resort_id'])) {
                    $resort_id = (int)$r_row['resort_id'];
                }
            }
        }
    }

    if ($resort_id <= 0) {
        $resort_id = 1;
    }

    $rooms_val = $mysqli->real_escape_string(implode(', ', $room_names_arr));

    // Set balances
    $advance = 0.00;
    $due = $total;
    $status = 'pending';

    // 3. Insert into resort_booking
    $sql = "INSERT INTO resort_booking
    (resort_id, booking_id, name, phone, guests, checkin, checkout, rooms, subtotal, resort_discount, coupon_code, coupon_discount, tax_amount, total, advance, due, status)
    VALUES
    ('$resort_id', '$booking_id_code', '$name', '$phone', '$guests', '$checkin', '$checkout', '$rooms_val', '$subtotal', '$resort_discount', '$coupon_code', '$coupon_discount', '$tax_amount', '$total', '$advance', '$due', '$status')";

    if ($mysqli->query($sql)) {
        $booking_pk = $mysqli->insert_id;

        // 4. Insert into pivot table resort_booking_rooms
        if (!empty($safe_room_ids)) {
            @$mysqli->query("
                CREATE TABLE IF NOT EXISTS resort_booking_rooms (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    booking_id INT NOT NULL,
                    room_id INT NOT NULL,
                    KEY idx_booking_room (booking_id, room_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");

            foreach ($safe_room_ids as $room_id) {
                @$mysqli->query("
                    INSERT INTO resort_booking_rooms (booking_id, room_id)
                    VALUES ('$booking_pk', '$room_id')
                ");
            }
        }

        echo "success";
    } else {
        echo "Error creating booking: " . $mysqli->error;
    }
} catch (Throwable $e) {
    echo "Booking notice: " . $e->getMessage();
}
?>