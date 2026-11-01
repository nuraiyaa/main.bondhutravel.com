<?php
// ===============================
// DATABASE CONFIGURATION
// ===============================

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "chjvuary_bondhutravel_db";



// ===============================
// CONNECT DATABASE
// ===============================

try {
    $mysqli = @new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($mysqli && !$mysqli->connect_error) {
        $chk = @$mysqli->query("SELECT 1 FROM admin LIMIT 1");
        if (!$chk) {
            $fallback = @new mysqli($db_host, $db_user, $db_pass, "bondhutravel_db");
            if ($fallback && !$fallback->connect_error) {
                $mysqli = $fallback;
                $db_name = "bondhutravel_db";
            }
        }
    }
} catch (Throwable $t) {
    try {
        $mysqli = @new mysqli($db_host, $db_user, $db_pass, "bondhutravel_db");
        if ($mysqli && !$mysqli->connect_error) {
            $db_name = "bondhutravel_db";
        }
    } catch (Throwable $t2) {
        die("Database Connection Failed: " . $t->getMessage());
    }
}


// ===============================
// CONNECTION CHECK
// ===============================

if ($mysqli->connect_error) {
    die("Database Connection Failed: " . $mysqli->connect_error);
}


// ===============================
// CHARACTER SET (IMPORTANT)
// ===============================

$mysqli->set_charset("utf8mb4");


// ===============================
// GLOBAL SETTINGS
// ===============================

date_default_timezone_set("Asia/Dhaka");


// ===============================
// BASE URL (OPTIONAL BUT USEFUL)
// ===============================

define("BASE_URL", "https://bondhutravel.com/");


// ===============================
// HELPER FUNCTIONS
// ===============================
$conn = $mysqli;
// Safe Output
function e($string){
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Redirect
function redirect($url){
    header("Location: " . $url);
    exit();
}

// Debug (optional)
function dd($data){
    echo "<pre>";
    print_r($data);
    echo "</pre>";
    die();
}

// Initialize Multi-Resort System (Beach Bindu & Dipaloy)
require_once __DIR__ . '/resort_init.php';
init_multi_resort_system($conn);
?>