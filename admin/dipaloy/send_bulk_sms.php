<?php

include "config.php";
require_once __DIR__ . '/gateway_helper.php';

if(!isset($_SESSION['dipaloy_admin_id']) && !isset($_SESSION['admin_id'])){
    die("Unauthorized");
}

/* JSON */
$data = json_decode(
    file_get_contents("php://input"),
    true
);

$phones = $data['phones'] ?? [];

$message = trim($data['message'] ?? '');

if(empty($phones)){
    die("No phone selected");
}

if(empty($message)){
    die("Message empty");
}

$resort_name = defined('RESORT_NAME') ? RESORT_NAME : 'Dipaloy Resort Saintmartin';
$message = str_replace('{resort_name}', $resort_name, $message);

/* API SETTINGS FROM SYSTEM CONFIGURATION */
$api_key = get_system_setting($conn, 'sms_api_key', '4z7S4EpRSCfhzRCZaVht');
$senderid = get_system_setting($conn, 'sms_sender_id', 'Bondhu');
$url = get_system_setting($conn, 'sms_api_url', 'http://bulksmsbd.net/api/smsapi');

$success = 0;
$failed = 0;

foreach($phones as $phone){

    /* CLEAN */
    $phone = preg_replace(
        '/[^0-9]/',
        '',
        $phone
    );

    if(substr($phone,0,2) != '88'){
        $phone = '88'.$phone;
    }

    /* DATA */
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

    curl_setopt(
        $ch,
        CURLOPT_RETURNTRANSFER,
        true
    );

    curl_setopt(
        $ch,
        CURLOPT_SSL_VERIFYPEER,
        false
    );

    $response = curl_exec($ch);

    curl_close($ch);

    /* CHECK */
    if(
        stripos($response, 'success') !== false
    ){
        $success++;
    }else{
        $failed++;
    }

}

/* RESULT */
echo json_encode([

    'success' => $success,
    'failed' => $failed

]);