<?php
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

/* POST DATA */
$booking_target = $conn->real_escape_string(trim($_POST['booking_id'] ?? $_POST['group_id'] ?? ''));
$advance        = (float)($_POST['advance'] ?? 0);
$discount       = (float)($_POST['discount'] ?? 0);
$payment_method = $conn->real_escape_string(trim($_POST['payment_method'] ?? ''));
$note           = $conn->real_escape_string(trim($_POST['note'] ?? ''));

/* CURRENT ADMIN */
$confirmed_by = $conn->real_escape_string($_SESSION['admin_name'] ?? $_SESSION['admin']);

if (empty($booking_target)) {
    die("Invalid Booking Target");
}

/* GET BOOKING ROWS */
$res = $conn->query("SELECT * FROM boat_bookings WHERE booking_group_id='$booking_target' OR id='$booking_target'");
$rows = [];
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
}

if (empty($rows)) {
    die("Booking not found");
}

$first_row = $rows[0];
$phone = trim($first_row['phone']);
$name  = $first_row['name'];

$grand_total = 0;
foreach ($rows as $r) {
    $grand_total += (float)$r['total'];
}

$rem_advance = $advance;
$rem_discount = $discount;

foreach ($rows as $r) {
    $r_id = $r['id'];
    $r_total = (float)$r['total'];

    $r_adv = min($rem_advance, $r_total);
    $rem_advance -= $r_adv;

    $r_disc = min($rem_discount, max(0, $r_total - $r_adv));
    $rem_discount -= $r_disc;

    $r_due = max(0, $r_total - $r_adv - $r_disc);

    $conn->query("
        UPDATE boat_bookings
        SET
            status         = 'Confirmed',
            advance        = '$r_adv',
            discount       = '$r_disc',
            due            = '$r_due',
            payment_method = '$payment_method',
            confirmed_by   = '$confirmed_by',
            note           = '$note'
        WHERE id = '$r_id'
    ");
}

/* SMS MESSAGE */
$overall_due = max(0, $grand_total - $advance - $discount);
$room_count_desc = count($rows) > 1 ? count($rows) . " rooms" : "1 room";

$sms_message = "Dear $name,\n\nYour houseboat booking ($room_count_desc) has been confirmed.\n\nTotal: $grand_total Tk\nAdvance: $advance Tk\nDue: $overall_due Tk\n\n-Bondhu Travel";

send_sms_notification($phone, $sms_message);

header("Location: bookings.php?confirm_success=1");
exit;
?>
