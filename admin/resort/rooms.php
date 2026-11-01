<?php
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$success = $_SESSION['success_msg'] ?? '';
$error = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);

$uploadDir = __DIR__ . "/../../assets/images/rooms/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Auto-migrate old facilities to new Bengali facilities if found
try {
    $check_old = $conn->query("SELECT id FROM rooms WHERE facilities LIKE '%Electric kettle%' OR facilities LIKE '%Sea View, AC%' LIMIT 1");
    if ($check_old && $check_old->num_rows > 0) {
        $bengali_fac = "এটাচ বাথরুম, ২৪/৭ পানি সাপ্লাই, খাবার পানি, সাবান, টিস্যু, শ্যাম্পু, হ্যামক, দোলনা, জেনারেটর, সৌর বিদ্যুৎ, রেস্টুরেন্ট";
        $conn->set_charset("utf8mb4");
        $stmt_mig = $conn->prepare("UPDATE rooms SET facilities = ? WHERE facilities LIKE '%Electric kettle%' OR facilities LIKE '%Sea View, AC%' OR facilities IS NULL OR facilities = ''");
        if ($stmt_mig) {
            $stmt_mig->bind_param("s", $bengali_fac);
            $stmt_mig->execute();
        }
    }
} catch (Throwable $e) {}

/*
|--------------------------------------------------------------------------
| CREATE ROOM ACTION
|--------------------------------------------------------------------------
*/
if (isset($_POST['create_room'])) {
    $resort_id = 1;
    $name = $conn->real_escape_string($_POST['name']);
    $price = (int)$_POST['price'];
    $weekday_price = $_POST['weekday_price'] === '' ? null : (int)$_POST['weekday_price'];
    $weekend_price = $_POST['weekend_price'] === '' ? null : (int)$_POST['weekend_price'];
    $max_guest = max(1, (int)$_POST['max_guest']);
    $bed_type = $conn->real_escape_string($_POST['bed_type']);
    $status = (int)$_POST['status'];
    $description = $conn->real_escape_string($_POST['description']);
    $size = $conn->real_escape_string($_POST['size']);
    $smoking = $conn->real_escape_string($_POST['smoking']);
    $facilities = $conn->real_escape_string($_POST['facilities'] ?? '');
    $amenities = $conn->real_escape_string($_POST['amenities'] ?? '');
    $services = $conn->real_escape_string($_POST['services'] ?? '');
    $food = $conn->real_escape_string($_POST['food'] ?? '');

    // Handle primary image upload
    $imageName = "placeholder.jpg";
    if (isset($_FILES['image']) && $_FILES['image']['name'] != '' && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $imageName = 'room_' . time() . '_' . rand(100, 999) . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName);
    }

    $stmt = $conn->prepare("INSERT INTO rooms (resort_id, name, price, weekday_price, weekend_price, max_guest, bed_type, image, status, description, size, smoking, facilities, amenities, services, food) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isiiiiisisssssss", $resort_id, $name, $price, $weekday_price, $weekend_price, $max_guest, $bed_type, $imageName, $status, $description, $size, $smoking, $facilities, $amenities, $services, $food);

    if ($stmt->execute()) {
        $new_room_id = $conn->insert_id;
        // Also register primary image in room_gallery if custom image uploaded
        if ($imageName !== 'placeholder.jpg') {
            $conn->query("INSERT INTO room_gallery (room_id, type, file) VALUES ('$new_room_id', 'image', '$imageName')");
        }
        $_SESSION['success_msg'] = "Room created successfully!";
    } else {
        $_SESSION['error_msg'] = "Error creating room: " . $conn->error;
    }
    $stmt->close();
    header("Location: rooms.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| UPDATE ROOM ACTION
|--------------------------------------------------------------------------
*/
if (isset($_POST['update_room'])) {
    $id = (int)$_POST['room_id'];
    $name = $conn->real_escape_string($_POST['name']);
    $price = (int)$_POST['price'];
    $weekday_price = $_POST['weekday_price'] === '' ? null : (int)$_POST['weekday_price'];
    $weekend_price = $_POST['weekend_price'] === '' ? null : (int)$_POST['weekend_price'];
    $max_guest = max(1, (int)$_POST['max_guest']);
    $bed_type = $conn->real_escape_string($_POST['bed_type']);
    $status = (int)$_POST['status'];
    $description = $conn->real_escape_string($_POST['description']);
    $size = $conn->real_escape_string($_POST['size']);
    $smoking = $conn->real_escape_string($_POST['smoking']);
    $facilities = $conn->real_escape_string($_POST['facilities'] ?? '');
    $amenities = $conn->real_escape_string($_POST['amenities'] ?? '');
    $services = $conn->real_escape_string($_POST['services'] ?? '');
    $food = $conn->real_escape_string($_POST['food'] ?? '');

    // Handle primary image upload if any
    $image_sql = "";
    if (isset($_FILES['image']) && $_FILES['image']['name'] != '' && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $imageName = 'room_' . $id . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
            $image_sql = ", image='$imageName'";
            // Also insert into room_gallery so it's part of the gallery assets
            $conn->query("INSERT INTO room_gallery (room_id, type, file) VALUES ('$id', 'image', '$imageName')");
        }
    }

    $stmt = $conn->prepare("UPDATE rooms SET name=?, price=?, weekday_price=?, weekend_price=?, max_guest=?, bed_type=?, status=?, description=?, size=?, smoking=?, facilities=?, amenities=?, services=?, food=? $image_sql WHERE id=?");
    $stmt->bind_param("siiiiissssssssi", $name, $price, $weekday_price, $weekend_price, $max_guest, $bed_type, $status, $description, $size, $smoking, $facilities, $amenities, $services, $food, $id);

    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Room specifications and details updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating room: " . $conn->error;
    }
    $stmt->close();
    header("Location: rooms.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| TOGGLE ROOM STATUS
|--------------------------------------------------------------------------
*/
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $conn->query("UPDATE rooms SET status = IF(status=1, 0, 1) WHERE id = $id");
    $_SESSION['success_msg'] = "Room status changed.";
    header("Location: rooms.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| DELETE ROOM ACTION
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete_room'])) {
    $id = (int)$_GET['delete_room'];
    $conn->query("DELETE FROM rooms WHERE id = $id");
    $conn->query("DELETE FROM room_gallery WHERE room_id = $id");
    $conn->query("DELETE FROM room_date_prices WHERE room_id = $id");
    $_SESSION['success_msg'] = "Room and its associated media deleted.";
    header("Location: rooms.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| SET AS MAIN PHOTO
|--------------------------------------------------------------------------
*/
if (isset($_GET['set_primary_image'])) {
    $file = $conn->real_escape_string($_GET['set_primary_image']);
    $room_id = (int)$_GET['room_id'];
    $conn->query("UPDATE rooms SET image = '$file' WHERE id = '$room_id'");
    $_SESSION['success_msg'] = "Primary room photo updated! It will now appear on resort-details & cards.";

    if (isset($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'message' => 'Primary room photo updated successfully.', 'file' => $file]);
        exit();
    }

    header("Location: rooms.php?open_gallery={$room_id}");
    exit();
}

/*
|--------------------------------------------------------------------------
| CUSTOM DATE PRICING ACTIONS
|--------------------------------------------------------------------------
*/
if (isset($_POST['add_date_price'])) {
    $room_id = (int)$_POST['room_id'];
    $dates_raw = $_POST['dates'];
    $price = (int)$_POST['price'];

    if (empty($dates_raw)) {
        $_SESSION['error_msg'] = "Please select at least one date.";
    } else {
        $dates = explode(", ", $dates_raw);
        $count = 0;
        foreach ($dates as $date_str) {
            $date = trim($date_str);
            if (!empty($date)) {
                $stmt = $conn->prepare("INSERT INTO room_date_prices (room_id, date, price) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE price = ?");
                $stmt->bind_param("isii", $room_id, $date, $price, $price);
                if ($stmt->execute()) {
                    $count++;
                }
                $stmt->close();
            }
        }
        $_SESSION['success_msg'] = "Custom holiday/peak rate applied for $count date(s)!";
    }
    header("Location: rooms.php");
    exit();
}

if (isset($_GET['delete_date_price'])) {
    $id = (int)$_GET['delete_date_price'];
    $conn->query("DELETE FROM room_date_prices WHERE id = $id");
    $_SESSION['success_msg'] = "Custom date price override deleted.";
    header("Location: rooms.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| ROOM GALLERY MEDIA ACTIONS (PHOTOS & VIDEO)
|--------------------------------------------------------------------------
*/
if (isset($_POST['upload_gallery_media'])) {
    $room_id = (int)$_POST['room_id'];
    $uploaded_any = false;

    // Handle Multiple Images
    if (isset($_FILES['gallery_images']) && !empty($_FILES['gallery_images']['name'][0])) {
        $files = $_FILES['gallery_images'];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $baseName = preg_replace("/[^a-zA-Z0-9._-]/", "_", basename($files['name'][$i]));
                $fileName = time() . '_' . $i . '_' . $baseName;
                if (move_uploaded_file($files['tmp_name'][$i], $uploadDir . $fileName)) {
                    $stmt = $conn->prepare("INSERT INTO room_gallery (room_id, type, file) VALUES (?, 'image', ?)");
                    $stmt->bind_param("is", $room_id, $fileName);
                    if ($stmt->execute()) {
                        $uploaded_any = true;
                    }
                    $stmt->close();
                }
            }
        }
    }

    // Handle Video (Upload or Replace)
    if (isset($_FILES['gallery_video']) && $_FILES['gallery_video']['name'] != '' && $_FILES['gallery_video']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['gallery_video'];
        // Remove old video records & disk file
        $oldVidQuery = $conn->query("SELECT id, file FROM room_gallery WHERE room_id = $room_id AND type = 'video'");
        if ($oldVidQuery) {
            while ($ov = $oldVidQuery->fetch_assoc()) {
                if (file_exists($uploadDir . $ov['file'])) {
                    unlink($uploadDir . $ov['file']);
                }
                $conn->query("DELETE FROM room_gallery WHERE id = " . $ov['id']);
            }
        }

        $baseName = preg_replace("/[^a-zA-Z0-9._-]/", "_", basename($file['name']));
        $fileName = 'video_' . time() . '_' . $baseName;
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
            $stmt = $conn->prepare("INSERT INTO room_gallery (room_id, type, file) VALUES (?, 'video', ?)");
            $stmt->bind_param("is", $room_id, $fileName);
            if ($stmt->execute()) {
                $uploaded_any = true;
            }
            $stmt->close();
        }
    }

    // Set first uploaded image as primary if room has no primary image set
    $checkCurr = $conn->query("SELECT image FROM rooms WHERE id = $room_id");
    if ($checkCurr && ($r = $checkCurr->fetch_assoc())) {
        if (empty($r['image'])) {
            $firstImg = $conn->query("SELECT file FROM room_gallery WHERE room_id = $room_id AND type = 'image' LIMIT 1");
            if ($firstImg && ($fi = $firstImg->fetch_assoc())) {
                $fiName = $conn->real_escape_string($fi['file']);
                $conn->query("UPDATE rooms SET image = '$fiName' WHERE id = $room_id");
            }
        }
    }

    if ($uploaded_any) {
        $_SESSION['success_msg'] = "Gallery photos and videos updated successfully!";
    } else {
        $_SESSION['error_msg'] = "No files uploaded or file size exceeded limit.";
    }

    if (isset($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => $uploaded_any ? 'success' : 'error',
            'message' => $uploaded_any ? 'Gallery photos and videos updated successfully!' : 'No files uploaded or file size exceeded limit.',
            'room_id' => $room_id
        ]);
        exit();
    }

    header("Location: rooms.php?open_gallery={$room_id}");
    exit();
}

