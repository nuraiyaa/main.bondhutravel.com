<?php
include 'config.php';

if(!isset($_SESSION['dipaloy_admin_id']) && !isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

$success = $_SESSION['success_msg'] ?? '';
$error = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);

/*
|--------------------------------------------------------------------------
| UPDATE RESORT PROFILE SETTINGS
|--------------------------------------------------------------------------
*/
if (isset($_POST['update_resort'])) {
    $resort_id = (int)$_POST['resort_id'];
    $name = $conn->real_escape_string($_POST['name']);
    $location = $conn->real_escape_string($_POST['location']);
    $discount = (int)$_POST['discount'];
    $tax = (int)$_POST['tax'];
    $description = $conn->real_escape_string($_POST['description']);

    $image_sql = "";
    if (isset($_FILES['image']) && $_FILES['image']['name'] != '') {
        $imgName = time() . '_' . $_FILES['image']['name'];
        $tmpName = $_FILES['image']['tmp_name'];
        $uploadPath = "../../assets/images/" . $imgName;
        if (move_uploaded_file($tmpName, $uploadPath)) {
            $image_sql = ", image='$imgName'";
        }
    }

    $sql = "UPDATE resorts SET name='$name', location='$location', discount='$discount', tax='$tax', description='$description' $image_sql WHERE id='$resort_id'";
    if ($conn->query($sql)) {
        $_SESSION['success_msg'] = "Resort profile updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Failed to update resort profile: " . $conn->error;
    }
    header("Location: settings.php?tab=resorts");
    exit();
}

/*
|--------------------------------------------------------------------------
| UPLOAD REVIEW IMAGE
|--------------------------------------------------------------------------
*/
if(isset($_POST['upload_image'])){
    $status = (int)$_POST['status'];
    if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
        $imageName = time() . '_' . $_FILES['image']['name'];
        $tmpName = $_FILES['image']['tmp_name'];
        $uploadPath = "../../assets/images/reviews/" . $imageName;
        if(move_uploaded_file($tmpName, $uploadPath)){
            $stmt = $conn->prepare("INSERT INTO review_images (image, status) VALUES (?, ?)");
            $stmt->bind_param("si", $imageName, $status);
            $stmt->execute();
            $stmt->close();
            $_SESSION['success_msg'] = "Review image uploaded successfully!";
        } else {
            $_SESSION['error_msg'] = "Failed to upload image.";
        }
    }
    header("Location: settings.php?tab=reviews");
    exit();
}

/*
|--------------------------------------------------------------------------
| TOGGLE REVIEW IMAGE STATUS
|--------------------------------------------------------------------------
*/
if(isset($_GET['toggle'])){
    $id = (int)$_GET['toggle'];
    $getStatus = $conn->query("SELECT status FROM review_images WHERE id='$id'");
    if($statusRow = $getStatus->fetch_assoc()){
        $newStatus = $statusRow['status'] == 1 ? 0 : 1;
        $conn->query("UPDATE review_images SET status='$newStatus' WHERE id='$id'");
        $_SESSION['success_msg'] = "Status updated.";
    }
    header("Location: settings.php?tab=reviews");
    exit();
}

/*
|--------------------------------------------------------------------------
| DELETE REVIEW IMAGE
|--------------------------------------------------------------------------
*/
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $getImage = $conn->query("SELECT image FROM review_images WHERE id='$id'");
    if($img = $getImage->fetch_assoc()){
        $filePath = "../../assets/images/reviews/" . $img['image'];
        if(file_exists($filePath)){
            unlink($filePath);
        }
        $conn->query("DELETE FROM review_images WHERE id='$id'");
        $_SESSION['success_msg'] = "Review image deleted.";
    }
    header("Location: settings.php?tab=reviews");
    exit();
}

// Active Tab
$active_tab = $_GET['tab'] ?? 'resorts';

// Fetch Review Images
$review_images = $conn->query("SELECT * FROM review_images ORDER BY id DESC");

