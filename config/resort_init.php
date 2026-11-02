<?php
/**
 * Auto-initialization and Self-Healing for Multi-Resort System
 * Ensures both Beach Bindu Eco Resort and Dipaloy Resort Saintmartin are registered,
 * all supporting tables have proper columns and indexes, and starter rooms are available.
 */
function init_multi_resort_system($conn) {
    static $done = false;
    if ($done || !$conn) return;

    // 1. Ensure 'resorts' table exists and has proper columns
    try {
        @$conn->query("
            CREATE TABLE IF NOT EXISTS `resorts` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `name` varchar(255) DEFAULT NULL,
                `description` text DEFAULT NULL,
                `location` varchar(255) DEFAULT 'Saint Martin',
                `image` varchar(255) DEFAULT NULL,
                `discount` int(11) DEFAULT 0,
                `price` int(10) NOT NULL DEFAULT 0,
                `tax` int(11) DEFAULT 0,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $rCols = [];
        $rcRes = @$conn->query("SHOW COLUMNS FROM `resorts`");
        if ($rcRes) {
            while ($c = $rcRes->fetch_assoc()) {
                $rCols[] = $c['Field'];
            }
        }
        if (!in_array('tax', $rCols)) {
            @$conn->query("ALTER TABLE `resorts` ADD COLUMN `tax` int(11) DEFAULT 0");
        }

        // Beach Bindu Eco Resort (id=1)
        @$conn->query("
            INSERT INTO `resorts` (`id`, `name`, `description`, `location`, `image`, `discount`, `price`, `tax`)
            VALUES (1, 'Beach Bindu Eco Resort', 'সরাসরি সাগরের মুখোমুখি প্রিমিয়াম বিচফ্রন্ট ইকো রিসোর্ট। নারিকেল কুঞ্জে ঘেরা মনোরম পরিবেশ ও আধুনিক সুযোগ-সুবিধা।', 'Saint Martin', 'resort-1.webp', 10, 3500, 0)
            ON DUPLICATE KEY UPDATE 
                `name` = 'Beach Bindu Eco Resort',
                `location` = 'Saint Martin'
        ");
        @$conn->query("UPDATE `resorts` SET `name` = 'Beach Bindu Eco Resort', `location` = 'Saint Martin' WHERE `id` = 1");

        // Dipaloy Resort Saintmartin (id=2)
        @$conn->query("
            INSERT INTO `resorts` (`id`, `name`, `description`, `location`, `image`, `discount`, `price`, `tax`)
            VALUES (2, 'Dipaloy Resort Saintmartin', 'সেন্টমার্টিন দ্বীপের অন্যতম জনপ্রিয় আধুনিক ও নিরিবিলি রিসোর্ট। পরিবার ও কাপলদের জন্য আরামদায়ক ও নিরাপদ আবাসন।', 'Saint Martin', 'resort-2.webp', 15, 3000, 0)
            ON DUPLICATE KEY UPDATE 
                `name` = 'Dipaloy Resort Saintmartin',
                `location` = 'Saint Martin',
                `image` = IF(`image` IS NULL OR `image` = '', 'resort-2.webp', `image`)
        ");
        @$conn->query("UPDATE `resorts` SET `name` = 'Dipaloy Resort Saintmartin', `location` = 'Saint Martin', `image` = 'resort-2.webp' WHERE `id` = 2");
    } catch (Throwable $e) {}

    // 2. Ensure 'resort_booking_rooms' table exists
    try {
        @$conn->query("
            CREATE TABLE IF NOT EXISTS `resort_booking_rooms` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `booking_id` int(11) NOT NULL,
                `room_id` int(11) NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_booking` (`booking_id`),
                KEY `idx_room` (`room_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    } catch (Throwable $e) {}

    // 3. Ensure 'room_date_prices' table exists
    try {
        @$conn->query("
            CREATE TABLE IF NOT EXISTS `room_date_prices` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `room_id` int(11) NOT NULL,
                `date` date NOT NULL,
                `price` int(11) NOT NULL,
                `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_rdp_room` (`room_id`),
                KEY `idx_rdp_date` (`date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    } catch (Throwable $e) {}

    // 4. Ensure 'rooms' table has resort_id column and defaults set
    try {
        $roomCols = [];
        $rcRes = @$conn->query("SHOW COLUMNS FROM `rooms`");
        if ($rcRes) {
            while ($c = $rcRes->fetch_assoc()) {
                $roomCols[] = $c['Field'];
            }
        }
        if (!in_array('resort_id', $roomCols)) {
            @$conn->query("ALTER TABLE `rooms` ADD COLUMN `resort_id` int(11) DEFAULT 1");
        }
        @$conn->query("UPDATE `rooms` SET `resort_id` = 1 WHERE `resort_id` IS NULL OR `resort_id` = 0");
    } catch (Throwable $e) {}

    // 5. Ensure 'resort_booking' has required modern columns
    try {
        $bCols = [];
        $bcRes = @$conn->query("SHOW COLUMNS FROM `resort_booking`");
        if ($bcRes) {
            while ($c = $bcRes->fetch_assoc()) {
                $bCols[] = $c['Field'];
            }
        }
        $neededBookingCols = [
            'resort_id'       => "INT DEFAULT 1",
            'advance'         => "DECIMAL(10,2) DEFAULT 0.00",
            'due'             => "DECIMAL(10,2) DEFAULT 0.00",
            'refund_amount'   => "DECIMAL(10,2) DEFAULT 0.00",
            'refund_note'     => "TEXT NULL",
            'discount'        => "DECIMAL(10,2) DEFAULT 0.00",
            'subtotal'        => "DECIMAL(10,2) DEFAULT 0.00",
            'resort_discount' => "DECIMAL(10,2) DEFAULT 0.00",
            'coupon_code'     => "VARCHAR(50) NULL",
            'coupon_discount' => "DECIMAL(10,2) DEFAULT 0.00",
            'tax_amount'      => "DECIMAL(10,2) DEFAULT 0.00",
            'payment_method'  => "VARCHAR(100) NULL",
            'confirmed_by'    => "VARCHAR(100) NULL",
            'note'            => "TEXT NULL"
        ];

        foreach ($neededBookingCols as $colName => $colDef) {
            if (!in_array($colName, $bCols)) {
                @$conn->query("ALTER TABLE `resort_booking` ADD COLUMN `$colName` $colDef");
            }
        }
        @$conn->query("UPDATE `resort_booking` SET `resort_id` = 1 WHERE `resort_id` IS NULL OR `resort_id` = 0");
    } catch (Throwable $e) {}

    // 6. Ensure starter rooms for Dipaloy Resort Saintmartin (resort_id = 2) if none exist
    try {
        $dipaloy_rooms_chk = @$conn->query("SELECT id FROM `rooms` WHERE `resort_id` = 2 LIMIT 1");
        if (!$dipaloy_rooms_chk || $dipaloy_rooms_chk->num_rows === 0) {
            $starter_rooms = [
                [
                    'name'          => 'Dipaloy Deluxe Couple Room',
                    'price'         => 3500,
                    'max_guest'     => 2,
                    'bed_type'      => '1 King Bed',
                    'image'         => '2.webp',
                    'facilities'    => 'এটাচ বাথরুম, ২৪/৭ পানি সাপ্লাই, খাবার পানি, সাবান, টিস্যু, জেনারেটর',
                    'description'   => 'দগ্ধ রোদের শেষে সমুদ্রের স্নিগ্ধ হাওয়ায় কাপলদের সেরা পছন্দের মনোরম ডিল্যাক্স রুম।',
                    'size'          => '220 sq ft',
                    'smoking'       => 'Non-smoking'
                ],
                [
                    'name'          => 'Dipaloy Family AC Cottage',
                    'price'         => 5500,
                    'max_guest'     => 4,
                    'bed_type'      => '2 Double Beds',
                    'image'         => '1.webp',
                    'facilities'    => 'এটাচ বাথরুম, ২৪/৭ পানি সাপ্লাই, খাবার পানি, সাবান, টিস্যু, সৌর বিদ্যুৎ, জেনারেটর, রেস্টুরেন্ট',
                    'description'   => 'পরিবার বা বন্ধুদের নিয়ে সেন্টমার্টিনে নিশ্চিন্তে অবকাশ যাপনের জন্য সুপরিসর কটেজ।',
                    'size'          => '350 sq ft',
                    'smoking'       => 'Non-smoking'
                ],
                [
                    'name'          => 'Dipaloy Sea View Suite',
                    'price'         => 7000,
                    'max_guest'     => 3,
                    'bed_type'      => '1 King Bed + 1 Single Bed',
                    'image'         => '3.webp',
                    'facilities'    => 'এটাচ বাথরুম, ২৪/৭ পানি সাপ্লাই, খাবার পানি, সাবান, টিস্যু, হ্যামক, দোলনা, সৌর বিদ্যুৎ, জেনারেটর',
                    'description'   => 'বারান্দা থেকে সরাসরি নীলাভ সমুদ্র দর্শন ও আরামদায়ক আধুনিক সি ভিউ স্যুট।',
                    'size'          => '380 sq ft',
                    'smoking'       => 'Non-smoking'
                ],
                [
                    'name'          => 'Dipaloy Standard Cottage',
                    'price'         => 3000,
                    'max_guest'     => 2,
                    'bed_type'      => '1 Double Bed',
                    'image'         => '6.webp',
                    'facilities'    => 'এটাচ বাথরুম, ২৪/৭ পানি সাপ্লাই, খাবার পানি, সাবান, টিস্যু, জেনারেটর',
                    'description'   => 'সাশ্রয়ী মূল্যে স্বাস্থ্যকর ও মনোরম পরিবেশে নিরিবিলি স্ট্যান্ডার্ড কটেজ।',
                    'size'          => '200 sq ft',
                    'smoking'       => 'Non-smoking'
                ]
            ];

            foreach ($starter_rooms as $sr) {
                $stmt = @$conn->prepare("
                    INSERT INTO `rooms` (
                        `resort_id`, `name`, `price`,
                        `max_guest`, `bed_type`, `image`, `status`, `available`,
                        `facilities`, `description`, `size`, `smoking`
                    ) VALUES (
                        2, ?, ?,
                        ?, ?, ?, 1, 1,
                        ?, ?, ?, ?
                    )
                ");
                if ($stmt) {
                    $stmt->bind_param(
                        "siissssss",
                        $sr['name'],
                        $sr['price'],
                        $sr['max_guest'],
                        $sr['bed_type'],
                        $sr['image'],
                        $sr['facilities'],
                        $sr['description'],
                        $sr['size'],
                        $sr['smoking']
                    );
                    @$stmt->execute();
                    $stmt->close();
                }
            }
        }
    } catch (Throwable $e) {}

    // 7. Auto-fix any hardcoded 'Beach Bindu Eco Resort' in system_settings templates
    try {
        @$conn->query("
            UPDATE system_settings 
            SET setting_value = REPLACE(setting_value, 'Your booking from Beach Bindu Eco Resort #{booking_id}', 'Your booking from {resort_name} #{booking_id}')
            WHERE setting_value LIKE '%Your booking from Beach Bindu Eco Resort #{booking_id}%'
        ");
        @$conn->query("
            UPDATE system_settings 
            SET setting_value = REPLACE(setting_value, 'Your resort booking #{booking_id} is confirmed', 'Your booking from {resort_name} #{booking_id} is confirmed')
            WHERE setting_value LIKE '%Your resort booking #{booking_id} is confirmed%'
        ");
        @$conn->query("
            UPDATE system_settings 
            SET setting_value = REPLACE(setting_value, 'Reservation Confirmation #{booking_id}', '{resort_name} Reservation Confirmation #{booking_id}')
            WHERE setting_key LIKE 'smtp_subject_confirmed%' AND setting_value NOT LIKE '%{resort_name}%'
        ");
    } catch (Throwable $e) {}

    $done = true;
}
