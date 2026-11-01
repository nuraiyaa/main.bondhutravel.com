<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . '/config.php';

/**
 * Ensure system_settings table exists and default keys are populated
 */
function init_system_settings_table($conn) {
    static $initialized = false;
    if ($initialized) return;

    $table_sql = "CREATE TABLE IF NOT EXISTS system_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($table_sql);

    // Default configuration values
    $defaults = [
        'sms_enabled'                  => '1',
        'sms_provider'                 => 'bulksmsbd',
        'sms_api_key'                  => '4z7S4EpRSCfhzRCZaVht',
        'sms_sender_id'                => 'Bondhu',
        'sms_api_url'                  => 'http://bulksmsbd.net/api/smsapi',
        'sms_template_confirmed'       => "Dear {customer_name},\n\nYour booking from Beach Bindu Eco Resort #{booking_id} is confirmed!\nResort: {resort_name}\nDates: {checkin} to {checkout}\nTotal: Tk {total}\nAdvance: Tk {advance}\nDue: Tk {due}\n\nBondhu Travel Hotline: 01608-011776",
        'sms_template_partial_payment' => "Dear {customer_name},\n\nPartial payment received for booking #{booking_id} from {resort_name}.\nPayment: Tk {paid_amount}\nTotal Paid: Tk {advance}\nRemaining Due: Tk {due}\n\nBondhu Travel Hotline: 01608-011776",
        'sms_template_full_payment'    => "Dear {customer_name},\n\nFull payment received for booking #{booking_id} from {resort_name}.\nTotal Paid: Tk {total}\nRemaining Due: Tk 0\n\nBondhu Travel Hotline: 01608-011776",
        'sms_template_refund'          => "Dear {customer_name},\n\nRefund processed for booking #{booking_id} from {resort_name}.\nRefund Amount: Tk {refund_amount}\nStatus: Refunded\n\nBondhu Travel Hotline: 01608-011776",
        'smtp_enabled'                 => '0',
        'smtp_host'                    => 'mail.bondhutravel.com',
        'smtp_port'                    => '465',
        'smtp_encryption'              => 'ssl',
        'smtp_username'                => 'booking@bondhutravel.com',
        'smtp_password'                => '',
        'smtp_from_email'              => 'booking@bondhutravel.com',
        'smtp_from_name'               => 'Bondhu Travel',
        'smtp_admin_email'             => 'admin@bondhutravel.com',
        'smtp_subject_confirmed'       => 'Your Resort Reservation Confirmation #{booking_id} - Bondhu Travel',
        'smtp_template_confirmed'      => "<div style='font-family:sans-serif;max-width:600px;margin:auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;'>\n<h2 style='color:#0f172a;'>Reservation Confirmed!</h2>\n<p>Dear <strong>{customer_name}</strong>,</p>\n<p>Thank you for choosing Bondhu Travel. Your reservation at <strong>{resort_name}</strong> has been successfully confirmed.</p>\n<table style='width:100%;border-collapse:collapse;margin:20px 0;'>\n<tr><td style='padding:8px 0;color:#64748b;'>Booking ID:</td><td style='font-weight:700;'>#{booking_id}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Check-in:</td><td style='font-weight:700;'>{checkin}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Check-out:</td><td style='font-weight:700;'>{checkout}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Total Bill:</td><td style='font-weight:700;'>Tk {total}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Advance Paid:</td><td style='font-weight:700;color:#16a34a;'>Tk {advance}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Due Balance:</td><td style='font-weight:700;color:#dc2626;'>Tk {due}</td></tr>\n</table>\n<p style='color:#64748b;font-size:13px;'>If you have any questions or require modifications, please contact our support at 01608-011776.</p>\n<p style='margin-top:24px;font-size:12px;color:#94a3b8;'>Bondhu Travel &bull; Saint Martin Island Resorts</p>\n</div>"
    ];

    $check = $conn->query("SELECT setting_key, setting_value FROM system_settings");
    $existing = [];
    if ($check) {
        while ($row = $check->fetch_assoc()) {
            $existing[$row['setting_key']] = $row['setting_value'];
        }
    }

    // Auto-migrate old default confirmed template if untouched
    if (isset($existing['sms_template_confirmed']) && stripos($existing['sms_template_confirmed'], 'Your resort booking #{booking_id} is confirmed') !== false) {
        $stmt = $conn->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'sms_template_confirmed'");
        if ($stmt) {
            $stmt->bind_param("s", $defaults['sms_template_confirmed']);
            $stmt->execute();
            $stmt->close();
        }
    }

    foreach ($defaults as $k => $v) {
        if (!isset($existing[$k])) {
            $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_key = setting_key");
            if ($stmt) {
                $stmt->bind_param("ss", $k, $v);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    $initialized = true;
}

/**
 * Get setting value with fallback
 */
function get_system_setting($conn, $key, $default = '') {
    static $cache = [];
    init_system_settings_table($conn);

    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $safe_key = $conn->real_escape_string($key);
    $res = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = '$safe_key' LIMIT 1");
    if ($res && ($row = $res->fetch_assoc())) {
        $cache[$key] = $row['setting_value'];
        return $row['setting_value'];
    }

    return $default;
}

/**
 * Save or update single setting
 */
function set_system_setting($conn, $key, $value) {
    init_system_settings_table($conn);
    $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    if ($stmt) {
        $stmt->bind_param("sss", $key, $value, $value);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
    return false;
}

/**
 * Query BulkSMSBD live account balance in BDT
 */
function check_bulksmsbd_balance($api_key) {
    if (empty($api_key)) {
        return ['success' => false, 'message' => 'API Key is empty'];
    }

    $url = "http://bulksmsbd.net/api/getBalanceApi?api_key=" . urlencode($api_key);
    $res = false;

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $res = curl_exec($ch);
        curl_close($ch);
    } else {
        $res = @file_get_contents($url);
    }

    if (!$res) {
        return ['success' => false, 'message' => 'Failed to connect to BulkSMSBD server.'];
    }

    $json = json_decode($res, true);
    if (is_array($json)) {
        if (isset($json['balance'])) {
            return ['success' => true, 'balance' => $json['balance'], 'raw' => $res];
        } elseif (isset($json['error'])) {
            return ['success' => false, 'message' => $json['error'], 'raw' => $res];
        }
    }

    return ['success' => true, 'balance' => strip_tags($res), 'raw' => $res];
}

/**
 * Send SMS using active system configuration
 */
function send_resort_sms($conn, $phone, $message) {
    init_system_settings_table($conn);

    $enabled = get_system_setting($conn, 'sms_enabled', '1');
    if ($enabled !== '1') {
        return ['success' => false, 'message' => 'SMS sending is disabled in settings.'];
    }

    $phone_clean = preg_replace('/[^0-9]/', '', $phone);
    if (empty($phone_clean)) {
        return ['success' => false, 'message' => 'Please provide a valid phone number.'];
    }

    // Format to standard 13-digit Bangladeshi format: 8801XXXXXXXXX
    if (substr($phone_clean, 0, 4) === '8801' && strlen($phone_clean) === 13) {
        // already in 8801XXXXXXXXX format
    } elseif (substr($phone_clean, 0, 2) === '01' && strlen($phone_clean) === 11) {
        $phone_clean = '88' . $phone_clean;
    } elseif (substr($phone_clean, 0, 1) === '1' && strlen($phone_clean) === 10) {
        $phone_clean = '880' . $phone_clean;
    } elseif (substr($phone_clean, 0, 3) === '881' && strlen($phone_clean) === 12) {
        $phone_clean = '880' . substr($phone_clean, 2);
    } elseif (substr($phone_clean, 0, 2) !== '88') {
        $phone_clean = '88' . $phone_clean;
    }

    $api_key = get_system_setting($conn, 'sms_api_key', '4z7S4EpRSCfhzRCZaVht');
    $senderid = get_system_setting($conn, 'sms_sender_id', 'Bondhu');
    $api_url = get_system_setting($conn, 'sms_api_url', 'http://bulksmsbd.net/api/smsapi');

    $postData = [
        'api_key'  => $api_key,
        'type'     => 'text',
        'number'   => $phone_clean,
        'senderid' => $senderid,
        'message'  => $message
    ];

    $response = false;
    $curl_err = '';

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $response = curl_exec($ch);
        $curl_err = curl_error($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query($postData),
                'timeout' => 15
            ]
        ]);
        $response = @file_get_contents($api_url, false, $context);
    }

    if ($response === false) {
        return ['success' => false, 'message' => 'Failed to connect to SMS Gateway' . ($curl_err ? ': ' . $curl_err : '.')];
    }

    $json = json_decode($response, true);
    $is_success = false;
    $err_msg = '';

    if (is_array($json)) {
        $code = isset($json['response_code']) ? (int)$json['response_code'] : 0;
        if ($code === 202) {
            $is_success = true;
        } else {
            $err_msg = !empty($json['error_message']) ? $json['error_message'] : (!empty($json['message']) ? $json['message'] : 'Gateway returned code ' . $code);
        }
    } elseif (is_string($response)) {
        if (stripos($response, '"response_code":202') !== false || stripos($response, '"response_code": 202') !== false) {
            $is_success = true;
        } else {
            $err_msg = strip_tags($response);
        }
    }

    return [
        'success'  => $is_success,
        'message'  => $is_success ? 'SMS submitted successfully.' : ($err_msg ?: 'Failed to deliver SMS.'),
        'response' => $response,
        'raw'      => $json ?: $response
    ];
}