// Fetch Resorts
$resorts = $conn->query("SELECT * FROM resorts WHERE id = 2 ORDER BY id ASC");

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Bondhu Travel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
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

        /* Tabs styling */
        .tabs-header {
            display: flex;
            gap: 12px;
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 24px;
        }

        .tab-btn {
            padding: 12px 20px;
            font-size: 15px;
            font-weight: 700;
            color: #64748b;
            background: none;
            border: none;
            cursor: pointer;
            transition: 0.2s;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
        }

        .tab-btn.active {
            color: #2563eb;
            border-bottom-color: #2563eb;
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

        /* Resort List Grid */
        .resort-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
        }

        .resort-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .resort-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.05);
        }

        .resort-banner {
            height: 180px;
            position: relative;
        }

        .resort-banner img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .resort-info {
            padding: 20px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .resort-name {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 6px;
        }

        .resort-meta {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #64748b;
            margin-bottom: 12px;
            background: #f8fafc;
            padding: 8px 12px;
            border-radius: 8px;
        }

        .btn-edit-profile {
            width: 100%;
            background: #0f172a;
            color: #fff;
            padding: 10px;
            border-radius: 12px;
            border: none;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
        }

        .btn-edit-profile:hover { background: #1e293b; }

        /* Modal styling */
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
            max-width: 600px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
            overflow: hidden;
            animation: modalFadeIn 0.3s ease;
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
        }

        .modal-header h3 { font-size: 18px; font-weight: 700; }
        .close-btn { font-size: 24px; cursor: pointer; color: #94a3b8; }
        .close-btn:hover { color: #fff; }
        .modal-body { padding: 24px; }
        .modal-footer { padding: 16px 24px; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end; gap: 12px; }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }
        .form-group-full { grid-column: span 2; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #334155; }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 14px; outline: none;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { border-color: #2563eb; }

        .btn-secondary { background: #e2e8f0; color: #334155; border: none; padding: 10px 20px; border-radius: 12px; cursor: pointer; font-weight: 600; }
        .btn-submit { background: #2563eb; color: #fff; border: none; padding: 10px 20px; border-radius: 12px; cursor: pointer; font-weight: 600; }

        /* Review images page elements */
        .image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 25px;
        }

        .image-card {
            background: #fff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.02);
            border: 1px solid #e2e8f0;
            transition: 0.3s;
        }

        .image-card:hover { transform: translateY(-5px); }
        .image-preview { width: 100%; height: 200px; overflow: hidden; background: #f8fafc; }
        .image-preview img { width: 100%; height: 100%; object-fit: cover; }
        .image-body { padding: 20px; }
        .image-name { font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 12px; word-break: break-all; font-family: monospace; }
        .status-pill { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 50px; font-size: 12px; font-weight: 700; margin-bottom: 15px; }
        .actions-row { display: flex; gap: 8px; }
        .action-link { flex: 1; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; text-decoration: none; color: #fff; font-weight: 700; font-size: 13px; gap: 6px; }
        .action-toggle { background: #2563eb; }
        .action-delete { background: #ef4444; }

        .upload-form-container {
            max-width: 500px;
            margin-bottom: 30px;
        }

        @media (max-width: 768px) {
            .page {
                padding: 12px 4px;
            }
            .page-top {
                flex-direction: column;
                align-items: stretch;
                gap: 14px;
            }
            .page-title h1 {
                font-size: 22px;
            }
            .tabs-header {
                overflow-x: auto;
                white-space: nowrap;
                gap: 6px;
                -webkit-overflow-scrolling: touch;
                padding-bottom: 2px;
            }
            .tab-btn {
                padding: 10px 14px;
                font-size: 13.5px;
            }
            .resort-grid {
                grid-template-columns: 1fr;
            }
            .card {
                padding: 16px 12px;
                border-radius: 16px;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .form-group-full {
                grid-column: span 1;
            }
            .modal-content {
                max-width: 100%;
                border-radius: 16px;
            }
            .modal-body {
                padding: 18px 14px;
            }
            .modal-footer {
                flex-direction: column;
            }
            .modal-footer button {
                width: 100%;
            }
            .image-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .upload-form-container {
                max-width: 100%;
            }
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
                    <h1>Settings</h1>
                    <p>Configure global resort options, taxes, discounts, and review gallery</p>
                </div>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Tabs Selection -->
            <div class="tabs-header">
                <button class="tab-btn <?= $active_tab == 'resorts' ? 'active' : '' ?>" onclick="switchTab('resorts')">
                    <i class="fa fa-hotel"></i> Resort Profiles
                </button>
                <button class="tab-btn <?= $active_tab == 'reviews' ? 'active' : '' ?>" onclick="switchTab('reviews')">
                    <i class="fa fa-images"></i> Review Images
                </button>
                <a href="communication.php" class="tab-btn" style="text-decoration:none; display:inline-flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-paper-plane"></i> SMS &amp; Email SMTP
                </a>
            </div>

            <!-- ==============================================
                 TAB: RESORTS
                 ============================================== -->
            <div id="tab_resorts" style="display: <?= $active_tab == 'resorts' ? 'block' : 'none' ?>;">
                <div class="resort-grid">
                    <?php while ($r = $resorts->fetch_assoc()): ?>
                        <div class="resort-card">
                            <div class="resort-banner">
                                <img src="../../assets/images/<?= htmlspecialchars($r['image']) ?>" onerror="this.onerror=null;this.src='../../assets/images/placeholder.jpg';">
                            </div>
                            <div class="resort-info">
                                <div>
                                    <div class="resort-name"><?= htmlspecialchars($r['name']) ?></div>
                                    <div style="font-size:13px; color:#64748b; margin-bottom:12px;"><i class="fa fa-location-dot"></i> <?= htmlspecialchars($r['location']) ?></div>
                                </div>
                                <div>
                                    <div class="resort-meta">
                                        <span><strong>Discount:</strong> <?= $r['discount'] ?>%</span>
                                        <span><strong>Tax:</strong> <?= $r['tax'] ?>%</span>
                                    </div>
                                    <button class="btn-edit-profile" onclick="openResortModal(<?= htmlspecialchars(json_encode($r)) ?>)">
                                        Edit Settings
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- ==============================================
                 TAB: REVIEW IMAGES
                 ============================================== -->
            <div id="tab_reviews" style="display: <?= $active_tab == 'reviews' ? 'block' : 'none' ?>;">
                <!-- UPLOAD CARD -->
                <div class="card upload-form-container">
                    <h3 style="margin-bottom:15px; color:#0f172a;">Upload Review Image</h3>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-grid" style="grid-template-columns:1fr;">
                            <div class="form-group">
                                <label>Review Image</label>
                                <input type="file" name="image" required>
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" name="upload_image" class="btn-submit" style="width:100%; height:45px;">
                            <i class="fa fa-cloud-arrow-up"></i> Upload Image
                        </button>
                    </form>
                </div>

                <!-- IMAGES LIST -->
                <h3 style="margin-bottom:20px; color:#0f172a;">Homepage Review Images</h3>
                <?php if($review_images->num_rows > 0){ ?>
                    <div class="image-grid">
                        <?php while($row = $review_images->fetch_assoc()){ ?>
                            <div class="image-card">
                                <div class="image-preview">
                                    <img src="../../assets/images/reviews/<?php echo htmlspecialchars($row['image']); ?>">
                                </div>
                                <div class="image-body">
                                    <div class="image-name">
                                        <?php echo htmlspecialchars($row['image']); ?>
                                    </div>
                                    <div class="status-pill <?php echo $row['status'] == 1 ? 'status-active' : 'status-inactive'; ?>">
                                        <i class="fa-solid fa-circle"></i>
                                        <?php echo $row['status'] == 1 ? 'Active' : 'Inactive'; ?>
                                    </div>
                                    <div class="actions-row">
                                        <a href="?toggle=<?php echo $row['id']; ?>" class="action-link action-toggle">
                                            <i class="fa-solid fa-repeat"></i> Toggle
                                        </a>
                                        <a href="?delete=<?php echo $row['id']; ?>" class="action-link action-delete" onclick="return confirm('Delete this image?')">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <div class="card" style="text-align:center; padding:50px; color:#94a3b8;">
                        <i class="fa fa-images" style="font-size:48px; margin-bottom:15px;"></i>
                        <p>No review images uploaded yet.</p>
                    </div>
                <?php } ?>
            </div>

        </div>
    </div>

    <!-- RESORT SETTINGS EDIT MODAL -->
    <div id="resortModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Resort Profile & Settings</h3>
                <span class="close-btn" onclick="closeResortModal()">&times;</span>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="resort_id" id="modal_resort_id">
                    
                    <div class="form-grid">
                        <div class="form-group form-group-full">
                            <label>Resort Name</label>
                            <input type="text" name="name" id="modal_resort_name" required>
                        </div>
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" name="location" id="modal_resort_location" required>
                        </div>
                        <div class="form-group">
                            <label>Banner Image</label>
                            <input type="file" name="image">
                            <small style="color:#64748b;">Leave blank to keep existing banner.</small>
                        </div>
                        <div class="form-group">
                            <label>Global Discount (%)</label>
                            <input type="number" name="discount" id="modal_resort_discount" min="0" max="100" required>
                        </div>
                        <div class="form-group">
                            <label>Tax Rate (%)</label>
                            <input type="number" name="tax" id="modal_resort_tax" min="0" max="100" required>
                        </div>
                        <div class="form-group form-group-full">
                            <label>Description</label>
                            <textarea name="description" id="modal_resort_desc" rows="4"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeResortModal()">Cancel</button>
                    <button type="submit" name="update_resort" class="btn-submit">Save Settings</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            window.location.href = '?tab=' + tabName;
        }

        function openResortModal(resort) {
            document.getElementById('modal_resort_id').value = resort.id;
            document.getElementById('modal_resort_name').value = resort.name;
            document.getElementById('modal_resort_location').value = resort.location;
            document.getElementById('modal_resort_discount').value = resort.discount;
            document.getElementById('modal_resort_tax').value = resort.tax || 0;
            document.getElementById('modal_resort_desc').value = resort.description || '';
            
            document.getElementById('resortModal').style.display = 'flex';
        }

        function closeResortModal() {
            document.getElementById('resortModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('resortModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }

        // Sidebar Toggle logic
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