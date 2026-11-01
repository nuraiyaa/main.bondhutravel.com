<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . '/../../config/config.php';

define('RESORT_ID', 2);
define('RESORT_NAME', 'Dipaloy Resort Saintmartin');
?>