<?php
include 'config/config.php';
require_once __DIR__ . '/config/resort_init.php';
if (function_exists('init_multi_resort_system')) {
    init_multi_resort_system($mysqli ?? ($conn ?? null));
}

date_default_timezone_set("Asia/Dhaka");

function normalize_resort_date($raw, $default) {
    if (empty($raw)) return $default;
    $time = strtotime(trim(urldecode($raw)));
    if ($time === false || $time <= 0) return $default;
    return date("Y-m-d", $time);
}

$today = date("Y-m-d");
$checkin = normalize_resort_date($_GET['start_date'] ?? '', $today);
$checkout = normalize_resort_date($_GET['end_date'] ?? '', date("Y-m-d", strtotime("+1 day")));

$resort_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($resort_id <= 0 && isset($_GET['destination'])) {
    $dest = $mysqli->real_escape_string($_GET['destination']);
    $r_chk = $mysqli->query("SELECT id FROM resorts WHERE location LIKE '%$dest%' OR name LIKE '%$dest%' LIMIT 1");
    if ($r_chk && ($rc = $r_chk->fetch_assoc())) {
        $resort_id = (int)$rc['id'];
    }
}
if ($resort_id <= 0) {
    $resort_id = 1;
}

// Fetch Resort Details
$resort_res = $mysqli->query("SELECT * FROM resorts WHERE id = '$resort_id' LIMIT 1");
$resort = $resort_res ? $resort_res->fetch_assoc() : null;
if (!$resort) {
    header("Location: resorts.php");
    exit();
}

if ($resort_id == 2 && ($resort['name'] == 'Beach Bindu Resort' || $resort['name'] == 'Beach Bindu Resort ' || empty($resort['name']))) {
    $resort['name'] = 'Dipaloy Resort Saintmartin';
    $resort['image'] = 'resort-2.webp';
    $resort['discount'] = 15;
    $resort['price'] = 3000;
}
if ($resort_id == 1 && ($resort['name'] == 'Beach Bindu Resort' || empty($resort['name']))) {
    $resort['name'] = 'Beach Bindu Eco Resort';
}

if ($checkin < $today) {
    $checkin = $today;
}
if ($checkout <= $checkin) {
    $checkout = date("Y-m-d", strtotime($checkin . " +1 day"));
}

// Total nights
$diff = (strtotime($checkout) - strtotime($checkin)) / (60 * 60 * 24);
$total_night = max(1, (int)round($diff));

