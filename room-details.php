<?php
include 'config/config.php';

date_default_timezone_set("Asia/Dhaka");

function normalize_resort_date($raw, $default) {
    if (empty($raw)) return $default;
    $time = strtotime(trim(urldecode($raw)));
    if ($time === false || $time <= 0) return $default;
    return date("Y-m-d", $time);
}

$today = date("Y-m-d");
$room_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
$checkin = normalize_resort_date($_GET['start_date'] ?? '', $today);
$checkout = normalize_resort_date($_GET['end_date'] ?? '', date("Y-m-d", strtotime("+1 day")));

if ($checkin < $today) {
    $checkin = $today;
}
if ($checkout <= $checkin) {
    $checkout = date("Y-m-d", strtotime($checkin . " +1 day"));
}

// Calculate total nights
$diff = (strtotime($checkout) - strtotime($checkin)) / (60 * 60 * 24);
$total_night = max(1, (int)round($diff));

// Fetch Room Details
$room_res = $mysqli->query("SELECT * FROM rooms WHERE id = '$room_id' LIMIT 1");
$room = $room_res ? $room_res->fetch_assoc() : null;

if (!$room) {
    header("Location: resorts.php");
    exit();
}

$resort_id = (int)$room['resort_id'];

// Fetch Resort Details
$resort_res = $mysqli->query("SELECT * FROM resorts WHERE id = '$resort_id' LIMIT 1");
$resort = $resort_res ? $resort_res->fetch_assoc() : [
    'id' => 1,
    'name' => "Saint Martin's Premium Resort",
    'location' => "Saint Martin, Cox's Bazar",
    'discount' => 0,
    'tax' => 5,
    'image' => "beach-bindu/resort.webp"
];

// Discover Gallery Images & Video (DB room_gallery first, disk fallback)
$gallery_items = [];

// 1. Fetch from room_gallery database
$gallery_db_res = $mysqli->query("SELECT * FROM room_gallery WHERE room_id = '$room_id' ORDER BY id ASC");
if ($gallery_db_res && $gallery_db_res->num_rows > 0) {
    while ($g_row = $gallery_db_res->fetch_assoc()) {
        $file_name = $g_row['file'];
        // Resolve path: check assets/images/rooms/{file_name}, then assets/images/rooms/{room_id}/{file_name}
        $rel_path = "assets/images/rooms/{$file_name}";
        if (!file_exists($rel_path) && file_exists("assets/images/rooms/{$room_id}/{$file_name}")) {
            $rel_path = "assets/images/rooms/{$room_id}/{$file_name}";
        }

        if ($g_row['type'] === 'video') {
            $thumb = !empty($room['image']) && file_exists("assets/images/rooms/{$room['image']}") 
                ? "assets/images/rooms/{$room['image']}" 
                : (file_exists("assets/images/rooms/{$room_id}/1.webp") ? "assets/images/rooms/{$room_id}/1.webp" : "assets/images/placeholder.jpg");
            $gallery_items[] = [
                'type' => 'video',
                'url' => $rel_path,
                'thumb' => $thumb,
                'name' => 'Room Tour Video'
            ];
        } else {
            $gallery_items[] = [
                'type' => 'image',
                'url' => $rel_path,
                'thumb' => $rel_path,
                'name' => pathinfo($file_name, PATHINFO_FILENAME)
            ];
        }
    }
}

// 2. If room_gallery is empty in DB, discover from disk folder assets/images/rooms/{room_id}
if (empty($gallery_items)) {
    $room_folder = "assets/images/rooms/{$room_id}";
    if (is_dir($room_folder)) {
        $files = scandir($room_folder);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, ['webp', 'jpg', 'jpeg', 'png'])) {
                $gallery_items[] = [
                    'type' => 'image',
                    'url' => "assets/images/rooms/{$room_id}/{$file}",
                    'thumb' => "assets/images/rooms/{$room_id}/{$file}",
                    'name' => pathinfo($file, PATHINFO_FILENAME)
                ];
            } elseif (in_array($ext, ['webm', 'mp4'])) {
                $gallery_items[] = [
                    'type' => 'video',
                    'url' => "assets/images/rooms/{$room_id}/{$file}",
                    'thumb' => "assets/images/rooms/{$room_id}/1.webp",
                    'name' => 'Room Tour Video'
                ];
            }
        }
    }
}

// 3. Ensure primary image from DB is placed at the front if specified
if (!empty($room['image'])) {
    $primary_file = "assets/images/rooms/{$room['image']}";
    if (file_exists($primary_file)) {
        $exists_idx = -1;
        foreach ($gallery_items as $idx => $gi) {
            if ($gi['url'] === $primary_file) {
                $exists_idx = $idx;
                break;
            }
        }
        if ($exists_idx > 0) {
            $removed = array_splice($gallery_items, $exists_idx, 1);
            array_unshift($gallery_items, $removed[0]);
        } elseif ($exists_idx === -1) {
            array_unshift($gallery_items, [
                'type' => 'image',
                'url' => $primary_file,
                'thumb' => $primary_file,
                'name' => $room['name']
            ]);
        }
    }
}

// Fallback if still empty
if (empty($gallery_items)) {
    $single_webp = "assets/images/rooms/{$room_id}.webp";
    if (file_exists($single_webp)) {
        $gallery_items[] = [
            'type' => 'image',
            'url' => $single_webp,
            'thumb' => $single_webp,
            'name' => $room['name']
        ];
    } else {
        $gallery_items[] = [
            'type' => 'image',
            'url' => 'assets/images/placeholder.jpg',
            'thumb' => 'assets/images/placeholder.jpg',
            'name' => $room['name']
        ];
    }
}

// Primary featured image
$primary_image = !empty($gallery_items) ? $gallery_items[0]['url'] : 'assets/images/placeholder.jpg';

// Fetch Booked Room check
$is_booked = false;
$booked_query = "
    SELECT rbr.room_id
    FROM resort_booking_rooms rbr
    INNER JOIN resort_booking rb ON rb.id = rbr.booking_id
    WHERE rb.status = 'confirmed'
    AND rbr.room_id = '$room_id'
    AND ('$checkin' < rb.checkout AND '$checkout' > rb.checkin)
    LIMIT 1
";
$booked_res = $mysqli->query($booked_query);
if ($booked_res && $booked_res->num_rows > 0) {
    $is_booked = true;
}

