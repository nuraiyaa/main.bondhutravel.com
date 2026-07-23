<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . '/../../config/config.php';

/* =========================================================================
   BULKSMSBD CONFIGURATION
   Set your SMS Gateway API Key and Approved Sender ID / Masking ID here.
   ========================================================================= */
if (!defined('SMS_API_KEY')) {
    define('SMS_API_KEY', '4z7S4EpRSCfhzRCZaVht');
}

if (!defined('SMS_SENDER_ID')) {
    define('SMS_SENDER_ID', ''); // E.g. '8809612345678' or approved Sender Name
}

if (!function_exists('send_sms_notification')) {
    function send_sms_notification($phone, $message) {
        $phone_clean = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone_clean, 0, 1) == '0') {
            $phone_clean = '88' . $phone_clean;
        }
        if (substr($phone_clean, 0, 2) != '88') {
            $phone_clean = '88' . $phone_clean;
        }

        $api_key  = SMS_API_KEY;
        $senderid = SMS_SENDER_ID;
        
        $url  = "http://bulksmsbd.net/api/smsapi?api_key=" . urlencode($api_key) . "&type=text&number=" . urlencode($phone_clean) . "&senderid=" . urlencode($senderid) . "&message=" . urlencode($message);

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