<?php
include "c:/xampp/htdocs/bondhutravel/admin/config.php";
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

echo "--- TABLES ---\n";
$res = $mysqli->query("SHOW TABLES");
$tables = [];
while ($row = $res->fetch_row()) {
    $tables[] = $row[0];
    echo $row[0] . "\n";
}

foreach ($tables as $t) {
    if (strpos($t, 'resort') !== false || strpos($t, 'room') !== false || strpos($t, 'coupon') !== false) {
        echo "\n--- DESCRIBE $t ---\n";
        $desc = $mysqli->query("DESCRIBE `$t`");
        if ($desc) {
            while ($d = $desc->fetch_assoc()) {
                echo "  " . $d['Field'] . " (" . $d['Type'] . ") - " . $d['Null'] . " - " . $d['Key'] . " - " . $d['Default'] . "\n";
            }
        }
    }
}
?>
