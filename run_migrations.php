<?php
/**
 * BONDHU TRAVEL DATABASE MIGRATION SCRIPT
 * Run this script to fix missing database tables, columns, and indexes on the live server.
 * IMPORTANT: Delete this file after successful execution for security reasons.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database configuration
$configFile = __DIR__ . '/config/config.php';
if (!file_exists($configFile)) {
    die("Error: Config file not found at " . htmlspecialchars($configFile));
}
require_once $configFile;

if (!isset($conn) || $conn->connect_error) {
    die("Database Connection Error: Connection is not established.");
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

$messages = [];
$success = true;

// Helper to log status
function logStatus($step, $status, $details = "") {
    global $messages;
    $messages[] = [
        'step' => $step,
        'status' => $status,
        'details' => $details
    ];
}

// 1. CREATE TABLE boat_rooms
$sql = "CREATE TABLE IF NOT EXISTS boat_rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_no INT NOT NULL UNIQUE,
    room_name VARCHAR(100) NOT NULL,
    max_person INT NOT NULL,
    type VARCHAR(100) NOT NULL,
    washroom VARCHAR(100) NOT NULL,
    image VARCHAR(100) NOT NULL,
    price INT NOT NULL,
    non_ac_price INT NOT NULL DEFAULT 0,
    ac_status VARCHAR(20) NOT NULL DEFAULT 'AC',
    facilities TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if ($conn->query($sql)) {
    logStatus("Create Table 'boat_rooms'", "SUCCESS", "Table exists or was created successfully.");
} else {
    logStatus("Create Table 'boat_rooms'", "ERROR", $conn->error);
    $success = false;
}

// 2. POPULATE boat_rooms (if empty)
if ($success) {
    $check_empty = $conn->query("SELECT COUNT(*) as count FROM boat_rooms");
    if ($check_empty) {
        $row = $check_empty->fetch_assoc();
        if ($row['count'] == 0) {
            $rooms = [
                [
                    "room_no" => 1,
                    "room_name" => "তিলোত্তমা",
                    "max_person" => 2,
                    "type" => "Couple Room",
                    "washroom" => "Attached",
                    "image" => "1.webp",
                    "price" => 11000,
                    "non_ac_price" => 9500,
                    "ac_status" => "AC",
                    "facilities" => "Attached Belcony,Shower,Lake View,Free Wifi,Luxury Rooftop,Food Corner,24 Hours Service,24 Hours Electricity,Mineral Water,Towel"
                ],
                [
                    "room_no" => 2,
                    "room_name" => "চন্দ্রিমা",
                    "max_person" => 2,
                    "type" => "Couple Room",
                    "washroom" => "Attached",
                    "image" => "2.webp",
                    "price" => 11000,
                    "non_ac_price" => 9500,
                    "ac_status" => "AC",
                    "facilities" => "Attached Belcony,Shower,Lake View,Free Wifi,Food Corner,24 Hours Service,Mineral Water,Towel"
                ],
                [
                    "room_no" => 3,
                    "room_name" => "শেহজাদি",
                    "max_person" => 3,
                    "type" => "Standard",
                    "washroom" => "Attached",
                    "image" => "3.webp",
                    "price" => 9000,
                    "non_ac_price" => 7500,
                    "ac_status" => "AC",
                    "facilities" => "Attached Belcony,Shower,Lake View,Free Wifi,24 Hours Electricity,Mineral Water"
                ],
                [
                    "room_no" => 4,
                    "room_name" => "গুলবাহার",
                    "max_person" => 3,
                    "type" => "Standard",
                    "washroom" => "Attached",
                    "image" => "4.webp",
                    "price" => 9000,
                    "non_ac_price" => 7500,
                    "ac_status" => "AC",
                    "facilities" => "Attached Belcony,Shower,Lake View,24 Hours Service,Free WiFi,Mineral Water"
                ],
                [
                    "room_no" => 5,
                    "room_name" => "জাহানারা",
                    "max_person" => 3,
                    "type" => "Standard",
                    "washroom" => "Attached",
                    "image" => "5.webp",
                    "price" => 9000,
                    "non_ac_price" => 7500,
                    "ac_status" => "AC",
                    "facilities" => "Attached Belcony,Shower,Lake View,24 Hours Service,Free WiFi,Mineral Water"
                ],
                [
                    "room_no" => 6,
                    "room_name" => "হুররাম",
                    "max_person" => 3,
                    "type" => "Standard",
                    "washroom" => "Attached",
                    "image" => "6.webp",
                    "price" => 9000,
                    "non_ac_price" => 7500,
                    "ac_status" => "AC",
                    "facilities" => "Attached Belcony,Shower,Lake View,24 Hours Service,Free WiFi,Mineral Water"
                ],
                [
                    "room_no" => 7,
                    "room_name" => "সুলেমান",
                    "max_person" => 4,
                    "type" => "Family",
                    "washroom" => "Attached",
                    "image" => "7.webp",
                    "price" => 8000,
                    "non_ac_price" => 6500,
                    "ac_status" => "AC",
                    "facilities" => "Attached Belcony,Shower,Lake View,Attached Balcony,Luxury Rooftop,Food Corner,24 Hours Service,24 Hours Electricity,Free WiFi,Mineral Water,Towel"
                ],
                [
                    "room_no" => 8,
                    "room_name" => "বাহাদুর",
                    "max_person" => 4,
                    "type" => "Family",
                    "washroom" => "Attached",
                    "image" => "8.webp",
                    "price" => 8000,
                    "non_ac_price" => 6500,
                    "ac_status" => "AC",
                    "facilities" => "Attached Belcony,Shower,Lake View,Food Corner,24 Hours Service,Free WiFi,Mineral Water,Towel"
                ],
                [
                    "room_no" => 9,
                    "room_name" => "সম্রাট",
                    "max_person" => 4,
                    "type" => "Family",
                    "washroom" => "Attached",
                    "image" => "9.webp",
                    "price" => 8000,
                    "non_ac_price" => 6500,
                    "ac_status" => "AC",
                    "facilities" => "Attached Belcony,Shower,Lake View,Food Corner,24 Hours Service,Free WiFi,Mineral Water"
                ],
                [
                    "room_no" => 10,
                    "room_name" => "নবাব",
                    "max_person" => 4,
                    "type" => "Family",
                    "washroom" => "Attached",
                    "image" => "10.webp",
                    "price" => 8000,
                    "non_ac_price" => 6500,
                    "ac_status" => "AC",
                    "facilities" => "Attached Belcony,Shower,Lake View,Luxury Rooftop,Food Corner,24 Hours Service,Free WiFi,Mineral Water"
                ],
                [
                    "room_no" => 11,
                    "room_name" => "নূর জাহান",
                    "max_person" => 3,
                    "type" => "Standard",
                    "washroom" => "Non Attached",
                    "image" => "11.webp",
                    "price" => 7500,
                    "non_ac_price" => 6000,
                    "ac_status" => "Non-AC",
                    "facilities" => "Attached Belcony,Lake View,Food Corner,24 Hours Service,Free WiFi,Mineral Water"
                ],
                [
                    "room_no" => 12,
                    "room_name" => "সায়রা",
                    "max_person" => 3,
                    "type" => "Standard",
                    "washroom" => "Non Attached",
                    "image" => "12.webp",
                    "price" => 7500,
                    "non_ac_price" => 6000,
                    "ac_status" => "Non-AC",
                    "facilities" => "Attached Belcony,Lake View,24 Hours Service,Free WiFi,Mineral Water"
                ]
            ];

            $stmt = $conn->prepare("INSERT INTO boat_rooms 
                (room_no, room_name, max_person, type, washroom, image, price, non_ac_price, ac_status, facilities) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            if ($stmt) {
                $inserted_count = 0;
                foreach ($rooms as $r) {
                    $stmt->bind_param("isssssiiss", 
                        $r['room_no'], 
                        $r['room_name'], 
                        $r['max_person'], 
                        $r['type'], 
                        $r['washroom'], 
                        $r['image'], 
                        $r['price'], 
                        $r['non_ac_price'], 
                        $r['ac_status'], 
                        $r['facilities']
                    );
                    if ($stmt->execute()) {
                        $inserted_count++;
                    }
                }
                $stmt->close();
                logStatus("Populate 'boat_rooms'", "SUCCESS", "Successfully inserted $inserted_count room definitions.");
            } else {
                logStatus("Populate 'boat_rooms'", "ERROR", "Prepare failed: " . $conn->error);
                $success = false;
            }
        } else {
            logStatus("Populate 'boat_rooms'", "SKIPPED", "Table is already populated with data.");
        }
    } else {
        logStatus("Populate 'boat_rooms'", "ERROR", "Query failed: " . $conn->error);
        $success = false;
    }
}

// 3. ALTER TABLE boat_bookings - Add ac_option
$check_ac_option = $conn->query("SHOW COLUMNS FROM boat_bookings LIKE 'ac_option'");
if ($check_ac_option) {
    if ($check_ac_option->num_rows == 0) {
        if ($conn->query("ALTER TABLE boat_bookings ADD COLUMN ac_option VARCHAR(20) DEFAULT 'AC' AFTER room_name")) {
            logStatus("Add 'ac_option' to 'boat_bookings'", "SUCCESS", "Column added successfully.");
        } else {
            logStatus("Add 'ac_option' to 'boat_bookings'", "ERROR", $conn->error);
            $success = false;
        }
    } else {
        logStatus("Add 'ac_option' to 'boat_bookings'", "SKIPPED", "Column 'ac_option' already exists.");
    }
}

// 4. ALTER TABLE boat_bookings - Add refund columns
$refund_cols = [
    'refund_amount' => "ALTER TABLE boat_bookings ADD COLUMN refund_amount DECIMAL(10,2) DEFAULT 0.00 AFTER note",
    'refund_method' => "ALTER TABLE boat_bookings ADD COLUMN refund_method VARCHAR(50) DEFAULT NULL AFTER refund_amount",
    'refund_note' => "ALTER TABLE boat_bookings ADD COLUMN refund_note TEXT DEFAULT NULL AFTER refund_method"
];

foreach ($refund_cols as $col => $alter_sql) {
    $check_col = $conn->query("SHOW COLUMNS FROM boat_bookings LIKE '$col'");
    if ($check_col) {
        if ($check_col->num_rows == 0) {
            if ($conn->query($alter_sql)) {
                logStatus("Add '$col' to 'boat_bookings'", "SUCCESS", "Column added successfully.");
            } else {
                logStatus("Add '$col' to 'boat_bookings'", "ERROR", $conn->error);
                $success = false;
            }
        } else {
            logStatus("Add '$col' to 'boat_bookings'", "SKIPPED", "Column '$col' already exists.");
        }
    }
}

// 5. ALTER TABLE resort_booking - Add confirmed_by
$check_confirmed_by = $conn->query("SHOW COLUMNS FROM resort_booking LIKE 'confirmed_by'");
if ($check_confirmed_by) {
    if ($check_confirmed_by->num_rows == 0) {
        if ($conn->query("ALTER TABLE resort_booking ADD COLUMN confirmed_by VARCHAR(100) DEFAULT NULL AFTER status")) {
            logStatus("Add 'confirmed_by' to 'resort_booking'", "SUCCESS", "Column added successfully.");
        } else {
            logStatus("Add 'confirmed_by' to 'resort_booking'", "ERROR", $conn->error);
            $success = false;
        }
    } else {
        logStatus("Add 'confirmed_by' to 'resort_booking'", "SKIPPED", "Column 'confirmed_by' already exists.");
    }
}

// 6. APPLY INDEXES FOR PERFORMANCE
$indexes = [
    ["rooms", "idx_resort_status", "ADD INDEX `idx_resort_status` (`resort_id`, `status`)"],
    ["resort_booking_rooms", "idx_booking_room", "ADD INDEX `idx_booking_room` (`booking_id`, `room_id`)"],
    ["resort_booking", "idx_status", "ADD INDEX `idx_status` (`status`)"],
    ["resort_booking", "idx_dates", "ADD INDEX `idx_dates` (`checkin`, `checkout`)"],
    ["room_gallery", "idx_room_id", "ADD INDEX `idx_room_id` (`room_id`)"],
    ["bookings", "idx_pkg_status", "ADD INDEX `idx_pkg_status` (`package_id`, `status`)"],
    ["trip_bookings", "idx_trip_status", "ADD INDEX `idx_trip_status` (`trip_id`, `status`)"],
    ["boat_bookings", "idx_room_checkin_status", "ADD INDEX `idx_room_checkin_status` (`room_no`, `checkin`, `status`)"],
    ["boat_booking", "idx_boat_checkin", "ADD INDEX `idx_boat_checkin` (`boat_id`, `checkin`)"],
];

foreach ($indexes as $idx) {
    $table = $idx[0];
    $idx_name = $idx[1];
    $action = $idx[2];

    // Check if index exists
    $check_idx = $conn->query("SHOW INDEX FROM `$table` WHERE Key_name = '$idx_name'");
    if ($check_idx) {
        if ($check_idx->num_rows == 0) {
            $sql = "ALTER TABLE `$table` $action";
            if ($conn->query($sql)) {
                logStatus("Add Index '$idx_name' on '$table'", "SUCCESS", "Index created successfully.");
            } else {
                if ($conn->errno == 1061) { // Duplicate key name safety
                    logStatus("Add Index '$idx_name' on '$table'", "SKIPPED", "Index already exists.");
                } else {
                    logStatus("Add Index '$idx_name' on '$table'", "ERROR", $conn->error);
                }
            }
        } else {
            logStatus("Add Index '$idx_name' on '$table'", "SKIPPED", "Index already exists.");
        }
    } else {
        logStatus("Check Index '$idx_name' on '$table'", "ERROR", $conn->error);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bondhu Travel - Database Migration Status</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            margin: 0;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            box-sizing: border-box;
        }
        .container {
            width: 100%;
            max-width: 800px;
            background: #1e293b;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            padding: 30px;
            border: 1px solid #334155;
        }
        h1 {
            font-size: 24px;
            color: #38bdf8;
            margin-top: 0;
            border-bottom: 2px solid #334155;
            padding-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .status-card {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 20px;
        }
        .status-row {
            display: flex;
            align-items: flex-start;
            padding: 12px 16px;
            background: #0f172a;
            border-radius: 8px;
            border-left: 4px solid #64748b;
        }
        .status-row.SUCCESS {
            border-left-color: #10b981;
        }
        .status-row.SKIPPED {
            border-left-color: #f59e0b;
        }
        .status-row.ERROR {
            border-left-color: #ef4444;
        }
        .step-name {
            font-weight: 700;
            width: 250px;
            flex-shrink: 0;
            color: #f1f5f9;
        }
        .badge {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 4px;
            margin-right: 15px;
            display: inline-block;
            text-align: center;
            width: 70px;
            flex-shrink: 0;
        }
        .SUCCESS .badge {
            background: rgba(16, 185, 129, 0.2);
            color: #34d399;
        }
        .SKIPPED .badge {
            background: rgba(245, 158, 11, 0.2);
            color: #fbbf24;
        }
        .ERROR .badge {
            background: rgba(239, 68, 68, 0.2);
            color: #f87171;
        }
        .details {
            font-size: 13px;
            color: #94a3b8;
            word-break: break-all;
        }
        .warning-box {
            margin-top: 30px;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 8px;
            padding: 16px 20px;
            color: #f87171;
            font-size: 14px;
            line-height: 1.6;
        }
        .warning-box strong {
            color: #ef4444;
            font-size: 16px;
            display: block;
            margin-bottom: 5px;
        }
        .btn-home {
            display: inline-block;
            margin-top: 20px;
            background: #0284c7;
            color: #ffffff;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.2s;
        }
        .btn-home:hover {
            background: #0369a1;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Database Setup & Migration Status</h1>
        
        <div class="status-card">
            <?php foreach ($messages as $msg): ?>
                <div class="status-row <?php echo $msg['status']; ?>">
                    <span class="badge"><?php echo $msg['status']; ?></span>
                    <span class="step-name"><?php echo htmlspecialchars($msg['step']); ?></span>
                    <span class="details"><?php echo htmlspecialchars($msg['details']); ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="warning-box">
            <strong>⚠️ CRITICAL SECURITY WARNING / গুরুত্বপূর্ণ নিরাপত্তা সতর্কতা:</strong>
            <p style="margin: 5px 0;"><strong>[English]</strong> Please DELETE this file (<code>run_migrations.php</code>) from your server immediately! Leaving it online could expose your database to unauthorized access or modification.</p>
            <p style="margin: 5px 0;"><strong>[Bangla]</strong> অনুগ্রহ করে এখনই আপনার সার্ভার থেকে এই ফাইলটি (<code>run_migrations.php</code>) মুছে ফেলুন! এটি সার্ভারে রেখে দিলে অননুমোদিত অ্যাক্সেস বা ডাটাবেজ পরিবর্তনের ঝুঁকি তৈরি হতে পারে।</p>
        </div>

        <div style="text-align: center;">
            <a href="index.php" class="btn-home">Go to Homepage / হোমপেজে যান</a>
        </div>
    </div>
</body>
</html>