// Fetch other rooms at this resort
$other_rooms_res = $mysqli->query("
    SELECT * FROM rooms 
    WHERE resort_id = '$resort_id' AND id != '$room_id' AND status = 1 
    LIMIT 4
");
$other_rooms = [];
if ($other_rooms_res) {
    while ($or = $other_rooms_res->fetch_assoc()) {
        $or_img = "assets/images/rooms/{$or['id']}/1.webp";
        if (!file_exists($or_img)) {
            $or_img = file_exists("assets/images/rooms/{$or['id']}.webp") ? "assets/images/rooms/{$or['id']}.webp" : "assets/images/rooms/" . $or['image'];
        }
        $or['display_image'] = $or_img;
        $other_rooms[] = $or;
    }
}

// Prepare Room Metadata with sensible fallbacks
$bed_type = (!empty($room['bed_type']) && $room['bed_type'] !== '0') ? $room['bed_type'] : 'King Size Deluxe Bed';
$max_guest = !empty($room['max_guest']) ? $room['max_guest'] : 2;
$default_bengali_facilities = 'এটাচ বাথরুম, ২৪/৭ পানি সাপ্লাই, খাবার পানি, সাবান, টিস্যু, শ্যাম্পু, হ্যামক, দোলনা, জেনারেটর, সৌর বিদ্যুৎ, রেস্টুরেন্ট';
$facilities_str = (!empty($room['facilities']) && $room['facilities'] !== '0') ? $room['facilities'] : $default_bengali_facilities;
$amenities_str = (!empty($room['amenities']) && $room['amenities'] !== '0') ? $room['amenities'] : '';
$services_str = (!empty($room['services']) && $room['services'] !== '0') ? $room['services'] : '';
$food_str = (!empty($room['food']) && $room['food'] !== '0') ? $room['food'] : '';

$description = (!empty($room['description']) && $room['description'] !== '0') 
    ? $room['description'] 
    : "Discover peaceful coastal living at its finest. This room is thoughtfully designed to blend rustic island serenity with modern comfort, offering breezy open spaces, comfortable bedding, and refreshing sea winds just moments from the pristine beaches of Saint Martin.";
?>
<!DOCTYPE html>
<html lang="en">
<?php
$page_title = htmlspecialchars($room['name']) . " - " . htmlspecialchars($resort['name']) . " | Bondhu Travel";
$page_description = "Book " . htmlspecialchars($room['name']) . " at " . htmlspecialchars($resort['name']) . ". Best price guarantee with instant reservation and 24/7 support.";
include 'head.php';
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
    :root {
        --rd-primary: #0284c7;
        --rd-primary-dark: #0369a1;
        --rd-accent: #06b6d4;
        --rd-dark: #0f172a;
        --rd-slate: #1e293b;
        --rd-muted: #64748b;
        --rd-light-bg: #f8fafc;
        --rd-card-bg: #ffffff;
        --rd-border: #e2e8f0;
        --rd-border-light: #f1f5f9;
        --rd-success: #10b981;
        --rd-danger: #ef4444;
        --rd-gold: #f59e0b;
        --rd-shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
        --rd-shadow-md: 0 6px 20px -4px rgba(15, 23, 42, 0.08);
        --rd-shadow-lg: 0 20px 35px -8px rgba(15, 23, 42, 0.12);
        --rd-radius: 16px;
        --rd-radius-lg: 22px;
    }

    body {
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        background: #f8fafc;
        color: var(--rd-dark);
        margin: 0;
        padding: 0;
        line-height: 1.6;
        -webkit-font-smoothing: antialiased;
    }

    .room-page-wrapper {
        max-width: 1240px;
        margin: 0 auto;
        padding: 24px 20px 80px 20px;
        box-sizing: border-box;
    }

    /* TOP NAVIGATION BREADCRUMB */
    .room-breadcrumb {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 12px;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--rd-muted);
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        padding: 8px 16px;
        background: #fff;
        border: 1px solid var(--rd-border);
        border-radius: 50px;
        box-shadow: var(--rd-shadow-sm);
        transition: all 0.2s ease;
    }

    .back-link:hover {
        color: var(--rd-primary);
        border-color: var(--rd-primary);
        transform: translateX(-3px);
    }

    .support-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        padding: 8px 18px;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: var(--rd-shadow-sm);
        transition: all 0.2s;
    }

    .support-pill:hover {
        background: #d1fae5;
        transform: translateY(-1px);
    }

    /* HEADER BANNER DETAILS */
    .room-header-area {
        margin-bottom: 24px;
    }

    .resort-name-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(2, 132, 199, 0.08);
        color: var(--rd-primary);
        font-size: 12px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 6px 14px;
        border-radius: 50px;
        margin-bottom: 10px;
    }

    .room-page-title {
        font-size: 36px;
        font-weight: 800;
        color: var(--rd-dark);
        margin: 0 0 10px 0;
        line-height: 1.2;
        letter-spacing: -0.5px;
    }

    .room-meta-strip {
        display: flex;
        align-items: center;
        gap: 20px;
        color: var(--rd-muted);
        font-size: 14px;
        font-weight: 600;
        flex-wrap: wrap;
    }

    .room-meta-strip span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .room-meta-strip .rating-star {
        color: var(--rd-gold);
    }

    /* =======================================================
       IMAGE GALLERY (MATCHING media_1791101668474.jpg)
       ======================================================= */
    .room-gallery-section {
        background: #fff;
        border-radius: var(--rd-radius-lg);
        padding: 16px;
        border: 1px solid var(--rd-border);
        box-shadow: var(--rd-shadow-md);
        margin-bottom: 35px;
    }

    .gallery-main-container {
        position: relative;
        width: 100%;
        height: 520px;
        border-radius: var(--rd-radius);
        overflow: hidden;
        background: #000;
        box-shadow: inset 0 0 30px rgba(0, 0, 0, 0.2);
    }

    .gallery-main-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        display: block;
        transition: opacity 0.3s ease, transform 0.4s ease;
        user-select: none;
    }

    .gallery-main-video-wrapper {
        display: none;
        width: 100%;
        height: 100%;
        background: #000;
        align-items: center;
        justify-content: center;
    }

    .gallery-main-video-wrapper video {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    /* Floating Navigation Buttons (< and >) - EXACT LIKE ATTACHMENT */
    .gallery-nav-btn {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.95);
        border: 1px solid rgba(0, 0, 0, 0.08);
        color: #1e293b;
        font-size: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 10;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        backdrop-filter: blur(4px);
    }

    .gallery-nav-btn:hover {
        background: #ffffff;
        color: var(--rd-primary);
        transform: translateY(-50%) scale(1.08);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.25);
    }

    .gallery-nav-prev {
        left: 20px;
    }

    .gallery-nav-next {
        right: 20px;
    }

    .gallery-counter-pill {
        position: absolute;
        bottom: 20px;
        right: 20px;
        background: rgba(15, 23, 42, 0.75);
        backdrop-filter: blur(8px);
        color: #fff;
        padding: 6px 14px;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.5px;
        z-index: 10;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .gallery-fullscreen-btn {
        position: absolute;
        top: 20px;
        right: 20px;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(8px);
        border: none;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 10;
        transition: all 0.2s;
    }

    .gallery-fullscreen-btn:hover {
        background: rgba(15, 23, 42, 0.9);
        transform: scale(1.1);
    }

    /* Horizontal Thumbnail Strip - EXACT LIKE ATTACHMENT */
    .gallery-thumbs-strip {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: 12px;
        margin-top: 14px;
        overflow-x: auto;
        padding-bottom: 4px;
        scrollbar-width: thin;
    }

    .gallery-thumb-item {
        position: relative;
        height: 84px;
        border-radius: 12px;
        overflow: hidden;
        cursor: pointer;
        border: 3px solid transparent;
        background: #f1f5f9;
        transition: all 0.25s ease;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
    }

    .gallery-thumb-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.3s ease;
    }

    .gallery-thumb-item:hover img {
        transform: scale(1.05);
    }

    .gallery-thumb-item.active {
        border-color: var(--rd-primary);
        box-shadow: 0 4px 14px rgba(2, 132, 199, 0.35);
        transform: translateY(-2px);
    }

    .gallery-thumb-item.active::after {
        content: '';
        position: absolute;
        inset: 0;
        border: 2px solid #fff;
        border-radius: 9px;
        pointer-events: none;
    }

    .thumb-video-badge {
        position: absolute;
        inset: 0;
        background: rgba(0, 0, 0, 0.45);
        color: #fff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        font-size: 11px;
        font-weight: 800;
    }

    .thumb-video-badge i {
        font-size: 20px;
    }

    /* =======================================================
       MAIN CONTENT TWO-COLUMN GRID
       ======================================================= */
    .room-layout-grid {
        display: grid;
        grid-template-columns: 1fr 380px;
        gap: 32px;
        align-items: start;
    }

    /* LEFT COLUMN: OVERVIEW, SPECS, AMENITIES */
    .room-main-info {
        display: flex;
        flex-direction: column;
        gap: 28px;
    }

    .content-box {
        background: #fff;
        border-radius: var(--rd-radius-lg);
        padding: 30px;
        border: 1px solid var(--rd-border);
        box-shadow: var(--rd-shadow-sm);
    }

    .box-title {
        font-size: 20px;
        font-weight: 800;
        color: var(--rd-dark);
        margin: 0 0 18px 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .box-title i {
        color: var(--rd-primary);
        font-size: 18px;
    }

    /* SPECIFICATION PILLS */
    .specs-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 14px;
    }

    .spec-item {
        display: flex;
        align-items: center;
        gap: 14px;
        background: var(--rd-light-bg);
        border: 1px solid var(--rd-border-light);
        padding: 14px 18px;
        border-radius: 14px;
        transition: all 0.2s ease;
    }

    .spec-item:hover {
        background: #ffffff;
        border-color: var(--rd-border);
        box-shadow: var(--rd-shadow-sm);
        transform: translateY(-2px);
    }

    .spec-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #e0f2fe;
        color: var(--rd-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .spec-details small {
        display: block;
        font-size: 11px;
        text-transform: uppercase;
        color: var(--rd-muted);
        font-weight: 700;
        letter-spacing: 0.5px;
    }

    .spec-details span {
        font-size: 14px;
        font-weight: 800;
        color: var(--rd-dark);
    }

    /* DESCRIPTION */
    .room-description-text {
        font-size: 15px;
        color: #334155;
        line-height: 1.8;
        margin: 0;
    }

    /* HIGHLIGHTS BADGES */
    .highlights-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 16px;
    }

    .highlight-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #eff6ff;
        color: var(--rd-primary-dark);
        border: 1px solid #bfdbfe;
        padding: 8px 16px;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 700;
    }

    .highlight-pill i {
        color: var(--rd-primary);
    }

    /* AMENITIES & INCLUSIONS */
    .amenities-cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
    }

    .amenity-chip {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #fff;
        border: 1px solid var(--rd-border);
        border-radius: 12px;
        padding: 12px 16px;
        font-size: 14px;
        font-weight: 600;
        color: var(--rd-slate);
        transition: all 0.2s;
    }

    .amenity-chip:hover {
        border-color: var(--rd-primary);
        background: #f0f9ff;
    }

    .amenity-chip i {
        color: var(--rd-success);
        font-size: 16px;
    }

    /* POLICIES LIST */
    .policies-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .policy-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        font-size: 14px;
        color: var(--rd-slate);
    }

    .policy-item i {
        color: var(--rd-primary);
        font-size: 16px;
        margin-top: 3px;
    }

    /* =======================================================
       RIGHT COLUMN: STICKY BOOKING CARD & WIDGET
       ======================================================= */
    .booking-sidebar-card {
        position: sticky;
        top: 24px;
        background: #fff;
        border-radius: var(--rd-radius-lg);
        border: 1px solid var(--rd-border);
        box-shadow: var(--rd-shadow-lg);
        padding: 26px;
        box-sizing: border-box;
    }

    .booking-pricing-header {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        padding-bottom: 20px;
        border-bottom: 1px solid var(--rd-border-light);
        margin-bottom: 20px;
    }

    .booking-pricing-header .price-from {
        font-size: 12px;
        text-transform: uppercase;
        font-weight: 700;
        color: var(--rd-muted);
        display: block;
        margin-bottom: 2px;
    }

    .booking-pricing-header .main-price {
        font-size: 32px;
        font-weight: 900;
        color: var(--rd-dark);
        letter-spacing: -0.5px;
    }

    .booking-pricing-header .price-unit {
        font-size: 13px;
        color: var(--rd-muted);
        font-weight: 600;
    }

    .availability-tag {
        font-size: 12px;
        font-weight: 800;
        padding: 6px 12px;
        border-radius: 50px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .availability-tag.available {
        background: #ecfdf5;
        color: #059669;
        border: 1px solid #a7f3d0;
    }

    .availability-tag.booked {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }

    /* DATE PICKER CONTAINER */
    .booking-dates-box {
        background: var(--rd-light-bg);
        border: 1px solid var(--rd-border);
        border-radius: 14px;
        padding: 12px 14px;
        margin-bottom: 18px;
    }

    .dates-inputs-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        align-items: center;
    }

    .date-field-col {
        position: relative;
    }

    .date-field-col label {
        display: block;
        font-size: 10px;
        font-weight: 800;
        color: var(--rd-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }

    .date-field-col input {
        width: 100%;
        background: #fff;
        border: 1px solid var(--rd-border);
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 13px;
        font-weight: 700;
        color: var(--rd-dark);
        box-sizing: border-box;
        outline: none;
        cursor: pointer;
        transition: border-color 0.2s;
    }

    .date-field-col input:focus {
        border-color: var(--rd-primary);
    }

    .nights-indicator-pill {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 700;
        color: var(--rd-primary-dark);
        background: #e0f2fe;
        border-radius: 50px;
        padding: 6px 12px;
        margin-top: 10px;
    }

    /* RATE BREAKDOWN STRIP */
    .rate-transparency-box {
        background: #f8fafc;
        border-radius: 12px;
        padding: 12px;
        font-size: 12px;
        color: var(--rd-muted);
        margin-bottom: 20px;
        border: 1px dashed var(--rd-border);
    }

    .rate-transparency-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 6px;
    }

    .rate-transparency-row:last-child {
        margin-bottom: 0;
    }

    .rate-transparency-row strong {
        color: var(--rd-dark);
    }

    /* BILLING CALCULATOR BREAKDOWN */
    .bill-summary-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 20px;
        font-size: 13px;
    }

    .bill-row {
        display: flex;
        justify-content: space-between;
        color: var(--rd-muted);
        font-weight: 600;
    }

    .bill-row.discount {
        color: var(--rd-success);
        font-weight: 700;
    }

    .bill-row.total-bill {
        border-top: 2px solid var(--rd-border);
        padding-top: 12px;
        margin-top: 6px;
        font-size: 17px;
        font-weight: 900;
        color: var(--rd-dark);
    }

    .bill-row.total-bill .total-val {
        color: var(--rd-primary);
        font-size: 22px;
    }

    /* ACTION BUTTONS */
    .btn-book-room {
        width: 100%;
        background: linear-gradient(135deg, var(--rd-primary) 0%, var(--rd-primary-dark) 100%);
        color: #fff;
        border: none;
        border-radius: 14px;
        height: 54px;
        font-size: 16px;
        font-weight: 800;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 6px 20px rgba(2, 132, 199, 0.3);
        margin-bottom: 12px;
    }

    .btn-book-room:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(2, 132, 199, 0.45);
    }

    .btn-book-room:disabled {
        background: #cbd5e1;
        color: #64748b;
        cursor: not-allowed;
        box-shadow: none;
        transform: none;
    }

    .btn-add-cart-outline {
        width: 100%;
        background: #fff;
        border: 2px solid var(--rd-dark);
        color: var(--rd-dark);
        border-radius: 14px;
        height: 48px;
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s ease;
        text-decoration: none;
    }

    .btn-add-cart-outline:hover {
        background: var(--rd-dark);
        color: #fff;
    }

    .instant-support-cta {
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid var(--rd-border-light);
        text-align: center;
    }

    .instant-support-cta p {
        font-size: 12px;
        color: var(--rd-muted);
        margin: 0 0 8px 0;
        font-weight: 600;
    }

    .instant-call-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #065f46;
        font-weight: 800;
        font-size: 14px;
        text-decoration: none;
    }

    .instant-call-link:hover {
        text-decoration: underline;
    }

    .trust-guarantee-badge {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 11px;
        color: #475569;
        margin-top: 14px;
        font-weight: 600;
    }

    /* =======================================================
       OTHER ROOMS RECOMMENDATION
       ======================================================= */
    .other-rooms-section {
        margin-top: 60px;
        border-top: 1px solid var(--rd-border);
        padding-top: 40px;
    }

    .other-rooms-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-bottom: 24px;
    }

    .other-rooms-header h3 {
        font-size: 24px;
        font-weight: 800;
        color: var(--rd-dark);
        margin: 0;
    }

    .other-rooms-header p {
        color: var(--rd-muted);
        margin: 4px 0 0 0;
        font-size: 14px;
    }

    .other-rooms-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
        gap: 22px;
    }

    .other-room-card {
        background: #fff;
        border-radius: var(--rd-radius);
        overflow: hidden;
        border: 1px solid var(--rd-border);
        box-shadow: var(--rd-shadow-sm);
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
    }

    .other-room-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--rd-shadow-md);
        border-color: var(--rd-primary);
    }

    .other-room-thumb {
        position: relative;
        height: 180px;
        overflow: hidden;
    }

    .other-room-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.4s ease;
    }

    .other-room-card:hover .other-room-thumb img {
        transform: scale(1.06);
    }

    .other-room-body {
        padding: 18px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        flex-grow: 1;
    }

    .other-room-body h4 {
        font-size: 17px;
        font-weight: 800;
        color: var(--rd-dark);
        margin: 0 0 8px 0;
    }

    .other-room-specs {
        display: flex;
        gap: 12px;
        font-size: 12px;
        color: var(--rd-muted);
        margin-bottom: 14px;
        font-weight: 600;
    }

    .other-room-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-top: 1px solid var(--rd-border-light);
        padding-top: 12px;
        margin-top: auto;
    }

    .other-room-price {
        font-size: 18px;
        font-weight: 900;
        color: var(--rd-dark);
    }

    .other-room-btn {
        background: var(--rd-primary);
        color: #fff;
        text-decoration: none;
        padding: 6px 14px;
        border-radius: 50px;
        font-size: 12px;
        font-weight: 700;
        transition: background 0.2s;
    }

    .other-room-btn:hover {
        background: var(--rd-primary-dark);
    }

    /* =======================================================
       CHECKOUT MODAL
       ======================================================= */
    .rd-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(8px);
        align-items: center;
        justify-content: center;
        z-index: 99999;
        padding: 20px;
    }

    .rd-modal-card {
        background: #fff;
        border-radius: var(--rd-radius-lg);
        width: 100%;
        max-width: 480px;
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25);
        padding: 30px;
        position: relative;
        animation: rdModalFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        box-sizing: border-box;
    }

    @keyframes rdModalFadeIn {
        from { opacity: 0; transform: translateY(20px) scale(0.97); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    .rd-close-modal {
        position: absolute;
        top: 20px;
        right: 20px;
        font-size: 26px;
        cursor: pointer;
        color: var(--rd-muted);
        line-height: 1;
        transition: color 0.2s;
    }

    .rd-close-modal:hover {
        color: var(--rd-danger);
    }

    .rd-modal-card h3 {
        font-size: 22px;
        font-weight: 800;
        margin: 0 0 16px 0;
        color: var(--rd-dark);
    }

    .modal-booking-summary {
        background: var(--rd-light-bg);
        border: 1px solid var(--rd-border);
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 20px;
        font-size: 13px;
    }

    .modal-summary-line {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--rd-slate);
    }

    .modal-summary-line:last-child {
        margin-bottom: 0;
        border-top: 1px solid var(--rd-border);
        padding-top: 8px;
        font-weight: 800;
        color: var(--rd-primary);
        font-size: 15px;
    }

    .form-group-rd {
        margin-bottom: 16px;
    }

    .form-group-rd label {
        display: block;
        margin-bottom: 6px;
        font-size: 12px;
        font-weight: 800;
        color: var(--rd-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-group-rd input {
        width: 100%;
        height: 48px;
        border-radius: 12px;
        border: 1px solid var(--rd-border);
        padding: 0 16px;
        font-size: 14px;
        outline: none;
        box-sizing: border-box;
        font-family: inherit;
        font-weight: 600;
        color: var(--rd-dark);
        transition: border-color 0.2s;
    }

    .form-group-rd input:focus {
        border-color: var(--rd-primary);
    }

    .btn-submit-booking {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: #fff;
        border: none;
        border-radius: 14px;
        height: 52px;
        width: 100%;
        font-weight: 800;
        font-size: 16px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s;
        box-shadow: 0 4px 15px rgba(16, 185, 129, 0.25);
    }

    .btn-submit-booking:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.35);
    }

    /* SUCCESS POPUP */
    .success-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(10px);
        align-items: center;
        justify-content: center;
        z-index: 100000;
    }

    .success-card {
        background: #fff;
        border-radius: 28px;
        padding: 40px;
        width: 90%;
        max-width: 420px;
        text-align: center;
        box-shadow: var(--rd-shadow-lg);
        animation: rdModalFadeIn 0.3s ease;
    }

    .success-icon-badge {
        width: 72px;
        height: 72px;
        background: #10b981;
        color: #fff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 34px;
        margin: 0 auto 20px auto;
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.35);
    }

    .success-card h3 {
        font-size: 24px;
        font-weight: 900;
        color: var(--rd-dark);
        margin: 0 0 12px 0;
    }

    .success-card p {
        font-size: 15px;
        color: var(--rd-muted);
        line-height: 1.6;
        margin: 0 0 25px 0;
    }

    .btn-success-done {
        background: var(--rd-dark);
        color: #fff;
        border: none;
        border-radius: 14px;
        height: 48px;
        width: 100%;
        font-weight: 700;
        cursor: pointer;
        font-size: 15px;
    }

    /* FULLSCREEN LIGHTBOX */
    .lightbox-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.94);
        z-index: 100010;
        align-items: center;
        justify-content: center;
    }

    .lightbox-overlay img {
        max-width: 92vw;
        max-height: 90vh;
        object-fit: contain;
        border-radius: 8px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }

    .lightbox-close {
        position: absolute;
        top: 25px;
        right: 30px;
        color: #fff;
        font-size: 34px;
        cursor: pointer;
        z-index: 100012;
    }

    /* RESPONSIVE DESIGN */
    @media (max-width: 991px) {
        .room-layout-grid {
            grid-template-columns: 1fr;
        }

        .gallery-main-container {
            height: 420px;
        }

        .booking-sidebar-card {
            position: relative;
            top: 0;
        }
    }

    @media (max-width: 768px) {
        .gallery-main-container {
            height: 320px;
        }

        .gallery-nav-btn {
            width: 44px;
            height: 44px;
            font-size: 16px;
        }

        .gallery-nav-prev { left: 12px; }
        .gallery-nav-next { right: 12px; }

        .gallery-thumbs-strip {
            grid-template-columns: repeat(auto-fill, minmax(90px, 1fr));
            gap: 8px;
        }

        .gallery-thumb-item {
            height: 64px;
        }

        .room-page-title {
            font-size: 26px;
        }

        .specs-grid {
            grid-template-columns: 1fr 1fr;
        }

        .content-box {
            padding: 20px;
        }
    }

    @media (max-width: 500px) {
        .specs-grid {
            grid-template-columns: 1fr;
        }

        .gallery-main-container {
            height: 250px;
        }
    }