// Fetch Rooms for this resort
$rooms_res = $mysqli->query("
    SELECT *
    FROM rooms
    WHERE resort_id = '$resort_id'
    AND status = 1
    ORDER BY id ASC
");

// Fetch booked room IDs for the selected dates
$booked_room_ids = [];
$booked_query = "
    SELECT rbr.room_id
    FROM resort_booking_rooms rbr
    INNER JOIN resort_booking rb ON rb.id = rbr.booking_id
    WHERE rb.status = 'confirmed'
    AND (
        '$checkin' < rb.checkout
        AND
        '$checkout' > rb.checkin
    )
";
$booked_res = $mysqli->query($booked_query);
if ($booked_res) {
    while ($b_row = $booked_res->fetch_assoc()) {
        $booked_room_ids[] = (int)$b_row['room_id'];
    }
}

// Helper to find the best representative photo for each room
function get_room_primary_photo($room_id, $db_image) {
    if (!empty($db_image) && file_exists("assets/images/rooms/{$db_image}")) {
        return "assets/images/rooms/{$db_image}";
    }
    $folder_img = "assets/images/rooms/{$room_id}/1.webp";
    if (file_exists($folder_img)) {
        return $folder_img;
    }
    $single_webp = "assets/images/rooms/{$room_id}.webp";
    if (file_exists($single_webp)) {
        return $single_webp;
    }
    return "assets/images/placeholder.jpg";
}

// Helper to count photos in room gallery
function get_room_photo_count($room_id, $db = null) {
    if ($db) {
        $g_res = $db->query("SELECT COUNT(*) as c FROM room_gallery WHERE room_id = '$room_id' AND type = 'image'");
        if ($g_res && ($g_row = $g_res->fetch_assoc()) && (int)$g_row['c'] > 0) {
            return (int)$g_row['c'];
        }
    }
    $dir = "assets/images/rooms/{$room_id}";
    if (is_dir($dir)) {
        $files = scandir($dir);
        $count = 0;
        foreach ($files as $f) {
            if ($f === '.' || $f === '..') continue;
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if (in_array($ext, ['webp', 'jpg', 'jpeg', 'png'])) {
                $count++;
            }
        }
        if ($count > 0) return $count;
    }
    return 1;
}

// Helper for engaging room descriptions
function get_room_subtitle($room_name) {
    if (stripos($room_name, 'Bamboo') !== false || stripos($room_name, 'Cottage') !== false) {
        return "Traditional wooden eco-cottage nestled among coconut groves, private balcony & ocean breeze.";
    } elseif (stripos($room_name, 'Sea') !== false || stripos($room_name, 'Ocean') !== false) {
        return "Breathtaking beachfront view, panoramic windows, king bedding & attached modern washroom.";
    } elseif (stripos($room_name, 'Couple') !== false) {
        return "Cozy romantic suite designed for couples, peaceful ambiance, comfortable queen bed & geyser.";
    } else {
        return "Spacious and peaceful island accommodation with modern bathroom, daily housekeeping & 24/7 power.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php
$page_title = htmlspecialchars($resort['name']) . " - Saint Martin Resorts | Bondhu Travel";
$page_description = "Book cottages and luxury sea view rooms at " . htmlspecialchars($resort['name']) . ". Best deals, instant confirmation and 24/7 power backup.";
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
        --rd-light: #f8fafc;
        --rd-border: #e2e8f0;
        --rd-border-light: #f1f5f9;
        --rd-success: #10b981;
        --rd-danger: #ef4444;
        --rd-gold: #f59e0b;
        --rd-shadow-sm: 0 2px 6px rgba(0, 0, 0, 0.04);
        --rd-shadow-md: 0 10px 28px -4px rgba(15, 23, 42, 0.08);
        --rd-shadow-lg: 0 20px 40px -8px rgba(15, 23, 42, 0.12);
        --rd-radius: 16px;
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

    /* =======================================================
       HERO BANNER - USING BINDU-HERO IMAGE
       ======================================================= */
    .resort-hero {
        position: relative;
        height: 420px;
        background: #0b1329;
        color: #fff;
        display: flex;
        align-items: flex-end;
        padding: 40px 0;
        overflow: hidden;
    }

    .hero-bg-img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center 60%;
        opacity: 0.75;
        filter: brightness(0.9);
        transform: scale(1.02);
        transition: transform 8s ease;
    }

    .resort-hero:hover .hero-bg-img {
        transform: scale(1.05);
    }

    .hero-gradient-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to top, rgba(15, 23, 42, 0.95) 0%, rgba(15, 23, 42, 0.45) 50%, rgba(15, 23, 42, 0.2) 100%);
        z-index: 1;
    }

    .hero-inner-container {
        position: relative;
        z-index: 2;
        max-width: 1220px;
        margin: 0 auto;
        width: 100%;
        padding: 0 24px;
        box-sizing: border-box;
    }

    .hero-top-badges {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }

    .hero-pill-tag {
        background: rgba(255, 255, 255, 0.18);
        backdrop-filter: blur(8px);
        padding: 6px 14px;
        border-radius: 50px;
        font-weight: 800;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 1px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #fff;
    }

    .hero-pill-power {
        background: #065f46;
        color: #a7f3d0;
        border: 1px solid #10b981;
    }

    .resort-page-heading {
        font-size: 40px;
        font-weight: 900;
        margin: 0 0 8px 0;
        letter-spacing: -0.5px;
        line-height: 1.15;
        text-shadow: 0 2px 10px rgba(0,0,0,0.3);
    }

    .resort-page-desc {
        font-size: 15px;
        color: #e2e8f0;
        max-width: 720px;
        margin: 0 0 16px 0;
        line-height: 1.6;
    }

    .hero-highlights-strip {
        display: flex;
        align-items: center;
        gap: 20px;
        font-size: 13px;
        font-weight: 700;
        color: #f1f5f9;
        flex-wrap: wrap;
    }

    .hero-highlights-strip span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .hero-highlights-strip i {
        color: var(--rd-accent);
    }

    .hero-support-btn {
        margin-left: auto;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #fff;
        color: var(--rd-dark);
        padding: 8px 18px;
        border-radius: 50px;
        font-size: 13px;
        font-weight: 800;
        text-decoration: none;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        transition: all 0.2s;
    }

    .hero-support-btn:hover {
        background: var(--rd-primary);
        color: #fff;
        transform: translateY(-2px);
    }

    /* =======================================================
       STICKY DATE SELECTION BAR WITH INLINE CART SHORTCUT
       ======================================================= */
    .sticky-date-bar {
        background: #ffffff;
        border-bottom: 1px solid var(--rd-border);
        padding: 14px 0;
        position: sticky;
        top: 0;
        z-index: 1000;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
    }

    .date-bar-inner {
        max-width: 1220px;
        margin: 0 auto;
        padding: 0 24px;
        box-sizing: border-box;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .date-selector-cluster {
        display: flex;
        align-items: center;
        background: var(--rd-light);
        border: 1px solid var(--rd-border);
        border-radius: 12px;
        padding: 6px 8px;
        gap: 8px;
        flex-grow: 1;
        max-width: 740px;
    }

    .date-stepper-btn {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        border: 1px solid var(--rd-border);
        background: #fff;
        color: var(--rd-slate);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
    }

    .date-stepper-btn:hover {
        background: var(--rd-primary);
        color: #fff;
        border-color: var(--rd-primary);
    }

    .date-inputs-pair {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        flex-grow: 1;
    }

    .date-card-input {
        background: #fff;
        border: 1px solid var(--rd-border);
        border-radius: 8px;
        padding: 5px 12px;
        cursor: pointer;
    }

    .date-card-input label {
        display: block;
        font-size: 10px;
        font-weight: 800;
        color: var(--rd-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }

    .date-card-input input {
        border: none;
        background: transparent;
        font-weight: 800;
        font-size: 13px;
        color: var(--rd-dark);
        width: 100%;
        outline: none;
        cursor: pointer;
        font-family: inherit;
    }

    .stay-duration-tag {
        background: #e0f2fe;
        color: var(--rd-primary-dark);
        padding: 7px 14px;
        border-radius: 8px;
        font-weight: 800;
        font-size: 12px;
        white-space: nowrap;
        border: 1px solid #bae6fd;
    }

    .date-bar-actions {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .btn-search-update {
        background: var(--rd-dark);
        color: #fff;
        padding: 11px 22px;
        border-radius: 12px;
        font-weight: 800;
        font-size: 13px;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
    }

    .btn-search-update:hover {
        background: var(--rd-primary);
        transform: translateY(-1px);
    }

    /* Top bar view cart button */
    .btn-topbar-cart {
        background: #fff;
        color: var(--rd-dark);
        border: 2px solid var(--rd-dark);
        padding: 9px 18px;
        border-radius: 12px;
        font-weight: 800;
        font-size: 13px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s;
    }

    .btn-topbar-cart:hover {
        background: var(--rd-dark);
        color: #fff;
    }

    .btn-topbar-cart .cart-pill-count {
        background: var(--rd-danger);
        color: #fff;
        padding: 1px 7px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 900;
    }

    /* =======================================================
       TOP CORNER FLOATING CART PILL (REPLACING OVERLAPPING BOTTOM)
       ======================================================= */
    .top-corner-cart-pill {
        display: none;
        position: fixed;
        top: 85px;
        right: 24px;
        background: #0f172a;
        color: #fff;
        padding: 10px 20px;
        border-radius: 50px;
        z-index: 10050;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.25);
        align-items: center;
        gap: 10px;
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        border: 2px solid #fff;
        font-weight: 800;
        font-size: 13px;
        animation: slideDownCart 0.3s ease;
    }

    @keyframes slideDownCart {
        from { transform: translateY(-15px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    .top-corner-cart-pill.visible {
        display: flex;
    }

    .top-corner-cart-pill:hover {
        background: var(--rd-primary);
        transform: translateY(-2px);
        box-shadow: 0 10px 28px rgba(2, 132, 199, 0.4);
    }

    .top-corner-cart-pill .pill-badge {
        background: var(--rd-danger);
        color: #fff;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 900;
    }

    /* =======================================================
       MAIN LAYOUT CONTAINER & ROOM CARDS
       ELIMINATING HUGE EMPTY BLANK SPACE
       ======================================================= */
    .resort-main-content {
        max-width: 1220px;
        margin: 32px auto 80px auto;
        padding: 0 24px;
        box-sizing: border-box;
    }

    .section-intro-header {
        margin-bottom: 22px;
    }

    .section-intro-header h2 {
        font-size: 26px;
        font-weight: 900;
        color: var(--rd-dark);
        margin: 0 0 4px 0;
        letter-spacing: -0.5px;
    }

    .section-intro-header p {
        color: var(--rd-muted);
        margin: 0;
        font-size: 14px;
    }

    .room-cards-stack {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    /* COMPACT, BALANCED, LIVELY ROOM CARD */
    .room-card-item {
        background: #ffffff;
        border-radius: var(--rd-radius);
        border: 1px solid var(--rd-border);
        box-shadow: var(--rd-shadow-sm);
        overflow: hidden;
        display: grid;
        grid-template-columns: 310px 1fr;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .room-card-item:hover {
        transform: translateY(-3px);
        box-shadow: var(--rd-shadow-md);
        border-color: #cbd5e1;
    }

    /* Left Photo Container with Fixed, Crisp Aspect Ratio */
    .room-photo-box {
        position: relative;
        height: 100%;
        min-height: 210px;
        max-height: 240px;
        background: #0f172a;
        overflow: hidden;
    }

    .room-photo-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.4s ease;
    }

    .room-card-item:hover .room-photo-box img {
        transform: scale(1.05);
    }

    .badge-photo-count {
        position: absolute;
        bottom: 12px;
        right: 12px;
        background: rgba(15, 23, 42, 0.8);
        backdrop-filter: blur(4px);
        color: #fff;
        padding: 4px 10px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .badge-room-type {
        position: absolute;
        top: 12px;
        left: 12px;
        background: rgba(255, 255, 255, 0.95);
        color: var(--rd-dark);
        padding: 4px 10px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 800;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }

    /* Right Details - Dense, Informative, No Empty Voids */
    .room-card-details {
        padding: 20px 24px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .room-header-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 6px;
    }

    .room-card-title {
        font-size: 20px;
        font-weight: 800;
        color: var(--rd-dark);
        margin: 0;
        line-height: 1.3;
    }

    .room-verified-badge {
        font-size: 12px;
        font-weight: 700;
        color: #059669;
        background: #ecfdf5;
        padding: 3px 10px;
        border-radius: 50px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    .room-teaser-desc {
        font-size: 13px;
        color: var(--rd-muted);
        margin: 0 0 12px 0;
        line-height: 1.5;
    }

    /* Key Amenities & Feature Chips */
    .room-amenities-row {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 14px;
    }

    .amenity-pill {
        background: #f1f5f9;
        color: #334155;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .amenity-pill.power-highlight {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        font-weight: 700;
    }

    .amenity-pill.power-highlight i {
        color: #10b981;
    }

    .amenity-pill i {
        color: var(--rd-primary);
        font-size: 11px;
    }

    /* Rates transparency strip */
    .rates-transparency-pill {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        background: #fafbfc;
        border: 1px dashed #cbd5e1;
        padding: 5px 12px;
        border-radius: 8px;
        font-size: 11.5px;
        color: var(--rd-muted);
        margin-bottom: 14px;
        width: fit-content;
    }

    .rates-transparency-pill strong {
        color: var(--rd-dark);
    }

    /* Room Bottom Row */
    .room-details-bottom {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top: 1px solid var(--rd-border-light);
        padding-top: 14px;
        gap: 16px;
    }

    .price-presentation {
        display: flex;
        flex-direction: column;
    }

    .price-presentation small {
        font-size: 10px;
        color: var(--rd-muted);
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .price-presentation .total-rate-sum {
        font-size: 22px;
        font-weight: 900;
        color: var(--rd-dark);
        margin: 1px 0;
        line-height: 1.1;
    }

    .price-presentation .night-footnote {
        font-size: 11px;
        color: var(--rd-muted);
        font-weight: 600;
        margin: 0;
    }

    .room-action-cluster {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .btn-view-room-details {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fff;
        border: 1px solid var(--rd-border);
        color: var(--rd-dark);
        font-size: 13px;
        font-weight: 800;
        padding: 9px 16px;
        border-radius: 50px;
        text-decoration: none;
        transition: all 0.2s;
    }

    .btn-view-room-details:hover {
        background: var(--rd-light);
        border-color: var(--rd-primary);
        color: var(--rd-primary);
    }

    .btn-reserve-toggle {
        background: var(--rd-dark);
        color: #fff;
        border: none;
        border-radius: 50px;
        padding: 10px 22px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
    }

    .btn-reserve-toggle:hover:not(.disabled) {
        background: var(--rd-primary);
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(2, 132, 199, 0.3);
    }

    .btn-reserve-toggle.active {
        background: var(--rd-success);
        color: #fff;
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.3);
    }

    .btn-reserve-toggle.disabled, .btn-reserve-toggle[disabled] {
        background: #e2e8f0;
        color: #94a3b8;
        cursor: not-allowed;
        box-shadow: none;
    }

    /* =======================================================
       SLIDE-OUT CART SUMMARY DRAWER
       REMOVED 10% RESORT DISCOUNT AND TAX PER USER REQUEST
       ======================================================= */
    .summary-drawer {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        width: 420px;
        height: 100vh;
        background: #ffffff;
        z-index: 20050;
        box-shadow: -10px 0 40px rgba(15, 23, 42, 0.18);
        transform: translateX(100%);
        transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        overflow-y: auto;
        box-sizing: border-box;
        border-left: 1px solid var(--rd-border);
        padding: 28px;
        display: flex;
        flex-direction: column;
    }

    .summary-drawer.open {
        transform: translateX(0);
    }

    .drawer-top-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid var(--rd-border-light);
        padding-bottom: 14px;
        margin-bottom: 18px;
    }

    .drawer-title {
        font-size: 20px;
        font-weight: 800;
        color: var(--rd-dark);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .drawer-close-btn {
        background: none;
        border: none;
        font-size: 28px;
        color: var(--rd-muted);
        cursor: pointer;
        padding: 0;
        line-height: 1;
        transition: color 0.2s;
    }

    .drawer-close-btn:hover {
        color: var(--rd-danger);
    }

    .drawer-dates-preview {
        background: var(--rd-light);
        border: 1px dashed var(--rd-border);
        border-radius: 12px;
        padding: 10px 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
        font-weight: 700;
        color: var(--rd-slate);
        margin-bottom: 18px;
    }

    .cart-items-container {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-bottom: 20px;
        max-height: 240px;
        overflow-y: auto;
    }

    .cart-room-row {
        background: #fff;
        border: 1px solid var(--rd-border);
        border-radius: 12px;
        padding: 12px 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
    }

    .cart-room-row strong {
        color: var(--rd-dark);
        display: block;
        font-weight: 800;
    }

    .cart-room-price-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .cart-room-price-val {
        font-weight: 800;
        color: var(--rd-primary-dark);
    }

    .btn-remove-room-item {
        background: #fee2e2;
        border: none;
        color: #ef4444;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-remove-room-item:hover {
        background: #ef4444;
        color: #fff;
    }

    /* COUPON SECTION */
    .drawer-coupon-box {
        margin-bottom: 20px;
    }

    .coupon-form-group {
        display: flex;
        gap: 8px;
    }

    .coupon-form-group input {
        flex-grow: 1;
        height: 42px;
        border-radius: 10px;
        border: 1px solid var(--rd-border);
        padding: 0 12px;
        font-size: 13px;
        font-weight: 600;
        outline: none;
    }

    .coupon-form-group input:focus {
        border-color: var(--rd-primary);
    }

    .coupon-form-group button {
        background: var(--rd-dark);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 0 16px;
        font-weight: 800;
        font-size: 13px;
        cursor: pointer;
        transition: background 0.2s;
    }

    .coupon-form-group button:hover {
        background: var(--rd-primary);
    }

    .coupon-feedback-msg {
        font-size: 12px;
        margin-top: 6px;
        font-weight: 700;
    }

    .coupon-feedback-msg.success { color: var(--rd-success); }
    .coupon-feedback-msg.error { color: var(--rd-danger); }

    /* CLEAN BILLING BREAKDOWN (WITHOUT RESORT DISCOUNT OR TAX) */
    .drawer-billing-breakdown {
        background: var(--rd-light);
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 20px;
        font-size: 13px;
    }

    .bill-row-breakdown {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        color: var(--rd-muted);
        font-weight: 600;
    }

    .bill-row-breakdown.discount {
        color: var(--rd-success);
        font-weight: 700;
    }

    .bill-row-breakdown.total-grand {
        border-top: 1px solid var(--rd-border);
        padding-top: 10px;
        margin-top: 8px;
        margin-bottom: 0;
        font-size: 18px;
        font-weight: 900;
        color: var(--rd-dark);
    }

    .bill-row-breakdown.total-grand span:last-child {
        color: var(--rd-primary);
        font-size: 22px;
    }

    .btn-checkout-now {
        background: linear-gradient(135deg, var(--rd-primary) 0%, var(--rd-primary-dark) 100%);
        color: #fff;
        width: 100%;
        height: 52px;
        border-radius: 14px;
        font-weight: 800;
        font-size: 16px;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 4px 16px rgba(2, 132, 199, 0.25);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-checkout-now:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(2, 132, 199, 0.35);
    }

    .drawer-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.5);
        backdrop-filter: blur(4px);
        z-index: 20040;
    }

    .drawer-backdrop.active {
        display: block;
    }

    /* CHECKOUT MODAL */
    .checkout-modal-wrap {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(8px);
        align-items: center;
        justify-content: center;
        z-index: 20060;
        padding: 20px;
    }

    .checkout-modal-box {
        background: #fff;
        border-radius: var(--rd-radius);
        width: 100%;
        max-width: 480px;
        box-shadow: var(--rd-shadow-lg);
        padding: 30px;
        position: relative;
        animation: checkoutFadeIn 0.3s ease;
        box-sizing: border-box;
    }

    @keyframes checkoutFadeIn {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .close-checkout-btn {
        position: absolute;
        top: 20px;
        right: 20px;
        font-size: 26px;
        cursor: pointer;
        color: var(--rd-muted);
        line-height: 1;
    }

    .close-checkout-btn:hover {
        color: var(--rd-danger);
    }

    .checkout-modal-box h3 {
        font-size: 22px;
        font-weight: 800;
        color: var(--rd-dark);
        margin: 0 0 16px 0;
    }

    .modal-bill-summary-mini {
        background: var(--rd-light);
        border: 1px solid var(--rd-border);
        border-radius: 12px;
        padding: 14px;
        margin-bottom: 20px;
        font-size: 13px;
    }

    .modal-bill-summary-mini div {
        display: flex;
        justify-content: space-between;
        margin-bottom: 6px;
        font-weight: 600;
    }

    .modal-bill-summary-mini div:last-child {
        margin-bottom: 0;
        border-top: 1px solid var(--rd-border);
        padding-top: 8px;
        font-weight: 800;
        color: var(--rd-primary);
        font-size: 15px;
    }

    .form-group-checkout {
        margin-bottom: 16px;
    }

    .form-group-checkout label {
        display: block;
        margin-bottom: 6px;
        font-size: 12px;
        font-weight: 800;
        color: var(--rd-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-group-checkout input {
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
    }

    .form-group-checkout input:focus {
        border-color: var(--rd-primary);
    }

    .btn-submit-checkout {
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
        box-shadow: 0 4px 15px rgba(16, 185, 129, 0.25);
    }

    /* SUCCESS POPUP */
    .success-popup-wrap {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(8px);
        align-items: center;
        justify-content: center;
        z-index: 20070;
    }

    .success-popup-card {
        background: #fff;
        border-radius: 28px;
        padding: 40px;
        width: 90%;
        max-width: 420px;
        text-align: center;
        box-shadow: var(--rd-shadow-lg);
        animation: checkoutFadeIn 0.3s ease;
    }

    .success-circle-icon {
        width: 72px;
        height: 72px;
        background: var(--rd-success);
        color: #fff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 34px;
        margin: 0 auto 20px auto;
        box-shadow: 0 8px 24px rgba(16, 185, 129, 0.35);
    }

    .success-popup-card h3 {
        font-size: 24px;
        font-weight: 900;
        color: var(--rd-dark);
        margin: 0 0 12px 0;
    }

    .success-popup-card p {
        font-size: 15px;
        color: var(--rd-muted);
        line-height: 1.6;
        margin: 0 0 25px 0;
    }

    .btn-done-reload {
        background: var(--rd-dark);
        color: #fff;
        border: none;
        border-radius: 12px;
        height: 48px;
        width: 100%;
        font-weight: 800;
        cursor: pointer;
    }

    /* RESPONSIVE DESIGN */
    @media (max-width: 991px) {
        .resort-hero {
            height: 360px;
        }

        .resort-page-heading {
            font-size: 30px;
        }

        .summary-drawer {
            width: 100%;
            height: 82vh;
            top: auto;
            bottom: 0;
            border-radius: 24px 24px 0 0;
            border-left: none;
            transform: translateY(105%);
        }

        .summary-drawer.open {
            transform: translateY(0);
        }

        .top-corner-cart-pill {
            top: 75px;
            right: 15px;
            padding: 8px 16px;
            font-size: 12px;
        }
    }

    @media (max-width: 768px) {
        .date-bar-inner {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
        }

        .date-selector-cluster {
            max-width: 100%;
        }

        .date-bar-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .btn-search-update, .btn-topbar-cart {
            justify-content: center;
            height: 44px;
        }

        .room-card-item {
            grid-template-columns: 1fr;
        }

        .room-photo-box {
            height: 200px;
            min-height: auto;
        }

        .room-card-details {
            padding: 16px;
        }

        .room-details-bottom {
            flex-direction: column;
            align-items: stretch;
            gap: 12px;
        }

        .room-action-cluster {
            justify-content: space-between;
        }

        .btn-view-room-details, .btn-reserve-toggle {
            flex: 1;
            justify-content: center;
        }
    }

    @media (max-width: 500px) {
        .resort-hero {
            height: 300px;
            padding: 20px 0;
        }

        .resort-page-heading {
            font-size: 24px;
        }

        .hero-highlights-strip {
            gap: 8px;
        }
    }
</style>

<body>

<?php include 'header.php'; ?>

<!-- HERO BANNER - USING BINDU-HERO AS REQUESTED -->
<section class="resort-hero">
    <img src="assets/images/beach-bindu/bindu-hero.jpg" 
         class="hero-bg-img" 
         alt="<?= htmlspecialchars($resort['name']) ?>" 
         fetchpriority="high">
    <div class="hero-gradient-overlay"></div>
    <div class="hero-inner-container">
        <div class="hero-top-badges">
            <span class="hero-pill-tag">Saint Martin's Choice</span>
            <span class="hero-pill-tag hero-pill-power"><i class="fa fa-solar-panel"></i> সৌর বিদ্যুৎ ও জেনারেটর ব্যাকআপ</span>
        </div>
        <h1 class="resort-page-heading"><?= htmlspecialchars($resort['name']) ?></h1>
        <p class="resort-page-desc"><?= htmlspecialchars($resort['description'] ?? 'Experience beachfront luxury and natural serenity in Saint Martin island.') ?></p>
        
        <div class="hero-highlights-strip">
            <span><i class="fa fa-location-dot"></i> <?= htmlspecialchars($resort['location']) ?></span>
            <span><i class="fa fa-star" style="color:var(--rd-gold);"></i> 4.9 / 5.0 (Verified Traveler Reviews)</span>
            <span><i class="fa fa-shield-halved"></i> Official Verified Rate</span>
            <a href="tel:01608011776" class="hero-support-btn">
                <i class="fa fa-phone"></i>
                <span>Call: 01608-011776</span>
            </a>
        </div>
    </div>
</section>

<!-- STICKY DATE SELECTION BAR -->
<section class="sticky-date-bar">
    <div class="date-bar-inner">
        <div class="date-selector-cluster">
            <button class="date-stepper-btn" id="prevDayBtn" title="Previous Day"><i class="fa fa-chevron-left"></i></button>
            <div class="date-inputs-pair">
                <div class="date-card-input">
                    <label>Check In</label>
                    <input type="text" id="checkinInput" value="<?= $checkin ?>">
                </div>
                <div class="date-card-input">
                    <label>Check Out</label>
                    <input type="text" id="checkoutInput" value="<?= $checkout ?>">
                </div>
            </div>
            <button class="date-stepper-btn" id="nextDayBtn" title="Next Day"><i class="fa fa-chevron-right"></i></button>
            <div class="stay-duration-tag" id="stayDurationBadge"><?= $total_night ?> Night<?= $total_night > 1 ? 's' : '' ?></div>
        </div>
        
        <div class="date-bar-actions">
            <button class="btn-search-update" id="searchRoomsBtn">
                <span>Search</span>
                <i class="fa fa-arrow-right"></i>
            </button>
            <button class="btn-topbar-cart" id="topbarCartBtn">
                <i class="fa fa-shopping-bag"></i>
                <span>Cart</span>
                <span class="cart-pill-count" id="topbarCartCount">0</span>
            </button>
        </div>
    </div>
</section>

<!-- FLOATING CART BUTTON AT TOP CORNER (NO OVERLAPPING WITH WHATSAPP) -->
<div class="top-corner-cart-pill" id="topCornerCartPill">
    <i class="fa fa-shopping-bag"></i>
    <span>Reserved Rooms</span>
    <span class="pill-badge" id="topCornerCartBadge">0</span>
</div>

<!-- MAIN CONTENT AREA -->
<main class="resort-main-content">
    
    <div class="section-intro-header">
        <h2>Available Cottages & Sea View Rooms</h2>
        <p>1-Click instant reservation. Click "View Details" to see high-resolution gallery and specifications.</p>
    </div>

    <!-- ROOM CARDS STACK (CLEAN, PROPORTIONAL, ZERO BLANK VOIDS) -->
    <div class="room-cards-stack">
        <?php if ($rooms_res && $rooms_res->num_rows > 0): ?>
            <?php while ($room = $rooms_res->fetch_assoc()): 
                $primary_photo = get_room_primary_photo($room['id'], $room['image']);
                $photo_count = get_room_photo_count($room['id'], $mysqli);
                $is_room_booked = in_array((int)$room['id'], $booked_room_ids);
                $room_bed = (!empty($room['bed_type']) && $room['bed_type'] !== '0') ? $room['bed_type'] : 'Queen Deluxe Bed';
                $room_guests = !empty($room['max_guest']) ? $room['max_guest'] : 2;
                $room_teaser = get_room_subtitle($room['name']);
            ?>
                <div class="room-card-item" 
                     data-id="<?= $room['id'] ?>"
                     data-price="<?= $room['price'] ?>"
                     data-weekday-price="<?= $room['weekday_price'] ?? '' ?>"
                     data-weekend-price="<?= $room['weekend_price'] ?? '' ?>"
                     data-room="<?= htmlspecialchars($room['name']) ?>">
                     
                    <!-- PHOTO CONTAINER -->
                    <div class="room-photo-box">
                        <img src="<?= htmlspecialchars($primary_photo) ?>" 
                             alt="<?= htmlspecialchars($room['name']) ?>" 
                             onerror="this.onerror=null;this.src='assets/images/placeholder.jpg';" 
                             loading="lazy">
                        
                        <div class="badge-room-type">
                            <i class="fa fa-umbrella-beach" style="color:var(--rd-primary);"></i> Cottage
                        </div>

                        <div class="badge-photo-count">
                            <i class="fa fa-camera"></i>
                            <span><?= $photo_count ?> Photos</span>
                        </div>
                    </div>

                    <!-- ROOM DETAILS -->
                    <div class="room-card-details">
                        <div>
                            <div class="room-header-row">
                                <h3 class="room-card-title"><?= htmlspecialchars($room['name']) ?></h3>
                                <span class="room-verified-badge"><i class="fa fa-check-circle"></i> Verified Stay</span>
                            </div>

                            <p class="room-teaser-desc"><?= htmlspecialchars($room_teaser) ?></p>

                            <!-- FEATURE CHIPS (RICH & INFORMATIVE) -->
                            <div class="room-amenities-row">
                                <span class="amenity-pill"><i class="fa fa-bed"></i> <?= htmlspecialchars($room_bed) ?></span>
                                <span class="amenity-pill"><i class="fa fa-user-group"></i> Max <?= $room_guests ?> Guests</span>
                                <span class="amenity-pill"><i class="fa fa-bath"></i> এটাচ বাথরুম</span>
                                <span class="amenity-pill"><i class="fa fa-faucet-drip"></i> ২৪/৭ পানি সাপ্লাই</span>
                                <span class="amenity-pill power-highlight"><i class="fa fa-solar-panel"></i> সৌর বিদ্যুৎ ও জেনারেটর</span>
                                <span class="amenity-pill"><i class="fa fa-bottle-water"></i> খাবার পানি</span>
                                <span class="amenity-pill"><i class="fa fa-utensils"></i> রেস্টুরেন্ট</span>
                                <span class="amenity-pill"><i class="fa fa-umbrella-beach"></i> হ্যামক ও দোলনা</span>
                            </div>

                            <!-- RATES TRANSPARENCY -->
                            <div class="rates-transparency-pill">
                                <span>Base: <strong>Tk <?= number_format($room['price']) ?></strong></span>
                                <span>•</span>
                                <span>Weekday: <strong>Tk <?= !empty($room['weekday_price']) ? number_format($room['weekday_price']) : number_format($room['price']) ?></strong></span>
                                <span>•</span>
                                <span>Weekend: <strong>Tk <?= !empty($room['weekend_price']) ? number_format($room['weekend_price']) : number_format($room['price']) ?></strong></span>
                            </div>
                        </div>

                        <!-- ROOM BOTTOM: LIVE PRICING & ACTIONS -->
                        <div class="room-details-bottom">
                            <div class="price-presentation">
                                <small>Stay Rate (<span class="calc-stay-nights"><?= $total_night ?></span> nights)</small>
                                <div class="total-rate-sum calc-room-price">Tk 0</div>
                                <p class="night-footnote">Avg. <span class="calc-avg-night">Tk 0</span> / night</p>
                            </div>

                            <div class="room-action-cluster">
                                <!-- Direct Navigation to Dedicated room-details.php Page -->
                                <a href="room-details.php?id=<?= $room['id'] ?>&resort_id=<?= $resort_id ?>&start_date=<?= $checkin ?>&end_date=<?= $checkout ?>" 
                                   class="btn-view-room-details">
                                    <span>View Details</span>
                                    <i class="fa fa-arrow-right"></i>
                                </a>

                                <!-- 1-Click Reserve Button -->
                                <?php if ($is_room_booked): ?>
                                    <button class="btn-reserve-toggle disabled" disabled>Not Available</button>
                                <?php else: ?>
                                    <button class="btn-reserve-toggle">
                                        <i class="fa fa-cart-plus"></i>
                                        <span>Reserve</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="background:#fff; border-radius:16px; padding:60px 20px; text-align:center; border:1px solid var(--rd-border);">
                <i class="fa fa-hotel" style="font-size:48px; color:var(--rd-muted); margin-bottom:15px;"></i>
                <h3 style="font-size:22px; font-weight:800; margin:0 0 8px 0;">No Active Rooms Found</h3>
                <p style="color:var(--rd-muted); margin:0;">Please try searching for other dates or contact support at 01608-011776.</p>
            </div>
        <?php endif; ?>
    </div>

</main>

<!-- =========================================================
     SLIDE-OUT CART BILLING DRAWER (1-CLICK BOOKING FLOW)
     REMOVED 10% RESORT DISCOUNT AND TAX PER USER REQUEST
     ========================================================= -->
<div class="summary-drawer" id="cartDrawer">
    <div class="drawer-top-bar">
        <h3 class="drawer-title"><i class="fa fa-shopping-bag" style="color:var(--rd-primary);"></i> Reserved Rooms</h3>
        <button class="drawer-close-btn" id="closeDrawerBtn">&times;</button>
    </div>

    <div class="drawer-dates-preview">
        <span id="drawerCheckinVal"><?= $checkin ?></span>
        <i class="fa fa-arrow-right" style="color:var(--rd-primary);"></i>
        <span id="drawerCheckoutVal"><?= $checkout ?></span>
    </div>

    <!-- ROOM ITEMS IN CART -->
    <div class="cart-items-container" id="cartItemsList">
        <div style="color:var(--rd-muted); font-size:13px; text-align:center; padding:30px 10px;">
            <i class="fa fa-cart-arrow-down" style="font-size:32px; margin-bottom:10px; opacity:0.4;"></i>
            <p style="margin:0;">No rooms reserved yet. Click "Reserve" on any room to book.</p>
        </div>
    </div>

    <!-- COUPON CODE INPUT -->
    <div class="drawer-coupon-box">
        <div class="coupon-form-group">
            <input type="text" id="couponCodeInput" placeholder="Promo / Coupon Code">
            <button id="applyCouponBtn">Apply</button>
        </div>
        <div class="coupon-feedback-msg" id="couponFeedback"></div>
    </div>

    <!-- CLEAN BILLING BREAKDOWN (NO RESORT DISCOUNT, NO TAX) -->
    <div class="drawer-billing-breakdown">
        <div class="bill-row-breakdown">
            <span>Rooms Net Rate:</span>
            <span id="netTotalVal">Tk 0</span>
        </div>

        <div class="bill-row-breakdown discount" id="couponDiscRow" style="display:none;">
            <span>Coupon (<span id="appliedCouponName"></span>):</span>
            <span>-Tk <span id="couponDiscAmount">0</span></span>
        </div>

        <div class="bill-row-breakdown total-grand">
            <span>Total Payable:</span>
            <span id="grandTotalVal">Tk 0</span>
        </div>
    </div>

    <button class="btn-checkout-now" id="openCheckoutModalBtn">
        <i class="fa fa-check-circle"></i>
        <span>Book Rooms Now</span>
    </button>
</div>

<!-- DRAWER BACKDROP -->
<div class="drawer-backdrop" id="drawerBackdrop"></div>

<!-- =========================================================
     1-CLICK CHECKOUT MODAL
     ========================================================= -->
<div class="checkout-modal-wrap" id="checkoutModal">
    <div class="checkout-modal-box">
        <span class="close-checkout-btn" id="closeCheckoutBtn">&times;</span>
        <h3>Complete Your Reservation</h3>
        <p style="font-size:13px; color:var(--rd-muted); margin:0 0 16px 0;">Instant reservation without upfront payment. Our agent will call you right away to confirm.</p>

        <div class="modal-bill-summary-mini">
            <div>
                <span>Dates:</span>
                <span><span id="modalFormIn"></span> to <span id="modalFormOut"></span></span>
            </div>
            <div>
                <span>Stay Duration:</span>
                <span id="modalFormNights"></span>
            </div>
            <div>
                <span>Total Bill:</span>
                <span id="modalFormTotal" style="color:var(--rd-primary);"></span>
            </div>
        </div>

        <form id="resortBookingForm">
            <div class="form-group-checkout">
                <label>Full Name *</label>
                <input type="text" id="custName" placeholder="Enter your full name" required>
            </div>
            <div class="form-group-checkout">
                <label>Phone Number (WhatsApp preferred) *</label>
                <input type="tel" id="custPhone" placeholder="017xxxxxxxx" required>
            </div>
            <div class="form-group-checkout">
                <label>Total Guests Count *</label>
                <input type="number" id="custGuests" value="2" min="1" max="25" required>
            </div>
            <button type="submit" class="btn-submit-checkout" id="submitBookingBtn">
                <i class="fa fa-check"></i>
                <span>Confirm Reservation</span>
            </button>
        </form>
    </div>
</div>

<!-- SUCCESS CONFIRMATION POPUP -->
<div class="success-popup-wrap" id="successPopup">
    <div class="success-popup-card">
        <div class="success-circle-icon"><i class="fa fa-check"></i></div>
        <h3>Booking Confirmed!</h3>
        <p>আপনার রুম বুকিং সফলভাবে গ্রহণ করা হয়েছে। আমাদের প্রতিনিধি দ্রুত আপনার সাথে ফোনে যোগাযোগ করবেন।</p>
        <button class="btn-done-reload" onclick="onBookingDone()">Done / View Resorts</button>
    </div>
</div>

<?php include 'footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    const resortId = <?= (int)$resort_id ?>;

    let customDatePrices = {};
    let selectedRooms = {};
    let couponData = null;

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
        return day === 5 || day === 6; // Friday & Saturday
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
        document.getElementById("stayDurationBadge").innerText = `${diff} Night${diff > 1 ? 's' : ''}`;
        document.querySelectorAll(".calc-stay-nights").forEach(el => el.innerText = diff);

        document.getElementById("drawerCheckinVal").innerText = inVal;
        document.getElementById("drawerCheckoutVal").innerText = outVal;

        // Update URL on "View Details" links to keep dates in sync
        document.querySelectorAll(".btn-view-room-details").forEach(link => {
            const currentHref = new URL(link.href, window.location.origin);
            currentHref.searchParams.set("start_date", inVal);
            currentHref.searchParams.set("end_date", outVal);
            link.href = currentHref.toString();
        });

        // Load custom price overrides then compute
        fetch(`get_room_date_prices.php?start_date=${inVal}&end_date=${outVal}`)
            .then(res => res.json())
            .then(data => {
                customDatePrices = data || {};
                computeAllRoomPrices(diff);
                updateDrawerSummary();
            })
            .catch(() => {
                computeAllRoomPrices(diff);
                updateDrawerSummary();
            });
    }

    function computeAllRoomPrices(nights) {
        const rawIn = inPicker ? inPicker.input.value : document.getElementById("checkinInput").value;
        const rawOut = outPicker ? outPicker.input.value : document.getElementById("checkoutInput").value;
        const dates = getStayDateList(rawIn, rawOut);

        document.querySelectorAll(".room-card-item").forEach(card => {
            const roomId = card.dataset.id;
            const basePrice = parseFloat(card.dataset.price) || 0;
            const wkdayPrice = parseFloat(card.dataset.weekdayPrice) || basePrice;
            const wkendPrice = parseFloat(card.dataset.weekendPrice) || basePrice;

            let roomTotal = 0;
            if (dates.length > 0) {
                dates.forEach(d => {
                    if (customDatePrices[roomId] && customDatePrices[roomId][d]) {
                        roomTotal += parseFloat(customDatePrices[roomId][d]);
                    } else if (isWeekend(d)) {
                        roomTotal += wkendPrice;
                    } else {
                        roomTotal += wkdayPrice;
                    }
                });
            } else {
                roomTotal = (wkdayPrice || basePrice) * Math.max(1, nights);
            }

            card.dataset.calculatedPrice = roomTotal;
            card.querySelector(".calc-room-price").innerText = "Tk " + roomTotal.toLocaleString();
            
            const avgNight = Math.round(roomTotal / Math.max(1, nights));
            const avgEl = card.querySelector(".calc-avg-night");
            if (avgEl) avgEl.innerText = "Tk " + avgNight.toLocaleString();
        });
    }

    // 1-Click "Reserve" button toggle on room cards
    document.querySelectorAll(".room-card-item").forEach(card => {
        const btn = card.querySelector(".btn-reserve-toggle");
        if (btn) {
            btn.onclick = () => {
                if (btn.disabled || btn.classList.contains("disabled")) return;

                const roomId = card.dataset.id;
                const roomName = card.dataset.room;

                if (selectedRooms[roomId]) {
                    delete selectedRooms[roomId];
                    btn.innerHTML = '<i class="fa fa-cart-plus"></i> <span>Reserve</span>';
                    btn.classList.remove("active");
                } else {
                    selectedRooms[roomId] = {
                        name: roomName,
                        price: parseFloat(card.dataset.calculatedPrice)
                    };
                    btn.innerHTML = '<i class="fa fa-check"></i> <span>Reserved ✓</span>';
                    btn.classList.add("active");
                    openCartDrawer();
                }
                updateDrawerSummary();
            };
        }
    });

    // Update Drawer Summary without Resort Discount or Tax
    function updateDrawerSummary() {
        let roomNetTotal = 0;
        let html = "";
        const keys = Object.keys(selectedRooms);

        // Update counts in topbar and floating cart
        const cartCount = keys.length;
        document.getElementById("topbarCartCount").innerText = cartCount;
        document.getElementById("topCornerCartBadge").innerText = cartCount;

        if (keys.length === 0) {
            document.getElementById("cartItemsList").innerHTML = `
                <div style="color:var(--rd-muted); font-size:13px; text-align:center; padding:30px 10px;">
                    <i class="fa fa-cart-arrow-down" style="font-size:32px; margin-bottom:10px; opacity:0.4;"></i>
                    <p style="margin:0;">No rooms reserved yet. Click "Reserve" on any room to book.</p>
                </div>
            `;
            document.getElementById("netTotalVal").innerText = "Tk 0";
            document.getElementById("grandTotalVal").innerText = "Tk 0";
            document.getElementById("couponDiscRow").style.display = "none";

            const topPill = document.getElementById("topCornerCartPill");
            if (topPill) topPill.classList.remove("visible");
            closeCartDrawer();
            return;
        }

        keys.forEach(roomId => {
            const card = document.querySelector(`.room-card-item[data-id="${roomId}"]`);
            if (card) {
                selectedRooms[roomId].price = parseFloat(card.dataset.calculatedPrice);
            }
            const roomPrice = selectedRooms[roomId].price;
            roomNetTotal += roomPrice;

            html += `
                <div class="cart-room-row">
                    <div>
                        <strong>${selectedRooms[roomId].name}</strong>
                    </div>
                    <div class="cart-room-price-wrap">
                        <span class="cart-room-price-val">Tk ${roomPrice.toLocaleString()}</span>
                        <button class="btn-remove-room-item" onclick="removeRoomFromCart('${roomId}')" title="Remove">
                            <i class="fa fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        });

        document.getElementById("cartItemsList").innerHTML = html;
        document.getElementById("netTotalVal").innerText = "Tk " + roomNetTotal.toLocaleString();

        // Coupon Discount calculation
        let coupDiscVal = 0;
        if (couponData) {
            if (roomNetTotal < couponData.min_amount) {
                couponData = null;
                document.getElementById("couponFeedback").innerText = "Coupon removed: Minimum stay amount not met.";
                document.getElementById("couponFeedback").className = "coupon-feedback-msg error";
                document.getElementById("couponDiscRow").style.display = "none";
            } else {
                if (couponData.type === 'percentage') {
                    coupDiscVal = Math.round(roomNetTotal * (couponData.value / 100));
                } else {
                    coupDiscVal = couponData.value;
                }
                document.getElementById("couponDiscAmount").innerText = coupDiscVal.toLocaleString();
                document.getElementById("appliedCouponName").innerText = couponData.code;
                document.getElementById("couponDiscRow").style.display = "flex";
            }
        } else {
            document.getElementById("couponDiscRow").style.display = "none";
        }

        // Direct total without resort discount and without tax!
        let grandTotal = Math.max(0, roomNetTotal - coupDiscVal);
        document.getElementById("grandTotalVal").innerText = "Tk " + grandTotal.toLocaleString();

        // Show top corner cart pill
        const topPill = document.getElementById("topCornerCartPill");
        if (topPill) topPill.classList.add("visible");
    }

    function removeRoomFromCart(roomId) {
        delete selectedRooms[roomId];
        const card = document.querySelector(`.room-card-item[data-id="${roomId}"]`);
        if (card) {
            const btn = card.querySelector(".btn-reserve-toggle");
            if (btn) {
                btn.innerHTML = '<i class="fa fa-cart-plus"></i> <span>Reserve</span>';
                btn.classList.remove("active");
            }
        }
        updateDrawerSummary();
    }

    // Coupon Code Action
    document.getElementById("applyCouponBtn").onclick = () => {
        const code = document.getElementById("couponCodeInput").value.trim();
        const netText = document.getElementById("netTotalVal").innerText.replace(/[^\d.]/g, '');
        const netAmount = parseFloat(netText) || 0;
        const feedback = document.getElementById("couponFeedback");

        if (netAmount <= 0) {
            feedback.innerText = "Please reserve a room before applying coupon.";
            feedback.className = "coupon-feedback-msg error";
            return;
        }

        if (!code) {
            feedback.innerText = "Please enter coupon code.";
            feedback.className = "coupon-feedback-msg error";
            return;
        }

        feedback.innerText = "Checking...";
        feedback.className = "coupon-feedback-msg";

        fetch(`check_coupon.php?code=${encodeURIComponent(code)}&amount=${netAmount}`)
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    couponData = res;
                    feedback.innerText = `Coupon '${res.code}' applied!`;
                    feedback.className = "coupon-feedback-msg success";
                    updateDrawerSummary();
                } else {
                    couponData = null;
                    feedback.innerText = res.message;
                    feedback.className = "coupon-feedback-msg error";
                    updateDrawerSummary();
                }
            })
            .catch(() => {
                feedback.innerText = "Connection error validating coupon.";
                feedback.className = "coupon-feedback-msg error";
            });
    };

    // Stepper navigation buttons
    document.getElementById("prevDayBtn").onclick = () => {
        let inVal = parseDateToIso(inPicker.input.value);
        let outVal = parseDateToIso(outPicker.input.value);
        let inDate = new Date(inVal + "T00:00:00");
        const todayDate = new Date();
        todayDate.setHours(0,0,0,0);
        if (inDate <= todayDate) return;

        let outDate = new Date(outVal + "T00:00:00");
        let diff = Math.max(1, Math.round((outDate - inDate) / (1000 * 60 * 60 * 24)));

        inDate.setDate(inDate.getDate() - 1);
        let newOut = new Date(inDate);
        newOut.setDate(inDate.getDate() + diff);

        inPicker.setDate(inDate, true);
        outPicker.setDate(newOut, true);
    };

    document.getElementById("nextDayBtn").onclick = () => {
        let inVal = parseDateToIso(inPicker.input.value);
        let outVal = parseDateToIso(outPicker.input.value);
        let inDate = new Date(inVal + "T00:00:00");
        let outDate = new Date(outVal + "T00:00:00");
        let diff = Math.max(1, Math.round((outDate - inDate) / (1000 * 60 * 60 * 24)));

        inDate.setDate(inDate.getDate() + 1);
        let newOut = new Date(inDate);
        newOut.setDate(inDate.getDate() + diff);

        inPicker.setDate(inDate, true);
        outPicker.setDate(newOut, true);
    };

    document.getElementById("searchRoomsBtn").onclick = () => {
        let inVal = parseDateToIso(inPicker.input.value);
        let outVal = parseDateToIso(outPicker.input.value);
        window.location.href = `resort-details.php?id=${resortId}&start_date=${inVal}&end_date=${outVal}`;
    };

    // Drawer Show/Hide
    function openCartDrawer() {
        document.getElementById("cartDrawer").classList.add("open");
        document.getElementById("drawerBackdrop").classList.add("active");
    }

    function closeCartDrawer() {
        document.getElementById("cartDrawer").classList.remove("open");
        document.getElementById("drawerBackdrop").classList.remove("active");
    }

    document.getElementById("closeDrawerBtn").onclick = closeCartDrawer;
    document.getElementById("drawerBackdrop").onclick = closeCartDrawer;

    // Both topbar cart and top corner floating pill open the drawer
    document.getElementById("topbarCartBtn").onclick = openCartDrawer;
    document.getElementById("topCornerCartPill").onclick = openCartDrawer;

    // Checkout Modal Action
    const checkoutModal = document.getElementById("checkoutModal");
    document.getElementById("openCheckoutModalBtn").onclick = () => {
        const keys = Object.keys(selectedRooms);
        if (keys.length === 0) {
            alert("Please reserve at least one room before booking.");
            return;
        }

        closeCartDrawer();
        document.getElementById("modalFormIn").innerText = inPicker.input.value;
        document.getElementById("modalFormOut").innerText = outPicker.input.value;
        document.getElementById("modalFormNights").innerText = document.getElementById("stayDurationBadge").innerText;
        document.getElementById("modalFormTotal").innerText = document.getElementById("grandTotalVal").innerText;
        checkoutModal.style.display = "flex";
    };

    document.getElementById("closeCheckoutBtn").onclick = () => {
        checkoutModal.style.display = "none";
    };

    checkoutModal.onclick = (e) => {
        if (e.target.id === "checkoutModal") {
            checkoutModal.style.display = "none";
        }
    };

    // Form submission
    document.getElementById("resortBookingForm").onsubmit = function(e) {
        e.preventDefault();

        const submitBtn = document.getElementById("submitBookingBtn");
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <span>Processing...</span>';

        const name = document.getElementById("custName").value.trim();
        const phone = document.getElementById("custPhone").value.trim();
        const guests = document.getElementById("custGuests").value;
        const checkin = parseDateToIso(inPicker.input.value);
        const checkout = parseDateToIso(outPicker.input.value);

        const netAmount = parseFloat(document.getElementById("netTotalVal").innerText.replace(/[^\d.]/g, '')) || 0;
        const coupDisc = parseFloat(document.getElementById("couponDiscAmount") ? document.getElementById("couponDiscAmount").innerText.replace(/[^\d.]/g, '') : '0') || 0;
        const grandTotal = parseFloat(document.getElementById("grandTotalVal").innerText.replace(/[^\d.]/g, '')) || 0;

        let formData = new FormData();
        formData.append("name", name);
        formData.append("phone", phone);
        formData.append("guests", guests);
        formData.append("checkin", checkin);
        formData.append("checkout", checkout);
        formData.append("resort_id", resortId);
        formData.append("rooms", JSON.stringify(Object.keys(selectedRooms)));
        formData.append("subtotal", netAmount);
        formData.append("resort_discount", 0);
        formData.append("coupon_code", couponData ? couponData.code : "");
        formData.append("coupon_discount", coupDisc);
        formData.append("tax_amount", 0);
        formData.append("total", grandTotal);

        fetch("save-booking.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.text())
        .then(res => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa fa-check"></i> <span>Confirm Reservation</span>';
            if (res.trim() === "success") {
                checkoutModal.style.display = "none";
                document.getElementById("successPopup").style.display = "flex";
            } else {
                alert("Booking notice: " + res);
            }
        })
        .catch(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa fa-check"></i> <span>Confirm Reservation</span>';
            alert("Server connection error. Please call 01608-011776 for direct assistance.");
        });
    };

    function onBookingDone() {
        window.location.href = "resorts.php";
    }
</script>

</body>
</html>