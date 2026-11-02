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
    if ($initialized || !$conn) return;

    $table_sql = "CREATE TABLE IF NOT EXISTS system_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    @$conn->query($table_sql);

    // Default configuration values with dynamic {resort_name} placeholders
    $defaults = [
        'sms_enabled'                  => '1',
        'sms_provider'                 => 'bulksmsbd',
        'sms_api_key'                  => '4z7S4EpRSCfhzRCZaVht',
        'sms_sender_id'                => 'Bondhu',
        'sms_api_url'                  => 'http://bulksmsbd.net/api/smsapi',
        'sms_template_confirmed'       => "Dear {customer_name},\n\nYour booking from {resort_name} #{booking_id} is confirmed!\nResort: {resort_name}\nDates: {checkin} to {checkout}\nTotal: Tk {total}\nAdvance: Tk {advance}\nDue: Tk {due}\n\nBondhu Travel Hotline: 01608-011776",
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
        'smtp_from_name'               => '{resort_name}',
        'smtp_admin_email'             => 'admin@bondhutravel.com',
        'smtp_subject_confirmed'       => 'Your {resort_name} Reservation Confirmation #{booking_id} - Bondhu Travel',
        'smtp_template_confirmed'      => "<div style='font-family:sans-serif;max-width:600px;margin:auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;'>\n<h2 style='color:#0f172a;'>Reservation Confirmed!</h2>\n<p>Dear <strong>{customer_name}</strong>,</p>\n<p>Thank you for choosing Bondhu Travel. Your reservation at <strong>{resort_name}</strong> has been successfully confirmed.</p>\n<table style='width:100%;border-collapse:collapse;margin:20px 0;'>\n<tr><td style='padding:8px 0;color:#64748b;'>Booking ID:</td><td style='font-weight:700;'>#{booking_id}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Resort:</td><td style='font-weight:700;'>{resort_name}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Check-in:</td><td style='font-weight:700;'>{checkin}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Check-out:</td><td style='font-weight:700;'>{checkout}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Total Bill:</td><td style='font-weight:700;'>Tk {total}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Advance Paid:</td><td style='font-weight:700;color:#16a34a;'>Tk {advance}</td></tr>\n<tr><td style='padding:8px 0;color:#64748b;'>Due Balance:</td><td style='font-weight:700;color:#dc2626;'>Tk {due}</td></tr>\n</table>\n<p style='color:#64748b;font-size:13px;'>If you have any questions or require modifications, please contact our support at 01608-011776.</p>\n<p style='margin-top:24px;font-size:12px;color:#94a3b8;'>{resort_name} &bull; Saint Martin Island Resorts</p>\n</div>"
    ];

    // Self-healing: automatically convert any legacy hardcoded 'Beach Bindu Eco Resort' in templates to '{resort_name}'
    @$conn->query("
        UPDATE system_settings 
        SET setting_value = REPLACE(setting_value, 'Beach Bindu Eco Resort', '{resort_name}')
        WHERE setting_key NOT LIKE '%_1'
    ");
    @$conn->query("
        UPDATE system_settings 
        SET setting_value = REPLACE(setting_value, 'Beach Bindu Resort', '{resort_name}')
        WHERE setting_key NOT LIKE '%_1'
    ");
    @$conn->query("
        UPDATE system_settings 
        SET setting_value = REPLACE(setting_value, 'Your resort booking #{booking_id} is confirmed', 'Your booking from {resort_name} #{booking_id} is confirmed')
        WHERE setting_value LIKE '%Your resort booking #{booking_id} is confirmed%'
    ");
    @$conn->query("
        UPDATE system_settings 
        SET setting_value = REPLACE(setting_value, '{resort_name} Reservation Confirmation', 'Your {resort_name} Reservation Confirmation')
        WHERE setting_key LIKE 'smtp_subject_confirmed%'
    ");

    $check = @$conn->query("SELECT setting_key, setting_value FROM system_settings");
    $existing = [];
    if ($check) {
        while ($row = $check->fetch_assoc()) {
            $existing[$row['setting_key']] = $row['setting_value'];
        }
    }

    foreach ($defaults as $k => $v) {
        if (!isset($existing[$k])) {
            $stmt = @$conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_key = setting_key");
            if ($stmt) {
                $stmt->bind_param("ss", $k, $v);
                @$stmt->execute();
                $stmt->close();
            }
        }
    }

    $initialized = true;
}

/**
 * Get setting value with resort-awareness and fallback
 */
function get_system_setting($conn, $key, $default = '', $resort_id = null) {
    if (!isset($GLOBALS['__system_settings_cache'])) {
        $GLOBALS['__system_settings_cache'] = [];
    }
    init_system_settings_table($conn);

    if ($resort_id === null && defined('RESORT_ID')) {
        $resort_id = RESORT_ID;
    }

    $cache_key = $key . ($resort_id ? '_' . $resort_id : '');
    if (isset($GLOBALS['__system_settings_cache'][$cache_key])) {
        return $GLOBALS['__system_settings_cache'][$cache_key];
    }

    // 1. Try resort-specific key first if resort_id is present
    if (!empty($resort_id)) {
        $resort_key = $conn->real_escape_string($key . '_' . $resort_id);
        $res = @$conn->query("SELECT setting_value FROM system_settings WHERE setting_key = '$resort_key' LIMIT 1");
        if ($res && ($row = $res->fetch_assoc()) && $row['setting_value'] !== null && $row['setting_value'] !== '') {
            $GLOBALS['__system_settings_cache'][$cache_key] = $row['setting_value'];
            return $row['setting_value'];
        }
    }

    // 2. Fall back to generic key
    $safe_key = $conn->real_escape_string($key);
    $res = @$conn->query("SELECT setting_value FROM system_settings WHERE setting_key = '$safe_key' LIMIT 1");
    if ($res && ($row = $res->fetch_assoc()) && $row['setting_value'] !== null && $row['setting_value'] !== '') {
        $GLOBALS['__system_settings_cache'][$cache_key] = $row['setting_value'];
        return $row['setting_value'];
    }

    return $default;
}

/**
 * Save or update single setting (resort-scoped when resort_id or constant is present)
 */
function set_system_setting($conn, $key, $value, $resort_id = null) {
    if (!isset($GLOBALS['__system_settings_cache'])) {
        $GLOBALS['__system_settings_cache'] = [];
    }
    init_system_settings_table($conn);

    if ($resort_id === null && defined('RESORT_ID')) {
        $resort_id = RESORT_ID;
    }

    // If resort_id is present, save resort-specific key
    if (!empty($resort_id)) {
        $target_key = $key . '_' . $resort_id;
        $GLOBALS['__system_settings_cache'][$target_key] = $value;
        $stmt = @$conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        if ($stmt) {
            $stmt->bind_param("sss", $target_key, $value, $value);
            @$stmt->execute();
            $stmt->close();
        }

        // If default/primary resort (id=1), also update base key
        if ((int)$resort_id === 1) {
            $GLOBALS['__system_settings_cache'][$key] = $value;
            $stmt2 = @$conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            if ($stmt2) {
                $stmt2->bind_param("sss", $key, $value, $value);
                @$stmt2->execute();
                $stmt2->close();
            }
        }
        return true;
    }

    $GLOBALS['__system_settings_cache'][$key] = $value;
    $stmt = @$conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    if ($stmt) {
        $stmt->bind_param("sss", $key, $value, $value);
        $res = @$stmt->execute();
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

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        return ['success' => false, 'message' => 'CURL Connection Error: ' . $curl_error];
    }

    $json = json_decode($response, true);
    if (isset($json['response_code']) && (int)$json['response_code'] === 200 && isset($json['balance'])) {
        return [
            'success' => true,
            'balance' => number_format((float)$json['balance'], 2) . ' BDT',
            'raw'     => $json
        ];
    }

    return [
        'success' => false,
        'message' => $json['error_message'] ?? ($response ?: 'Unable to fetch balance from BulkSMSBD API.')
    ];
}

/**
 * Formats any Bangladeshi phone number to the valid BulkSMSBD format (8801XXXXXXXXX)
 */
function format_bd_phone_number($phone_input) {
    $raw_numbers = preg_split('/[\s,]+/', trim($phone_input));
    $valid = [];
    foreach ($raw_numbers as $raw) {
        $d = preg_replace('/[^0-9]/', '', $raw);
        if (empty($d)) continue;
        if (strlen($d) === 11 && substr($d, 0, 2) === '01') {
            $valid[] = '88' . $d;
        } elseif (strlen($d) === 10 && substr($d, 0, 1) === '1') {
            $valid[] = '880' . $d;
        } elseif (strlen($d) === 13 && substr($d, 0, 4) === '8801') {
            $valid[] = $d;
        } elseif (strlen($d) >= 11) {
            $valid[] = (substr($d, 0, 2) === '88') ? $d : ('88' . $d);
        }
    }
    return !empty($valid) ? implode(',', array_unique($valid)) : preg_replace('/[^0-9]/', '', $phone_input);
}

/**
 * Low-level SMS transmission via BulkSMSBD
 */
function send_resort_sms($conn, $phone, $message, $resort_id = null) {
    init_system_settings_table($conn);

    $enabled = get_system_setting($conn, 'sms_enabled', '1', $resort_id);
    if ($enabled !== '1') {
        return ['success' => false, 'message' => 'SMS Gateway is disabled in settings.'];
    }

    $api_key   = get_system_setting($conn, 'sms_api_key', '', $resort_id);
    $sender_id = get_system_setting($conn, 'sms_sender_id', 'Bondhu', $resort_id);
    $api_url   = get_system_setting($conn, 'sms_api_url', 'http://bulksmsbd.net/api/smsapi', $resort_id);

    if (empty($api_key)) {
        return ['success' => false, 'message' => 'SMS API Key is missing.'];
    }

    // Format phone to 8801XXXXXXXXX required by BulkSMSBD
    $clean_phone = format_bd_phone_number($phone);
    if (empty($clean_phone)) {
        return ['success' => false, 'message' => 'Invalid recipient phone number.'];
    }

    $post_data = [
        'api_key'  => $api_key,
        'type'     => 'text',
        'number'   => $clean_phone,
        'senderid' => $sender_id,
        'message'  => $message
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        return ['success' => false, 'message' => 'SMS Gateway Connection Error: ' . $curl_error];
    }

    $json = json_decode($response, true);
    if (isset($json['response_code']) && (int)$json['response_code'] === 202) {
        return ['success' => true, 'message' => $json['success_message'] ?? 'SMS sent successfully', 'raw' => $json];
    }

    return [
        'success' => false,
        'message' => $json['error_message'] ?? ($response ?: 'Failed to dispatch SMS.'),
        'raw'     => $json
    ];
}

/**
 * Socket-based SMTP mail client with robust error reporting and STARTTLS support
 */
function send_smtp_socket_mail($host, $port, $encryption, $username, $password, $from_email, $from_name, $to_email, $subject, $html_body, &$log_messages = []) {
    $log_messages = [];
    $log = function($msg) use (&$log_messages) {
        $log_messages[] = "[" . date('H:i:s') . "] " . $msg;
    };

    $timeout = 20;
    $socket_target = ($encryption === 'ssl') ? "ssl://{$host}" : $host;

    $log("Connecting to {$socket_target}:{$port}...");
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        ]
    ]);

    $socket = @stream_socket_client("{$socket_target}:{$port}", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        $log("Connection failed: $errstr ($errno)");
        return false;
    }

    stream_set_timeout($socket, $timeout);

    $read = function() use ($socket, $log) {
        $response = "";
        while (!feof($socket)) {
            $line = fgets($socket, 515);
            if ($line === false) break;
            $response .= $line;
            if (substr($line, 3, 1) === ' ') break;
        }
        $log("SERVER: " . trim($response));
        return $response;
    };

    $write = function($cmd, $hide = false) use ($socket, $log) {
        $log("CLIENT: " . ($hide ? '******' : trim($cmd)));
        fwrite($socket, $cmd . "\r\n");
    };

    $init_resp = $read();
    if (substr($init_resp, 0, 3) !== '220') {
        $log("Initial banner error.");
        fclose($socket);
        return false;
    }

    $write("EHLO " . (gethostname() ?: 'localhost'));
    $ehlo_resp = $read();

    if ($encryption === 'tls' && stripos($ehlo_resp, 'STARTTLS') !== false) {
        $write("STARTTLS");
        $tls_resp = $read();
        if (substr($tls_resp, 0, 3) === '220') {
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                $log("STARTTLS handshake failed.");
                fclose($socket);
                return false;
            }
            $write("EHLO " . (gethostname() ?: 'localhost'));
            $read();
        }
    }

    // AUTH LOGIN
    if (!empty($username) && !empty($password)) {
        $write("AUTH LOGIN");
        $auth_resp = $read();
        if (substr($auth_resp, 0, 3) !== '334') {
            $log("AUTH LOGIN rejected.");
            fclose($socket);
            return false;
        }

        $write(base64_encode($username), true);
        $user_resp = $read();
        if (substr($user_resp, 0, 3) !== '334') {
            $log("Username rejected: " . trim($user_resp));
            fclose($socket);
            return false;
        }

        $write(base64_encode($password), true);
        $pass_resp = $read();
        if (substr($pass_resp, 0, 3) !== '235') {
            $log("Password rejected. Check SMTP credentials.");
            fclose($socket);
            return false;
        }
    }

    // MAIL FROM
    $write("MAIL FROM:<{$from_email}>");
    $from_resp = $read();
    if (substr($from_resp, 0, 3) !== '250') {
        $log("MAIL FROM rejected.");
        fclose($socket);
        return false;
    }

    // RCPT TO
    $write("RCPT TO:<{$to_email}>");
    $rcpt_resp = $read();
    if (substr($rcpt_resp, 0, 3) !== '250') {
        $log("RCPT TO rejected for {$to_email}.");
        fclose($socket);
        return false;
    }

    // DATA
    $write("DATA");
    $data_resp = $read();
    if (substr($data_resp, 0, 3) !== '354') {
        $log("DATA command rejected.");
        fclose($socket);
        return false;
    }

    $boundary = "----=_Part_" . md5(uniqid());
    $encoded_subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encoded_from_name = '=?UTF-8?B?' . base64_encode($from_name) . '?=';

    $headers = [
        "MIME-Version: 1.0",
        "From: {$encoded_from_name} <{$from_email}>",
        "To: <{$to_email}>",
        "Subject: {$encoded_subject}",
        "Date: " . date('r'),
        "Content-Type: text/html; charset=UTF-8",
        "Content-Transfer-Encoding: base64"
    ];

    $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($html_body));
    $payload .= "\r\n.";

    fwrite($socket, $payload . "\r\n");
    $finish_resp = $read();

    $write("QUIT");
    fclose($socket);

    if (substr($finish_resp, 0, 3) === '250') {
        $log("Message transmitted successfully.");
        return true;
    }

    $log("Server did not confirm message transmission.");
    return false;
}