if (isset($_GET['delete_gallery_media'])) {
    $id = (int)$_GET['delete_gallery_media'];
    $res = $conn->query("SELECT room_id, file FROM room_gallery WHERE id = $id");
    $roomId = 0;
    if ($row = $res->fetch_assoc()) {
        $roomId = (int)$row['room_id'];
        $fileName = $row['file'];
        $fileTarget = $uploadDir . $fileName;
        if (file_exists($fileTarget)) {
            unlink($fileTarget);
        }
        $subTarget = $uploadDir . $roomId . '/' . basename($fileName);
        if (file_exists($subTarget)) {
            unlink($subTarget);
        }
        $conn->query("DELETE FROM room_gallery WHERE id = $id");

        // If this image was the room's main image, update it
        $checkRoom = $conn->query("SELECT image FROM rooms WHERE id = $roomId");
        if ($checkRoom && ($rRow = $checkRoom->fetch_assoc())) {
            if ($rRow['image'] === $fileName) {
                $nextImg = $conn->query("SELECT file FROM room_gallery WHERE room_id = $roomId AND type = 'image' LIMIT 1");
                if ($nextImg && ($nRow = $nextImg->fetch_assoc())) {
                    $newPrimary = $conn->real_escape_string($nRow['file']);
                    $conn->query("UPDATE rooms SET image = '$newPrimary' WHERE id = $roomId");
                } else {
                    $conn->query("UPDATE rooms SET image = NULL WHERE id = $roomId");
                }
            }
        }
        $_SESSION['success_msg'] = "Media asset deleted.";
    }

    if (isset($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'success',
            'message' => 'Media asset deleted successfully.',
            'room_id' => $roomId,
            'id' => $id
        ]);
        exit();
    }

    $redirect = "rooms.php" . ($roomId > 0 ? "?open_gallery={$roomId}" : "");
    header("Location: $redirect");
    exit();
}

/*
|--------------------------------------------------------------------------
| FETCH ROOMS & AGGREGATE METRICS
|--------------------------------------------------------------------------
*/
$rooms_query = "SELECT r.*, res.name as resort_name FROM rooms r LEFT JOIN resorts res ON r.resort_id = res.id WHERE (r.resort_id = 1 OR r.resort_id IS NULL OR r.resort_id = 0) ORDER BY r.id ASC";
$rooms_result = $conn->query($rooms_query);

$rooms_list = [];
$total_rooms = 0;
$active_rooms = 0;
$inactive_rooms = 0;
$total_base_price = 0;

if ($rooms_result) {
    while ($rm = $rooms_result->fetch_assoc()) {
        $rooms_list[] = $rm;
        $total_rooms++;
        if ($rm['status'] == 1) {
            $active_rooms++;
        } else {
            $inactive_rooms++;
        }
        $total_base_price += (float)$rm['price'];
    }
}

$avg_price = $total_rooms > 0 ? round($total_base_price / $total_rooms) : 0;

// Batch fetch custom price counts
$datePriceCounts = [];
$dpc_res = $conn->query("SELECT room_id, COUNT(*) as c FROM room_date_prices GROUP BY room_id");
if ($dpc_res) {
    while ($dp_row = $dpc_res->fetch_assoc()) {
        $datePriceCounts[$dp_row['room_id']] = (int)$dp_row['c'];
    }
}

