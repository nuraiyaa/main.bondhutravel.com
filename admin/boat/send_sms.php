<?php

include "config.php";

/* JSON INPUT */
$data = json_decode(file_get_contents("php://input"), true);

$phones = $data['phones'] ?? [];
$message = trim($data['message'] ?? '');

if(empty($phones) || empty($message)){
    die("No phone or message provided");
}

/* RESULTS */
$success = 0;
$failed = 0;

foreach($phones as $phone){
    $res = send_sms_notification($phone, $message);
    if ($res !== false) {
        $success++;
    } else {
        $failed++;
    }
}

/* RESULT */
echo "SMS Sent: $success | Failed: $failed";