/**
 * High-level Send Email function reading active settings with dynamic resort name support
 */
function send_resort_email($conn, $to_email, $subject, $html_body, &$debug_log = null, $resort_id = null) {
    init_system_settings_table($conn);

    if ($resort_id === null && defined('RESORT_ID')) {
        $resort_id = RESORT_ID;
    }

    $enabled = get_system_setting($conn, 'smtp_enabled', '0', $resort_id);
    if ($enabled !== '1') {
        if ($debug_log !== null) $debug_log = ["Email notifications are currently disabled in settings."];
        return false;
    }

    $host       = get_system_setting($conn, 'smtp_host', 'mail.bondhutravel.com', $resort_id);
    $port       = (int)get_system_setting($conn, 'smtp_port', '465', $resort_id);
    $encryption = get_system_setting($conn, 'smtp_encryption', 'ssl', $resort_id);
    $username   = get_system_setting($conn, 'smtp_username', '', $resort_id);
    $password   = get_system_setting($conn, 'smtp_password', '', $resort_id);
    $from_email = get_system_setting($conn, 'smtp_from_email', 'booking@bondhutravel.com', $resort_id);

    // Dynamic resort name resolution for email sender
    $resort_name = 'Bondhu Travel';
    if (!empty($resort_id)) {
        $rq = @$conn->query("SELECT name FROM resorts WHERE id = " . (int)$resort_id . " LIMIT 1");
        if ($rq && ($r = $rq->fetch_assoc()) && !empty($r['name'])) {
            $resort_name = $r['name'];
        }
    } elseif (defined('RESORT_NAME')) {
        $resort_name = RESORT_NAME;
    }

    $custom_from = get_system_setting($conn, 'smtp_from_name', '', $resort_id);
    if (!empty($custom_from) && $custom_from !== 'Beach Bindu Eco Resort') {
        $from_name = str_replace('{resort_name}', $resort_name, $custom_from);
    } else {
        $from_name = $resort_name . " - Bondhu Travel";
    }

    // Dynamic replacements inside email subject and html body
    $subject = str_replace('{resort_name}', $resort_name, $subject);
    $html_body = str_replace('{resort_name}', $resort_name, $html_body);

    if ($resort_id != 1) {
        $subject = str_replace('Beach Bindu Eco Resort', $resort_name, $subject);
        $subject = str_replace('Beach Bindu Resort', $resort_name, $subject);
        $html_body = str_replace('Beach Bindu Eco Resort', $resort_name, $html_body);
        $html_body = str_replace('Beach Bindu Resort', $resort_name, $html_body);
    } else {
        $subject = str_replace('Dipaloy Resort Saintmartin', $resort_name, $subject);
        $subject = str_replace('Dipaloy Resort', $resort_name, $subject);
        $html_body = str_replace('Dipaloy Resort Saintmartin', $resort_name, $html_body);
        $html_body = str_replace('Dipaloy Resort', $resort_name, $html_body);
    }

    $logs = [];
    $result = send_smtp_socket_mail($host, $port, $encryption, $username, $password, $from_email, $from_name, $to_email, $subject, $html_body, $logs);
    if ($debug_log !== null) {
        $debug_log = $logs;
    }
    return $result;
}

