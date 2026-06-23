<?php
include 'config.php';

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

$success = $_SESSION['success_msg'] ?? '';
$error = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);

/*
|--------------------------------------------------------------------------
| ADD ROOM ACTIONS
|--------------------------------------------------------------------------
*/
if (isset($_POST['create_room'])) {
    $resort_id = 1;
    $name = $conn->real_escape_string($_POST['name']);
    $price = (int)$_POST['price'];
    $weekday_price = $_POST['weekday_price'] === '' ? null : (int)$_POST['weekday_price'];
    $weekend_price = $_POST['weekend_price'] === '' ? null : (int)$_POST['weekend_price'];
    $max_guest = (int)$_POST['max_guest'];
    $bed_type = $conn->real_escape_string($_POST['bed_type']);
    $status = (int)$_POST['status'];
    $description = $conn->real_escape_string($_POST['description']);
    $size = $conn->real_escape_string($_POST['size']);
    $smoking = $conn->real_escape_string($_POST['smoking']);
    
    // Handle primary image upload
    $imageName = "placeholder.jpg";
    if (isset($_FILES['image']) && $_FILES['image']['name'] != '') {
        $imageName = time() . '_' . $_FILES['image']['name'];
        $tmpName = $_FILES['image']['tmp_name'];
        $uploadPath = "../../assets/images/rooms/" . $imageName;
        move_uploaded_file($tmpName, $uploadPath);
    }

    $stmt = $conn->prepare("INSERT INTO rooms (resort_id, name, price, weekday_price, weekend_price, max_guest, bed_type, image, status, description, size, smoking) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isiiiiisisss", $resort_id, $name, $price, $weekday_price, $weekend_price, $max_guest, $bed_type, $imageName, $status, $description, $size, $smoking);
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Room added successfully!";
    } else {
        $_SESSION['error_msg'] = "Error adding room: " . $conn->error;
    }
    $stmt->close();
    header("Location: rooms.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| EDIT ROOM ACTIONS
|--------------------------------------------------------------------------
*/
if (isset($_POST['update_room'])) {
    $id = (int)$_POST['room_id'];
    $name = $conn->real_escape_string($_POST['name']);
    $price = (int)$_POST['price'];
    $weekday_price = $_POST['weekday_price'] === '' ? null : (int)$_POST['weekday_price'];
    $weekend_price = $_POST['weekend_price'] === '' ? null : (int)$_POST['weekend_price'];
    $max_guest = (int)$_POST['max_guest'];
    $bed_type = $conn->real_escape_string($_POST['bed_type']);
    $status = (int)$_POST['status'];
    $description = $conn->real_escape_string($_POST['description']);
    $size = $conn->real_escape_string($_POST['size']);
    $smoking = $conn->real_escape_string($_POST['smoking']);
    
    // Handle primary image upload if any
    $image_update = "";
    if (isset($_FILES['image']) && $_FILES['image']['name'] != '') {
        $imageName = time() . '_' . $_FILES['image']['name'];
        $tmpName = $_FILES['image']['tmp_name'];
        $uploadPath = "../../assets/images/rooms/" . $imageName;
        if (move_uploaded_file($tmpName, $uploadPath)) {
            $image_update = ", image='$imageName'";
        }
    }

    $stmt = $conn->prepare("UPDATE rooms SET name=?, price=?, weekday_price=?, weekend_price=?, max_guest=?, bed_type=?, status=?, description=?, size=?, smoking=? $image_update WHERE id=?");
    $stmt->bind_param("siiiiisissi", $name, $price, $weekday_price, $weekend_price, $max_guest, $bed_type, $status, $description, $size, $smoking, $id);
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Room updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Error updating room: " . $conn->error;
    }
    $stmt->close();
    header("Location: rooms.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| CUSTOM DATE PRICING ACTIONS
|--------------------------------------------------------------------------
*/
if (isset($_POST['add_date_price'])) {
    $room_id = (int)$_POST['room_id'];
    $dates_raw = $_POST['dates']; // Can be comma-separated or range from flatpickr
    $price = (int)$_POST['price'];

    if (empty($dates_raw)) {
        $_SESSION['error_msg'] = "Please select at least one date.";
    } else {
        // Flatpickr might send multiple dates like "2026-06-15, 2026-06-16"
        $dates = explode(", ", $dates_raw);
        $success_count = 0;
        foreach ($dates as $date_str) {
            $date = trim($date_str);
            if (!empty($date)) {
                $stmt = $conn->prepare("INSERT INTO room_date_prices (room_id, date, price) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE price = ?");
                $stmt->bind_param("isii", $room_id, $date, $price, $price);
                if ($stmt->execute()) {
                    $success_count++;
                }
                $stmt->close();
            }
        }
        $_SESSION['success_msg'] = "Custom price set for $success_count dates!";
    }
    header("Location: rooms.php");
    exit();
}

if (isset($_GET['delete_date_price'])) {
    $id = (int)$_GET['delete_date_price'];
    $conn->query("DELETE FROM room_date_prices WHERE id = $id");
    $_SESSION['success_msg'] = "Custom date price deleted.";
    header("Location: rooms.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| ROOM GALLERY MEDIA ACTIONS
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
                $tmpName = $files['tmp_name'][$i];
                $uploadPath = "../../assets/images/rooms/" . $fileName;
                if (move_uploaded_file($tmpName, $uploadPath)) {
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

    // Handle Single Video (replace existing video if one exists)
    if (isset($_FILES['gallery_video']) && $_FILES['gallery_video']['name'] != '') {
        $file = $_FILES['gallery_video'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            // Delete old video files and DB records for this room
            $checkVideo = $conn->query("SELECT id, file FROM room_gallery WHERE room_id = $room_id AND type = 'video'");
            if ($checkVideo) {
                while ($oldVideo = $checkVideo->fetch_assoc()) {
                    $oldPath = "../../assets/images/rooms/" . $oldVideo['file'];
                    if (file_exists($oldPath)) {
                        unlink($oldPath);
                    }
                    $conn->query("DELETE FROM room_gallery WHERE id = " . $oldVideo['id']);
                }
            }

            // Upload the new video
            $baseName = preg_replace("/[^a-zA-Z0-9._-]/", "_", basename($file['name']));
            $fileName = time() . '_video_' . $baseName;
            $tmpName = $file['tmp_name'];
            $uploadPath = "../../assets/images/rooms/" . $fileName;
            if (move_uploaded_file($tmpName, $uploadPath)) {
                $stmt = $conn->prepare("INSERT INTO room_gallery (room_id, type, file) VALUES (?, 'video', ?)");
                $stmt->bind_param("is", $room_id, $fileName);
                if ($stmt->execute()) {
                    $uploaded_any = true;
                }
                $stmt->close();
            }
        }
    }

    if ($uploaded_any) {
        $_SESSION['success_msg'] = "Gallery media uploaded successfully!";
    } else {
        $_SESSION['error_msg'] = "No files uploaded or upload failed.";
    }
    header("Location: rooms.php");
    exit();
}

if (isset($_GET['delete_gallery_media'])) {
    $id = (int)$_GET['delete_gallery_media'];
    $res = $conn->query("SELECT file FROM room_gallery WHERE id = $id");
    if ($row = $res->fetch_assoc()) {
        $filePath = "../../assets/images/rooms/" . $row['file'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        $conn->query("DELETE FROM room_gallery WHERE id = $id");
        $_SESSION['success_msg'] = "Gallery media deleted.";
    }
    header("Location: rooms.php");
    exit();
}

// Fetch all rooms
$rooms_query = "SELECT r.*, res.name as resort_name FROM rooms r LEFT JOIN resorts res ON r.resort_id = res.id ORDER BY r.id ASC";
$rooms_result = $conn->query($rooms_query);

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Room Management - Bondhu Travel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background: #f8fafc;
        }

        .page {
            padding: 30px;
        }

        .page-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .page-title h1 {
            font-size: 28px;
            color: #0f172a;
            font-weight: 800;
        }

        .page-title p {
            color: #64748b;
            margin-top: 6px;
        }

        .alert-success {
            background: #dcfce7;
            color: #15803d;
            padding: 16px;
            border-radius: 14px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            padding: 16px;
            border-radius: 14px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .card {
            background: #fff;
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
            border: 1px solid #f1f5f9;
            margin-bottom: 30px;
        }

        /* Modern Table styling */
        table.modern-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.modern-table th {
            background: #f8fafc;
            padding: 16px 14px;
            font-size: 12px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #cbd5e1;
        }

        table.modern-table td {
            padding: 16px 14px;
            font-size: 14px;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        table.modern-table tr:hover {
            background: #f8fafc;
        }

        .room-thumb {
            width: 80px;
            height: 55px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
            gap: 6px;
        }

        .status-active {
            background: #dcfce7;
            color: #15803d;
        }

        .status-inactive {
            background: #fee2e2;
            color: #dc2626;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            color: #fff;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            margin-right: 6px;
        }

        .btn-edit { background: #2563eb; }
        .btn-edit:hover { background: #1d4ed8; }
        .btn-price { background: #f59e0b; }
        .btn-price:hover { background: #d97706; }
        .btn-gallery { background: #10b981; }
        .btn-gallery:hover { background: #059669; }

        /* MODAL STYLES */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
            z-index: 10000;
            padding: 20px;
            overflow-y: auto;
        }

        .modal-content {
            background: #fff;
            border-radius: 24px;
            width: 100%;
            max-width: 650px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
            overflow: hidden;
            animation: modalFadeIn 0.3s ease;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            margin: auto;
        }

        @keyframes modalFadeIn {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .modal-header {
            padding: 20px 24px;
            background: #0f172a;
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }

        .modal-header h3 {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
        }

        .close-btn {
            font-size: 24px;
            cursor: pointer;
            color: #94a3b8;
            transition: 0.2s;
        }

        .close-btn:hover { color: #fff; }

        .modal-body {
            padding: 24px;
            overflow-y: auto;
            flex-grow: 1;
            flex-shrink: 1;
            min-height: 0;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .form-group-full {
            grid-column: span 2;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 14px;
            outline: none;
            transition: 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .modal-footer {
            padding: 16px 24px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            flex-shrink: 0;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #334155;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-submit {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-submit:hover { background: #1d4ed8; }

        /* Media grid */
        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 12px;
            margin-top: 16px;
        }

        .media-item {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            height: 100px;
            background: #f8fafc;
        }

        .media-item img, .media-item video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .media-delete {
            position: absolute;
            top: 4px;
            right: 4px;
            width: 24px;
            height: 24px;
            background: rgba(239, 68, 68, 0.9);
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            text-decoration: none;
            cursor: pointer;
        }

        .date-price-list {
            margin-top: 20px;
            border-top: 1px solid #e2e8f0;
            padding-top: 15px;
        }

        .date-price-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            background: #f8fafc;
            border-radius: 10px;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .date-price-item a {
            color: #ef4444;
            text-decoration: none;
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>
    <?php include 'header.php'; ?>

    <div class="main">
        <div class="page">
            
            <div class="page-top">
                <div class="page-title">
                    <h1>Manage Rooms</h1>
                    <p>Edit room rates, weekday/weekend pricing, date overrides, and photo galleries</p>
                </div>
                <button class="btn-submit" style="height:46px; border-radius:10px; display:inline-flex; align-items:center; gap:8px; border:none; padding:10px 20px; font-weight:600; cursor:pointer;" onclick="openAddModal()">
                    <i class="fa fa-plus"></i> Add New Room
                </button>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <div style="overflow-x: auto;">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Room Name</th>
                                <th>Resort</th>
                                <th>Base Price</th>
                                <th>Weekday Price</th>
                                <th>Weekend Price</th>
                                <th>Max Guests</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rooms_result->num_rows > 0): ?>
                                <?php while ($room = $rooms_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <img src="../../assets/images/rooms/<?= htmlspecialchars($room['image']) ?>" class="room-thumb" onerror="this.onerror=null;this.src='../../assets/images/placeholder.jpg';">
                                        </td>
                                        <td style="font-weight: 700; color: #0f172a;">
                                            <?= htmlspecialchars($room['name']) ?>
                                        </td>
                                        <td><?= htmlspecialchars($room['resort_name']) ?></td>
                                        <td style="font-weight: 600;">BDT <?= number_format($room['price']) ?></td>
                                        <td style="font-weight: 600; color: #1e3a8a;">
                                            <?= $room['weekday_price'] ? 'BDT ' . number_format($room['weekday_price']) : '<span style="color:#94a3b8">Default</span>' ?>
                                        </td>
                                        <td style="font-weight: 600; color: #b45309;">
                                            <?= $room['weekend_price'] ? 'BDT ' . number_format($room['weekend_price']) : '<span style="color:#94a3b8">Default</span>' ?>
                                        </td>
                                        <td><?= $room['max_guest'] ?> Person(s)</td>
                                        <td>
                                            <?php if ($room['status'] == 1): ?>
                                                <span class="status-badge status-active"><i class="fa fa-circle"></i> Active</span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive"><i class="fa fa-circle"></i> Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn-action btn-edit" onclick="openEditModal(<?= htmlspecialchars(json_encode($room)) ?>)" title="Edit Room Details">
                                                <i class="fa fa-pencil"></i>
                                            </button>
                                            <button class="btn-action btn-price" onclick="openPriceModal(<?= $room['id'] ?>, '<?= htmlspecialchars(addslashes($room['name'])) ?>')" title="Custom Date Prices">
                                                <i class="fa fa-calendar-days"></i>
                                            </button>
                                            <button class="btn-action btn-gallery" onclick="openGalleryModal(<?= $room['id'] ?>, '<?= htmlspecialchars(addslashes($room['name'])) ?>')" title="Manage Photo/Video Gallery">
                                                <i class="fa fa-images"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; color: #94a3b8; padding: 40px;">No rooms found.</td>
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
    <div id="addRoomModal" class="modal">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header">
                <h3>Add New Room</h3>
                <span class="close-btn" onclick="closeModal('addRoomModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group form-group-full">
                        <label>Room Name *</label>
                        <input type="text" name="name" placeholder="e.g. Sea View Deluxe Suite" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Base Price (BDT) *</label>
                        <input type="number" name="price" placeholder="e.g. 5000" required>
                    </div>

                    <div class="form-group">
                        <label>Max Guests *</label>
                        <input type="number" name="max_guest" placeholder="e.g. 2" required>
                    </div>

                    <div class="form-group">
                        <label>Weekday Price (BDT) <small style="color:#64748b">(Leave blank to use Base)</small></label>
                        <input type="number" name="weekday_price" placeholder="Optional">
                    </div>

                    <div class="form-group">
                        <label>Weekend Price (BDT) <small style="color:#64748b">(Leave blank to use Base)</small></label>
                        <input type="number" name="weekend_price" placeholder="Optional">
                    </div>

                    <div class="form-group">
                        <label>Bed Type</label>
                        <input type="text" name="bed_type" placeholder="e.g. King Bed">
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Room Size (e.g. 250 sqft)</label>
                        <input type="text" name="size" placeholder="e.g. 300 sqft">
                    </div>

                    <div class="form-group">
                        <label>Smoking Status</label>
                        <input type="text" name="smoking" placeholder="e.g. Non-Smoking">
                    </div>

                    <div class="form-group form-group-full">
                        <label>Main Image *</label>
                        <input type="file" name="image" required>
                        <small style="color: #64748b">Primary thumbnail image for the room listing.</small>
                    </div>

                    <div class="form-group form-group-full">
                        <label>Description</label>
                        <textarea name="description" rows="3" placeholder="Enter room details description..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('addRoomModal')">Cancel</button>
                <button type="submit" name="create_room" class="btn-submit">Add Room</button>
            </div>
        </form>
    </div>

    <!-- ==============================================
         EDIT ROOM MODAL
         ============================================== -->
    <div id="editRoomModal" class="modal">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header">
                <h3>Edit Room Details</h3>
                <span class="close-btn" onclick="closeModal('editRoomModal')">&times;</span>
            </div>
            <div class="modal-body">
                <input type="hidden" name="room_id" id="edit_room_id">
                
                <div class="form-grid">
                    <div class="form-group form-group-full">
                        <label>Room Name</label>
                        <input type="text" name="name" id="edit_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Base Price (BDT)</label>
                        <input type="number" name="price" id="edit_price" required>
                    </div>

                    <div class="form-group">
                        <label>Max Guests</label>
                        <input type="number" name="max_guest" id="edit_max_guest" required>
                    </div>

                    <div class="form-group">
                        <label>Weekday Price (BDT) <small style="color:#64748b">(Leave blank to use Base)</small></label>
                        <input type="number" name="weekday_price" id="edit_weekday_price">
                    </div>

                    <div class="form-group">
                        <label>Weekend Price (BDT) <small style="color:#64748b">(Leave blank to use Base)</small></label>
                        <input type="number" name="weekend_price" id="edit_weekend_price">
                    </div>

                    <div class="form-group">
                        <label>Bed Type</label>
                        <input type="text" name="bed_type" id="edit_bed_type">
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="edit_status">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Room Size (e.g. 250 sqft)</label>
                        <input type="text" name="size" id="edit_size">
                    </div>

                    <div class="form-group">
                        <label>Smoking Status</label>
                        <input type="text" name="smoking" id="edit_smoking">
                    </div>

                    <div class="form-group form-group-full">
                        <label>Main Image</label>
                        <input type="file" name="image">
                        <small style="color: #64748b">Only upload if you want to replace the current main image.</small>
                    </div>

                    <div class="form-group form-group-full">
                        <label>Description</label>
                        <textarea name="description" id="edit_description" rows="3"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('editRoomModal')">Cancel</button>
                <button type="submit" name="update_room" class="btn-submit">Save Changes</button>
            </div>
        </form>
    </div>

    <!-- ==============================================
         CUSTOM DATE PRICING MODAL
         ============================================== -->
    <div id="priceRoomModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="priceModalTitle">Custom Date Prices</h3>
                <span class="close-btn" onclick="closeModal('priceRoomModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="room_id" id="price_room_id">
                    
                    <div class="form-group" style="margin-bottom: 15px;">
                        <label>Select Date(s)</label>
                        <input type="text" name="dates" id="price_dates" placeholder="Click to select dates" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 15px;">
                        <label>Override Price (BDT)</label>
                        <input type="number" name="price" placeholder="Price for selected dates" required>
                    </div>

                    <button type="submit" name="add_date_price" class="btn-submit" style="width: 100%;">Apply Custom Price</button>
                </form>

                <div class="date-price-list">
                    <h4 style="margin-bottom: 12px; color: #0f172a;">Active Override Prices</h4>
                    <div id="price_list_container">
                        <!-- Ajax loaded list of existing date overrides -->
                        <div style="color: #94a3b8; font-size: 13px;">Loading overrides...</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('priceRoomModal')">Close</button>
            </div>
        </div>
    </div>

    <!-- ==============================================
         ROOM GALLERY MODAL
         ============================================== -->
    <div id="galleryRoomModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="galleryModalTitle">Room Photo & Video Gallery</h3>
                <span class="close-btn" onclick="closeModal('galleryRoomModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="room_id" id="gallery_room_id">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Upload Images <small style="color: #64748b">(Select multiple files)</small></label>
                            <input type="file" name="gallery_images[]" accept="image/*" multiple>
                        </div>
                        <div class="form-group">
                            <label>Upload Video <small style="color: #64748b">(Will replace existing video)</small></label>
                            <input type="file" name="gallery_video" accept="video/*">
                        </div>
                    </div>

                    <button type="submit" name="upload_gallery_media" class="btn-submit" style="width: 100%;">Upload Media</button>
                </form>

                <h4 style="margin-top: 24px; color: #0f172a;">Current Gallery</h4>
                <div class="media-grid" id="gallery_container">
                    <!-- Ajax loaded images and videos -->
                    <div style="color: #94a3b8; font-size: 13px;">Loading gallery...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('galleryRoomModal')">Close</button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Init flatpickr for custom date pricing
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
            document.getElementById('edit_bed_type').value = room.bed_type;
            document.getElementById('edit_status').value = room.status;
            document.getElementById('edit_size').value = room.size || '';
            document.getElementById('edit_smoking').value = room.smoking || '';
            document.getElementById('edit_description').value = room.description || '';
            
            document.getElementById('editRoomModal').style.display = 'flex';
        }

        function openPriceModal(roomId, roomName) {
            document.getElementById('price_room_id').value = roomId;
            document.getElementById('priceModalTitle').innerText = 'Custom Date Prices - ' + roomName;
            document.getElementById('priceRoomModal').style.display = 'flex';
            
            // Load existing custom date prices via fetch
            loadCustomPrices(roomId);
        }

        function loadCustomPrices(roomId) {
            const container = document.getElementById('price_list_container');
            container.innerHTML = '<div style="color: #94a3b8; font-size: 13px;">Loading overrides...</div>';
            
            fetch('../../get-gallery.php?room_date_prices=1&room_id=' + roomId)
                .then(res => res.json())
                .then(data => {
                    if (data.length === 0) {
                        container.innerHTML = '<div style="color: #94a3b8; font-size: 13px;">No custom date overrides active.</div>';
                        return;
                    }
                    let html = '';
                    data.forEach(item => {
                        html += `
                            <div class="date-price-item">
                                <span><strong>${item.date}</strong>: BDT ${Number(item.price).toLocaleString()}</span>
                                <a href="?delete_date_price=${item.id}" onclick="return confirm('Delete this override rate?')"><i class="fa fa-trash"></i></a>
                            </div>
                        `;
                    });
                    container.innerHTML = html;
                })
                .catch(err => {
                    container.innerHTML = '<div style="color: #dc2626; font-size: 13px;">Error loading data.</div>';
                });
        }

        function openGalleryModal(roomId, roomName) {
            document.getElementById('gallery_room_id').value = roomId;
            document.getElementById('galleryModalTitle').innerText = 'Room Gallery - ' + roomName;
            document.getElementById('galleryRoomModal').style.display = 'flex';
            
            // Load gallery images/videos
            loadGallery(roomId);
        }

        function loadGallery(roomId) {
            const container = document.getElementById('gallery_container');
            container.innerHTML = '<div style="color: #94a3b8; font-size: 13px;">Loading gallery...</div>';
            
            fetch('../../get-gallery.php?room_id=' + roomId)
                .then(res => res.json())
                .then(data => {
                    if (data.length === 0) {
                        container.innerHTML = '<div style="color: #94a3b8; font-size: 13px; grid-column: span 3; text-align:center; padding: 20px;">No gallery media uploaded yet.</div>';
                        return;
                    }
                    let html = '';
                    data.forEach(item => {
                        if (item.type === 'image') {
                            html += `
                                <div class="media-item">
                                    <img src="../../assets/images/rooms/${item.file}">
                                    <a href="?delete_gallery_media=${item.id}" class="media-delete" onclick="return confirm('Delete this photo?')">&times;</a>
                                </div>
                            `;
                        } else {
                            html += `
                                <div class="media-item">
                                    <video src="../../assets/images/rooms/${item.file}" preload="none" muted></video>
                                    <div style="position:absolute; bottom:5px; left:5px; background:rgba(0,0,0,0.6); color:#fff; padding:2px 5px; border-radius:4px; font-size:10px;"><i class="fa fa-video"></i> Video</div>
                                    <a href="?delete_gallery_media=${item.id}" class="media-delete" onclick="return confirm('Delete this video?')">&times;</a>
                                </div>
                            `;
                        }
                    });
                    container.innerHTML = html;
                })
                .catch(err => {
                    container.innerHTML = '<div style="color: #dc2626; font-size: 13px;">Error loading gallery.</div>';
                });
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close on window click outside modal content
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }

        // Sidebar Toggle logic (for dashboard compat)
        const toggleBtn = document.getElementById('toggle-btn');
        const sidebar = document.getElementById('sidebar');
        const main = document.querySelector('.main');
        if (toggleBtn) {
            toggleBtn.onclick = function() {
                sidebar.classList.toggle('close');
                main.classList.toggle('expand');
            }
        }
    </script>
</body>
</html>