</style>

<body>

<?php include 'header.php'; ?>

<main class="room-page-wrapper">

    <!-- TOP BREADCRUMB / ACTION BAR -->
    <div class="room-breadcrumb">
        <a href="resort-details.php?id=<?= $resort_id ?>&start_date=<?= $checkin ?>&end_date=<?= $checkout ?>" class="back-link">
            <i class="fa fa-arrow-left"></i>
            <span>Back to <?= htmlspecialchars($resort['name']) ?></span>
        </a>
        <a href="tel:01608011776" class="support-pill">
            <i class="fa fa-headset"></i>
            <span>Need Help? Call: 01608-011776</span>
        </a>
    </div>

    <!-- ROOM HEADER -->
    <div class="room-header-area">
        <div class="resort-name-badge">
            <i class="fa fa-umbrella-beach"></i>
            <span><?= htmlspecialchars($resort['name']) ?></span>
        </div>
        <h1 class="room-page-title"><?= htmlspecialchars($room['name']) ?></h1>
        <div class="room-meta-strip">
            <span><i class="fa fa-location-dot" style="color: var(--rd-primary);"></i> <?= htmlspecialchars($resort['location']) ?></span>
            <span><i class="fa fa-star rating-star"></i> 4.9 (Verified Guest Choice)</span>
            <span><i class="fa fa-user-group"></i> Max <?= $max_guest ?> Guests</span>
            <span><i class="fa fa-bed"></i> <?= htmlspecialchars($bed_type) ?></span>
            <span><i class="fa fa-bolt" style="color: var(--rd-gold);"></i> ২৪/৭ বিদ্যুৎ ব্যবস্থা</span>
        </div>
    </div>

    <!-- =========================================================
         GALLERY SHOWCASE (EXACTLY MATCHING media_1791101668474.jpg)
         Large Featured Photo with Left/Right Arrows + Thumbnails Strip
         ========================================================= -->
    <section class="room-gallery-section" aria-label="Room photo gallery">
        <div class="gallery-main-container" id="galleryMain">
            <img src="<?= htmlspecialchars($primary_image) ?>" 
                 id="mainGalleryImg" 
                 class="gallery-main-img" 
                 alt="<?= htmlspecialchars($room['name']) ?>"
                 fetchpriority="high">
                 
            <div class="gallery-main-video-wrapper" id="mainGalleryVideo">
                <video id="galleryVideoPlayer" controls playsinline>
                    <source src="" type="video/webm">
                </video>
            </div>

            <!-- Left / Right Floating Circular Navigation Buttons -->
            <button class="gallery-nav-btn gallery-nav-prev" id="galleryPrevBtn" title="Previous Image" aria-label="Previous Image">
                <i class="fa fa-chevron-left"></i>
            </button>
            <button class="gallery-nav-btn gallery-nav-next" id="galleryNextBtn" title="Next Image" aria-label="Next Image">
                <i class="fa fa-chevron-right"></i>
            </button>

            <!-- Counter Pill -->
            <div class="gallery-counter-pill" id="galleryCounter">
                <i class="fa fa-camera"></i>
                <span id="counterText">1 / <?= count($gallery_items) ?> Photos</span>
            </div>

            <!-- Fullscreen Button -->
            <button class="gallery-fullscreen-btn" id="lightboxTrigger" title="View Fullscreen" aria-label="View Fullscreen">
                <i class="fa fa-expand"></i>
            </button>
        </div>

        <!-- Horizontal Thumbnails Strip (Like Reference Image) -->
        <div class="gallery-thumbs-strip" id="galleryThumbs">
            <?php foreach ($gallery_items as $index => $item): ?>
                <div class="gallery-thumb-item <?= $index === 0 ? 'active' : '' ?>" 
                     data-index="<?= $index ?>" 
                     data-type="<?= $item['type'] ?>" 
                     data-src="<?= htmlspecialchars($item['url']) ?>">
                    <img src="<?= htmlspecialchars($item['thumb']) ?>" 
                         alt="<?= htmlspecialchars($item['name']) ?>" 
                         loading="lazy">
                    <?php if ($item['type'] === 'video'): ?>
                        <div class="thumb-video-badge">
                            <i class="fa fa-circle-play"></i>
                            <span>VIDEO</span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- TWO COLUMN LAYOUT: ROOM SPECS & DETAILS + BOOKING SIDEBAR -->
    <div class="room-layout-grid">
        
        <!-- LEFT COLUMN: SPECS, OVERVIEW, AMENITIES, POLICIES -->
        <div class="room-main-info">

            <!-- KEY SPECS GRID -->
            <div class="content-box">
                <h2 class="box-title"><i class="fa fa-sliders"></i> Room Highlights & Specs</h2>
                <div class="specs-grid">
                    <div class="spec-item">
                        <div class="spec-icon"><i class="fa fa-bed"></i></div>
                        <div class="spec-details">
                            <small>Bed Setup</small>
                            <span><?= htmlspecialchars($bed_type) ?></span>
                        </div>
                    </div>
                    <div class="spec-item">
                        <div class="spec-icon"><i class="fa fa-users"></i></div>
                        <div class="spec-details">
                            <small>Max Guests</small>
                            <span>Sleeps <?= $max_guest ?> Persons</span>
                        </div>
                    </div>
                    <div class="spec-item">
                        <div class="spec-icon"><i class="fa fa-maximize"></i></div>
                        <div class="spec-details">
                            <small>Room Size</small>
                            <span><?= htmlspecialchars($room_size) ?></span>
                        </div>
                    </div>
                    <div class="spec-item">
                        <div class="spec-icon"><i class="fa fa-ban-smoking"></i></div>
                        <div class="spec-details">
                            <small>Smoking Policy</small>
                            <span><?= htmlspecialchars($smoking_policy) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DESCRIPTION -->
            <div class="content-box">
                <h2 class="box-title"><i class="fa fa-circle-info"></i> About this Room & Experience</h2>
                <p class="room-description-text"><?= nl2br(htmlspecialchars($description)) ?></p>
            </div>

            <!-- ROOM AMENITIES & FACILITIES -->
            <div class="content-box">
                <h2 class="box-title"><i class="fa fa-circle-check"></i> সুযোগ-সুবিধাসমূহ (Included Facilities & Amenities)</h2>
                <div class="amenities-cards-grid">
                    <?php
                    if (!function_exists('get_facility_icon')) {
                        function get_facility_icon($name) {
                            $n = mb_strtolower(trim($name), 'UTF-8');
                            if (strpos($n, 'বাথরুম') !== false || strpos($n, 'washroom') !== false) return 'fa-bath';
                            if (strpos($n, 'পানি সাপ্লাই') !== false || strpos($n, 'water supply') !== false) return 'fa-faucet-drip';
                            if (strpos($n, 'খাবার পানি') !== false || strpos($n, 'drink') !== false) return 'fa-bottle-water';
                            if (strpos($n, 'সাবান') !== false || strpos($n, 'soap') !== false) return 'fa-soap';
                            if (strpos($n, 'টিস্যু') !== false || strpos($n, 'tissue') !== false) return 'fa-toilet-paper';
                            if (strpos($n, 'শ্যাম্পু') !== false || strpos($n, 'shampoo') !== false) return 'fa-pump-soap';
                            if (strpos($n, 'হ্যামক') !== false || strpos($n, 'hammock') !== false) return 'fa-umbrella-beach';
                            if (strpos($n, 'দোলনা') !== false || strpos($n, 'swing') !== false) return 'fa-chair';
                            if (strpos($n, 'জেনারেটর') !== false || strpos($n, 'generator') !== false) return 'fa-plug-circle-bolt';
                            if (strpos($n, 'সৌর') !== false || strpos($n, 'সৌর') !== false || strpos($n, 'solar') !== false) return 'fa-solar-panel';
                            if (strpos($n, 'রেস্টুরেন্ট') !== false || strpos($n, 'restaurant') !== false) return 'fa-utensils';
                            if (strpos($n, 'বিদ্যুৎ') !== false || strpos($n, 'power') !== false) return 'fa-bolt';
                            if (strpos($n, 'ওয়াইফাই') !== false || strpos($n, 'wifi') !== false) return 'fa-wifi';
                            return 'fa-circle-check';
                        }
                    }

                    $all_amenities = array_unique(array_filter(array_map('trim', explode(',', $facilities_str . ',' . $amenities_str . ',' . $services_str . ',' . $food_str))));
                    if (empty($all_amenities)) {
                        $all_amenities = [
                            'এটাচ বাথরুম', '২৪/৭ পানি সাপ্লাই', 'খাবার পানি', 
                            'সাবান', 'টিস্যু', 'শ্যাম্পু', 
                            'হ্যামক', 'দোলনা', 'জেনারেটর', 
                            'সৌর বিদ্যুৎ', 'রেস্টুরেন্ট'
                        ];
                    }
                    foreach ($all_amenities as $amenity):
                        $iconClass = get_facility_icon($amenity);
                    ?>
                        <div class="amenity-chip">
                            <i class="fa <?= $iconClass ?>"></i>
                            <span><?= htmlspecialchars($amenity) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- RESORT POLICIES -->
            <div class="content-box">
                <h2 class="box-title"><i class="fa fa-clipboard-list"></i> Stay Policies & Guidelines</h2>
                <div class="policies-list">
                    <div class="policy-item">
                        <i class="fa fa-clock"></i>
                        <div><strong>Check-in Time:</strong> 12:00 PM onwards | <strong>Check-out Time:</strong> 10:00 AM</div>
                    </div>
                    <div class="policy-item">
                        <i class="fa fa-id-card"></i>
                        <div><strong>Identification:</strong> National ID (NID) or Passport required at check-in for all guests.</div>
                    </div>
                    <div class="policy-item">
                        <i class="fa fa-child"></i>
                        <div><strong>Child Policy:</strong> Children up to 5 years stay free using existing bedding.</div>
                    </div>
                    <div class="policy-item">
                        <i class="fa fa-shield-halved"></i>
                        <div><strong>Safety & Peace:</strong> Quiet hours from 11:00 PM. No loud outdoor music permitted.</div>
                    </div>
                </div>
            </div>

        </div>

        <!-- RIGHT COLUMN: STICKY BOOKING CARD -->
        <aside class="room-sidebar">
            <div class="booking-sidebar-card">
                
                <div class="booking-pricing-header">
                    <div>
                        <span class="price-from">Rate per Night</span>
                        <div class="main-price">
                            <span id="ratePerNightDisplay">Tk <?= number_format($room['price']) ?></span>
                            <span class="price-unit">/ night</span>
                        </div>
                    </div>
                    <div>
                        <?php if ($is_booked): ?>
                            <span class="availability-tag booked"><i class="fa fa-circle-xmark"></i> Dates Booked</span>
                        <?php else: ?>
                            <span class="availability-tag available"><i class="fa fa-circle-check"></i> Available</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- DATES SELECTION -->
                <div class="booking-dates-box">
                    <div class="dates-inputs-row">
                        <div class="date-field-col">
                            <label>Check In</label>
                            <input type="text" id="checkinInput" value="<?= $checkin ?>">
                        </div>
                        <div class="date-field-col">
                            <label>Check Out</label>
                            <input type="text" id="checkoutInput" value="<?= $checkout ?>">
                        </div>
                    </div>
                    <div class="nights-indicator-pill">
                        <i class="fa fa-moon"></i>
                        <span id="nightsText"><?= $total_night ?> Night<?= $total_night > 1 ? 's' : '' ?> Selected</span>
                    </div>
                </div>

                <!-- TRANSPARENCY RATES INFO -->
                <div class="rate-transparency-box">
                    <div class="rate-transparency-row">
                        <span>Base Rate:</span>
                        <strong>Tk <?= number_format($room['price']) ?></strong>
                    </div>
                    <div class="rate-transparency-row">
                        <span>Weekday Rate:</span>
                        <strong>Tk <?= $room['weekday_price'] ? number_format($room['weekday_price']) : number_format($room['price']) ?></strong>
                    </div>
                    <div class="rate-transparency-row">
                        <span>Weekend Rate (Fri-Sat):</span>
                        <strong>Tk <?= $room['weekend_price'] ? number_format($room['weekend_price']) : number_format($room['price']) ?></strong>
                    </div>
                </div>

                <!-- ESTIMATED BILL SUMMARY -->
                <div class="bill-summary-list">
                    <div class="bill-row">
                        <span>Room Cost (<span id="calcNightsLabel"><?= $total_night ?></span> nights)</span>
                        <span id="calcSubtotal">Tk 0</span>
                    </div>
                    <div class="bill-row total-bill">
                        <span>Total Payable</span>
                        <span class="total-val" id="calcTotal">Tk 0</span>
                    </div>
                </div>

                <!-- ONE-CLICK BOOKING ACTIONS -->
                <?php if ($is_booked): ?>
                    <button class="btn-book-room" disabled>
                        <i class="fa fa-calendar-xmark"></i>
                        <span>Not Available for Dates</span>
                    </button>
                <?php else: ?>
                    <button class="btn-book-room" id="openBookingModalBtn">
                        <i class="fa fa-bolt"></i>
                        <span>Instant 1-Click Reserve</span>
                    </button>
                <?php endif; ?>

                <a href="resort-details.php?id=<?= $resort_id ?>&start_date=<?= $checkin ?>&end_date=<?= $checkout ?>" class="btn-add-cart-outline">
                    <i class="fa fa-cart-plus"></i>
                    <span>Add to Cart & View All Rooms</span>
                </a>

                <!-- CALL DIRECT / ASSISTANCE -->
                <div class="instant-support-cta">
                    <p>Have questions or custom request?</p>
                    <a href="tel:01608011776" class="instant-call-link">
                        <i class="fa fa-phone-volume"></i>
                        <span>Call Us Directly: 01608-011776</span>
                    </a>
                </div>

                <div class="trust-guarantee-badge">
                    <i class="fa fa-shield-halved" style="color: #10b981;"></i>
                    <span>Official Verified Bondhu Travel Rate</span>
                </div>

            </div>
        </aside>

    </div>

    <!-- OTHER ROOMS RECOMMENDATION -->
    <?php if (!empty($other_rooms)): ?>
        <section class="other-rooms-section">
            <div class="other-rooms-header">
                <div>
                    <h3>Other Rooms & Cottages at <?= htmlspecialchars($resort['name']) ?></h3>
                    <p>Explore other available options for your dream vacation</p>
                </div>
                <a href="resort-details.php?id=<?= $resort_id ?>&start_date=<?= $checkin ?>&end_date=<?= $checkout ?>" class="back-link">
                    <span>View All</span> <i class="fa fa-arrow-right"></i>
                </a>
            </div>

            <div class="other-rooms-grid">
                <?php foreach ($other_rooms as $oroom): ?>
                    <div class="other-room-card">
                        <div class="other-room-thumb">
                            <img src="<?= htmlspecialchars($oroom['display_image']) ?>" 
                                 alt="<?= htmlspecialchars($oroom['name']) ?>" 
                                 onerror="this.onerror=null;this.src='assets/images/placeholder.jpg';"
                                 loading="lazy">
                        </div>
                        <div class="other-room-body">
                            <h4><?= htmlspecialchars($oroom['name']) ?></h4>
                            <div class="other-room-specs">
                                <span><i class="fa fa-bed"></i> <?= htmlspecialchars($oroom['bed_type'] ?? 'Double Bed') ?></span>
                                <span><i class="fa fa-user"></i> Max <?= $oroom['max_guest'] ?></span>
                            </div>
                            <div class="other-room-footer">
                                <div class="other-room-price">
                                    Tk <?= number_format($oroom['price']) ?> <small style="font-size:11px; color:var(--rd-muted); font-weight:normal;">/night</small>
                                </div>
                                <a href="room-details.php?id=<?= $oroom['id'] ?>&resort_id=<?= $resort_id ?>&start_date=<?= $checkin ?>&end_date=<?= $checkout ?>" class="other-room-btn">
                                    View Details →
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