/**
 * Lightweight, native socket SMTP client (RFC 2821 / RFC 821 compliant)
 * Does NOT require external Composer packages.
 */
function send_smtp_socket_mail($host, $port, $encryption, $username, $password, $from_email, $from_name, $to_email, $subject, $html_body, &$log_messages = []) {
    $log_messages = [];
    $log = function($msg) use (&$log_messages) {
        $log_messages[] = date('H:i:s') . ' ' . $msg;
    };

    $timeout = 15;
    $errno = 0;
    $errstr = '';

    $target_host = $host;
    if ($encryption === 'ssl') {
        $target_host = 'ssl://' . $host;
    }

    $log("Connecting to {$target_host}:{$port} (timeout: {$timeout}s)...");
    $socket = @fsockopen($target_host, $port, $errno, $errstr, $timeout);

    if (!$socket) {
        $log("Connection failed: [{$errno}] {$errstr}");
        // Fallback to PHP native mail() if available
        $log("Attempting fallback to PHP native mail() function...");
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$from_name} <{$from_email}>\r\n";
        $headers .= "Reply-To: {$from_email}\r\n";
        $fallback_res = @mail($to_email, $subject, $html_body, $headers);
        if ($fallback_res) {
            $log("Email delivered successfully via server sendmail / native mail fallback.");
            return true;
        }
        $log("Native mail fallback also failed.");
        return false;
    }

    stream_set_timeout($socket, $timeout);

    $read_response = function() use ($socket, &$log) {
        $data = '';
        while ($line = fgets($socket, 512)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        $log("SERVER: " . trim($data));
        return $data;
    };

    $send_cmd = function($cmd) use ($socket, &$log) {
        $log("CLIENT: " . (stripos($cmd, 'AUTH') === false && stripos($cmd, base64_encode('')) === false ? $cmd : '[CREDENTIALS]'));
        fputs($socket, $cmd . "\r\n");
    };

    $initial = $read_response();
    if (substr($initial, 0, 3) !== '220') {
        $log("Unexpected greeting from server.");
        fclose($socket);
        return false;
    }

    $client_host = !empty($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'localhost';
    $send_cmd("EHLO {$client_host}");
    $ehlo = $read_response();

    // STARTTLS if TLS chosen
    if ($encryption === 'tls') {
        $send_cmd("STARTTLS");
        $tls_res = $read_response();
        if (substr($tls_res, 0, 3) === '220') {
            $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
            }
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            }
            if (@stream_socket_enable_crypto($socket, true, $crypto)) {
                $log("TLS encryption handshake successful.");
                $send_cmd("EHLO {$client_host}");
                $read_response();
            } else {
                $log("TLS crypto negotiation failed.");
                fclose($socket);
                return false;
            }
        }
    }

    // AUTH LOGIN if credentials given
    if (!empty($username) && !empty($password)) {
        $send_cmd("AUTH LOGIN");
        $auth_res = $read_response();
        if (substr($auth_res, 0, 3) === '334') {
            $send_cmd(base64_encode($username));
            $user_res = $read_response();
            if (substr($user_res, 0, 3) === '334') {
                $send_cmd(base64_encode($password));
                $pass_res = $read_response();
                if (substr($pass_res, 0, 3) !== '235') {
                    $log("SMTP Authentication failed for user '{$username}'.");
                    $send_cmd("QUIT");
                    fclose($socket);
                    return false;
                }
                $log("SMTP Authentication succeeded (235 OK).");
            } else {
                $log("Unexpected username challenge response.");
                fclose($socket);
                return false;
            }
        }
    }

    // MAIL FROM
    $send_cmd("MAIL FROM: <{$from_email}>");
    $mf_res = $read_response();
    if (substr($mf_res, 0, 3) !== '250') {
        $log("MAIL FROM rejected by server.");
        fclose($socket);
        return false;
    }

    // RCPT TO
    $send_cmd("RCPT TO: <{$to_email}>");
    $rcpt_res = $read_response();
    if (substr($rcpt_res, 0, 3) !== '250') {
        $log("RCPT TO rejected for '{$to_email}'.");
        fclose($socket);
        return false;
    }

    // DATA
    $send_cmd("DATA");
    $data_res = $read_response();
    if (substr($data_res, 0, 3) !== '354') {
        $log("DATA command not accepted.");
        fclose($socket);
        return false;
    }

    // Build MIME payload
    $mime_boundary = "==Multipart_Boundary_x" . md5(time()) . "x";
    $headers  = "From: =?UTF-8?B?" . base64_encode($from_name) . "?= <{$from_email}>\r\n";
    $headers .= "To: <{$to_email}>\r\n";
    $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $headers .= "Date: " . date('r') . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Content-Transfer-Encoding: 8bit\r\n";
    $headers .= "X-Mailer: BondhuTravel-ResortAdmin/1.0\r\n";

    $payload = $headers . "\r\n" . $html_body . "\r\n.";
    fputs($socket, $payload . "\r\n");

    $complete_res = $read_response();
    $send_cmd("QUIT");
    fclose($socket);

    if (substr($complete_res, 0, 3) === '250') {
        $log("Email message accepted for delivery (250 OK).");
        return true;
    }

    $log("Server did not confirm message transmission.");
    return false;
}

