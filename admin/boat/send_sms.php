<?php

include "config.php";

/* JSON INPUT */
$data = json_decode(file_get_contents("php://input"), true);

$phones = $data['phones'] ?? [];
$message = trim($data['message'] ?? '');

if(empty($phones) || empty($message)){
    die("No phone or message");
}

/* BULKSMSBD */
$api_key = "4z7S4EpRSCfhzRCZaVht";

/* IMPORTANT */
$senderid = "88096XXXXXXX";
/*
PUT YOUR APPROVED SENDER ID HERE
*/

/* RESULTS */
$success = 0;
$failed = 0;

foreach($phones as $phone){

    /* CLEAN */
    $phone = preg_replace('/[^0-9]/', '', $phone);

    if(substr($phone,0,2) != '88'){
        $phone = '88'.$phone;
    }

    /* URL */
    $url = "http://bulksmsbd.net/api/smsapi";

    $postData = [
        'api_key' => $api_key,
        'type' => 'text',
        'number' => $phone,
        'senderid' => $senderid,
        'message' => $message
    ];

    /* CURL */
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);

    curl_setopt(
        $ch,
        CURLOPT_POSTFIELDS,
        http_build_query($postData)
    );

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);

    curl_close($ch);

    /* CHECK */
    if(
        strpos(strtolower($response), 'success') !== false
    ){
        $success++;
    }else{
        $failed++;
    }

}

/* RESULT */
echo "SMS Sent: $success | Failed: $failed";