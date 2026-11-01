<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
unset($_SESSION['dipaloy_admin_id']);
unset($_SESSION['dipaloy_admin_email']);
unset($_SESSION['dipaloy_resort_id']);

header("Location: login.php");
exit();
?>