/**
 * High-level Send Email function reading active settings
 */
function send_resort_email($conn, $to_email, $subject, $html_body, &$debug_log = null) {
    init_system_settings_table($conn);

    $enabled = get_system_setting($conn, 'smtp_enabled', '0');
    if ($enabled !== '1') {
        if ($debug_log !== null) $debug_log = ["Email notifications are currently disabled in settings."];
        return false;
    }

    $host       = get_system_setting($conn, 'smtp_host', 'mail.bondhutravel.com');
    $port       = (int)get_system_setting($conn, 'smtp_port', '465');
    $encryption = get_system_setting($conn, 'smtp_encryption', 'ssl');
    $username   = get_system_setting($conn, 'smtp_username', '');
    $password   = get_system_setting($conn, 'smtp_password', '');
    $from_email = get_system_setting($conn, 'smtp_from_email', 'booking@bondhutravel.com');
    $from_name  = get_system_setting($conn, 'smtp_from_name', 'Bondhu Travel');

    $logs = [];
    $result = send_smtp_socket_mail($host, $port, $encryption, $username, $password, $from_email, $from_name, $to_email, $subject, $html_body, $logs);
    if ($debug_log !== null) {
        $debug_log = $logs;
    }
    return $result;
}

/**
 * Resolves resort name from a booking record
 */
