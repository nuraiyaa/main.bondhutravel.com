<?php

include "config.php";
require_once __DIR__ . '/gateway_helper.php';

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit;
}

/* POST */
$id = $_POST['booking_id'];
$advance = $_POST['advance'];
$due = $_POST['due'];
$discount = $_POST['discount'] ?? 0;
$payment_method = $conn->real_escape_string($_POST['payment_method'] ?? '');
$note = $conn->real_escape_string($_POST['note'] ?? '');

/* GET BOOKING */
$res = $conn->query("
SELECT *
FROM resort_booking
WHERE id='$id'
");

$row = $res->fetch_assoc();

if(!$row){
    die("Booking not found");
}

/* UPDATE */
$admin_email = $_SESSION['admin_email'] ?? 'Admin';
$conn->query("
UPDATE resort_booking
SET
status='confirmed',
advance='$advance',
due='$due',
discount='$discount',
payment_method='$payment_method',
note='$note',
confirmed_by='$admin_email'
WHERE id='$id'
");

/* CUSTOMER DETAILS & REPLACEMENTS */
$name = $row['name'] ?? 'Guest';
$total = $row['total'] ?? 0;
$checkin = !empty($row['checkin']) ? date('d M, Y', strtotime($row['checkin'])) : '';
$checkout = !empty($row['checkout']) ? date('d M, Y', strtotime($row['checkout'])) : '';
$resort_name = 'Bondhu Travel Resort';

// Find resort name if linked
if (!empty($row['resort_id'])) {
    $resort_q = $conn->query("SELECT name FROM resorts WHERE id = " . (int)$row['resort_id'] . " LIMIT 1");
    if ($resort_q && ($r_row = $resort_q->fetch_assoc())) {
        $resort_name = $r_row['name'];
    }
}

$replacements = [
    '{customer_name}' => $name,
    '{booking_id}'    => $id,
    '{resort_name}'   => $resort_name,
    '{checkin}'       => $checkin,
    '{checkout}'      => $checkout,
    '{total}'         => $total,
    '{advance}'       => $advance,
    '{due}'           => $due
];

/* 1. SEND DYNAMIC SMS VIA GATEWAY HELPER */
$sms_template = get_system_setting($conn, 'sms_template_confirmed');
if (empty($sms_template)) {
    $discount_msg = ($discount > 0) ? "\nDiscount: {$discount} Tk" : "";
    $sms_message = "Dear {$name},\n\nYour resort booking #{$id} is confirmed.\nTotal: {$total} Tk\nAdvance: {$advance} Tk{$discount_msg}\nDue: {$due} Tk\n\nBondhu Travel";
} else {
    $sms_message = strtr($sms_template, $replacements);
}

if (!empty($row['phone'])) {
    send_resort_sms($conn, $row['phone'], $sms_message);
}

/* 2. SEND CONFIRMATION EMAIL VIA SMTP (IF AVAILABLE & EMAIL GIVEN) */
if (!empty($row['email'])) {
    $smtp_enabled = get_system_setting($conn, 'smtp_enabled', '0');
    if ($smtp_enabled === '1') {
        $subject_tpl = get_system_setting($conn, 'smtp_subject_confirmed', 'Your Resort Reservation Confirmation #{booking_id} - Bondhu Travel');
        $subject = strtr($subject_tpl, $replacements);

        $email_tpl = get_system_setting($conn, 'smtp_template_confirmed');
        if (!empty($email_tpl)) {
            $html_replacements = [];
            foreach ($replacements as $key => $val) {
                $html_replacements[$key] = htmlspecialchars($val);
            }
            $email_body = strtr($email_tpl, $html_replacements);
            $debug_log = [];
            send_resort_email($conn, $row['email'], $subject, $email_body, $debug_log);
        }
    }
}

/* REDIRECT */
header("Location: bookings.php");

exit;
?>