</main>

<!-- =========================================================
     1-CLICK RESERVATION CHECKOUT MODAL
     ========================================================= -->
<div class="rd-modal-overlay" id="bookingModal">
    <div class="rd-modal-card">
        <span class="rd-close-modal" id="closeBookingModal">&times;</span>
        <h3>Complete Your Reservation</h3>
        <p style="font-size: 13px; color: var(--rd-muted); margin: 0 0 16px 0;">Instant reservation without upfront payment. Our team will verify and contact you immediately.</p>
        
        <div class="modal-booking-summary">
            <div class="modal-summary-line">
                <span>Room:</span>
                <strong><?= htmlspecialchars($room['name']) ?></strong>
            </div>
            <div class="modal-summary-line">
                <span>Stay Dates:</span>
                <span><span id="modalCheckinVal"><?= $checkin ?></span> to <span id="modalCheckoutVal"><?= $checkout ?></span></span>
            </div>
            <div class="modal-summary-line">
                <span>Duration:</span>
                <span id="modalNightsVal"><?= $total_night ?> Night(s)</span>
            </div>
            <div class="modal-summary-line">
                <span>Total Amount:</span>
                <strong id="modalTotalVal">Tk 0</strong>
            </div>
        </div>

        <form id="directBookingForm">
            <div class="form-group-rd">
                <label>Your Full Name *</label>
                <input type="text" id="custName" placeholder="e.g. Tanvir Ahmed" required>
            </div>
            <div class="form-group-rd">
                <label>Phone Number (WhatsApp preferred) *</label>
                <input type="tel" id="custPhone" placeholder="017xxxxxxxx" required>
            </div>
            <div class="form-group-rd">
                <label>Number of Guests *</label>
                <input type="number" id="custGuests" value="<?= $max_guest ?>" min="1" max="15" required>
            </div>
            <button type="submit" class="btn-submit-booking" id="confirmBookingSubmitBtn">
                <i class="fa fa-check-circle"></i>
                <span>Confirm Reservation Now</span>
            </button>
        </form>
    </div>
