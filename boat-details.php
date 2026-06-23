<?php
include 'config/config.php';

$roomNo = $_GET['room'] ?? null;
if(!$roomNo) {
    echo "<h2 style='color:white;text-align:center;margin-top:100px;font-family:sans-serif;'>Invalid Access: Room Number is required</h2>";
    exit;
}

$destination = $_GET['destination'] ?? 'TANGUAR HAOR';
$checkin = $_GET['checkin'] ?? date('Y-m-d');

// Fetch room details dynamically from database
$room = null;
$stmt = $mysqli->prepare("SELECT * FROM boat_rooms WHERE room_no = ?");
if($stmt) {
    $stmt->bind_param("i", $roomNo);
    $stmt->execute();
    $result = $stmt->get_result();
    $room_row = $result->fetch_assoc();
    $stmt->close();
}

if(!$room_row){
    echo "<h2 style='color:white;text-align:center;margin-top:100px;font-family:sans-serif;'>Room not found</h2>";
    exit;
}

$room = [
    "room_no" => (int)$room_row['room_no'],
    "name" => $room_row['room_name'],
    "person" => (int)$room_row['max_person'],
    "type" => $room_row['type'],
    "washroom" => $room_row['washroom'],
    "img" => $room_row['image'],
    "price" => (int)$room_row['price'],
    "non_ac_price" => (int)$room_row['non_ac_price'],
    "ac_status" => $room_row['ac_status'],
    "facilities" => explode(",", $room_row['facilities'])
];