function get_resort_name_for_booking($conn, $booking_row) {
    if (!empty($booking_row['resort_id'])) {
        $r_id = (int)$booking_row['resort_id'];
        $res = $conn->query("SELECT name FROM resorts WHERE id = $r_id LIMIT 1");
        if ($res && ($r = $res->fetch_assoc()) && !empty($r['name'])) {
            return $r['name'];
        }
    }

    if (!empty($booking_row['id'])) {
        $b_id = (int)$booking_row['id'];
        $res = $conn->query("
            SELECT rst.name 
            FROM resort_booking_rooms rbr 
            JOIN rooms rm ON rbr.room_id = rm.id 
            JOIN resorts rst ON rm.resort_id = rst.id 
            WHERE rbr.booking_id = $b_id 
            LIMIT 1
        ");
        if ($res && ($r = $res->fetch_assoc()) && !empty($r['name'])) {
            return $r['name'];
        }
    }

    return 'Beach Bindu Eco Resort';
}

/**
 * Format and dispatch an SMS for booking lifecycle events (confirmation, partial/full payment, refund)
 */
function send_booking_lifecycle_sms($conn, $template_key, $booking_row, $extra = []) {
    init_system_settings_table($conn);

    if (empty($booking_row['phone'])) {
        return ['success' => false, 'message' => 'Guest phone number is missing.'];
    }

    $template = get_system_setting($conn, $template_key);
    if (empty($template)) {
        $fallbacks = [
            'sms_template_confirmed'       => "Dear {customer_name},\n\nYour booking from Beach Bindu Eco Resort #{booking_id} is confirmed!\nResort: {resort_name}\nDates: {checkin} to {checkout}\nTotal: Tk {total}\nAdvance: Tk {advance}\nDue: Tk {due}\n\nBondhu Travel Hotline: 01608-011776",
            'sms_template_partial_payment' => "Dear {customer_name},\n\nPartial payment received for booking #{booking_id} from {resort_name}.\nPayment: Tk {paid_amount}\nTotal Paid: Tk {advance}\nRemaining Due: Tk {due}\n\nBondhu Travel Hotline: 01608-011776",
            'sms_template_full_payment'    => "Dear {customer_name},\n\nFull payment received for booking #{booking_id} from {resort_name}.\nTotal Paid: Tk {total}\nRemaining Due: Tk 0\n\nBondhu Travel Hotline: 01608-011776",
            'sms_template_refund'          => "Dear {customer_name},\n\nRefund processed for booking #{booking_id} from {resort_name}.\nRefund Amount: Tk {refund_amount}\nStatus: Refunded\n\nBondhu Travel Hotline: 01608-011776"
        ];
        $template = $fallbacks[$template_key] ?? '';
    }

    if (empty($template)) {
        return ['success' => false, 'message' => "Template {$template_key} not configured."];
    }

    $name = !empty($booking_row['name']) ? $booking_row['name'] : 'Guest';
    $booking_id_label = !empty($booking_row['booking_id']) ? $booking_row['booking_id'] : ($booking_row['id'] ?? '');
    $resort_name = get_resort_name_for_booking($conn, $booking_row);

    $checkin_fmt = !empty($booking_row['checkin']) ? date('d M, Y', strtotime($booking_row['checkin'])) : '';
    $checkout_fmt = !empty($booking_row['checkout']) ? date('d M, Y', strtotime($booking_row['checkout'])) : '';

    $total = isset($extra['total']) ? $extra['total'] : ($booking_row['total'] ?? 0);
    $advance = isset($extra['advance']) ? $extra['advance'] : ($booking_row['advance'] ?? 0);
    $due = isset($extra['due']) ? $extra['due'] : ($booking_row['due'] ?? 0);
    $paid_amount = isset($extra['paid_amount']) ? $extra['paid_amount'] : ($booking_row['paid_amount'] ?? 0);
    $refund_amount = isset($extra['refund_amount']) ? $extra['refund_amount'] : ($booking_row['refund_amount'] ?? 0);

    $replacements = [
        '{customer_name}' => $name,
        '{booking_id}'    => $booking_id_label,
        '{resort_name}'   => $resort_name,
        '{checkin}'       => $checkin_fmt,
        '{checkout}'      => $checkout_fmt,
        '{total}'         => is_numeric($total) ? number_format((float)$total) : $total,
        '{advance}'       => is_numeric($advance) ? number_format((float)$advance) : $advance,
        '{due}'           => is_numeric($due) ? number_format((float)$due) : $due,
        '{paid_amount}'   => is_numeric($paid_amount) ? number_format((float)$paid_amount) : $paid_amount,
        '{refund_amount}' => is_numeric($refund_amount) ? number_format((float)$refund_amount) : $refund_amount,
    ];

    $sms_body = strtr($template, $replacements);
    return send_resort_sms($conn, $booking_row['phone'], $sms_body);
}
