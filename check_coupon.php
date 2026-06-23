<?php
header('Content-Type: application/json');
include 'config/config.php';

$code = isset($_GET['code']) ? strtoupper(trim($mysqli->real_escape_string($_GET['code']))) : '';
$amount = isset($_GET['amount']) ? (float)$_GET['amount'] : 0.00;

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a coupon code.']);
    exit();
}

$res = $mysqli->query("SELECT * FROM coupons WHERE code = '$code' AND status = 1 LIMIT 1");

if ($res && $res->num_rows > 0) {
    $coupon = $res->fetch_assoc();
    
    if ($amount < (float)$coupon['min_amount']) {
        echo json_encode([
            'success' => false,
            'message' => 'Minimum booking amount to apply this coupon is BDT ' . number_format($coupon['min_amount'])
        ]);
        exit();
    }
    
    echo json_encode([
        'success' => true,
        'code' => $coupon['code'],
        'type' => $coupon['type'],
        'value' => (float)$coupon['value']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon code.']);
}
?>
