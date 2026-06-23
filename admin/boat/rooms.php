<?php
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}

// ===== UPDATE ROOM HANDLER =====
if(isset($_POST['edit_room'])){
    $room_no = (int)$_POST['room_no'];
    $price = (int)$_POST['price'];
    $non_ac_price = (int)$_POST['non_ac_price'];

    $stmt = $conn->prepare("UPDATE boat_rooms SET price=?, non_ac_price=? WHERE room_no=?");
    $stmt->bind_param("iii", $price, $non_ac_price, $room_no);
    
    if($stmt->execute()){
        $_SESSION['room_success'] = "Room #$room_no prices successfully updated!";
    } else {
        $_SESSION['room_error'] = "Error updating room details: " . $conn->error;
    }
    $stmt->close();
    header("Location: rooms.php");
    exit();
}

$rooms_res = $conn->query("SELECT * FROM boat_rooms ORDER BY room_no ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Management - Admin Panel</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #0f172a;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f4f7fa;
            color: var(--slate-800);
        }

        .content {
            margin-left: 270px;
            padding: 30px;
            width: calc(100% - 270px);
            box-sizing: border-box;
            overflow-x: hidden;
            transition: all 0.35s ease;
        }

        @media(max-width: 991px) {
            .content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
        }

        /* Page Header */
        .page-header {
            margin-bottom: 30px;
        }

        .page-header h2 {
            margin: 0;
            font-size: 26px;
            font-weight: 800;
            color: var(--dark);
        }

        .page-header p {
            margin: 5px 0 0 0;
            font-size: 14px;
            color: var(--slate-600);
        }

        /* Table Layout */
        .table-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--slate-200);
            overflow: hidden;
            margin-bottom: 24px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table.modern-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.modern-table th {
            background: var(--slate-50);
            padding: 16px 14px;
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-700);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--slate-200);
        }

        table.modern-table td {
            padding: 14px;
            font-size: 14px;
            color: var(--slate-800);
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        table.modern-table tr:hover {
            background: var(--slate-50);
        }

        /* Badges */
        .badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-pill.blue {
            background: rgba(37, 99, 235, 0.05);
            color: var(--primary);
        }

        /* Buttons */
        .btn {
            padding: 8px 14px;
            border-radius: 8px;
            border: none;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }

        .btn-primary {
            background: var(--primary);
            color: #ffffff;
        }

        .btn-primary:hover {
            background: var(--primary-hover);
        }

        /* Alerts */
        .alert {
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 600;
            max-width: 600px;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        /* Modal styling */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(8px);
            z-index: 1000;
            display: none;
            justify-content: center;
            align-items: center;
            padding: 20px;
            box-sizing: border-box;
        }

        .modal-card {
            background: #ffffff;
            width: 100%;
            max-width: 450px;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            animation: modalSlideUp 0.3s ease-out;
            position: relative;
            border: 1px solid var(--slate-200);
            overflow: hidden;
        }

        @keyframes modalSlideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-header {
            background: var(--slate-800);
            padding: 18px 24px;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
        }

        .modal-close {
            background: rgba(255, 255, 255, 0.15);
            border: none;
            color: #ffffff;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 12px;
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .modal-body {
            padding: 24px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 16px;
        }

        .form-group label {
            font-size: 12px;
            font-weight: 600;
            color: var(--slate-600);
        }

        .form-control {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            font-family: inherit;
            font-size: 14px;
            color: var(--slate-800);
            outline: none;
            width: 100%;
            box-sizing: border-box;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
            background: #ffffff;
        }
    </style>
</head>
<body>

    <!-- Sidebar and Header Inclusion -->
    <?php include "includes/sidebar.php"; ?>
    <?php include "includes/header.php"; ?>

    <div class="content">

        <!-- Page Header -->
        <div class="page-header">
            <h2>🚤 Houseboat Room Management</h2>
            <p>Configure dynamic pricing options for Air-Conditioned stay (Remote Provided) vs Non-AC stay (No Remote)</p>
        </div>

        <!-- Alerts -->
        <?php if(isset($_SESSION['room_success'])){ ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo $_SESSION['room_success']; unset($_SESSION['room_success']); ?></span>
            </div>
        <?php } ?>

        <?php if(isset($_SESSION['room_error'])){ ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo $_SESSION['room_error']; unset($_SESSION['room_error']); ?></span>
            </div>
        <?php } ?>

        <!-- Table Card -->
        <div class="table-card">
            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Room Name</th>
                            <th>Room Type</th>
                            <th>Max Guests</th>
                            <th>AC Price (Per Person)</th>
                            <th>Non-AC Price (Per Person)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($rooms_res && $rooms_res->num_rows > 0) {
                            while($row = $rooms_res->fetch_assoc()){ 
                        ?>
                            <tr>
                                <td><strong>#<?php echo $row['room_no']; ?></strong></td>
                                <td><span class="badge-pill blue" style="font-weight:700;"><?php echo htmlspecialchars($row['room_name']); ?></span></td>
                                <td><?php echo htmlspecialchars($row['type']); ?></td>
                                <td><strong><?php echo $row['max_person']; ?> Guests</strong></td>
                                <td><strong style="color: var(--primary);">৳<?php echo number_format($row['price']); ?></strong></td>
                                <td><strong style="color: var(--warning);">৳<?php echo number_format($row['non_ac_price']); ?></strong></td>
                                <td>
                                    <button type="button" class="btn btn-primary editBtn" 
                                        data-no="<?php echo $row['room_no']; ?>" 
                                        data-name="<?php echo htmlspecialchars($row['room_name']); ?>"
                                        data-price="<?php echo $row['price']; ?>"
                                        data-non-ac-price="<?php echo $row['non_ac_price']; ?>">
                                        <i class="fas fa-edit"></i> Configure Prices
                                    </button>
                                </td>
                            </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='7' style='text-align:center; padding:30px; color:var(--slate-600);'>No rooms registered.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- EDIT ROOM MODAL -->
    <div class="modal-overlay" id="editRoomModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3>✏️ Edit Room Prices</h3>
                <button type="button" class="modal-close" id="closeModal">✕</button>
            </div>
            <form method="POST">
                <input type="hidden" name="room_no" id="modal_room_no">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Room Name</label>
                        <input type="text" id="modal_room_name" class="form-control" style="background: var(--slate-100);" readonly>
                    </div>
                    <div class="form-group">
                        <label>AC Booking Price (৳ per person) *</label>
                        <input type="number" name="price" id="modal_price" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Non-AC Booking Price (৳ per person) *</label>
                        <input type="number" name="non_ac_price" id="modal_non_ac_price" class="form-control" min="1" required>
                    </div>
                    <button type="submit" name="edit_room" class="btn btn-primary" style="width: 100%; padding: 12px; margin-top: 10px;">
                        <i class="fas fa-save"></i> Save Room Prices
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        const editRoomModal = document.getElementById('editRoomModal');
        const closeModal = document.getElementById('closeModal');
        const editBtns = document.querySelectorAll('.editBtn');

        editBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const roomNo = this.dataset.no;
                const roomName = this.dataset.name;
                const price = this.dataset.price;
                const nonAcPrice = this.dataset.nonAcPrice;

                document.getElementById('modal_room_no').value = roomNo;
                document.getElementById('modal_room_name').value = roomName;
                document.getElementById('modal_price').value = price;
                document.getElementById('modal_non_ac_price').value = nonAcPrice;

                editRoomModal.style.display = 'flex';
            });
        });

        closeModal.onclick = function() {
            editRoomModal.style.display = 'none';
        }

        // Close on clicking outside modal
        window.onclick = function(e) {
            if (e.target === editRoomModal) {
                editRoomModal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
