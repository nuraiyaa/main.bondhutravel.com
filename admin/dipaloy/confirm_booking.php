<?php

include "config.php";
require_once __DIR__ . '/gateway_helper.php';

if(!isset($_SESSION['dipaloy_admin_id']) && !isset($_SESSION['admin_id'])){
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
confirmed_by='$admin_email',
resort_id=2
WHERE id='$id'
");

/* CUSTOMER DETAILS & REPLACEMENTS */
$name = $row['name'] ?? 'Guest';
$total = $row['total'] ?? 0;
$checkin = !empty($row['checkin']) ? date('d M, Y', strtotime($row['checkin'])) : '';
$checkout = !empty($row['checkout']) ? date('d M, Y', strtotime($row['checkout'])) : '';

$resort_id = defined('RESORT_ID') ? RESORT_ID : 2;
$row['resort_id'] = $resort_id;

$resort_name = defined('RESORT_NAME') ? RESORT_NAME : 'Dipaloy Resort Saintmartin';

$booking_code = !empty($row['booking_id']) ? $row['booking_id'] : $id;
$replacements = [
    '{customer_name}' => $name,
    '{booking_id}'    => $booking_code,
    '{resort_name}'   => $resort_name,
    '{checkin}'       => $checkin,
    '{checkout}'      => $checkout,
    '{total}'         => is_numeric($total) ? number_format((float)$total) : $total,
    '{advance}'       => is_numeric($advance) ? number_format((float)$advance) : $advance,
    '{due}'           => is_numeric($due) ? number_format((float)$due) : $due
];

/* 1. SEND DYNAMIC SMS VIA GATEWAY HELPER */
$row['advance'] = $advance;
$row['due'] = $due;
$row['total'] = $total;
send_booking_lifecycle_sms($conn, 'sms_template_confirmed', $row, [
    'advance' => $advance,
    'due'     => $due,
    'total'   => $total
]);

/* 2. SEND CONFIRMATION EMAIL VIA SMTP (IF AVAILABLE & EMAIL GIVEN) */
if (!empty($row['email'])) {
    $smtp_enabled = get_system_setting($conn, 'smtp_enabled', '0', $resort_id);
    if ($smtp_enabled === '1') {
        $subject_tpl = get_system_setting($conn, 'smtp_subject_confirmed', 'Your {resort_name} Reservation Confirmation #{booking_id} - Bondhu Travel', $resort_id);
        $subject = strtr($subject_tpl, $replacements);

        $email_tpl = get_system_setting($conn, 'smtp_template_confirmed', '', $resort_id);
        if (!empty($email_tpl)) {
            $html_replacements = [];
            foreach ($replacements as $key => $val) {
                $html_replacements[$key] = htmlspecialchars($val);
            }
            $email_body = strtr($email_tpl, $html_replacements);
            $debug_log = [];
            send_resort_email($conn, $row['email'], $subject, $email_body, $debug_log, $resort_id);
        }
    }
}

/* REDIRECT */
header("Location: bookings.php");

exit;
?>