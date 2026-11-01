<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . '/../../config/config.php';

// Auto-initialize multi-resort schema and rooms
require_once __DIR__ . '/../../config/resort_init.php';
$activeConn = isset($conn) && ($conn instanceof mysqli) ? $conn : (isset($mysqli) && ($mysqli instanceof mysqli) ? $mysqli : null);
if ($activeConn) {
    init_multi_resort_system($activeConn);
}

define('RESORT_ID', 1);
define('RESORT_NAME', 'Beach Bindu Eco Resort');
?>
