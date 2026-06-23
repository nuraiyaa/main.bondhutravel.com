<?php
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $agent_code = trim($_POST['agent_code'] ?? '');
    $destination = trim($_POST['destination'] ?? 'TANGUAR HAOR');
    $room_no = isset($_POST['room_no']) ? (int)$_POST['room_no'] : 0;
    $person = isset($_POST['person']) ? (int)$_POST['person'] : 1;
    $price = isset($_POST['price']) ? (int)$_POST['price'] : 0;
    $checkin = trim($_POST['checkin'] ?? '');
    $status = trim($_POST['status'] ?? 'Pending');
    $advance = isset($_POST['advance']) ? (int)$_POST['advance'] : 0;
    $discount = isset($_POST['discount']) ? (int)$_POST['discount'] : 0;
    $payment_method = trim($_POST['payment_method'] ?? '');
    $note = trim($_POST['note'] ?? '');
    $ac_option = trim($_POST['ac_option'] ?? 'AC');

    // Rooms Mapping
    $rooms_mapping = [
        1 => 'তিলোত্তমা',
        2 => 'চন্দ্রিমা',
        3 => 'শেহজাদি',
        4 => 'গুলবাহার',
        5 => 'জাহানারা',
        6 => 'হুররাম',
        7 => 'সুলেমান',
        8 => 'বাহাদুর',
        9 => 'সম্রাট',
        10 => 'নবাব',
        11 => 'নূর জাহান',
        12 => 'সায়রা'
    ];

    $room_name = $rooms_mapping[$room_no] ?? 'Custom Room';
    
    // Calculations
    $total = $price * $person;
    $due = $total - $advance - $discount;
    if($due < 0) {
        $due = 0;
    }

    $confirmed_by = ($status === 'Confirmed') ? ($_SESSION['admin_name'] ?? $_SESSION['admin']) : NULL;

    // Database insertion using prepared statement
    $stmt = $conn->prepare("INSERT INTO boat_bookings 
        (room_no, room_name, ac_option, name, phone, destination, checkin, person, price, total, status, agent_code, advance, due, discount, payment_method, confirmed_by, note) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("issssssiiisssiisss", 
        $room_no, 
        $room_name, 
        $ac_option,
        $name, 
        $phone, 
        $destination, 
        $checkin, 
        $person, 
        $price, 
        $total, 
        $status, 
        $agent_code, 
        $advance, 
        $due, 
        $discount, 
        $payment_method, 
        $confirmed_by, 
        $note
    );

    if($stmt->execute()){
        $booking_id = $conn->insert_id;
        $_SESSION['booking_success'] = "Booking #$booking_id successfully created!";

        // Send SMS if confirmed
        if($status === 'Confirmed'){
            $sms_name = $name;
            $sms_phone = preg_replace('/[^0-9]/', '', $phone);
            
            if(substr($sms_phone, 0, 1) == '0'){
                $sms_phone = '88' . $sms_phone;
            }
            if(substr($sms_phone, 0, 2) != '88'){
                $sms_phone = '88' . $sms_phone;
            }

            $message = "Dear $sms_name,\n\nYour booking has been confirmed.\n\nTotal: $total Tk\nAdvance: $advance Tk\nDue: $due Tk\n\n-Bondhu Travel";
            $message_encoded = urlencode($message);

            /* BULKSMSBD API */
            $api_key = "4z7S4EpRSCfhzRCZaVht";
            $senderid = ""; // Put approved sender id here if available
            $url = "http://bulksmsbd.net/api/smsapi?api_key=$api_key&type=text&number=$sms_phone&senderid=$senderid&message=$message_encoded";

            // Execute request asynchronously using file_get_contents
            @file_get_contents($url);
        }
    } else {
        $_SESSION['booking_error'] = "Error creating booking: " . $conn->error;
    }

    $stmt->close();
}

header("Location: bookings.php");
exit;
?>
