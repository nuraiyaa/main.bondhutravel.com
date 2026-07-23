<?php
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// Ensure booking_group_id column exists
$conn->query("ALTER TABLE boat_bookings ADD COLUMN IF NOT EXISTS booking_group_id VARCHAR(50) NULL DEFAULT NULL AFTER id");
$conn->query("ALTER TABLE boat_bookings ADD INDEX IF NOT EXISTS idx_group_id (booking_group_id)");

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $agent_code = trim($_POST['agent_code'] ?? '');
    $destination = trim($_POST['destination'] ?? 'TANGUAR HAOR');
    $checkin = trim($_POST['checkin'] ?? '');
    $status = trim($_POST['status'] ?? 'Confirmed');
    $advance = isset($_POST['advance']) ? max(0, (int)$_POST['advance']) : 0;
    $discount = isset($_POST['discount']) ? max(0, (int)$_POST['discount']) : 0;
    $payment_method = trim($_POST['payment_method'] ?? '');
    $note = trim($_POST['note'] ?? '');

    if (empty($name) || empty($phone) || empty($checkin)) {
        $_SESSION['booking_error'] = "Customer Name, Phone, and Check-in Date are required.";
        header("Location: bookings.php");
        exit;
    }

    // Generate unique group ID for this booking order
    $booking_group_id = 'GRP-' . date('YmdHis') . '-' . rand(100, 999);

    // Rooms Mapping from database
    $rooms_mapping = [];
    $res = $conn->query("SELECT room_no, room_name FROM boat_rooms");
    if ($res && $res->num_rows > 0) {
        while($row = $res->fetch_assoc()) {
            $rooms_mapping[(int)$row['room_no']] = $row['room_name'];
        }
    }

    $fallback_mapping = [
        1 => 'তিলোত্তমা', 2 => 'চন্দ্রিমা', 3 => 'শেহজাদি', 4 => 'গুলবাহার',
        5 => 'জাহানারা', 6 => 'হুররাম', 7 => 'সুলেমান', 8 => 'বাহাদুর',
        9 => 'সম্রাট', 10 => 'নবাব', 11 => 'নূর জাহান', 12 => 'সায়রা'
    ];

    $raw_rooms = $_POST['rooms'] ?? [];
    $rooms = [];

    if (is_array($raw_rooms) && !empty($raw_rooms)) {
        foreach ($raw_rooms as $r) {
            $r_no = (int)($r['room_no'] ?? 0);
            if ($r_no > 0) {
                $r_person = max(1, (int)($r['person'] ?? 1));
                $r_price = max(0, (int)($r['price'] ?? 0));
                $r_ac = trim($r['ac_option'] ?? 'AC');
                $r_name = $rooms_mapping[$r_no] ?? ($fallback_mapping[$r_no] ?? 'Room #' . $r_no);

                $rooms[] = [
                    'room_no' => $r_no,
                    'room_name' => $r_name,
                    'ac_option' => $r_ac,
                    'person' => $r_person,
                    'price' => $r_price,
                    'total' => $r_price * $r_person
                ];
            }
        }
    } else {
        // Single room fallback
        $r_no = (int)($_POST['room_no'] ?? 0);
        if ($r_no > 0) {
            $r_person = max(1, (int)($_POST['person'] ?? 1));
            $r_price = max(0, (int)($_POST['price'] ?? 0));
            $r_ac = trim($_POST['ac_option'] ?? 'AC');
            $r_name = $rooms_mapping[$r_no] ?? ($fallback_mapping[$r_no] ?? 'Room #' . $r_no);

            $rooms[] = [
                'room_no' => $r_no,
                'room_name' => $r_name,
                'ac_option' => $r_ac,
                'person' => $r_person,
                'price' => $r_price,
                'total' => $r_price * $r_person
            ];
        }
    }

    if (empty($rooms)) {
        $_SESSION['booking_error'] = "Please select at least one valid room for the booking.";
        header("Location: bookings.php");
        exit;
    }

    $grand_total = 0;
    foreach ($rooms as $r) {
        $grand_total += $r['total'];
    }

    $rem_advance = $advance;
    $rem_discount = $discount;
    $created_ids = [];

    $confirmed_by = ($status === 'Confirmed') ? ($_SESSION['admin_name'] ?? $_SESSION['admin']) : NULL;

    // Database insertion including booking_group_id
    $stmt = $conn->prepare("INSERT INTO boat_bookings 
        (room_no, room_name, ac_option, name, phone, destination, checkin, person, price, total, status, agent_code, advance, due, discount, payment_method, confirmed_by, note, booking_group_id) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if ($stmt) {
        foreach ($rooms as $r) {
            $r_total = $r['total'];

            $r_adv = min($rem_advance, $r_total);
            $rem_advance -= $r_adv;

            $r_disc = min($rem_discount, max(0, $r_total - $r_adv));
            $rem_discount -= $r_disc;

            $r_due = max(0, $r_total - $r_adv - $r_disc);

            $stmt->bind_param("issssssiiisssiissss", 
                $r['room_no'], 
                $r['room_name'], 
                $r['ac_option'],
                $name, 
                $phone, 
                $destination, 
                $checkin, 
                $r['person'], 
                $r['price'], 
                $r_total, 
                $status, 
                $agent_code, 
                $r_adv, 
                $r_due, 
                $r_disc, 
                $payment_method, 
                $confirmed_by, 
                $note,
                $booking_group_id
            );

            if ($stmt->execute()) {
                $created_ids[] = "#" . $conn->insert_id;
            }
        }
        $stmt->close();
    }

    if (!empty($created_ids)) {
        $ids_str = implode(", ", $created_ids);
        $count_str = count($created_ids) > 1 ? count($created_ids) . " room bookings ($ids_str)" : "booking " . $created_ids[0];
        $_SESSION['booking_success'] = "Successfully created $count_str for " . htmlspecialchars($name) . "!";

        // Send SMS Notification
        $overall_due = max(0, $grand_total - $advance - $discount);
        $room_count_desc = count($rooms) > 1 ? count($rooms) . " rooms" : "1 room";

        if ($status === 'Confirmed') {
            $sms_msg = "Dear $name,\n\nYour houseboat booking ($room_count_desc) has been confirmed.\n\nTotal: $grand_total Tk\nAdvance: $advance Tk\nDue: $overall_due Tk\n\n-Bondhu Travel";
        } else {
            $sms_msg = "Dear $name,\n\nYour houseboat booking request ($room_count_desc) has been received.\n\nTotal: $grand_total Tk\n\n-Bondhu Travel";
        }

        send_sms_notification($phone, $sms_msg);
    } else {
        $_SESSION['booking_error'] = "Error creating booking: " . $conn->error;
    }
}

header("Location: bookings.php");
exit;
?>
