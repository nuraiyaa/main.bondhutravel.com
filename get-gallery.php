<?php
include 'config/config.php';

// Prevent any caching by browser, CDN, or web server
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');

$id = (int)($_GET['room_id'] ?? 0);

if (isset($_GET['room_date_prices'])) {
    $res = $mysqli->query("
    SELECT * FROM room_date_prices WHERE room_id = '$id' ORDER BY date ASC
    ");
} else {
    $res = $mysqli->query("
    SELECT rg.*, (CASE WHEN r.image = rg.file THEN 1 ELSE 0 END) AS is_primary
    FROM room_gallery rg
    LEFT JOIN rooms r ON rg.room_id = r.id
    WHERE rg.room_id = '$id'
    ORDER BY rg.id ASC
    ");

    // Auto-seed existing disk files ONLY if the room_gallery table is completely empty across the entire DB (initial installation only)
    if ($res && $res->num_rows === 0 && $id > 0) {
        $check_any = $mysqli->query("SELECT id FROM room_gallery LIMIT 1");
        if ($check_any && $check_any->num_rows === 0) {
            $disk_dir = __DIR__ . "/assets/images/rooms/{$id}";
            if (is_dir($disk_dir)) {
                $files = scandir($disk_dir);
                foreach ($files as $f) {
                    if ($f === '.' || $f === '..') continue;
                    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                    $rel_file = "{$id}/{$f}";
                    if (in_array($ext, ['webp', 'jpg', 'jpeg', 'png'])) {
                        $mysqli->query("INSERT INTO room_gallery (room_id, type, file) VALUES ('$id', 'image', '$rel_file')");
                    } elseif (in_array($ext, ['webm', 'mp4'])) {
                        $mysqli->query("INSERT INTO room_gallery (room_id, type, file) VALUES ('$id', 'video', '$rel_file')");
                    }
                }
                $res = $mysqli->query("
                SELECT rg.*, (CASE WHEN r.image = rg.file THEN 1 ELSE 0 END) AS is_primary
                FROM room_gallery rg
                LEFT JOIN rooms r ON rg.room_id = r.id
                WHERE rg.room_id = '$id'
                ORDER BY rg.id ASC
                ");
            }
        }
    }
}

$data = [];
if ($res) {
    while($row = $res->fetch_assoc()){
        $data[] = $row;
    }
}

echo json_encode($data);
exit();
