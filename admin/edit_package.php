<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}
include '../config/config.php';

$id = intval($_GET['id'] ?? 0);

/* LOAD DATA */
$result = $mysqli->query("
    SELECT *
    FROM packages
    WHERE id=$id
");

$pkg = $result->fetch_assoc();

if(!$pkg){
    echo "<h2 style='padding:50px; text-align: center; font-family: sans-serif; color: #334155;'>Package not found</h2>";
    exit;
}

/* UPDATE */
if(isset($_POST['submit'])){
    $title = $mysqli->real_escape_string($_POST['title']);
    $location = $mysqli->real_escape_string($_POST['location']);
    $price = floatval($_POST['price']);
    $duration = $mysqli->real_escape_string($_POST['duration']);
    $group_size = $mysqli->real_escape_string($_POST['group_size']);
    $arrival_on = $mysqli->real_escape_string($_POST['arrival_on']);
    $arrival_from = $mysqli->real_escape_string($_POST['arrival_from']);
    $transport = $mysqli->real_escape_string($_POST['transport']);
    $destination = $mysqli->real_escape_string($_POST['destination']);
    $accommodation = $mysqli->real_escape_string($_POST['accommodation']);
    $total_seats = intval($_POST['total_seats']);
    $description = $mysqli->real_escape_string($_POST['description']);
    $status = $mysqli->real_escape_string($_POST['status']);

    /* IMAGE */
    $imageQuery = "";
    if(!empty($_FILES['image']['name'])){
        $image = time().'_'.$_FILES['image']['name'];

        // Make sure packages dir exists
        if (!file_exists("../assets/images/packages")) {
            mkdir("../assets/images/packages", 0777, true);
        }

        if(move_uploaded_file($_FILES['image']['tmp_name'], "../assets/images/packages/".$image)){
            /* DELETE OLD */
            if(!empty($pkg['image']) && file_exists("../assets/images/packages/".$pkg['image'])){
                unlink("../assets/images/packages/".$pkg['image']);
            }
            $imageQuery = ", image='$image'";
        }
    }

    /* UPDATE */
    $mysqli->query("
        UPDATE packages SET
            title='$title',
            location='$location',
            price='$price',
            duration='$duration',
            status='$status',
            description='$description',
            group_size='$group_size',
            arrival_on='$arrival_on',
            arrival_from='$arrival_from',
            transport='$transport',
            destination='$destination',
            accommodation='$accommodation',
            total_seats='$total_seats'
            $imageQuery
        WHERE id=$id
    ");

    header("Location: trip_package.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Package - Bondhu Travel</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* PAGE HEADER */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.5px;
        }

        .page-header p {
            margin: 5px 0 0 0;
            font-size: 14px;
            color: var(--slate-600);
            font-weight: 500;
        }

        /* FORM BOX */
        .form-box {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 35px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            margin-bottom: 35px;
            box-sizing: border-box;
        }

        /* PREVIEW CARD */
        .package-preview {
            display: flex;
            align-items: center;
            gap: 25px;
            margin-bottom: 35px;
            padding-bottom: 25px;
            border-bottom: 1px solid var(--slate-100);
            flex-wrap: wrap;
        }

        .package-preview img {
            width: 150px;
            height: 100px;
            object-fit: cover;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--slate-200);
        }

        .preview-info h3 {
            margin: 0 0 8px 0;
            font-size: 20px;
            font-weight: 800;
            color: var(--dark);
        }

        .preview-info p {
            margin: 4px 0;
            font-size: 13.5px;
            color: var(--slate-600);
            font-weight: 500;
        }

        /* SECTION TITLE */
        .section-title {
            margin-bottom: 25px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--slate-100);
        }

        .section-title h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
            color: var(--dark);
        }

        /* GRID LAYOUT */
        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            margin-bottom: 30px;
        }

        @media (max-width: 768px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }

        /* FIELD GROUPS */
        .field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .field label {
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-700);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* CONTROLS */
        .input-control {
            width: 100%;
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            border-radius: var(--radius-md);
            padding: 12px 16px;
            outline: none;
            font-family: inherit;
            font-size: 14px;
            color: var(--slate-800);
            transition: all 0.25s ease;
            box-sizing: border-box;
        }

        .input-control:focus {
            border-color: var(--primary);
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        textarea.input-control {
            min-height: 150px;
            resize: vertical;
        }

        /* FULL SPAN */
        .full-width {
            grid-column: span 2;
        }

        @media (max-width: 768px) {
            .full-width {
                grid-column: span 1;
            }
        }

        /* FILE UPLOAD BOX */
        .file-upload-box {
            border: 2px dashed var(--slate-200);
            background: var(--slate-50);
            border-radius: var(--radius-md);
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .file-upload-box:hover {
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .file-upload-box input[type="file"] {
            display: block;
            width: 100%;
            outline: none;
            font-family: inherit;
            font-size: 13.5px;
            color: var(--slate-700);
        }

        /* BUTTONS AREA */
        .btn-area {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            border-top: 1px solid var(--slate-100);
            padding-top: 25px;
            flex-wrap: wrap;
        }

        .btn-cancel {
            background: var(--slate-100);
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
            padding: 12px 24px;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-cancel:hover {
            background: var(--slate-200);
        }

        .btn-submit {
            border: none;
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            padding: 12px 28px;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.25);
            background: linear-gradient(135deg, var(--primary-hover), #172554);
        }
    </style>
</head>
<body>

    <!-- SIDEBAR & HEADER -->
    <?php include 'sidebar.php'; ?>
    <?php include 'header.php'; ?>

    <div class="main">

        <!-- HEADER -->
        <div class="page-header">
            <div>
                <h2>Edit Package</h2>
                <p>Modify existing package travel settings, media, and status</p>
            </div>
        </div>

        <!-- FORM -->
        <div class="form-box">
            
            <!-- PREVIEW CARD -->
            <div class="package-preview">
                <img src="../assets/images/packages/<?= htmlspecialchars($pkg['image']) ?>" 
                     onerror="this.src='../assets/images/default.jpg'">
                <div class="preview-info">
                    <h3><?= htmlspecialchars($pkg['title']) ?></h3>
                    <p>📍 Location: <?= htmlspecialchars($pkg['location']) ?></p>
                    <p>💰 Current Price: ৳<?= number_format($pkg['price']) ?></p>
                    <p>🚌 Transport: <?= htmlspecialchars($pkg['transport']) ?></p>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data">
                
                <div class="section-title">
                    <h3>Basic Information</h3>
                </div>

                <div class="grid">
                    <!-- TITLE -->
                    <div class="field">
                        <label for="title">Package Title</label>
                        <input type="text" name="title" id="title" class="input-control" value="<?= htmlspecialchars($pkg['title']) ?>" required>
                    </div>

                    <!-- LOCATION -->
                    <div class="field">
                        <label for="location">Location</label>
                        <input type="text" name="location" id="location" class="input-control" value="<?= htmlspecialchars($pkg['location']) ?>" required>
                    </div>

                    <!-- PRICE -->
                    <div class="field">
                        <label for="price">Price Per Person (Tk)</label>
                        <input type="number" step="0.01" name="price" id="price" class="input-control" value="<?= htmlspecialchars($pkg['price']) ?>" required>
                    </div>

                    <!-- DURATION -->
                    <div class="field">
                        <label for="duration">Duration</label>
                        <input type="text" name="duration" id="duration" class="input-control" value="<?= htmlspecialchars($pkg['duration']) ?>" required>
                    </div>
                </div>

                <div class="section-title">
                    <h3>Accommodation & Transport Settings</h3>
                </div>

                <div class="grid">
                    <!-- GROUP SIZE -->
                    <div class="field">
                        <label for="group_size">Group Size</label>
                        <input type="text" name="group_size" id="group_size" class="input-control" value="<?= htmlspecialchars($pkg['group_size']) ?>" required>
                    </div>

                    <!-- TOTAL SEATS -->
                    <div class="field">
                        <label for="total_seats">Total Seat Capacity</label>
                        <input type="number" name="total_seats" id="total_seats" class="input-control" value="<?= htmlspecialchars($pkg['total_seats']) ?>" required>
                    </div>

                    <!-- ARRIVAL ON -->
                    <div class="field">
                        <label for="arrival_on">Arrival On</label>
                        <input type="text" name="arrival_on" id="arrival_on" class="input-control" value="<?= htmlspecialchars($pkg['arrival_on']) ?>" required>
                    </div>

                    <!-- ARRIVAL FROM -->
                    <div class="field">
                        <label for="arrival_from">Arrival From</label>
                        <input type="text" name="arrival_from" id="arrival_from" class="input-control" value="<?= htmlspecialchars($pkg['arrival_from']) ?>" required>
                    </div>

                    <!-- TRANSPORT -->
                    <div class="field">
                        <label for="transport">Transport Mode</label>
                        <input type="text" name="transport" id="transport" class="input-control" value="<?= htmlspecialchars($pkg['transport']) ?>" required>
                    </div>

                    <!-- DESTINATION -->
                    <div class="field">
                        <label for="destination">Destination</label>
                        <input type="text" name="destination" id="destination" class="input-control" value="<?= htmlspecialchars($pkg['destination']) ?>" required>
                    </div>

                    <!-- ACCOMMODATION -->
                    <div class="field">
                        <label for="accommodation">Accommodation</label>
                        <input type="text" name="accommodation" id="accommodation" class="input-control" value="<?= htmlspecialchars($pkg['accommodation']) ?>" required>
                    </div>

                    <!-- STATUS -->
                    <div class="field">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="input-control" style="font-weight: 600;">
                            <option value="active" <?= $pkg['status']=='active'?'selected':'' ?>>Active</option>
                            <option value="inactive" <?= $pkg['status']=='inactive'?'selected':'' ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="section-title">
                    <h3>Media & Description</h3>
                </div>

                <div class="grid">
                    <!-- IMAGE -->
                    <div class="field full-width">
                        <label>Replace Cover Image (Optional)</label>
                        <div class="file-upload-box">
                            <input type="file" name="image">
                        </div>
                    </div>

                    <!-- DESCRIPTION -->
                    <div class="field full-width">
                        <label for="description">Package Description / Summary</label>
                        <textarea name="description" id="description" class="input-control" required><?= htmlspecialchars($pkg['description']) ?></textarea>
                    </div>
                </div>

                <!-- ACTIONS -->
                <div class="btn-area">
                    <a href="trip_package.php" class="btn-cancel">Cancel</a>
                    <button type="submit" name="submit" class="btn-submit">
                        <i class="fa-solid fa-floppy-disk"></i> Update Package
                    </button>
                </div>

            </form>
        </div>

    </div>

</body>
</html>