</div>

<!-- =========================================================
     SUCCESS POPUP MODAL
     ========================================================= -->
<div class="success-modal-overlay" id="successModal">
    <div class="success-card">
        <div class="success-icon-badge"><i class="fa fa-check"></i></div>
        <h3>Booking Confirmed!</h3>
        <p>আপনার রুম বুকিং সফলভাবে গৃহীত হয়েছে। আমাদের বুকিং অফিসার দ্রুত আপনার সাথে ফোনে যোগাযোগ করে নিশ্চিত করবেন।</p>
        <button class="btn-success-done" onclick="finishBooking()">View My Bookings / Return</button>
    </div>
</div>

<!-- FULLSCREEN LIGHTBOX -->
<div class="lightbox-overlay" id="lightboxModal">
    <span class="lightbox-close" id="closeLightbox">&times;</span>
    <img src="" id="lightboxImg" alt="Enlarged room preview">
</div>

<?php include 'footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    // Gallery State & Data
    const galleryItems = <?= json_encode($gallery_items) ?>;
    let currentIndex = 0;

    const mainImg = document.getElementById("mainGalleryImg");
    const mainVideoWrap = document.getElementById("mainGalleryVideo");
    const videoPlayer = document.getElementById("galleryVideoPlayer");
    const counterText = document.getElementById("counterText");
    const thumbElements = document.querySelectorAll(".gallery-thumb-item");

    function showMedia(index) {
        if (!galleryItems || galleryItems.length === 0) return;
        if (index < 0) index = galleryItems.length - 1;
        if (index >= galleryItems.length) index = 0;
        
        currentIndex = index;
        const item = galleryItems[currentIndex];

        // Update Thumbnails Active Style
        thumbElements.forEach(t => t.classList.remove("active"));
        const targetThumb = document.querySelector(`.gallery-thumb-item[data-index="${currentIndex}"]`);
        if (targetThumb) {
            targetThumb.classList.add("active");
            targetThumb.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        }

        // Update Counter
        if (counterText) {
            counterText.innerText = `${currentIndex + 1} / ${galleryItems.length} Photos`;
        }

        // Switch Media
        if (item.type === 'video') {
            mainImg.style.display = "none";
            mainVideoWrap.style.display = "flex";
            videoPlayer.querySelector("source").src = item.url;
            videoPlayer.load();
            videoPlayer.play().catch(() => {});
        } else {
            if (videoPlayer) videoPlayer.pause();
            mainVideoWrap.style.display = "none";
            mainImg.style.display = "block";
            mainImg.style.opacity = '0.5';
            mainImg.src = item.url;
            mainImg.onload = () => {
                mainImg.style.opacity = '1';
            };
        }
    }

    // Navigation buttons
    document.getElementById("galleryPrevBtn").onclick = (e) => {
        e.stopPropagation();
        showMedia(currentIndex - 1);
    };

    document.getElementById("galleryNextBtn").onclick = (e) => {
        e.stopPropagation();
        showMedia(currentIndex + 1);
    };

    // Thumb click
    thumbElements.forEach(thumb => {
        thumb.onclick = () => {
            const idx = parseInt(thumb.dataset.index, 10);
            showMedia(idx);
        };
    });

    // Lightbox modal
    const lightboxModal = document.getElementById("lightboxModal");
    const lightboxImg = document.getElementById("lightboxImg");
    const lightboxTrigger = document.getElementById("lightboxTrigger");

    lightboxTrigger.onclick = (e) => {
        e.stopPropagation();
        const currentItem = galleryItems[currentIndex];
        if (currentItem && currentItem.type === 'image') {
            lightboxImg.src = currentItem.url;
            lightboxModal.style.display = "flex";
        }
    };

    document.getElementById("closeLightbox").onclick = () => {
        lightboxModal.style.display = "none";
    };

    lightboxModal.onclick = (e) => {
        if (e.target.id === "lightboxModal") {
            lightboxModal.style.display = "none";
        }
    };

    // Keyboard navigation
    document.addEventListener("keydown", (e) => {
        if (e.key === "ArrowLeft") showMedia(currentIndex - 1);
        if (e.key === "ArrowRight") showMedia(currentIndex + 1);
        if (e.key === "Escape") lightboxModal.style.display = "none";
    });

    // =========================================================
    // PRICING & DATE CALCULATION
    // =========================================================
    const roomId = <?= (int)$room_id ?>;
    const resortId = <?= (int)$resort_id ?>;
    const basePrice = <?= (float)$room['price'] ?>;
    const wkdayPrice = <?= !empty($room['weekday_price']) ? (float)$room['weekday_price'] : (float)$room['price'] ?>;
    const wkendPrice = <?= !empty($room['weekend_price']) ? (float)$room['weekend_price'] : (float)$room['price'] ?>;
    const resortDiscountPercent = <?= (float)$resort['discount'] ?>;
    const resortTaxPercent = <?= (float)$resort['tax'] ?>;

    let customDatePrices = {};
    let currentCalculatedTotal = 0;

    let inPicker, outPicker;
    document.addEventListener("DOMContentLoaded", () => {
        inPicker = flatpickr("#checkinInput", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d M, Y",
            minDate: "today",
            defaultDate: "<?= $checkin ?>",
            onChange: onDateRangeUpdate
        });

        outPicker = flatpickr("#checkoutInput", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d M, Y",
            minDate: "today",
            defaultDate: "<?= $checkout ?>",
            onChange: onDateRangeUpdate
        });

        onDateRangeUpdate();
    });

    function parseDateToIso(str) {
        if (!str) return "";
        str = String(str).trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(str)) return str;
        const d = new Date(str);
        if (!isNaN(d.getTime())) {
            let yyyy = d.getFullYear();
            let mm = String(d.getMonth() + 1).padStart(2, '0');
            let dd = String(d.getDate()).padStart(2, '0');
            return `${yyyy}-${mm}-${dd}`;
        }
        return str;
    }

    function isWeekend(dateStr) {
        const d = new Date(parseDateToIso(dateStr) + "T00:00:00");
        const day = d.getDay();
        return day === 5 || day === 6; // Friday & Saturday in Bangladesh
    }

    function getStayDateList(startStr, endStr) {
        let dates = [];
        let startIso = parseDateToIso(startStr);
        let endIso = parseDateToIso(endStr);
        let cur = new Date(startIso + "T00:00:00");
        let end = new Date(endIso + "T00:00:00");
        if (isNaN(cur.getTime()) || isNaN(end.getTime())) {
            return dates;
        }
        while (cur < end) {
            let yyyy = cur.getFullYear();
            let mm = String(cur.getMonth() + 1).padStart(2, '0');
            let dd = String(cur.getDate()).padStart(2, '0');
            dates.push(`${yyyy}-${mm}-${dd}`);
            cur.setDate(cur.getDate() + 1);
        }
        return dates;
    }

    function onDateRangeUpdate() {
        let rawIn = inPicker ? inPicker.input.value : document.getElementById("checkinInput").value;
        let rawOut = outPicker ? outPicker.input.value : document.getElementById("checkoutInput").value;

        let inVal = parseDateToIso(rawIn);
        let outVal = parseDateToIso(rawOut);

        let inDate = new Date(inVal + "T00:00:00");
        let outDate = new Date(outVal + "T00:00:00");

        if (isNaN(inDate.getTime())) {
            inDate = new Date();
            inDate.setHours(0,0,0,0);
            inVal = parseDateToIso(inDate);
        }

        if (isNaN(outDate.getTime()) || outDate <= inDate) {
            outDate = new Date(inDate);
            outDate.setDate(inDate.getDate() + 1);
            if (outPicker) outPicker.setDate(outDate, false);
            outVal = parseDateToIso(outDate);
        }

        let diff = Math.max(1, Math.round((outDate - inDate) / (1000 * 60 * 60 * 24)));
        document.getElementById("nightsText").innerText = `${diff} Night${diff > 1 ? 's' : ''} Selected`;
        document.getElementById("calcNightsLabel").innerText = diff;

        // Fetch custom date overrides
        fetch(`get_room_date_prices.php?start_date=${inVal}&end_date=${outVal}`)
            .then(res => res.json())
            .then(data => {
                customDatePrices = data || {};
                computeBill(inVal, outVal, diff);
            })
            .catch(() => {
                computeBill(inVal, outVal, diff);
            });
    }

    function computeBill(inVal, outVal, nights) {
        const dates = getStayDateList(inVal, outVal);
        let roomCost = 0;

        if (dates.length > 0) {
            dates.forEach(d => {
                if (customDatePrices[roomId] && customDatePrices[roomId][d]) {
                    roomCost += parseFloat(customDatePrices[roomId][d]);
                } else if (isWeekend(d)) {
                    roomCost += wkendPrice;
                } else {
                    roomCost += wkdayPrice;
                }
            });
        } else {
            roomCost = (wkdayPrice || basePrice) * Math.max(1, nights);
        }

        const avgNight = Math.round(roomCost / Math.max(1, nights));
        document.getElementById("ratePerNightDisplay").innerText = "Tk " + avgNight.toLocaleString();
        document.getElementById("calcSubtotal").innerText = "Tk " + roomCost.toLocaleString();

        let grandTotal = roomCost;
        currentCalculatedTotal = grandTotal;
        document.getElementById("calcTotal").innerText = "Tk " + grandTotal.toLocaleString();

        // Update modal info
        document.getElementById("modalCheckinVal").innerText = inVal;
        document.getElementById("modalCheckoutVal").innerText = outVal;
        document.getElementById("modalNightsVal").innerText = `${nights} Night(s)`;
        document.getElementById("modalTotalVal").innerText = "Tk " + grandTotal.toLocaleString();
    }

    // =========================================================
    // 1-CLICK RESERVATION ACTIONS
    // =========================================================
    const bookingModal = document.getElementById("bookingModal");
    const openBookingModalBtn = document.getElementById("openBookingModalBtn");
    const closeBookingModal = document.getElementById("closeBookingModal");
    const successModal = document.getElementById("successModal");

    if (openBookingModalBtn) {
        openBookingModalBtn.onclick = () => {
            bookingModal.style.display = "flex";
        };
    }

    if (closeBookingModal) {
        closeBookingModal.onclick = () => {
            bookingModal.style.display = "none";
        };
    }

    bookingModal.onclick = (e) => {
        if (e.target.id === "bookingModal") {
            bookingModal.style.display = "none";
        }
    };

    document.getElementById("directBookingForm").onsubmit = function(e) {
        e.preventDefault();

        const submitBtn = document.getElementById("confirmBookingSubmitBtn");
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <span>Processing...</span>';

        const name = document.getElementById("custName").value.trim();
        const phone = document.getElementById("custPhone").value.trim();
        const guests = document.getElementById("custGuests").value;
        const checkin = parseDateToIso(inPicker.input.value);
        const checkout = parseDateToIso(outPicker.input.value);

        // Pricing calculations
        const subtotalText = document.getElementById("calcSubtotal").innerText.replace(/[^\d.]/g, '');
        const subtotal = parseFloat(subtotalText) || 0;
        const discountText = document.getElementById("calcDiscount") ? document.getElementById("calcDiscount").innerText.replace(/[^\d.]/g, '') : '0';
        const discount = parseFloat(discountText) || 0;
        const taxText = document.getElementById("calcTax").innerText.replace(/[^\d.]/g, '');
        const tax = parseFloat(taxText) || 0;

        let formData = new FormData();
        formData.append("name", name);
        formData.append("phone", phone);
        formData.append("guests", guests);
        formData.append("checkin", checkin);
        formData.append("checkout", checkout);
        formData.append("resort_id", resortId);
        formData.append("rooms", JSON.stringify([roomId]));
        formData.append("subtotal", subtotal);
        formData.append("resort_discount", discount);
        formData.append("coupon_code", "");
        formData.append("coupon_discount", 0);
        formData.append("tax_amount", tax);
        formData.append("total", currentCalculatedTotal);

        fetch("save-booking.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.text())
        .then(res => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa fa-check-circle"></i> <span>Confirm Reservation Now</span>';
            if (res.trim() === "success") {
                bookingModal.style.display = "none";
                successModal.style.display = "flex";
            } else {
                alert("Booking notice: " + res);
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa fa-check-circle"></i> <span>Confirm Reservation Now</span>';
            console.error("Booking error:", err);
            alert("Server connection error. Please call 01608-011776 for instant assistance.");
        });
    };

    function finishBooking() {
        window.location.href = `resort-details.php?id=${resortId}`;
    }
</script>

</body>
</html>
