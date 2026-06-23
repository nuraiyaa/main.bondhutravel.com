<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}
include '../config/config.php';

$success_msg = $_SESSION['review_success'] ?? "";
$error_msg = $_SESSION['review_error'] ?? "";
unset($_SESSION['review_success'], $_SESSION['review_error']);

$result = $mysqli->query("
    SELECT *
    FROM reviews
    ORDER BY id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Trip Reviews - Bondhu Travel</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* TOP BAR */
        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .title-box h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.5px;
        }

        .title-box p {
            margin: 5px 0 0 0;
            font-size: 14px;
            color: var(--slate-600);
            font-weight: 500;
        }

        /* Add Button */
        .btn-add {
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            padding: 10px 20px;
            border-radius: var(--radius-md);
            text-decoration: none;
            font-weight: 700;
            font-size: 13.5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
            transition: all 0.25s ease;
        }

        .btn-add:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.25);
            background: linear-gradient(135deg, var(--primary-hover), #172554);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .stat-details h4 {
            margin: 0 0 6px 0;
            font-size: 12px;
            color: var(--slate-600);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-details h3 {
            margin: 0;
            font-size: 24px;
            color: var(--dark);
            font-weight: 800;
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .stat-icon.blue { background: var(--primary-light); color: var(--primary); }
        .stat-icon.green { background: var(--success-light); color: var(--success); }
        .stat-icon.red { background: var(--danger-light); color: var(--danger); }

        /* Container Card */
        .card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            margin-bottom: 35px;
            box-sizing: border-box;
        }

        .card-header-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--slate-100);
            flex-wrap: wrap;
            gap: 15px;
        }

        .card-header-flex h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: var(--dark);
        }

        /* Search Box */
        .search-box-container {
            display: flex;
            align-items: center;
            background: #ffffff;
            padding: 8px 14px;
            border-radius: 12px;
            border: 1px solid var(--slate-200);
            width: 260px;
            transition: all 0.25s ease;
            box-shadow: var(--shadow-sm);
        }

        .search-box-container i {
            color: #94a3b8;
            font-size: 13px;
        }

        .search-box-container input {
            border: none;
            outline: none;
            background: transparent;
            width: 100%;
            margin-left: 8px;
            font-family: inherit;
            font-size: 13px;
            color: var(--slate-800);
        }

        .search-box-container:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        /* Table Responsive */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
        }

        table.modern-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.modern-table th {
            background: var(--slate-50);
            padding: 16px 20px;
            font-size: 11px;
            font-weight: 800;
            color: var(--slate-600);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-bottom: 1px solid var(--slate-200);
        }

        table.modern-table td {
            padding: 16px 20px;
            font-size: 14px;
            color: var(--slate-800);
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        table.modern-table tr:hover {
            background: var(--slate-50);
        }

        /* User Profile Row */
        .user-profile-flex {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-profile-flex img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--slate-200);
            box-shadow: var(--shadow-sm);
        }

        .user-profile-flex h4 {
            margin: 0;
            font-size: 14.5px;
            font-weight: 700;
            color: var(--dark);
        }

        .user-profile-flex p {
            margin: 2px 0 0 0;
            font-size: 12px;
            color: var(--slate-600);
            font-weight: 500;
        }

        /* Text description wrapper */
        .review-text-column {
            max-width: 320px;
            font-size: 13.5px;
            line-height: 1.6;
            color: var(--slate-700);
        }

        /* Status Badge */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-status.active { background: var(--success-light); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.15); }
        .badge-status.inactive { background: var(--danger-light); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.15); }

        /* Actions */
        .actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid transparent;
            font-size: 14px;
            cursor: pointer;
        }

        .action-btn.edit-btn {
            background: var(--primary-light);
            color: var(--primary);
            border-color: rgba(37, 99, 235, 0.1);
        }

        .action-btn.edit-btn:hover {
            background: var(--primary);
            color: #ffffff;
            transform: scale(1.05);
        }

        .action-btn.delete-btn {
            background: var(--danger-light);
            color: var(--danger);
            border-color: rgba(239, 68, 68, 0.1);
        }

        .action-btn.delete-btn:hover {
            background: var(--danger);
            color: #ffffff;
            transform: scale(1.05);
        }

        /* Modals */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 20px;
            box-sizing: border-box;
        }

        .modal-wrapper {
            background: #ffffff;
            width: 100%;
            max-width: 480px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--slate-200);
            animation: modalPopup 0.25s ease;
            box-sizing: border-box;
            max-height: 90vh;
            overflow-y: auto;
        }

        @keyframes modalPopup {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--slate-100);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
            color: var(--dark);
        }

        .btn-close-modal {
            background: var(--slate-100);
            color: var(--slate-600);
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .btn-close-modal:hover {
            background: var(--slate-200);
            color: var(--dark);
        }

        .modal-body {
            padding: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 16px;
        }

        .form-group label {
            font-size: 11px;
            font-weight: 700;
            color: var(--slate-600);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            padding: 10px 14px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            font-family: inherit;
            font-size: 13.5px;
            color: var(--slate-800);
            outline: none;
            transition: all 0.25s ease;
            box-sizing: border-box;
            width: 100%;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
            background: #ffffff;
        }

        .modal-actions-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 25px;
            border-top: 1px solid var(--slate-100);
            padding-top: 15px;
        }

        .btn-cancel {
            background: var(--slate-100);
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
            padding: 10px 18px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-cancel:hover {
            background: var(--slate-200);
        }

        .btn-confirm {
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            border: none;
            padding: 10px 18px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s ease;
        }

        .btn-confirm:hover {
            background: linear-gradient(135deg, var(--primary-hover), #172554);
        }

        /* Alerts */
        .alert {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid transparent;
        }

        .alert-success { background: var(--success-light); color: var(--success); border-color: rgba(16, 185, 129, 0.15); }
    </style>
</head>
<body>

    <!-- SIDEBAR & HEADER -->
    <?php include 'sidebar.php'; ?>
    <?php include 'header.php'; ?>

    <div class="main">

        <!-- TITLE TOPBAR -->
        <div class="top-bar">
            <div class="title-box">
                <h2>Trip Reviews</h2>
                <p>Manage customer testimonials, traveler stories, and active reviews</p>
            </div>

            <button type="button" class="btn-add" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add Review
            </button>
        </div>

        <!-- NOTIFICATION ALERTS -->
        <?php if(!empty($success_msg)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($success_msg) ?></span>
            </div>
        <?php endif; ?>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-details">
                    <h4>Total Reviews</h4>
                    <h3>
                        <?=
                        $mysqli->query("SELECT COUNT(*) as total FROM reviews")->fetch_assoc()['total'];
                        ?>
                    </h3>
                </div>
                <div class="stat-icon blue">
                    <i class="fas fa-comments"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Active Reviews</h4>
                    <h3>
                        <?=
                        $mysqli->query("SELECT COUNT(*) as total FROM reviews WHERE status='active'")->fetch_assoc()['total'];
                        ?>
                    </h3>
                </div>
                <div class="stat-icon green">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Inactive Reviews</h4>
                    <h3>
                        <?=
                        $mysqli->query("SELECT COUNT(*) as total FROM reviews WHERE status='inactive'")->fetch_assoc()['total'];
                        ?>
                    </h3>
                </div>
                <div class="stat-icon red">
                    <i class="fas fa-times-circle"></i>
                </div>
            </div>
        </div>

        <!-- TABLE CARD -->
        <div class="card">
            
            <div class="card-header-flex">
                <h3>All traveler Testimonials</h3>
                
                <div class="search-box-container">
                    <i class="fa-solid fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search reviews...">
                </div>
            </div>

            <!-- TABLE -->
            <div class="table-responsive">
                <table class="modern-table" id="reviewTable">
                    <thead>
                        <tr>
                            <th style="width: 70px;">ID</th>
                            <th>Customer Profile</th>
                            <th>Review Message Summary</th>
                            <th>Status</th>
                            <th style="width: 120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($result && $result->num_rows > 0):
                            while($row = $result->fetch_assoc()): 
                        ?>
                        <tr>
                            <td style="color: var(--slate-600); font-weight: 700;">#<?= $row['id'] ?></td>
                            <td>
                                <div class="user-profile-flex">
                                    <img src="../assets/images/reviews/<?= htmlspecialchars($row['image']) ?>" 
                                         onerror="this.src='../assets/images/default.jpg'">
                                    <div class="user-info">
                                        <h4><?= htmlspecialchars($row['name']) ?></h4>
                                        <p><?= htmlspecialchars($row['role']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="review-text-column">
                                    <?= nl2br(htmlspecialchars(substr($row['review'], 0, 120))) ?><?= strlen($row['review']) > 120 ? '...' : '' ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge-status <?= $row['status'] ?>">
                                    <?= ucfirst($row['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <button type="button" class="action-btn edit-btn" 
                                            onclick="openEditModal(
                                                <?= $row['id'] ?>,
                                                '<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>',
                                                '<?= htmlspecialchars($row['role'], ENT_QUOTES) ?>',
                                                '<?= htmlspecialchars($row['review'], ENT_QUOTES) ?>',
                                                '<?= $row['status'] ?>'
                                            )">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button" class="action-btn delete-btn" 
                                            onclick="deleteReview(<?= $row['id'] ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 30px; color: var(--slate-600);">
                                No reviews found.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

    <!-- 1. ADD REVIEW MODAL -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-wrapper">
            <div class="modal-header">
                <h3>Add New Testimonial</h3>
                <button type="button" class="btn-close-modal" onclick="closeModal('addModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form method="POST" action="review_add.php" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="add_name">Traveler Name</label>
                        <input type="text" name="name" id="add_name" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="add_role">Designation / Tagline</label>
                        <input type="text" name="role" id="add_role" class="form-control" placeholder="e.g. Adventure Seeker" required>
                    </div>

                    <div class="form-group">
                        <label for="add_review">Review Text</label>
                        <textarea name="review" id="add_review" class="form-control" rows="3" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="add_image">Traveler Photo</label>
                        <input type="file" name="image" id="add_image" class="form-control" accept="image/*" required>
                    </div>

                    <div class="modal-actions-footer">
                        <button type="button" class="btn-cancel" onclick="closeModal('addModal')">Cancel</button>
                        <button type="submit" class="btn-confirm">Save Testimonial</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 2. EDIT REVIEW MODAL -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-wrapper">
            <div class="modal-header">
                <h3>Edit Testimonial</h3>
                <button type="button" class="btn-close-modal" onclick="closeModal('editModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form method="POST" action="review_update.php" enctype="multipart/form-data">
                    <input type="hidden" name="id" id="edit_id">

                    <div class="form-group">
                        <label for="edit_name">Traveler Name</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_role">Designation / Tagline</label>
                        <input type="text" name="role" id="edit_role" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_review">Review Text</label>
                        <textarea name="review" id="edit_review" class="form-control" rows="3" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="edit_status">Display Status</label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_image">Replace Photo (Optional)</label>
                        <input type="file" name="image" id="edit_image" class="form-control" accept="image/*">
                    </div>

                    <div class="modal-actions-footer">
                        <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancel</button>
                        <button type="submit" class="btn-confirm">Update Testimonial</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT -->
    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'flex';
        }

        function openEditModal(id, name, role, review, status) {
            document.getElementById('editModal').style.display = 'flex';
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_role').value = role;
            document.getElementById('edit_review').value = review;
            document.getElementById('edit_status').value = status;
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        /* OUTSIDE CLICK TO CLOSE */
        window.addEventListener('click', function(e) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            if (e.target === addModal) addModal.style.display = 'none';
            if (e.target === editModal) editModal.style.display = 'none';
        });

        /* DELETE ACTION */
        function deleteReview(id) {
            if(confirm("Are you sure you want to permanently delete this testimonial review?")) {
                window.location = "review_delete.php?id=" + id;
            }
        }

        /* LIVE SEARCH FILTER */
        document.getElementById('searchInput')?.addEventListener('keyup', function() {
            const value = this.value.toLowerCase();
            const rows = document.querySelectorAll('#reviewTable tbody tr');
            
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                if (row.cells.length > 1) {
                    row.style.display = text.includes(value) ? '' : 'none';
                }
            });
        });
    </script>

</body>
</html>