/**
 * Resolves resort name from a booking record with deep fallback
 */
function get_resort_name_for_booking($conn, $booking_row) {
    if (!empty($booking_row['resort_id'])) {
        $r_id = (int)$booking_row['resort_id'];
        $res = @$conn->query("SELECT name FROM resorts WHERE id = $r_id LIMIT 1");
        if ($res && ($r = $res->fetch_assoc()) && !empty($r['name'])) {
            return $r['name'];
        }
        if ($r_id === 2) return 'Dipaloy Resort Saintmartin';
        if ($r_id === 1) return 'Beach Bindu Eco Resort';
    }

    if (!empty($booking_row['id'])) {
        $b_id = (int)$booking_row['id'];
        $res = @$conn->query("
            SELECT rst.name, rst.id as res_id
            FROM resort_booking_rooms rbr 
            JOIN rooms rm ON rbr.room_id = rm.id 
            JOIN resorts rst ON rm.resort_id = rst.id 
            WHERE rbr.booking_id = $b_id 
            LIMIT 1
        ");
        if ($res && ($r = $res->fetch_assoc()) && !empty($r['name'])) {
            return $r['name'];
        }

        // Check rooms text column on resort_booking
        $b_res = @$conn->query("SELECT resort_id, rooms FROM resort_booking WHERE id = $b_id LIMIT 1");
        if ($b_res && ($b = $b_res->fetch_assoc())) {
            if (!empty($b['resort_id'])) {
                $r_id = (int)$b['resort_id'];
                $res = @$conn->query("SELECT name FROM resorts WHERE id = $r_id LIMIT 1");
                if ($res && ($r = $res->fetch_assoc()) && !empty($r['name'])) {
                    return $r['name'];
                }
                if ($r_id === 2) return 'Dipaloy Resort Saintmartin';
                if ($r_id === 1) return 'Beach Bindu Eco Resort';
            }
            if (!empty($b['rooms']) && stripos($b['rooms'], 'Dipaloy') !== false) {
                return 'Dipaloy Resort Saintmartin';
            }
        }
    }

    // Contextual constant fallback
    if (defined('RESORT_NAME')) {
        return RESORT_NAME;
    }
    if (defined('RESORT_ID')) {
        return RESORT_ID === 2 ? 'Dipaloy Resort Saintmartin' : 'Beach Bindu Eco Resort';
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

    // Resolve resort_id & resort_name for this booking
    if (defined('RESORT_ID') && RESORT_ID > 0) {
        $resort_id = RESORT_ID;
    } else {
        $resort_id = !empty($booking_row['resort_id']) ? (int)$booking_row['resort_id'] : 1;
    }

    if (defined('RESORT_NAME') && !empty(RESORT_NAME)) {
        $resort_name = RESORT_NAME;
    } else {
        $resort_name = get_resort_name_for_booking($conn, $booking_row);
    }

    // Look for resort-specific template first, then global
    $template = get_system_setting($conn, $template_key, '', $resort_id);
    if (empty($template)) {
        $fallbacks = [
            'sms_template_confirmed'       => "Dear {customer_name},\n\nYour booking from {resort_name} #{booking_id} is confirmed!\nResort: {resort_name}\nDates: {checkin} to {checkout}\nTotal: Tk {total}\nAdvance: Tk {advance}\nDue: Tk {due}\n\nBondhu Travel Hotline: 01608-011776",
            'sms_template_partial_payment' => "Dear {customer_name},\n\nPartial payment received for booking #{booking_id} from {resort_name}.\nPayment: Tk {paid_amount}\nTotal Paid: Tk {advance}\nRemaining Due: Tk {due}\n\nBondhu Travel Hotline: 01608-011776",
            'sms_template_full_payment'    => "Dear {customer_name},\n\nFull payment received for booking #{booking_id} from {resort_name}.\nTotal Paid: Tk {total}\nRemaining Due: Tk 0\n\nBondhu Travel Hotline: 01608-011776",
            'sms_template_refund'          => "Dear {customer_name},\n\nRefund processed for booking #{booking_id} from {resort_name}.\nRefund Amount: Tk {refund_amount}\nStatus: Refunded\n\nBondhu Travel Hotline: 01608-011776"
        ];
        $template = $fallbacks[$template_key] ?? '';
    }

    // Scrub any legacy hardcoded resort text
    if ($resort_id != 1) {
        $template = str_replace('Beach Bindu Eco Resort', '{resort_name}', $template);
        $template = str_replace('Beach Bindu Resort', '{resort_name}', $template);
    } else {
        $template = str_replace('Dipaloy Resort Saintmartin', '{resort_name}', $template);
        $template = str_replace('Dipaloy Resort', '{resort_name}', $template);
    }

    if (empty($template)) {
        return ['success' => false, 'message' => "Template {$template_key} not configured."];
    }

    $name = !empty($booking_row['name']) ? $booking_row['name'] : 'Guest';
    $booking_id_label = !empty($booking_row['booking_id']) ? $booking_row['booking_id'] : ($booking_row['id'] ?? '');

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
    return send_resort_sms($conn, $booking_row['phone'], $sms_body, $resort_id);
}
?>
