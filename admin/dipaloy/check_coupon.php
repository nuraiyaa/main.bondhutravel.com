<?php
include 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['dipaloy_admin_id']) && !isset($_SESSION['admin_id'])) {
    echo json_encode(['valid' => false, 'message' => 'Unauthorized']);
    exit();
}

$code = strtoupper(trim($_GET['code'] ?? ''));
$subtotal = (float)($_GET['subtotal'] ?? 0);

if (empty($code)) {
    echo json_encode(['valid' => false, 'message' => 'Please enter a coupon code.']);
    exit();
}

try {
    $tableCheck = $conn->query("SHOW TABLES LIKE 'coupons'");
    if (!$tableCheck || $tableCheck->num_rows == 0) {
        echo json_encode(['valid' => false, 'message' => 'Coupon system is not installed.']);
        exit();
    }

    $codeEsc = $conn->real_escape_string($code);
    $query = $conn->query("SELECT * FROM coupons WHERE code = '$codeEsc' AND status = 1 LIMIT 1");
    if ($query && $query->num_rows > 0) {
        $coupon = $query->fetch_assoc();
        $minAmount = (float)$coupon['min_amount'];
        $val = (float)$coupon['value'];
        $type = $coupon['type'];

        if ($subtotal < $minAmount) {
            echo json_encode([
                'valid' => false,
                'message' => 'Coupon requires a minimum booking amount of ৳' . number_format($minAmount)
            ]);
            exit();
        }

        $discount = 0;
        if ($type === 'percentage') {
            $discount = round(($subtotal * $val) / 100, 2);
        } else {
            $discount = min($subtotal, $val);
        }

        echo json_encode([
            'valid' => true,
            'code' => $coupon['code'],
            'type' => $type,
            'value' => $val,
            'discount' => $discount,
            'message' => 'Coupon applied successfully! (৳' . number_format($discount) . ' off)'
        ]);
        exit();
    } else {
        echo json_encode(['valid' => false, 'message' => 'Invalid or expired coupon code.']);
        exit();
    }
} catch (Throwable $t) {
    echo json_encode(['valid' => false, 'message' => 'Error verifying coupon: ' . $t->getMessage()]);
    exit();
}