// Batch fetch gallery media counts
$galleryCounts = [];
$total_media_count = 0;
$gc_res = $conn->query("
    SELECT room_id, 
           SUM(CASE WHEN type='image' THEN 1 ELSE 0 END) as img_count,
           SUM(CASE WHEN type='video' THEN 1 ELSE 0 END) as vid_count
    FROM room_gallery 
    GROUP BY room_id
");
if ($gc_res) {
    while ($g_row = $gc_res->fetch_assoc()) {
        $imgs = (int)$g_row['img_count'];
        $vids = (int)$g_row['vid_count'];
        $galleryCounts[$g_row['room_id']] = [
            'images' => $imgs,
            'videos' => $vids
        ];
        $total_media_count += ($imgs + $vids);
    }
}

// Helper to resolve room thumbnail path for admin view
function get_admin_room_thumb($room_id, $image_field) {
    $base_dir = __DIR__ . "/../../assets/images/rooms/";
    if (!empty($image_field) && file_exists($base_dir . $image_field)) {
        return "../../assets/images/rooms/" . htmlspecialchars($image_field);
    }
    if (file_exists($base_dir . "{$room_id}/1.webp")) {
        return "../../assets/images/rooms/{$room_id}/1.webp";
    }
    if (file_exists($base_dir . "{$room_id}.webp")) {
        return "../../assets/images/rooms/{$room_id}.webp";
    }
    return "../../assets/images/placeholder.jpg";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room & Inventory Management | Bondhu Travel</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <style>
        :root {
            --primary: #2563eb;
            --primary-light: #eff6ff;
            --primary-hover: #1d4ed8;
            --dark: #0f172a;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-400: #94a3b8;
            --slate-500: #64748b;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --success: #10b981;
            --success-light: #ecfdf5;
            --warning: #f59e0b;
            --warning-light: #fffbeb;
            --danger: #ef4444;
            --danger-light: #fef2f2;
            --purple: #8b5cf6;
            --purple-light: #f5f3ff;
            --radius-md: 10px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --shadow-subtle: 0 4px 20px rgba(0, 0, 0, 0.03);
            --shadow-card: 0 10px 30px rgba(15, 23, 42, 0.05);
        }

        body {
            background: #f8fafc;
            color: var(--slate-800);
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        .page-container {
            padding: 28px 32px 50px 32px;
            max-width: 1600px;
            margin: 0 auto;
        }

        /* HEADER ROW */
        .page-header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 24px;
        }

        .header-title-area h1 {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 6px 0;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-title-area p {
            color: var(--slate-500);
            font-size: 14px;
            margin: 0;
        }

        .btn-cta-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            border: none;
        }

        .btn-cta-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.35);
        }

        /* ALERT NOTIFICATIONS */
        .toast-banner {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            animation: fadeIn 0.3s ease;
        }

        .toast-banner.success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .toast-banner.danger {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* KPI SUMMARY CARDS */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .kpi-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            padding: 20px;
            box-shadow: var(--shadow-subtle);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.2s ease;
        }

        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-card);
            border-color: var(--slate-300);
        }

        .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .icon-blue { background: #eff6ff; color: #2563eb; }
        .icon-emerald { background: #ecfdf5; color: #059669; }
        .icon-rose { background: #fef2f2; color: #dc2626; }
        .icon-amber { background: #fffbeb; color: #d97706; }
        .icon-purple { background: #f5f3ff; color: #7c3aed; }

        .kpi-info { flex: 1; min-width: 0; }
        .kpi-label { font-size: 12px; font-weight: 700; color: var(--slate-500); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
        .kpi-value { font-size: 22px; font-weight: 800; color: var(--dark); line-height: 1.2; }
        .kpi-sub { font-size: 12px; color: var(--slate-400); margin-top: 3px; }

        /* CONTROLS CARD */
        .controls-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            padding: 16px 20px;
            margin-bottom: 24px;
            box-shadow: var(--shadow-subtle);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }

        .filter-tabs { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }

        .filter-tab {
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            color: var(--slate-600);
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .filter-tab:hover { background: var(--slate-100); color: var(--dark); }
        .filter-tab.active { background: var(--primary); color: #fff; border-color: var(--primary); box-shadow: 0 3px 10px rgba(37,99,235,0.25); }

        .search-wrap {
            display: flex;
            align-items: center;
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 2px 4px 2px 14px;
            width: 100%;
            max-width: 320px;
        }

        .search-wrap:focus-within {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .search-wrap input {
            border: none;
            background: transparent;
            outline: none;
            font-size: 13px;
            font-family: inherit;
            color: var(--dark);
            flex: 1;
            padding: 8px 4px;
        }

        /* DATA TABLE */
        .table-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-subtle);
            overflow: hidden;
        }

        .table-responsive { width: 100%; overflow-x: auto; }

        .rooms-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            text-align: left;
        }

        .rooms-table thead th {
            background: #f8fafc;
            color: var(--slate-500);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 14px 18px;
            border-bottom: 1px solid var(--slate-200);
            white-space: nowrap;
        }

        .rooms-table tbody tr {
            transition: background 0.15s ease;
        }

        .rooms-table tbody tr:hover { background: #f8fafc; }

        .rooms-table tbody td {
            padding: 16px 18px;
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
            font-size: 13px;
            color: var(--slate-700);
        }

        .rooms-table tbody tr:last-child td { border-bottom: none; }

        /* ROOM THUMBNAIL */
        .room-thumb-wrap {
            position: relative;
            width: 84px;
            height: 60px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--slate-200);
            flex-shrink: 0;
            background: #e2e8f0;
        }

        .room-thumb-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }

        .room-thumb-wrap:hover .room-thumb-img {
            transform: scale(1.1);
        }

        .thumb-video-badge {
            position: absolute;
            bottom: 3px;
            left: 3px;
            background: rgba(15, 23, 42, 0.75);
            color: #38bdf8;
            font-size: 9px;
            font-weight: 800;
            padding: 1px 4px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            gap: 3px;
        }

        /* ROOM NAME & SPECS */
        .room-name-bold {
            font-size: 14px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 4px;
        }

        .room-specs-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            font-size: 11px;
            color: var(--slate-500);
        }

        .spec-pill {
            background: var(--slate-100);
            padding: 2px 7px;
            border-radius: 4px;
            font-weight: 600;
        }

        /* RATES */
        .rate-val { font-weight: 800; color: var(--dark); }
        .rate-wkday { color: #1e40af; font-weight: 700; }
        .rate-wkend { color: #b45309; font-weight: 700; }

        /* STATUS BADGE */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 800;
            text-decoration: none;
            transition: all 0.15s;
        }

        .status-pill.active { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .status-pill.inactive { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        /* ACTION BUTTONS */
        .action-btns-wrap {
            display: flex;
            align-items: center;
            gap: 6px;
            justify-content: flex-end;
        }

        .tbl-act-btn {
            border: 1px solid transparent;
            padding: 7px 11px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            transition: all 0.15s;
        }

        .btn-act-edit { background: var(--primary-light); color: var(--primary); border-color: #bfdbfe; }
        .btn-act-edit:hover { background: var(--primary); color: #fff; }

        .btn-act-gallery { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
        .btn-act-gallery:hover { background: #059669; color: #fff; }

        .btn-act-price { background: #fffbeb; color: #d97706; border-color: #fde68a; }
        .btn-act-price:hover { background: #d97706; color: #fff; }

        .btn-act-view { background: #f1f5f9; color: var(--slate-600); border-color: var(--slate-200); }
        .btn-act-view:hover { background: var(--slate-800); color: #fff; }

        .btn-act-del { background: #fff5f5; color: var(--danger); border-color: #fecaca; }
        .btn-act-del:hover { background: var(--danger); color: #fff; }

        /* MODALS */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.65);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            backdrop-filter: blur(6px);
            padding: 20px;
            overflow-y: auto;
        }

        .modal-box {
            background: #fff;
            border-radius: var(--radius-xl);
            width: 100%;
            max-width: 680px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.2);
            border: 1px solid var(--slate-200);
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            animation: modalPop 0.25s ease;
            margin: auto;
        }

        @keyframes modalPop {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .modal-header {
            padding: 20px 26px;
            border-bottom: 1px solid var(--slate-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--slate-50);
            border-radius: var(--radius-xl) var(--radius-xl) 0 0;
        }

        .modal-header h3 {
            font-size: 18px;
            font-weight: 800;
            color: var(--dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-close-btn {
            background: none;
            border: none;
            color: var(--slate-400);
            font-size: 22px;
            cursor: pointer;
            padding: 2px 6px;
        }

        .modal-close-btn:hover { color: var(--dark); }

        .modal-body {
            padding: 24px 26px;
            overflow-y: auto;
            flex-grow: 1;
        }

        .modal-footer {
            padding: 16px 26px;
            background: var(--slate-50);
            border-top: 1px solid var(--slate-100);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            border-radius: 0 0 var(--radius-xl) var(--radius-xl);
        }

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 14px;
        }

        .form-group-full { grid-column: span 2; }

        .fg-label {
            display: block;
            margin-bottom: 6px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--slate-600);
        }

        .fg-input, .fg-select, .fg-textarea {
            width: 100%;
            height: 44px;
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 0 14px;
            font-family: inherit;
            font-size: 13px;
            color: var(--dark);
            background: var(--slate-50);
            box-sizing: border-box;
            outline: none;
            transition: all 0.2s;
        }

        .fg-input:focus, .fg-select:focus, .fg-textarea:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .fg-textarea {
            height: 80px;
            padding: 10px 14px;
            resize: vertical;
        }

        .btn-cancel {
            padding: 10px 18px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            background: #fff;
            color: var(--slate-700);
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
        }

        .btn-submit {
            padding: 10px 22px;
            border-radius: var(--radius-md);
            border: none;
            background: var(--primary);
            color: #fff;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37,99,235,0.25);
        }

        .btn-submit:hover { background: var(--primary-hover); }

        /* GALLERY MANAGER STYLES */
        .gallery-uploader-card {
            background: var(--slate-50);
            border: 1px dashed var(--slate-300);
            border-radius: var(--radius-md);
            padding: 18px;
            margin-bottom: 20px;
        }

        .gallery-media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 12px;
            max-height: 340px;
            overflow-y: auto;
            padding-right: 4px;
        }

        .gallery-item-card {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--slate-200);
            background: #fff;
            box-shadow: var(--shadow-subtle);
        }

        .gallery-item-card img, .gallery-item-card video {
            width: 100%;
            height: 90px;
            object-fit: cover;
            display: block;
        }

        .gallery-item-footer {
            padding: 6px 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            border-top: 1px solid var(--slate-100);
        }

        .gallery-item-footer a,
        .gallery-item-footer button {
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .set-main-link { color: var(--primary); }
        .set-main-link:hover:not(:disabled) { background: rgba(30, 41, 59, 0.08); text-decoration: none; }
        .set-main-link.is-primary {
            color: #059669;
            background: #ecfdf5;
            font-weight: 800;
            cursor: default;
        }
        .del-media-link { color: var(--danger); font-size: 13px; }
        .del-media-link:hover:not(:disabled) { background: #fee2e2; color: #b91c1c; }

        /* CUSTOM DATE OVERRIDES LIST */
        .date-price-list-wrap {
            max-height: 200px;
            overflow-y: auto;
            margin-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .date-price-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: 6px;
            font-size: 13px;
        }

        .date-price-row a { color: var(--danger); text-decoration: none; }

        .facility-preset-tag {
            background: var(--slate-100);
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s;
        }
        .facility-preset-tag:hover {
            background: var(--primary-light);
            border-color: var(--primary);
            color: var(--primary);
        }

        /* =======================================================
           RESPONSIVE BREAKPOINTS
           ======================================================= */
        @media (max-width: 1200px) {
            .metric-cards-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 14px;
            }
        }

        @media (max-width: 768px) {
            .page-container {
                padding: 12px 4px;
            }

            .page-header-row {
                flex-direction: column;
                align-items: stretch;
                gap: 14px;
            }

            .header-title-area h1 {
                font-size: 20px;
            }

            .header-title-area p {
                font-size: 13px;
            }

            .btn-cta-primary {
                width: 100%;
                justify-content: center;
            }

            .metric-cards-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .metric-card {
                padding: 14px 12px;
            }

            .metric-val {
                font-size: 20px;
            }

            .controls-card {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
                padding: 14px;
            }

            .table-search-box {
                max-width: 100%;
                width: 100%;
            }

            .filter-tabs-cluster {
                overflow-x: auto;
                width: 100%;
                padding-bottom: 4px;
            }

            .table-card {
                border-radius: 14px;
            }

            .rooms-table th,
            .rooms-table td {
                padding: 12px 10px;
                font-size: 13px;
            }

            .tbl-actions-flex {
                flex-wrap: wrap;
                gap: 4px;
            }

            /* Modal Responsive */
            .modal-box {
                padding: 20px 16px;
                border-radius: 16px;
                max-width: 100%;
            }

            .form-grid-2 {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .gallery-media-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .modal-footer {
                flex-direction: column-reverse;
                gap: 8px;
            }

            .modal-footer button {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .metric-cards-grid {
                grid-template-columns: 1fr;
            }

            .gallery-media-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'header.php'; ?>

<div class="main">
    <div class="page-container">

        <!-- ==========================================
             PAGE HEADER ROW
             ========================================== -->
        <div class="page-header-row">
            <div class="header-title-area">
                <h1>
                    <i class="fa-solid fa-bed" style="color: var(--primary);"></i>
                    Room & Inventory Management
                </h1>
                <p>Configure room details, rates, photo galleries, and video tours affecting live booking pages</p>
            </div>
            <div>
                <button type="button" class="btn-cta-primary" onclick="openAddModal()">
                    <i class="fa-solid fa-plus"></i>
                    Add New Room
                </button>
            </div>
        </div>

        <!-- ==========================================
             ALERT NOTIFICATIONS
             ========================================== -->
        <?php if (!empty($success)): ?>
            <div class="toast-banner success">
                <div><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success); ?></div>
                <span style="cursor: pointer;" onclick="this.parentElement.style.display='none'"><i class="fa-solid fa-xmark"></i></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="toast-banner danger">
                <div><i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
                <span style="cursor: pointer;" onclick="this.parentElement.style.display='none'"><i class="fa-solid fa-xmark"></i></span>
            </div>
        <?php endif; ?>

        <!-- ==========================================
             KPI SUMMARY CARDS
             ========================================== -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon icon-blue"><i class="fa-solid fa-hotel"></i></div>
                <div class="kpi-info">
                    <div class="kpi-label">Total Rooms</div>
                    <div class="kpi-value"><?php echo $total_rooms; ?></div>
                    <div class="kpi-sub">Inventory Cottages/Suites</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon icon-emerald"><i class="fa-solid fa-circle-check"></i></div>
                <div class="kpi-info">
                    <div class="kpi-label">Active & Bookable</div>
                    <div class="kpi-value"><?php echo $active_rooms; ?></div>
                    <div class="kpi-sub">Live on resort-details.php</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon icon-rose"><i class="fa-solid fa-ban"></i></div>
                <div class="kpi-info">
                    <div class="kpi-label">Inactive Rooms</div>
                    <div class="kpi-value"><?php echo $inactive_rooms; ?></div>
                    <div class="kpi-sub">Hidden from visitors</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon icon-amber"><i class="fa-solid fa-bangladeshi-taka-sign"></i></div>
                <div class="kpi-info">
                    <div class="kpi-label">Avg. Base Rate</div>
                    <div class="kpi-value">৳<?php echo number_format($avg_price); ?></div>
                    <div class="kpi-sub">Per night standard</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon icon-purple"><i class="fa-solid fa-photo-film"></i></div>
                <div class="kpi-info">
                    <div class="kpi-label">Gallery Assets</div>
                    <div class="kpi-value"><?php echo $total_media_count; ?>+</div>
                    <div class="kpi-sub">Photos & Video Tours</div>
                </div>
            </div>
        </div>

        <!-- ==========================================
             CONTROLS: FILTER TABS & LIVE SEARCH
             ========================================== -->
        <div class="controls-card">
            <div class="filter-tabs">
                <button type="button" class="filter-tab active" onclick="filterTable('all', this)">
                    All Rooms (<?php echo $total_rooms; ?>)
                </button>
                <button type="button" class="filter-tab" onclick="filterTable('active', this)">
                    Active (<?php echo $active_rooms; ?>)
                </button>
                <button type="button" class="filter-tab" onclick="filterTable('inactive', this)">
                    Inactive (<?php echo $inactive_rooms; ?>)
                </button>
            </div>

            <div class="search-wrap">
                <i class="fa-solid fa-magnifying-glass" style="color: var(--slate-400);"></i>
                <input type="text" id="tableSearchInput" placeholder="Quick search room name, bed type..." onkeyup="searchTable()">
            </div>
        </div>

        <!-- ==========================================
             ROOMS DATA TABLE
             ========================================== -->
        <div class="table-card">
            <div class="table-responsive">
                <table class="rooms-table" id="roomsDataTable">
                    <thead>
                        <tr>
                            <th>Main Photo</th>
                            <th>Room Name & Specifications</th>
                            <th>Base Rate</th>
                            <th>Weekday Rate</th>
                            <th>Weekend Rate</th>
                            <th>Overrides</th>
                            <th>Media Gallery</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($rooms_list)): ?>
                            <?php foreach ($rooms_list as $room): 
                                $rId = (int)$room['id'];
                                $thumbSrc = get_admin_room_thumb($rId, $room['image']);
                                $overrideCount = $datePriceCounts[$rId] ?? 0;
                                $media = $galleryCounts[$rId] ?? ['images' => 0, 'videos' => 0];
                                $hasVideo = ($media['videos'] > 0);
                            ?>
                            <tr data-status="<?php echo $room['status'] == 1 ? 'active' : 'inactive'; ?>" data-room-id="<?php echo $rId; ?>" data-room-name="<?php echo htmlspecialchars($room['name']); ?>">
                                <!-- THUMBNAIL -->
                                <td>
                                    <div class="room-thumb-wrap" title="Current main photo">
                                        <img src="<?php echo $thumbSrc; ?>" 
                                             class="room-thumb-img" 
                                             alt="<?php echo htmlspecialchars($room['name']); ?>"
                                             onerror="this.onerror=null;this.src='../../assets/images/placeholder.jpg';">
                                        <?php if ($hasVideo): ?>
                                            <div class="thumb-video-badge" title="Has room video tour">
                                                <i class="fa-solid fa-video"></i> Video
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- ROOM DETAILS -->
                                <td>
                                    <div class="room-name-bold"><?php echo htmlspecialchars($room['name']); ?></div>
                                    <div class="room-specs-row">
                                        <span class="spec-pill"><i class="fa-solid fa-user-group"></i> Max <?php echo $room['max_guest']; ?></span>
                                        <span class="spec-pill"><i class="fa-solid fa-bed"></i> <?php echo htmlspecialchars($room['bed_type'] ?: 'Standard Bed'); ?></span>
                                        <?php if (!empty($room['size'])): ?>
                                            <span class="spec-pill"><i class="fa-solid fa-ruler-combined"></i> <?php echo htmlspecialchars($room['size']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($room['facilities'])): ?>
                                        <div style="font-size: 11px; color: var(--slate-500); margin-top: 5px; max-width: 320px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($room['facilities']); ?>">
                                            <i class="fa-solid fa-circle-check" style="color: var(--success); font-size: 10px;"></i> <?php echo htmlspecialchars($room['facilities']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- BASE RATE -->
                                <td>
                                    <span class="rate-val">৳<?php echo number_format($room['price']); ?></span>
                                </td>

                                <!-- WEEKDAY RATE -->
                                <td>
                                    <?php if (!empty($room['weekday_price'])): ?>
                                        <span class="rate-wkday">৳<?php echo number_format($room['weekday_price']); ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--slate-400); font-size: 11px;">Default</span>
                                    <?php endif; ?>
                                </td>

                                <!-- WEEKEND RATE -->
                                <td>
                                    <?php if (!empty($room['weekend_price'])): ?>
                                        <span class="rate-wkend">৳<?php echo number_format($room['weekend_price']); ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--slate-400); font-size: 11px;">Default</span>
                                    <?php endif; ?>
                                </td>

                                <!-- DATE OVERRIDES -->
                                <td>
                                    <?php if ($overrideCount > 0): ?>
                                        <span class="spec-pill" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">
                                            <i class="fa-solid fa-calendar-days"></i> <?php echo $overrideCount; ?> Date(s)
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--slate-400); font-size: 11px;">None</span>
                                    <?php endif; ?>
                                </td>

                                <!-- GALLERY STATUS -->
                                <td>
                                    <div style="font-size: 12px; font-weight: 700; color: var(--slate-700);">
                                        <i class="fa-regular fa-image" style="color: var(--primary);"></i> <?php echo $media['images']; ?> Photos
                                        <?php if ($hasVideo): ?>
                                            <span style="color: #059669; margin-left: 4px;"><i class="fa-solid fa-circle-play"></i> Video</span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- STATUS -->
                                <td>
                                    <a href="?toggle_status=<?php echo $room['id']; ?>" 
                                       class="status-pill <?php echo $room['status'] == 1 ? 'active' : 'inactive'; ?>"
                                       title="Click to toggle active/inactive status">
                                        <i class="fa-solid <?php echo $room['status'] == 1 ? 'fa-circle-check' : 'fa-circle-xmark'; ?>"></i>
                                        <?php echo $room['status'] == 1 ? 'Active' : 'Inactive'; ?>
                                    </a>
                                </td>

                                <!-- ACTIONS -->
                                <td style="text-align: right;">
                                    <div class="action-btns-wrap">
                                        <!-- Edit Room Details -->
                                        <button type="button" 
                                                class="tbl-act-btn btn-act-edit" 
                                                onclick='openEditModal(<?php echo htmlspecialchars(json_encode($room), ENT_QUOTES, "UTF-8"); ?>)'
                                                title="Edit Room Specs & Pricing">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </button>

                                        <!-- Media & Gallery -->
                                        <button type="button" 
                                                class="tbl-act-btn btn-act-gallery" 
                                                onclick="openGalleryModal(<?php echo $room['id']; ?>, '<?php echo htmlspecialchars(addslashes($room['name'])); ?>')"
                                                title="Manage Photos & Video Tour">
                                            <i class="fa-solid fa-photo-film"></i> Gallery
                                        </button>

                                        <!-- Date Pricing -->
                                        <button type="button" 
                                                class="tbl-act-btn btn-act-price" 
                                                onclick="openPriceModal(<?php echo $room['id']; ?>, '<?php echo htmlspecialchars(addslashes($room['name'])); ?>')"
                                                title="Custom Holiday Date Pricing">
                                            <i class="fa-solid fa-calendar-days"></i>
                                        </button>

                                        <!-- Live Preview on room-details.php -->
                                        <a href="../../room-details.php?id=<?php echo $room['id']; ?>" 
                                           target="_blank" 
                                           class="tbl-act-btn btn-act-view" 
                                           title="Preview Live Page">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>

                                        <!-- Delete -->
                                        <a href="?delete_room=<?php echo $room['id']; ?>" 
                                           class="tbl-act-btn btn-act-del" 
                                           onclick="return confirm('Are you sure you want to delete room \'<?php echo htmlspecialchars(addslashes($room['name'])); ?>\'? This action cannot be undone.');"
                                           title="Delete Room">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 40px; color: var(--slate-400);">
                                    No rooms found in system. Click "Add New Room" above to create one.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- ==============================================
     ADD ROOM MODAL
     ============================================== -->
<div class="modal-overlay" id="addRoomModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="fa-solid fa-plus" style="color: var(--primary);"></i> Add New Room / Cottage</h3>
            <button type="button" class="modal-close-btn" onclick="closeModal('addRoomModal')">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <div class="modal-body">
                <div class="form-grid-2">
                    <div class="form-group-full">
                        <label class="fg-label">Room / Cottage Name *</label>
                        <input type="text" name="name" class="fg-input" placeholder="e.g. Bamboo Family Cottage" required>
                    </div>

                    <div>
                        <label class="fg-label">Base Rate (BDT) *</label>
                        <input type="number" name="price" class="fg-input" placeholder="e.g. 5500" required>
                    </div>

                    <div>
                        <label class="fg-label">Max Guests *</label>
                        <input type="number" name="max_guest" class="fg-input" value="2" min="1" required>
                    </div>

                    <div>
                        <label class="fg-label">Weekday Price (BDT) <small style="color:var(--slate-400)">(Optional)</small></label>
                        <input type="number" name="weekday_price" class="fg-input" placeholder="Leave blank to use base">
                    </div>

                    <div>
                        <label class="fg-label">Weekend Price (BDT) <small style="color:var(--slate-400)">(Optional)</small></label>
                        <input type="number" name="weekend_price" class="fg-input" placeholder="Leave blank to use base">
                    </div>

                    <div>
                        <label class="fg-label">Bed Setup</label>
                        <input type="text" name="bed_type" class="fg-input" placeholder="e.g. Queen Deluxe Bed">
                    </div>

                    <div>
                        <label class="fg-label">Status</label>
                        <select name="status" class="fg-select">
                            <option value="1">Active (Bookable)</option>
                            <option value="0">Inactive (Hidden)</option>
                        </select>
                    </div>

                    <div>
                        <label class="fg-label">Room Size</label>
                        <input type="text" name="size" class="fg-input" placeholder="e.g. 280 sq ft">
                    </div>

                    <div>
                        <label class="fg-label">Smoking Policy</label>
                        <input type="text" name="smoking" class="fg-input" placeholder="e.g. Non-Smoking">
                    </div>

                    <div class="form-group-full">
                        <label class="fg-label">Primary Card Photo *</label>
                        <input type="file" name="image" class="fg-input" accept="image/*" required>
                        <small style="color: var(--slate-500); font-size: 11px;">This image appears on resort-details.php room cards and as the main photo.</small>
                    </div>

                    <div class="form-group-full">
                        <label class="fg-label">Room Description</label>
                        <textarea name="description" class="fg-textarea" placeholder="Detailed description of room ambience, view, and furnishings..."></textarea>
                    </div>

                    <div class="form-group-full">
                        <label class="fg-label">Room Facilities (সুযোগ-সুবিধাসমূহ) <small style="color:var(--slate-400)">(Comma-separated)</small></label>
                        <input type="text" name="facilities" id="add_facilities" class="fg-input" value="এটাচ বাথরুম, ২৪/৭ পানি সাপ্লাই, খাবার পানি, সাবান, টিস্যু, শ্যাম্পু, হ্যামক, দোলনা, জেনারেটর, সৌর বিদ্যুৎ, রেস্টুরেন্ট">
                        <div style="display:flex; flex-wrap:wrap; gap:6px; margin-top:8px;">
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', 'এটাচ বাথরুম')">+ এটাচ বাথরুম</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', '২৪/৭ পানি সাপ্লাই')">+ ২৪/৭ পানি সাপ্লাই</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', 'খাবার পানি')">+ খাবার পানি</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', 'সাবান')">+ সাবান</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', 'টিস্যু')">+ টিস্যু</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', 'শ্যাম্পু')">+ শ্যাম্পু</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', 'হ্যামক')">+ হ্যামক</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', 'দোলনা')">+ দোলনা</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', 'জেনারেটর')">+ জেনারেটর</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', 'সৌর বিদ্যুৎ')">+ সৌর বিদ্যুৎ</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('add_facilities', 'রেস্টুরেন্ট')">+ রেস্টুরেন্ট</span>
                        </div>
                    </div>

                    <div class="form-group-full">
                        <label class="fg-label">Other Amenities / Services <small style="color:var(--slate-400)">(Optional)</small></label>
                        <input type="text" name="amenities" class="fg-input" placeholder="e.g. Free Wi-Fi, Fresh Linens">
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('addRoomModal')">Cancel</button>
                <button type="submit" name="create_room" class="btn-submit">
                    <i class="fa-solid fa-plus"></i> Create Room
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==============================================
     EDIT ROOM DETAILS MODAL
     ============================================== -->
<div class="modal-overlay" id="editRoomModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="fa-solid fa-pen-to-square" style="color: var(--primary);"></i> Edit Room Details</h3>
            <button type="button" class="modal-close-btn" onclick="closeModal('editRoomModal')">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="room_id" id="edit_room_id">

            <div class="modal-body">
                <div class="form-grid-2">
                    <div class="form-group-full">
                        <label class="fg-label">Room / Cottage Name *</label>
                        <input type="text" name="name" id="edit_name" class="fg-input" required>
                    </div>

                    <div>
                        <label class="fg-label">Base Rate (BDT) *</label>
                        <input type="number" name="price" id="edit_price" class="fg-input" required>
                    </div>

                    <div>
                        <label class="fg-label">Max Guests *</label>
                        <input type="number" name="max_guest" id="edit_max_guest" class="fg-input" required>
                    </div>

                    <div>
                        <label class="fg-label">Weekday Price (BDT)</label>
                        <input type="number" name="weekday_price" id="edit_weekday_price" class="fg-input" placeholder="Leave blank to use base">
                    </div>

                    <div>
                        <label class="fg-label">Weekend Price (BDT)</label>
                        <input type="number" name="weekend_price" id="edit_weekend_price" class="fg-input" placeholder="Leave blank to use base">
                    </div>

                    <div>
                        <label class="fg-label">Bed Setup</label>
                        <input type="text" name="bed_type" id="edit_bed_type" class="fg-input">
                    </div>

                    <div>
                        <label class="fg-label">Status</label>
                        <select name="status" id="edit_status" class="fg-select">
                            <option value="1">Active (Bookable)</option>
                            <option value="0">Inactive (Hidden)</option>
                        </select>
                    </div>

                    <div>
                        <label class="fg-label">Room Size</label>
                        <input type="text" name="size" id="edit_size" class="fg-input" placeholder="e.g. 280 sq ft">
                    </div>

                    <div>
                        <label class="fg-label">Smoking Policy</label>
                        <input type="text" name="smoking" id="edit_smoking" class="fg-input" placeholder="e.g. Non-Smoking">
                    </div>

                    <div class="form-group-full">
                        <label class="fg-label">Replace Primary Card Photo <small style="color:var(--slate-400)">(Optional)</small></label>
                        <input type="file" name="image" class="fg-input" accept="image/*">
                        <small style="color: var(--slate-500); font-size: 11px;">Upload a new image only if you wish to overwrite the current primary photo.</small>
                    </div>

                    <div class="form-group-full">
                        <label class="fg-label">Room Description</label>
                        <textarea name="description" id="edit_description" class="fg-textarea" rows="3"></textarea>
                    </div>

                    <div class="form-group-full">
                        <label class="fg-label">Room Facilities (সুযোগ-সুবিধাসমূহ) <small style="color:var(--slate-400)">(Comma-separated)</small></label>
                        <input type="text" name="facilities" id="edit_facilities" class="fg-input">
                        <div style="display:flex; flex-wrap:wrap; gap:6px; margin-top:8px;">
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', 'এটাচ বাথরুম')">+ এটাচ বাথরুম</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', '২৪/৭ পানি সাপ্লাই')">+ ২৪/৭ পানি সাপ্লাই</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', 'খাবার পানি')">+ খাবার পানি</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', 'সাবান')">+ সাবান</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', 'টিস্যু')">+ টিস্যু</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', 'শ্যাম্পু')">+ শ্যাম্পু</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', 'হ্যামক')">+ হ্যামক</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', 'দোলনা')">+ দোলনা</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', 'জেনারেটর')">+ জেনারেটর</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', 'সৌর বিদ্যুৎ')">+ সৌর বিদ্যুৎ</span>
                            <span class="facility-preset-tag" onclick="appendFacilityTag('edit_facilities', 'রেস্টুরেন্ট')">+ রেস্টুরেন্ট</span>
                        </div>
                    </div>

                    <div class="form-group-full">
                        <label class="fg-label">Other Amenities / Services <small style="color:var(--slate-400)">(Optional)</small></label>
                        <input type="text" name="amenities" id="edit_amenities" class="fg-input">
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('editRoomModal')">Cancel</button>
                <button type="submit" name="update_room" class="btn-submit">
                    <i class="fa-solid fa-floppy-disk"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==============================================
     ROOM GALLERY & VIDEO MEDIA MODAL
     ============================================== -->
<div class="modal-overlay" id="galleryRoomModal">
    <div class="modal-box" style="max-width: 760px;">
        <div class="modal-header">
            <h3 id="galleryModalTitle"><i class="fa-solid fa-photo-film" style="color: var(--primary);"></i> Room Gallery & Video Tour</h3>
            <button type="button" class="modal-close-btn" onclick="closeModal('galleryRoomModal')">&times;</button>
        </div>
        <div class="modal-body">
            <!-- Upload Form -->
            <form method="POST" enctype="multipart/form-data" class="gallery-uploader-card" id="galleryUploadForm">
                <input type="hidden" name="room_id" id="gallery_room_id">

                <div class="form-grid-2">
                    <div>
                        <label class="fg-label">Upload Photos <small style="color:var(--slate-500)">(Select Multiple)</small></label>
                        <input type="file" name="gallery_images[]" class="fg-input" accept="image/*" multiple>
                    </div>

                    <div>
                        <label class="fg-label">Upload / Replace Video Tour <small style="color:var(--slate-500)">(MP4/WEBM)</small></label>
                        <input type="file" name="gallery_video" class="fg-input" accept="video/*">
                    </div>
                </div>

                <button type="submit" name="upload_gallery_media" class="btn-submit" style="width: 100%; justify-content: center; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Upload Media Assets
                </button>
            </form>

            <h4 style="margin: 20px 0 10px 0; font-size: 14px; font-weight: 800; color: var(--dark);">
                Current Photo & Video Assets
            </h4>
            <div class="gallery-media-grid" id="gallery_container">
                <div style="color: var(--slate-400); font-size: 13px; grid-column: span 3; text-align: center; padding: 30px;">
                    <i class="fa-solid fa-spinner fa-spin"></i> Loading assets...
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeModal('galleryRoomModal')">Close</button>
        </div>
    </div>
</div>

<!-- ==============================================
     CUSTOM DATE PRICING MODAL
     ============================================== -->
<div class="modal-overlay" id="priceRoomModal">
    <div class="modal-box" style="max-width: 520px;">
        <div class="modal-header">
            <h3 id="priceModalTitle"><i class="fa-solid fa-calendar-days" style="color: var(--warning);"></i> Custom Date Rates</h3>
            <button type="button" class="modal-close-btn" onclick="closeModal('priceRoomModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST">
                <input type="hidden" name="room_id" id="price_room_id">

                <div style="margin-bottom: 14px;">
                    <label class="fg-label">Select Holiday / Peak Date(s) *</label>
                    <input type="text" name="dates" id="price_dates" class="fg-input" placeholder="Click to choose dates" required>
                </div>

                <div style="margin-bottom: 16px;">
                    <label class="fg-label">Override Nightly Price (BDT) *</label>
                    <input type="number" name="price" class="fg-input" placeholder="e.g. 7500" required>
                </div>

                <button type="submit" name="add_date_price" class="btn-submit" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <i class="fa-solid fa-check"></i> Apply Custom Price
                </button>
            </form>

            <h4 style="margin: 24px 0 10px 0; font-size: 13px; font-weight: 800; color: var(--dark);">
                Currently Active Overrides
            </h4>
            <div class="date-price-list-wrap" id="price_list_container">
                <div style="color: var(--slate-400); font-size: 13px; text-align: center; padding: 15px;">Loading...</div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeModal('priceRoomModal')">Close</button>
        </div>
    </div>
</div>

<!-- ==============================================
     JAVASCRIPT CONTROLLERS
     ============================================== -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
// Sidebar Toggle
const toggleBtn = document.getElementById('toggle-btn');
const sidebar = document.getElementById('sidebar');
const topbar = document.querySelector('.topbar');
const main = document.querySelector('.main');

if (toggleBtn) {
    toggleBtn.onclick = function() {
        sidebar.classList.toggle('close');
        if (topbar) topbar.classList.toggle('expand');
        if (main) main.classList.toggle('expand');
    };
}

// Flatpickr for custom date pricing
flatpickr("#price_dates", {
    mode: "multiple",
    dateFormat: "Y-m-d",
    minDate: "today",
    conjunction: ", "
});

function openAddModal() {
    document.getElementById('addRoomModal').style.display = 'flex';
}

function openEditModal(room) {
    document.getElementById('edit_room_id').value = room.id;
    document.getElementById('edit_name').value = room.name;
    document.getElementById('edit_price').value = room.price;
    document.getElementById('edit_weekday_price').value = room.weekday_price !== null ? room.weekday_price : '';
    document.getElementById('edit_weekend_price').value = room.weekend_price !== null ? room.weekend_price : '';
    document.getElementById('edit_max_guest').value = room.max_guest;
    document.getElementById('edit_bed_type').value = room.bed_type || '';
    document.getElementById('edit_status').value = room.status;
    document.getElementById('edit_size').value = room.size || '';
    document.getElementById('edit_smoking').value = room.smoking || '';
    document.getElementById('edit_description').value = room.description || '';
    document.getElementById('edit_facilities').value = room.facilities || '';
    document.getElementById('edit_amenities').value = room.amenities || '';

    document.getElementById('editRoomModal').style.display = 'flex';
}

function appendFacilityTag(inputId, tag) {
    const input = document.getElementById(inputId);
    if (!input) return;
    let val = input.value.trim();
    if (!val) {
        input.value = tag;
    } else {
        const parts = val.split(',').map(s => s.trim());
        if (!parts.includes(tag)) {
            parts.push(tag);
            input.value = parts.join(', ');
        }
    }
}

function openPriceModal(roomId, roomName) {
    document.getElementById('price_room_id').value = roomId;
    document.getElementById('priceModalTitle').innerHTML = '<i class="fa-solid fa-calendar-days" style="color:var(--warning);"></i> Date Rates - ' + roomName;
    document.getElementById('priceRoomModal').style.display = 'flex';
    loadCustomPrices(roomId);
}

function loadCustomPrices(roomId) {
    const container = document.getElementById('price_list_container');
    container.innerHTML = '<div style="color: var(--slate-400); font-size: 13px; text-align: center; padding: 15px;">Loading overrides...</div>';

    fetch('../../get-gallery.php?room_date_prices=1&room_id=' + roomId)
        .then(res => res.json())
        .then(data => {
            if (!data || data.length === 0) {
                container.innerHTML = '<div style="color: var(--slate-400); font-size: 13px; text-align:center; padding: 15px;">No active date price overrides.</div>';
                return;
            }
            let html = '';
            data.forEach(item => {
                html += `
                    <div class="date-price-row">
                        <span><strong>${item.date}</strong>: ৳${Number(item.price).toLocaleString()}</span>
                        <a href="?delete_date_price=${item.id}" onclick="return confirm('Remove rate override for ${item.date}?')" title="Delete override">
                            <i class="fa-solid fa-trash-can"></i>
                        </a>
                    </div>
                `;
            });
            container.innerHTML = html;
        })
        .catch(() => {
            container.innerHTML = '<div style="color: var(--danger); font-size: 13px; text-align:center;">Failed to load data.</div>';
        });
}

function openGalleryModal(roomId, roomName) {
    document.getElementById('gallery_room_id').value = roomId;
    if (roomName) {
        document.getElementById('galleryModalTitle').innerHTML = '<i class="fa-solid fa-photo-film" style="color:var(--primary);"></i> Media Gallery - ' + roomName;
    } else {
        const row = document.querySelector(`tr[data-room-id="${roomId}"]`);
        const name = row ? (row.dataset.roomName || 'Room #' + roomId) : 'Room #' + roomId;
        document.getElementById('galleryModalTitle').innerHTML = '<i class="fa-solid fa-photo-film" style="color:var(--primary);"></i> Media Gallery - ' + name;
    }
    document.getElementById('galleryRoomModal').style.display = 'flex';
    loadGallery(roomId);
}

function loadGallery(roomId) {
    const container = document.getElementById('gallery_container');
    container.innerHTML = '<div style="color: var(--slate-400); font-size: 13px; grid-column: span 3; text-align: center; padding: 25px;"><i class="fa-solid fa-spinner fa-spin"></i> Loading media...</div>';

    fetch('../../get-gallery.php?room_id=' + roomId + '&_t=' + Date.now(), {
        cache: 'no-store'
    })
        .then(res => res.json())
        .then(data => {
            if (!data || data.length === 0) {
                container.innerHTML = '<div style="color: var(--slate-400); font-size: 13px; grid-column: span 3; text-align: center; padding: 25px;"><i class="fa-regular fa-image" style="font-size:24px;display:block;margin-bottom:8px;opacity:0.5;"></i>No photos or video uploaded yet for this room. Use the upload box above.</div>';
                return;
            }
            let html = '';
            data.forEach(item => {
                const fileSrc = '../../assets/images/rooms/' + item.file + '?v=' + Date.now();
                const isPrimary = Number(item.is_primary) === 1;

                if (item.type === 'image') {
                    html += `
                        <div class="gallery-item-card" id="gallery_card_${item.id}">
                            <div style="position: relative;">
                                <img src="${fileSrc}" alt="Room photo" onerror="this.onerror=null;this.src='../../assets/images/placeholder.jpg';">
                                ${isPrimary ? '<span style="position: absolute; top: 6px; left: 6px; background: #059669; color: #fff; font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.15);"><i class="fa-solid fa-star"></i> Primary</span>' : ''}
                            </div>
                            <div class="gallery-item-footer">
                                ${isPrimary 
                                    ? '<button type="button" class="set-main-link is-primary" disabled><i class="fa-solid fa-check"></i> Main</button>'
                                    : `<button type="button" class="set-main-link" onclick="setPrimaryImage('${encodeURIComponent(item.file)}', ${roomId}, this)" title="Set this image as primary thumbnail"><i class="fa-regular fa-star"></i> Set Main</button>`
                                }
                                <button type="button" class="del-media-link" onclick="deleteGalleryItem(${item.id}, ${roomId}, this)" title="Delete Photo">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>
                    `;
                } else {
                    html += `
                        <div class="gallery-item-card" id="gallery_card_${item.id}" style="border: 2px solid var(--primary);">
                            <div style="position: relative;">
                                <video src="${fileSrc}" preload="metadata" muted controls style="height:90px;width:100%;object-fit:cover;display:block;"></video>
                                <div style="position: absolute; top: 4px; left: 4px; background: rgba(15,23,42,0.85); color: #fff; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 800;">
                                    <i class="fa-solid fa-video"></i> VIDEO TOUR
                                </div>
                            </div>
                            <div class="gallery-item-footer">
                                <span style="font-size: 11px; font-weight: 800; color: #059669;">Room Tour</span>
                                <button type="button" class="del-media-link" onclick="deleteGalleryItem(${item.id}, ${roomId}, this)" title="Delete Video">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>
                    `;
                }
            });
            container.innerHTML = html;
        })
        .catch(() => {
            container.innerHTML = '<div style="color: var(--danger); font-size: 13px; grid-column: span 3; text-align: center; padding: 20px;">Error loading gallery assets. Please try again.</div>';
        });
}

function deleteGalleryItem(itemId, roomId, btnEl) {
    if (!confirm('Are you sure you want to delete this media asset? It will be removed immediately.')) {
        return;
    }

    const card = document.getElementById('gallery_card_' + itemId);
    if (card) {
        card.style.opacity = '0.3';
        card.style.pointerEvents = 'none';
    }

    if (btnEl) {
        btnEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
        btnEl.disabled = true;
    }

    fetch('rooms.php?delete_gallery_media=' + itemId + '&ajax=1', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if (data && data.status === 'success') {
            if (card) {
                card.style.transition = 'all 0.3s ease';
                card.style.transform = 'scale(0.8)';
                card.style.opacity = '0';
                setTimeout(() => {
                    card.remove();
                    const container = document.getElementById('gallery_container');
                    if (container && container.querySelectorAll('.gallery-item-card').length === 0) {
                        loadGallery(roomId);
                    }
                }, 300);
            } else {
                loadGallery(roomId);
            }
        } else {
            alert('Failed to delete media asset: ' + (data.message || 'Unknown error'));
            if (card) {
                card.style.opacity = '1';
                card.style.pointerEvents = 'auto';
            }
            if (btnEl) {
                btnEl.innerHTML = '<i class="fa-solid fa-trash-can"></i>';
                btnEl.disabled = false;
            }
        }
    })
    .catch(err => {
        console.error(err);
        alert('An error occurred while deleting the media item.');
        if (card) {
            card.style.opacity = '1';
            card.style.pointerEvents = 'auto';
        }
        if (btnEl) {
            btnEl.innerHTML = '<i class="fa-solid fa-trash-can"></i>';
            btnEl.disabled = false;
        }
    });
}

function setPrimaryImage(fileName, roomId, btnEl) {
    if (btnEl) {
        btnEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
        btnEl.disabled = true;
    }

    fetch('rooms.php?set_primary_image=' + encodeURIComponent(fileName) + '&room_id=' + roomId + '&ajax=1', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if (data && data.status === 'success') {
            loadGallery(roomId);
        } else {
            alert('Failed to set primary image.');
            if (btnEl) {
                btnEl.innerHTML = '<i class="fa-regular fa-star"></i> Set Main';
                btnEl.disabled = false;
            }
        }
    })
    .catch(err => {
        console.error(err);
        alert('An error occurred while setting the primary image.');
        if (btnEl) {
            btnEl.innerHTML = '<i class="fa-regular fa-star"></i> Set Main';
            btnEl.disabled = false;
        }
    });
}

// Handle AJAX form submission for gallery uploads
const galleryUploadForm = document.getElementById('galleryUploadForm');
if (galleryUploadForm) {
    galleryUploadForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const roomId = document.getElementById('gallery_room_id').value;
        const submitBtn = this.querySelector('button[type="submit"]');
        const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';

        const fileImgs = this.querySelector('input[name="gallery_images[]"]');
        const fileVid = this.querySelector('input[name="gallery_video"]');
        const hasImgs = fileImgs && fileImgs.files && fileImgs.files.length > 0;
        const hasVid = fileVid && fileVid.files && fileVid.files.length > 0;

        if (!hasImgs && !hasVid) {
            alert('Please select at least one photo or video to upload.');
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Uploading Media Assets...';
        }

        const formData = new FormData(this);
        formData.append('upload_gallery_media', '1');
        formData.append('ajax', '1');

        fetch('rooms.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origBtnHtml;
            }
            if (data && data.status === 'success') {
                galleryUploadForm.reset();
                document.getElementById('gallery_room_id').value = roomId;
                loadGallery(roomId);
            } else {
                alert(data.message || 'Upload failed.');
            }
        })
        .catch(err => {
            console.error(err);
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origBtnHtml;
            }
            galleryUploadForm.submit();
        });
    });
}

// Auto-open gallery modal if redirected with ?open_gallery=ID
window.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const openId = urlParams.get('open_gallery');
    if (openId) {
        openGalleryModal(openId);
    }
});

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Window click to close
window.onclick = function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.style.display = 'none';
    }
};

// Escape key to close
window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay').forEach(m => m.style.display = 'none');
    }
});

// Client-side filtering by status tabs
function filterTable(status, btn) {
    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');

    const rows = document.querySelectorAll('#roomsDataTable tbody tr');
    rows.forEach(r => {
        const rowStatus = r.dataset.status;
        if (status === 'all' || rowStatus === status) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}

// Client-side search input
function searchTable() {
    const q = document.getElementById('tableSearchInput').value.toLowerCase().trim();
    const rows = document.querySelectorAll('#roomsDataTable tbody tr');

    rows.forEach(r => {
        const text = r.innerText.toLowerCase();
        if (text.includes(q)) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}
</script>

</body>
</html>