$showSuccess = false;
if(isset($_POST['confirmBooking'])){
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $roomName_post = trim($_POST['room']);
    $destination_post = trim($_POST['destination']);
    $checkin_post = trim($_POST['checkin']);
    $price_post = intval($_POST['price']);
    $person_post = intval($_POST['person']);
    $ac_option = trim($_POST['ac_option'] ?? 'AC');
    $agentCode = trim($_POST['agent_code'] ?? '');

    $total = $price_post * $person_post;
    $roomNumber = intval($roomNo);
    
    $stmt = $mysqli->prepare("INSERT INTO boat_bookings 
        (room_no, room_name, ac_option, name, phone, agent_code, destination, checkin, person, price, total)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if($stmt) {
        $stmt->bind_param("isssssssiii", $roomNumber, $roomName_post, $ac_option, $name, $phone, $agentCode, $destination_post, $checkin_post, $person_post, $price_post, $total);
        if($stmt->execute()){
            $showSuccess = true;
        }
        $stmt->close();
    }
}

// Scan for gallery images
$roomFolder = "assets/images/rooms/" . $roomNo;
$images = [];
$videos = [];

if(is_dir($roomFolder)){
    $files = scandir($roomFolder);
    foreach($files as $file){
        if($file == '.' || $file == '..') continue;
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if(in_array($ext, ['jpg','jpeg','png','webp'])){
            $images[] = $roomFolder.'/'.$file;
        }
        if(in_array($ext, ['mp4','webm'])){
            $videos[] = $roomFolder.'/'.$file;
        }
    }
}

// Fallback to default image if none found
if(empty($images)){
    $images[] = "assets/images/rooms/" . $room['img'];
}
?>

<!DOCTYPE html>
<html lang="en">
<?php 
$page_title = htmlspecialchars($room['name']) . " - Houseboat Details";
include 'head.php'; 
?>

<style>
    :root {
        --primary: #2563eb;
        --primary-hover: #1d4ed8;
        --primary-light: rgba(37, 99, 235, 0.08);
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --dark: #0f172a;
        --slate-50: #f8fafc;
        --slate-100: #f1f5f9;
        --slate-200: #e2e8f0;
        --slate-300: #cbd5e1;
        --slate-400: #94a3b8;
        --slate-600: #475569;
        --slate-700: #334155;
        --slate-800: #1e293b;
        --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.03);
        --shadow-md: 0 8px 24px rgba(15, 23, 42, 0.05);
        --shadow-lg: 0 20px 40px rgba(15, 23, 42, 0.08);
        --radius-md: 12px;
        --radius-lg: 20px;
        --radius-xl: 28px;
    }

    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
        background: var(--slate-50);
        color: var(--slate-800);
        margin: 0;
    }

    /* Page container layout */
    .details-main-wrapper {
        min-height: 100vh;
        background: #f8fafc;
        padding-top: 40px;
        padding-bottom: 80px;
    }

    /* Hero banner details */
    .hero-banner {
        position: relative;
        height: 50vh;
        min-height: 380px;
        overflow: hidden;
        margin: 0 20px;
        border-radius: var(--radius-xl);
        box-shadow: 0 15px 35px rgba(15, 23, 42, 0.1);
    }

    .hero-banner-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        filter: brightness(0.65);
        transition: transform 10s ease;
    }
    
    .hero-banner:hover .hero-banner-img {
        transform: scale(1.05);
    }

    .hero-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to top, rgba(15, 23, 42, 0.85) 0%, rgba(15, 23, 42, 0.2) 65%, transparent);
        z-index: 1;
    }

    .hero-banner-content {
        position: absolute;
        bottom: 40px;
        left: 5%;
        right: 5%;
        color: #ffffff;
        z-index: 2;
    }

    .hero-banner-content h1 {
        margin: 0;
        font-size: clamp(32px, 4.5vw, 54px);
        font-weight: 800;
        letter-spacing: -1px;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.4);
    }

    .hero-banner-content .meta-line {
        display: flex;
        gap: 12px;
        margin-top: 15px;
        font-size: 13px;
        font-weight: 600;
        flex-wrap: wrap;
    }

    .hero-banner-content .meta-line span {
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.25);
        padding: 6px 14px;
        border-radius: 30px;
        backdrop-filter: blur(8px);
        display: flex;
        align-items: center;
        gap: 8px;
        color: #ffffff;
        box-shadow: var(--shadow-sm);
    }
    
    .hero-banner-content .meta-line span i {
        color: #00ffcc;
    }

    /* Details Main Grid */
    .details-container {
        max-width: 1300px;
        margin: 40px auto 0 auto;
        padding: 0 20px;
        display: grid;
        grid-template-columns: 1.8fr 1fr;
        gap: 35px;
        box-sizing: border-box;
    }

    /* Left side content */
    .details-left-main {
        display: flex;
        flex-direction: column;
        gap: 35px;
    }

    /* Gallery Layout */
    .gallery-box {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .main-media-frame {
        position: relative;
        height: 480px;
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-md);
        background: #f1f5f9;
        border: 1px solid var(--slate-200);
        cursor: pointer;
    }

    .main-media-frame img, .main-media-frame video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: opacity 0.3s ease;
    }

    .play-btn-circle {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 70px;
        height: 70px;
        background: rgba(37, 99, 235, 0.95);
        color: #ffffff;
        border-radius: 50%;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        cursor: pointer;
        box-shadow: 0 8px 24px rgba(37, 99, 235, 0.4);
        transition: transform 0.2s, background-color 0.2s;
        z-index: 5;
    }

    .play-btn-circle:hover {
        transform: translate(-50%, -50%) scale(1.08);
        background: #1d4ed8;
    }

    /* Thumbnail Strip */
    .thumbs-strip {
        display: flex;
        gap: 12px;
        overflow-x: auto;
        padding-bottom: 10px;
    }

    .thumbs-strip::-webkit-scrollbar {
        height: 6px;
    }

    .thumbs-strip::-webkit-scrollbar-thumb {
        background: var(--slate-200);
        border-radius: 10px;
    }

    .thumb {
        width: 100px;
        height: 70px;
        border-radius: var(--radius-md);
        object-fit: cover;
        cursor: pointer;
        border: 2px solid transparent;
        transition: all 0.3s ease;
        opacity: 0.75;
        flex-shrink: 0;
    }

    .thumb:hover, .thumb.active {
        opacity: 1;
        border-color: var(--primary);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(37, 99, 235, 0.15);
    }
    
    .video-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Description and Facilities Cards */
    .section-title {
        font-size: 20px;
        font-weight: 800;
        color: var(--dark);
        margin: 0 0 20px 0;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .section-title i {
        color: var(--primary);
    }

    .info-card-box {
        background: #ffffff;
        border: 1px solid var(--slate-200);
        border-radius: var(--radius-lg);
        padding: 30px;
        box-shadow: var(--shadow-md);
    }

    .facilities-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: 15px;
    }

    .facility-card {
        background: var(--slate-50);
        border: 1px solid var(--slate-200);
        border-radius: var(--radius-md);
        padding: 20px 10px;
        text-align: center;
        transition: all 0.3s ease;
    }

    .facility-card:hover {
        transform: translateY(-3px);
        background: #ffffff;
        border-color: var(--primary);
        box-shadow: 0 8px 24px rgba(37, 99, 235, 0.08);
    }

    .facility-card .icon {
        font-size: 24px;
        margin-bottom: 12px;
        display: block;
    }

    .facility-card p {
        margin: 0;
        font-size: 13px;
        font-weight: 600;
        color: var(--slate-700);
    }

    /* Right side sticky booking panel */
    .sticky-booking-panel {
        position: sticky;
        top: 100px;
        background: #ffffff;
        border-radius: var(--radius-lg);
        border: 1px solid var(--slate-200);
        box-shadow: var(--shadow-lg);
        padding: 30px;
        box-sizing: border-box;
        height: fit-content;
    }

    .panel-price-header {
        margin-bottom: 25px;
        border-bottom: 1px solid var(--slate-200);
        padding-bottom: 20px;
    }

    .panel-price-header h3 {
        margin: 0;
        font-size: 28px;
        font-weight: 800;
        color: var(--primary);
        display: flex;
        align-items: baseline;
    }

    .panel-price-header h3 span {
        font-size: 14px;
        color: var(--slate-600);
        font-weight: 500;
        margin-left: 6px;
    }

    .booking-summary-list {
        background: var(--slate-50);
        border-radius: var(--radius-md);
        padding: 20px;
        margin-bottom: 25px;
        border: 1px solid var(--slate-200);
    }

    .booking-summary-row {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px dashed var(--slate-200);
        font-size: 14px;
        color: var(--slate-700);
    }

    .booking-summary-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .booking-summary-row:first-child {
        padding-top: 0;
    }

    .total-payment-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 18px;
        padding-top: 15px;
        border-top: 1px solid var(--slate-200);
    }

    .total-payment-row span {
        font-weight: 700;
        color: var(--slate-800);
    }

    .total-payment-row strong {
        font-size: 22px;
        color: var(--primary);
        font-weight: 800;
        text-shadow: 0 0 10px rgba(37, 99, 235, 0.05);
    }

    /* Form elements */
    .form-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 18px;
    }

    .form-group label {
        font-size: 12px;
        font-weight: 700;
        color: var(--slate-600);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-control {
        padding: 12px 16px;
        border-radius: var(--radius-md);
        border: 1px solid var(--slate-200);
        background: var(--slate-50);
        font-family: inherit;
        font-size: 14px;
        color: var(--slate-800);
        outline: none;
        width: 100%;
        box-sizing: border-box;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        background: #ffffff;
    }

    select.form-control option {
        background: #ffffff;
        color: var(--slate-800);
    }

    .btn-confirm {
        width: 100%;
        background: linear-gradient(135deg, var(--primary), #0ea5e9);
        color: #ffffff;
        padding: 16px;
        border: none;
        border-radius: var(--radius-md);
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);
    }

    .btn-confirm:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 25px rgba(37, 99, 235, 0.3);
        background: linear-gradient(135deg, var(--primary-hover), #0284c7);
    }

    .btn-confirm:active {
        transform: scale(0.98);
    }

    /* Lightbox Modal styling */
    .lightbox-modal {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.95);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 10000;
        padding: 20px;
        backdrop-filter: blur(8px);
    }

    .lightbox-close {
        position: absolute;
        top: 25px;
        right: 25px;
        color: #ffffff;
        font-size: 32px;
        cursor: pointer;
        background: none;
        border: none;
        transition: transform 0.2s;
    }
    
    .lightbox-close:hover {
        transform: scale(1.15);
    }

    .lightbox-content {
        max-width: 90%;
        max-height: 80vh;
        border-radius: 16px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    /* Success / Alerts Popups */
    .success-popup {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(8px);
        z-index: 10000;
        display: none;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }

    .popup-box {
        background: #ffffff;
        border: 1px solid var(--slate-200);
        border-radius: var(--radius-lg);
        padding: 40px;
        text-align: center;
        box-shadow: var(--shadow-lg);
        max-width: 420px;
        width: 100%;
        box-sizing: border-box;
        animation: modalSlideUp 0.45s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes modalSlideUp {
        from { transform: translateY(40px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    .popup-box h3 {
        margin: 0 0 12px 0;
        font-size: 24px;
        color: var(--dark);
        font-weight: 800;
    }

    .popup-box p {
        color: var(--slate-600);
        font-size: 14px;
        margin: 0 0 28px 0;
        line-height: 1.6;
    }

    .popup-box button {
        background: linear-gradient(135deg, #10b981, #059669);
        color: #ffffff;
        border: none;
        padding: 14px 28px;
        font-size: 14px;
        font-weight: 700;
        border-radius: var(--radius-md);
        cursor: pointer;
        width: 100%;
        transition: all 0.2s;
        box-shadow: 0 5px 15px rgba(16, 185, 129, 0.2);
    }

    .popup-box button:hover {
        background: linear-gradient(135deg, #059669, #047857);
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);
        transform: translateY(-1px);
    }

    /* DEVICE RESPONSIVE ADJUSTMENTS */
    .room-specs-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        font-size: 14px;
    }

    @media (max-width: 991px) {
        .details-container {
            grid-template-columns: 1fr;
            gap: 35px;
            margin-top: 30px;
        }
    }

    @media (max-width: 768px) {
        .details-main-wrapper {
            padding-top: 0;
            padding-bottom: 40px;
        }
        .hero-banner {
            height: 35vh;
            min-height: 250px;
            margin: 0;
            border-radius: 0;
        }
        .hero-banner-content {
            bottom: 25px;
            left: 15px;
            right: 15px;
        }
        .hero-banner-content h1 {
            font-size: 28px;
        }
        .hero-banner-content .meta-line {
            gap: 8px;
            margin-top: 10px;
            font-size: 12px;
        }
        .hero-banner-content .meta-line span {
            padding: 6px 12px;
        }
        .details-container {
            padding: 0 15px;
            gap: 30px;
            margin-top: 25px;
        }
        .main-media-frame {
            height: 340px;
        }
        .thumb {
            width: 80px;
            height: 55px;
        }
        .thumbs-strip {
            gap: 10px;
        }
        .info-card-box {
            padding: 20px 15px;
        }
        .sticky-booking-panel {
            padding: 20px 15px;
        }
        .facilities-grid {
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 10px;
        }
        .facility-card {
            padding: 12px 6px;
        }
        .facility-card .icon {
            font-size: 20px;
            margin-bottom: 8px;
        }
        .facility-card p {
            font-size: 11px;
        }
        .booking-summary-list {
            padding: 15px;
        }
    }

    @media (max-width: 480px) {
        .main-media-frame {
            height: 220px;
        }
        .room-specs-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
        .popup-box {
            padding: 25px 20px;
        }
        .hero-banner {
            min-height: 220px;
        }
        .hero-banner-content h1 {
            font-size: 24px;
        }
    }

    /* Tour Itinerary Styles */
    .itinerary-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
        margin-top: 20px;
    }
    
    .itinerary-day-card {
        background: var(--slate-50);
        border: 1px solid var(--slate-200);
        border-radius: var(--radius-md);
        padding: 24px;
        position: relative;
        transition: all 0.3s ease;
    }
    
    .itinerary-day-card:hover {
        transform: translateY(-2px);
        border-color: var(--primary);
        box-shadow: var(--shadow-md);
    }
    
    .itinerary-day-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
        border-bottom: 1px solid var(--slate-200);
        padding-bottom: 12px;
    }
    
    .itinerary-day-header h4 {
        margin: 0;
        font-size: 18px;
        font-weight: 800;
        color: var(--dark);
    }
    
    .itinerary-day-badge {
        background: linear-gradient(135deg, var(--primary), #0ea5e9);
        color: #ffffff;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
    }
    
    .itinerary-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    
    .itinerary-item {
        position: relative;
        padding-left: 20px;
        font-size: 14px;
        line-height: 1.6;
        color: var(--slate-700);
    }
    
    .itinerary-item::before {
        content: "•";
        color: var(--primary);
        font-size: 20px;
        position: absolute;
        left: 0;
        top: -2px;
    }
    
    .sightseeing-box {
        margin-top: 25px;
        background: var(--primary-light);
        border: 1px solid rgba(37, 99, 235, 0.15);
        border-radius: var(--radius-md);
        padding: 20px;
    }
    
    .sightseeing-title {
        font-size: 15px;
        font-weight: 700;
        color: var(--primary);
        margin: 0 0 12px 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .sightseeing-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    
    .sightseeing-tag {
        background: #ffffff;
        border: 1px solid var(--slate-200);
        color: var(--slate-700);
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s;
    }
    
    .sightseeing-tag:hover {
        border-color: var(--primary);
        color: var(--primary);
        transform: scale(1.02);
    }
    
    /* Food Menu Styles */
    .food-menu-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-top: 20px;
    }
    
    .food-card {
        background: #ffffff;
        border: 1px solid var(--slate-200);
        border-radius: var(--radius-md);
        padding: 20px;
        transition: all 0.3s ease;
        display: flex;
        gap: 15px;
    }
    
    .food-card:hover {
        transform: translateY(-3px);
        border-color: var(--success);
        box-shadow: var(--shadow-md);
    }
    
    .food-icon-wrap {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: rgba(16, 185, 129, 0.08);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
        color: var(--success);
    }
    
    .food-card-content {
        flex: 1;
    }
    
    .food-card-content h4 {
        margin: 0 0 8px 0;
        font-size: 16px;
        font-weight: 700;
        color: var(--dark);
    }
    
    .food-card-content p {
        margin: 0;
        font-size: 13.5px;
        line-height: 1.6;
        color: var(--slate-600);
    }
    
    .food-note-box {
        margin-top: 25px;
        border-left: 4px solid var(--warning);
        background: rgba(245, 158, 11, 0.05);
        padding: 15px 20px;
        border-radius: 0 var(--radius-md) var(--radius-md) 0;
        font-size: 13px;
        color: var(--slate-700);
        line-height: 1.5;
    }

    @media (max-width: 768px) {
        .itinerary-grid, .food-menu-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }
    }
</style>

<body>

    <?php include 'header.php'; ?>

    <div class="details-main-wrapper">
        
        <!-- HERO SECTION -->
        <section class="hero-banner">
            <img src="assets/images/rooms/<?php echo $room['img']; ?>" class="hero-banner-img">
            <div class="hero-overlay"></div>
            <div class="hero-banner-content">
                <h1><?php echo htmlspecialchars($room['name']); ?></h1>
                <div class="meta-line">
                    <span><i class="fas fa-ship"></i> Houseboat Stay</span>
                    <span><i class="fas fa-map-marker-alt"></i> Sunamganj, Tanguar Haor</span>
                    <span><i class="fas fa-users"></i> Up to <?php echo $room['person']; ?> Guests</span>
                    <span><i class="fas fa-snowflake"></i> AC Available</span>
                </div>
            </div>
        </section>

        <!-- CONTENT WRAPPER -->
        <div class="details-container">
            
            <!-- LEFT SIDE -->
            <div class="details-left-main">
                
                <!-- Gallery component -->
                <div class="gallery-box">
                    <div class="main-media-frame" id="mediaTrigger">
                        <div class="play-btn-circle" id="mainPlayBtn"><i class="fas fa-play"></i></div>
                        <img id="mainImage" src="<?php echo $images[0]; ?>">
                        <video id="mainVideo" style="display:none;" muted loop playsinline>
                            <source src="" type="video/mp4">
                        </video>
                    </div>

                    <!-- Thumbs -->
                    <div class="thumbs-strip">
                        <?php foreach($images as $i => $img): ?>
                            <img src="<?php echo $img; ?>" class="thumb <?php echo ($i==0)?'active':''; ?>">
                        <?php endforeach; ?>

                        <?php if(!empty($videos)): ?>
                            <div class="thumb video-thumb" data-video="<?php echo $videos[0]; ?>" style="position: relative; overflow: hidden; background:#000;">
                                <img src="<?php echo $images[0]; ?>" style="opacity: 0.45;">
                                <i class="fas fa-play-circle" style="position: absolute; top:50%; left:50%; transform:translate(-50%,-50%); color:#ffffff; font-size:26px; z-index:2;"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Features details list -->
                <div class="info-card-box">
                    <h3 class="section-title"><i class="fas fa-info-circle"></i> Room Description</h3>
                    <p style="font-size: 15px; line-height: 1.8; color: var(--slate-700); margin: 0 0 25px 0;">
                        Experience ultimate comfort on the water inside the luxurious houseboat room, <strong><?php echo htmlspecialchars($room['name']); ?></strong>. Designed with high-end premium woodwork, traditional styling, and offering attached bathroom amenities, this <?php echo htmlspecialchars($room['type']); ?> provides 24-hour electricity, high-speed internet, and fresh mineral water supplies for your journey.
                    </p>
                    <div class="room-specs-box" style="background: var(--slate-50); border: 1px solid var(--slate-200); border-radius: var(--radius-md); padding: 25px;">
                        <div class="room-specs-grid">
                            <p style="margin: 0; color: var(--slate-700);"><strong style="color: var(--slate-800);">Washroom:</strong> <?php echo htmlspecialchars($room['washroom']); ?> Washroom</p>
                            <p style="margin: 0; color: var(--slate-700);"><strong style="color: var(--slate-800);">Air Conditioning:</strong> Standard AC & Discounted Non-AC</p>
                            <p style="margin: 0; color: var(--slate-700);"><strong style="color: var(--slate-800);">Room Class:</strong> Premium <?php echo htmlspecialchars($room['type']); ?></p>
                            <p style="margin: 0; color: var(--slate-700);"><strong style="color: var(--slate-800);">Selected Route:</strong> <?php echo htmlspecialchars($destination); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Travel Itinerary -->
                <div class="info-card-box">
                    <h3 class="section-title"><i class="fas fa-map-marked-alt"></i> ভ্রমণ সূচী (Travel Itinerary)</h3>
                    <p style="font-size: 14.5px; line-height: 1.6; color: var(--slate-700); margin: 0 0 20px 0;">
                        মুসাফির হাউজবোটে আমাদের ২ দিন ১ রাতের আকর্ষণীয় ভ্রমণ পরিকল্পনা নিচে দেওয়া হলো:
                    </p>
                    
                    <div class="itinerary-grid">
                        <!-- Day 1 -->
                        <div class="itinerary-day-card">
                            <div class="itinerary-day-header">
                                <span class="itinerary-day-badge">Day 1</span>
                                <h4>প্রথম দিন</h4>
                            </div>
                            <ul class="itinerary-list">
                                <li class="itinerary-item"><strong>সকালের নাস্তা ও যাত্রা</strong>: সকালে হাউজবোটে নাস্তা করে সুনামগঞ্জ শহর থেকে টাঙ্গুয়ার হাওরের উদ্দেশ্যে যাত্রা শুরু।</li>
                                <li class="itinerary-item"><strong>সুরমা নদী ভ্রমণ</strong>: সুরমা নদীর বুক চিরে নয়নাভিরাম সৌন্দর্য উপভোগ করতে করতে ৫-৬ ঘন্টায় পৌঁছে যাব কাঙ্ক্ষিত ওয়াচ টাওয়ারে।</li>
                                <li class="itinerary-item"><strong>দুপুরের ভূরিভোজ</strong>: ওয়াচ টাওয়ারের শীতল পানিতে স্নান/গোসল করে সুরগি ও হাওরের তাজা মাছ দিয়ে হবে দুপুরের ভূরিভোজ।</li>
                                <li class="itinerary-item"><strong>টেকেরঘাট ও নীলাদ্রি</strong>: আমাদের পরের গন্তব্য টেকেরঘাট। টেকেরঘাট গিয়ে বোট নোঙর করে, নিজেদের মতো করে লাকমাছড়ার উদ্দেশ্যে রওনা করব। নীলাদ্রি লেকে এসে সূর্যাস্ত দেখে বোটে সন্ধ্যায় নাস্তা করে আড্ডা গান, রাতের খাবার খেয়ে ঘুম।</li>
                            </ul>
                        </div>
                        
                        <!-- Day 2 -->
                        <div class="itinerary-day-card">
                            <div class="itinerary-day-header">
                                <span class="itinerary-day-badge">Day 2</span>
                                <h4>দ্বিতীয় দিন</h4>
                            </div>
                            <ul class="itinerary-list">
                                <li class="itinerary-item"><strong>নীলাদ্রি সকাল ও দর্শনীয় স্থান</strong>: আজ সকালে ঘুম থেকে সকালের নীলাদ্রি লেকের ভিউ দেখে নাস্তা করে বোট করে শিমুল বাগান, বারিক্কা টিলা ঘুরে যাদুকাটার শীতল পানিতে গোসল করে দুপুরের খাবার খাওয়া হবে।</li>
                                <li class="itinerary-item"><strong>ফেরত যাত্রা</strong>: দুপুরের খাবার খেয়ে বোট করে সুনামগঞ্জের উদ্দেশ্যে রওনা হব।</li>
                                <li class="itinerary-item"><strong>ভ্রমণ সমাপ্তি</strong>: বিকেলে হালকা নাস্তা করে সন্ধ্যায় বোট চেক আউট করে ভ্রমণের সমাপ্তি।</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="sightseeing-box">
                        <h4 class="sightseeing-title"><i class="fas fa-camera"></i> যা যা দেখাবো (Places We Will Visit)</h4>
                        <div class="sightseeing-tags">
                            <span class="sightseeing-tag">📍 সুনামগঞ্জ</span>
                            <span class="sightseeing-tag">📍 সুরমা নদী</span>
                            <span class="sightseeing-tag">📍 শহীদ সিরাজ লেক (নীলাদ্রি লেক)</span>
                            <span class="sightseeing-tag">📍 বারিক্কা টিলা</span>
                            <span class="sightseeing-tag">📍 শিমুল বাগান</span>
                            <span class="sightseeing-tag">📍 টেকেরঘাট বাজার</span>
                            <span class="sightseeing-tag">📍 যাদুকাটা নদী</span>
                            <span class="sightseeing-tag">📍 সুহাইর রাজবাড়ী (ঐচ্ছিক)</span>
                        </div>
                    </div>
                </div>

                <!-- Amenities/Facilities Grid -->
                <div class="info-card-box">
                    <h3 class="section-title"><i class="fas fa-concierge-bell"></i> Premium Facilities</h3>
                    <div class="facilities-grid">
                        <?php 
                        $icons = [
                            "Free WiFi" => "📶",
                            "Free Wifi" => "📶",
                            "Shower" => "🚿",
                            "Lake View" => "🌊",
                            "Attached Balcony" => "🏡",
                            "Attached Belcony" => "🏡",
                            "Luxury Rooftop" => "🌇",
                            "Food Corner" => "🍽",
                            "24 Hours Service" => "🛎",
                            "24 Hours Electricity" => "⚡",
                            "Mineral Water" => "💧",
                            "Towel" => "🧻"
                        ];
                        foreach($room['facilities'] as $f): 
                            $f_trim = trim($f);
                        ?>
                            <div class="facility-card">
                                <span class="icon"><?php echo $icons[$f_trim] ?? "✨"; ?></span>
                                <p><?php echo htmlspecialchars($f_trim); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Special Food Menu -->
                <div class="info-card-box">
                    <h3 class="section-title"><i class="fas fa-utensils"></i> খাবারের বিশেষ আয়োজন (Special Food Menu)</h3>
                    <p style="font-size: 14.5px; line-height: 1.6; color: var(--slate-700); margin: 0 0 20px 0;">
                        ভ্রমণকালীন সময়ে মুসাফির হাউজবোটে আপনাদের জন্য প্রস্তুতকৃত সুস্বাদু খাবারের বিবরণ:
                    </p>
                    
                    <div class="food-menu-grid">
                        <!-- Breakfast -->
                        <div class="food-card">
                            <div class="food-icon-wrap">🍳</div>
                            <div class="food-card-content">
                                <h4>সকালের খাবার (Breakfast)</h4>
                                <p>ভুনা খিচুড়ি, ডিম ভুনা / সুনামগঞ্জের ঐতিহ্যবাহী আখনি, আচার, বেগুন ভাজা, সালাদ ইত্যাদি।</p>
                            </div>
                        </div>
                        
                        <!-- Lunch -->
                        <div class="food-card">
                            <div class="food-icon-wrap">🍗</div>
                            <div class="food-card-content">
                                <h4>দুপুরের খাবার (Lunch)</h4>
                                <p>চিকেন রোস্ট / চিকেন ঝাল ফ্রাই / রয়াল মাছ, রুই মাছ, হাওরের ছোট মাছ, চ্যাপা শুটকি ভর্তা, আলু ভর্তা, সবজি, ডাল, সালাদ, সাদা ভাত।</p>
                            </div>
                        </div>
                        
                        <!-- Snacks -->
                        <div class="food-card">
                            <div class="food-icon-wrap">🥪</div>
                            <div class="food-card-content">
                                <h4>দুই দিনে ৪টি স্ন্যাক্স (Snacks)</h4>
                                <p>পেয়ারা ভর্তা / আনারস মাখা, ডালমুড়ি / নুডুলস / সেমাই। <br><strong>* চা-বিস্কুট ও মিনারেল ওয়াটার আনলিমিটেড।</strong></p>
                            </div>
                        </div>
                        
                        <!-- Dinner -->
                        <div class="food-card">
                            <div class="food-icon-wrap">🥘</div>
                            <div class="food-card-content">
                                <h4>রাতের খাবার (Dinner)</h4>
                                <p>হাঁসের মাংস, ছোট মাছ, মাছের মাথার মুড়িঘণ্ট, ভর্তা, ডাল, সালাদ, সাদা ভাত ইত্যাদি।</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="food-note-box">
                        <strong>⚠️ বি.দ্র:</strong> কাঁচামালের প্রাপ্যতা ও বাজারের উপর ভিত্তি করে খাবারের মেনুতে সামান্য কিছু পরিবর্তন হতে পারে।
                    </div>
                </div>

            </div>

            <!-- RIGHT SIDEBOOKING CARD PANEL -->
            <div class="details-right-sidebar">
                <div class="sticky-booking-panel">
                    
                    <div class="panel-price-header">
                        <h3>৳<?php echo number_format($room['price']); ?> <span>/ Person (AC Rate)</span></h3>
                    </div>

                    <form method="POST">
                        
                        <!-- Customer Details -->
                        <div class="form-group">
                            <label>Your Name *</label>
                            <input type="text" name="name" class="form-control" placeholder="Full Name" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Phone Number *</label>
                            <input type="text" name="phone" class="form-control" placeholder="01XXXXXXXXX" required>
                        </div>

                        <!-- AC Booking Choice Option -->
                        <div class="form-group">
                            <label>Air Conditioning Preference *</label>
                            <select name="ac_option" id="user_ac_option" class="form-control" required>
                                <option value="AC" selected>With AC (Standard - ৳<?php echo number_format($room['price']); ?>)</option>
                                <option value="Non-AC">Without AC (Discounted - ৳<?php echo number_format($room['non_ac_price']); ?>)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Number of Guests *</label>
                            <select name="person" id="booking_guests" class="form-control" required>
                                <?php for($i=1; $i<=$room['person']; $i++){ ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($i==$room['person'])?'selected':''; ?>><?php echo $i; ?> Guests</option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Agent Code (Optional)</label>
                            <input type="text" name="agent_code" class="form-control" placeholder="Discount code">
                        </div>

                        <!-- Form Hidden Variables -->
                        <input type="hidden" name="room" value="<?php echo htmlspecialchars($room['name']); ?>">
                        <input type="hidden" name="destination" value="<?php echo htmlspecialchars($destination); ?>">
                        <input type="hidden" name="checkin" value="<?php echo htmlspecialchars($checkin); ?>">
                        <input type="hidden" name="price" id="hidden_price" value="<?php echo $room['price']; ?>">

                        <!-- Pricing Summary list -->
                        <div class="booking-summary-list">
                            <div class="booking-summary-row">
                                <span>Check-in Date</span>
                                <strong style="color: var(--slate-800);"><?php echo htmlspecialchars($checkin); ?></strong>
                            </div>
                            <div class="booking-summary-row">
                                <span>Rate / Person</span>
                                <strong style="color: var(--slate-800);">৳<span id="summary_price"><?php echo number_format($room['price']); ?></span></strong>
                            </div>
                            <div class="total-payment-row">
                                <span>Total Payment</span>
                                <strong style="color: var(--primary);">৳<span id="summary_total"><?php echo number_format($room['price'] * $room['person']); ?></span></strong>
                            </div>
                        </div>

                        <button type="submit" name="confirmBooking" class="btn-confirm">
                            <i class="fas fa-check-circle"></i> Confirm Room Booking
                        </button>

                    </form>

                </div>
            </div>

        </div>
    </div>

    <!-- LIGHTBOX IMAGE MODAL -->
    <div class="lightbox-modal" id="imageModal">
        <button class="lightbox-close" id="closeModal">✕</button>
        <img id="modalImage" class="lightbox-content">
        <video id="modalVideo" class="lightbox-content" controls style="display:none;"></video>
    </div>

    <!-- SUCCESS POPUP -->
    <div class="success-popup" id="successPopup">
        <div class="popup-box">
            <h3>🎉 Booking Request Received</h3>
            <p>We have successfully received your room booking request. Our support representative will contact you shortly to confirm your dates and process the reservation details.</p>
            <button type="button" onclick="closeSuccess()">OK</button>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        const mainImage = document.getElementById("mainImage");
        const mainVideo = document.getElementById("mainVideo");
        const playBtn = document.getElementById("mainPlayBtn");
        const thumbs = document.querySelectorAll(".thumb");
        const videoThumb = document.querySelector(".video-thumb");

        const modal = document.getElementById("imageModal");
        const modalImg = document.getElementById("modalImage");
        const modalVideo = document.getElementById("modalVideo");
        const closeBtn = document.getElementById("closeModal");

        let currentIndex = 0;

        // CLICK THUMB (Skip video-thumb to avoid double firing)
        thumbs.forEach((thumb, index) => {
            if (thumb.classList.contains("video-thumb")) return;

            thumb.addEventListener("click", () => {
                currentIndex = index;

                // Stop and hide video if open
                mainVideo.pause();
                mainVideo.style.display = "none";
                playBtn.style.display = "none";

                // Show image
                mainImage.style.display = "block";
                mainImage.style.opacity = 0;

                setTimeout(() => {
                    mainImage.src = thumb.src;
                    mainImage.style.opacity = 1;
                }, 150);

                thumbs.forEach(t => t.classList.remove("active"));
                thumb.classList.add("active");
            });
        });

        // Click play video thumb
        if (videoThumb) {
            videoThumb.addEventListener("click", () => {
                const videoSrc = videoThumb.dataset.video;

                mainImage.style.display = "none";
                mainVideo.style.display = "block";
                mainVideo.src = videoSrc;
                mainVideo.load();

                // Show main overlay play icon
                playBtn.style.display = "flex";

                thumbs.forEach(t => t.classList.remove("active"));
                videoThumb.classList.add("active");
            });
        }

        // Toggle main video playback on overlay click
        playBtn.addEventListener("click", (e) => {
            e.stopPropagation(); // Avoid triggering image modal
            if (mainVideo.paused) {
                mainVideo.play();
                playBtn.style.display = "none";
            } else {
                mainVideo.pause();
            }
        });

        // Trigger Play Button when clicking main video
        mainVideo.addEventListener("click", (e) => {
            e.stopPropagation();
            mainVideo.pause();
            playBtn.style.display = "flex";
        });

        // Click main media frame to open lightbox
        document.getElementById("mediaTrigger").addEventListener("click", () => {
            modal.style.display = "flex";

            if (mainVideo.style.display === "block") {
                modalImg.style.display = "none";
                modalVideo.style.display = "block";
                modalVideo.src = mainVideo.src;
                modalVideo.play();
            } else {
                modalVideo.pause();
                modalVideo.style.display = "none";
                modalImg.style.display = "block";
                modalImg.src = mainImage.src;
            }
        });

        // Close lightbox modal
        closeBtn.addEventListener("click", () => {
            modal.style.display = "none";
            modalVideo.pause();
        });

        modal.addEventListener("click", (e) => {
            if (e.target === modal) {
                modal.style.display = "none";
                modalVideo.pause();
            }
        });

        // Success Popup redirection
        function closeSuccess() {
            document.getElementById("successPopup").style.display = "none";
            window.location.href = "boats.php";
        }

        // AC Option Select calculations updates
        const userAcOption = document.getElementById('user_ac_option');
        const bookingGuests = document.getElementById('booking_guests');
        const hiddenPrice = document.getElementById('hidden_price');
        const summaryPrice = document.getElementById('summary_price');
        const summaryTotal = document.getElementById('summary_total');

        const acRate = <?php echo (int)$room['price']; ?>;
        const nonAcRate = <?php echo (int)$room['non_ac_price']; ?>;

        function updatePricing() {
            const isAc = (userAcOption.value === 'AC');
            const rate = isAc ? acRate : nonAcRate;
            const guests = parseInt(bookingGuests.value) || 1;

            hiddenPrice.value = rate;
            summaryPrice.innerText = rate.toLocaleString();
            summaryTotal.innerText = (rate * guests).toLocaleString();
        }

        if(userAcOption) userAcOption.addEventListener('change', updatePricing);
        if(bookingGuests) bookingGuests.addEventListener('change', updatePricing);

        // Run updates initially
        updatePricing();
    </script>

    <?php if($showSuccess): ?>
        <script>
            window.addEventListener("load", () => {
                document.getElementById("successPopup").style.display = "flex";
            });
        </script>
    <?php endif; ?>

</body>
</html>