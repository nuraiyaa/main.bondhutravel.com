<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . '/../../config/config.php';

if (!function_exists('send_sms_notification')) {
    function send_sms_notification($phone, $message) {
        $phone_clean = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone_clean, 0, 1) == '0') {
            $phone_clean = '88' . $phone_clean;
        }
        if (substr($phone_clean, 0, 2) != '88') {
            $phone_clean = '88' . $phone_clean;
        }

        $api_key  = "4z7S4EpRSCfhzRCZaVht";
        $senderid = "";
        $url  = "http://bulksmsbd.net/api/smsapi?api_key=" . $api_key . "&type=text&number=" . $phone_clean . "&senderid=" . $senderid . "&message=" . urlencode($message);

        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $res = curl_exec($ch);
            curl_close($ch);
            if ($res !== false && !empty($res)) return $res;
        }

        return @file_get_contents($url);
    }
}
?>