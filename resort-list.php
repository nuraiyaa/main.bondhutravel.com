<?php
include 'config/config.php';
require_once __DIR__ . '/config/resort_init.php';
if (function_exists('init_multi_resort_system')) {
    init_multi_resort_system($conn ?? ($mysqli ?? null));
}

date_default_timezone_set("Asia/Dhaka");
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));

function normalize_resort_date($raw, $default) {
    if (empty($raw)) return $default;
    $time = strtotime(trim(urldecode($raw)));
    if ($time === false || $time <= 0) return $default;
    return date("Y-m-d", $time);
}

$checkin = normalize_resort_date($_GET['start_date'] ?? ($_GET['checkin'] ?? ''), $today);
$checkout = normalize_resort_date($_GET['end_date'] ?? ($_GET['checkout'] ?? ''), $tomorrow);

if ($checkin < $today) {
    $checkin = $today;
}
if ($checkout <= $checkin) {
    $checkout = date("Y-m-d", strtotime($checkin . " +1 day"));
}

$diff_nights = (strtotime($checkout) - strtotime($checkin)) / 86400;
$total_nights = max(1, (int)round($diff_nights));

$selected_resort_id = isset($_GET['resort_id']) ? (int)$_GET['resort_id'] : 0;
$destination = isset($_GET['destination']) ? trim($_GET['destination']) : 'Saint Martin';

// Targeted resorts: 1 = Beach Bindu Eco Resort, 2 = Dipaloy Resort Saintmartin
$target_ids = ($selected_resort_id > 0) ? [$selected_resort_id] : [1, 2];
$resorts_list = [];

foreach ($target_ids as $r_id) {
    $r_query = $mysqli->query("SELECT * FROM resorts WHERE id = $r_id LIMIT 1");
    if ($r_query && ($r_data = $r_query->fetch_assoc())) {
        if ($r_id == 2 && ($r_data['name'] == 'Beach Bindu Resort' || $r_data['name'] == 'Beach Bindu Resort ' || empty($r_data['name']))) {
            $r_data['name'] = 'Dipaloy Resort Saintmartin';
            $r_data['image'] = 'resort-2.webp';
            $r_data['discount'] = 15;
            $r_data['price'] = 3000;
        }
        if ($r_id == 1 && ($r_data['name'] == 'Beach Bindu Resort' || empty($r_data['name']))) {
            $r_data['name'] = 'Beach Bindu Eco Resort';
        }

        // Query active rooms
        $rm_query = $mysqli->query("SELECT id, name, price, max_guest, image, bed_type, facilities FROM rooms WHERE resort_id = $r_id AND status = 1 ORDER BY price ASC");
        $rooms = [];
        $min_price = PHP_INT_MAX;
        if ($rm_query) {
            while ($rm = $rm_query->fetch_assoc()) {
                $rooms[$rm['id']] = $rm;
                if ((int)$rm['price'] < $min_price) {
                    $min_price = (int)$rm['price'];
                }
            }
        }
        if ($min_price === PHP_INT_MAX) {
            $min_price = (int)($r_data['price'] ?? 3000);
        }

        // Query booked rooms during selected dates
        $booked_q = "
            SELECT DISTINCT rbr.room_id
            FROM resort_booking_rooms rbr
            INNER JOIN resort_booking rb ON rb.id = rbr.booking_id
            INNER JOIN rooms rm ON rm.id = rbr.room_id
            WHERE rm.resort_id = $r_id
              AND rb.status = 'confirmed'
              AND ('$checkin' < rb.checkout AND '$checkout' > rb.checkin)
        ";
        $booked_res = $mysqli->query($booked_q);
        $booked_count = $booked_res ? $booked_res->num_rows : 0;
        $total_rooms = count($rooms);
        $available_rooms = max(0, $total_rooms - $booked_count);

        $resorts_list[$r_id] = [
            'info' => $r_data,
            'total_rooms' => $total_rooms,
            'available_rooms' => $available_rooms,
            'booked_rooms' => $booked_count,
            'min_price' => $min_price,
            'rooms' => $rooms
        ];
    }
}
$total_resorts = count($resorts_list);
?>
<!DOCTYPE html>
<html lang="bn">
<?php
$page_title = "সেন্টমার্টিন রিসোর্ট তালিকা ও বুকিং | Bondhu Travel";
$page_description = "সেন্টমার্টিনের সেরা বিচফ্রন্ট রিসোর্ট খুঁজুন ও সরাসরি বুকিং করুন। Beach Bindu Eco Resort ও Dipaloy Resort Saintmartin.";
$page_keywords = "saint martin resort list, beach bindu eco resort, dipaloy resort saintmartin, সেন্টমার্টিন রিসোর্ট";
include 'head.php';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<body>

<?php include 'header.php'; ?>

<!-- VIDEO BACKGROUND -->
<video autoplay muted loop playsinline id="bgVideo">
    <source src="assets/bg-video/resort-bg.mp4" type="video/mp4">
</video>
<div class="overlay-dark"></div>

<main class="rl-page-wrap">
    <div class="container rl-container">

        <!-- BREADCRUMB / TOP NOTIFICATION -->
        <div class="rl-breadcrumb">
            <a href="index.php"><i class="fa-solid fa-house"></i> হোম</a>
            <i class="fa-solid fa-chevron-right separator"></i>
            <a href="resorts.php">রিসোর্ট</a>
            <i class="fa-solid fa-chevron-right separator"></i>
            <span>রিসোর্ট তালিকা (সেন্টমার্টিন)</span>
        </div>

        <!-- SEARCH BAR FILTER CARD -->
        <div class="rl-search-card">
            <form action="resort-list.php" method="GET" class="rl-search-form">
                <div class="rl-input-group">
                    <label><i class="fa-solid fa-location-dot text-teal"></i> গন্তব্য</label>
                    <div class="rl-select-box">
                        <select name="destination" class="rl-input">
                            <option value="Saint Martin" selected>সেন্টমার্টিন দ্বীপ (Saint Martin)</option>
                        </select>
                    </div>
                </div>

                <div class="rl-input-group">
                    <label><i class="fa-solid fa-calendar-check text-teal"></i> চেক-ইন</label>
                    <div class="rl-input-with-icon">
                        <input type="text" id="rl_checkin" name="start_date" value="<?= htmlspecialchars($checkin) ?>" readonly class="rl-input" required>
                        <i class="fa-regular fa-calendar-days rl-icon"></i>
                    </div>
                </div>

                <div class="rl-input-group">
                    <label><i class="fa-solid fa-calendar-xmark text-teal"></i> চেক-আউট</label>
                    <div class="rl-input-with-icon">
                        <input type="text" id="rl_checkout" name="end_date" value="<?= htmlspecialchars($checkout) ?>" readonly class="rl-input" required>
                        <i class="fa-regular fa-calendar-days rl-icon"></i>
                    </div>
                </div>

                <div class="rl-search-btn-wrap">
                    <button type="submit" class="rl-submit-btn">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>পুনরায় খুঁজুন</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- SEARCH RESULT SUMMARY HEADER -->
        <div class="rl-results-header">
            <div class="rl-header-left">
                <h2>
                    সেন্টমার্টিনের উপলব্ধ রিসোর্ট সমূহ
                    <span class="rl-count-badge"><?= $total_resorts ?>টি রিসোর্ট প্রস্তুত</span>
                </h2>
                <div class="rl-summary-pills">
                    <span class="rl-pill"><i class="fa-solid fa-location-pin text-teal"></i> সেন্টমার্টিন দ্বীপ</span>
                    <span class="rl-pill"><i class="fa-regular fa-calendar-check text-teal"></i> <?= date("d M, Y", strtotime($checkin)) ?> থেকে <?= date("d M, Y", strtotime($checkout)) ?></span>
                    <span class="rl-pill night-pill"><i class="fa-solid fa-moon text-teal"></i> <?= $total_nights ?> রাত</span>
                </div>
            </div>
            <div class="rl-header-right">
                <a href="https://wa.me/8801608011776" target="_blank" class="rl-help-btn">
                    <i class="fa-brands fa-whatsapp"></i> সরাসরি সহায়তা
                </a>
            </div>
        </div>

        <!-- RESORT CARDS LIST -->
        <div class="rl-resort-list">
            <?php 
            foreach($resorts_list as $r_id => $item):
                $r = $item['info'];
                $img_file = !empty($r['image']) && file_exists('assets/images/resort/' . $r['image'])
                    ? 'assets/images/resort/' . $r['image']
                    : ($r_id == 2 ? 'assets/images/resort/resort-2.webp' : 'assets/images/beach-bindu/1.jpeg');
                $target_url = "resort-details.php?id={$r_id}&start_date=" . urlencode($checkin) . "&end_date=" . urlencode($checkout);
            ?>
            <div class="rl-card">
                <!-- LEFT MEDIA -->
                <div class="rl-card-media">
                    <img src="<?= $img_file ?>" alt="<?= htmlspecialchars($r['name']) ?>" loading="lazy">
                    
                    <span class="rl-card-tag <?= $r_id == 1 ? 'tag-primary' : 'tag-secondary' ?>">
                        <i class="fa-solid fa-umbrella-beach"></i>
                        <?= $r_id == 1 ? 'বিচফ্রন্ট প্রিমিয়াম কটেজ' : 'জনপ্রিয় দ্বীপ কটেজ' ?>
                    </span>

                    <?php if(!empty($r['discount']) && $r['discount'] > 0): ?>
                        <span class="rl-card-discount">
                            <i class="fa-solid fa-tag"></i> <?= $r['discount'] ?>% বিশেষ ছাড়
                        </span>
                    <?php endif; ?>
                </div>

                <!-- RIGHT BODY -->
                <div class="rl-card-body">
                    <div class="rl-card-top">
                        <div class="rl-title-box">
                            <h3 class="rl-resort-name"><?= htmlspecialchars($r['name']) ?></h3>
                            <div class="rl-resort-location">
                                <i class="fa-solid fa-location-dot text-teal"></i>
                                <span>সেন্টমার্টিন দ্বীপ, কক্সবাজার, বাংলাদেশ</span>
                                <span class="rl-dot">•</span>
                                <span class="rl-rating"><i class="fa-solid fa-star text-warning"></i> <?= $r_id == 1 ? '4.9' : '4.8' ?> (<?= $r_id == 1 ? '১২৪' : '৯৬' ?>+ রিভিউ)</span>
                            </div>
                        </div>

                        <!-- LIVE AVAILABILITY BADGE -->
                        <div class="rl-avail-box <?= $item['available_rooms'] > 0 ? 'is-available' : 'is-booked' ?>">
                            <i class="fa-solid <?= $item['available_rooms'] > 0 ? 'fa-door-open' : 'fa-lock' ?>"></i>
                            <span><?= $item['available_rooms'] > 0 ? $item['available_rooms'] . 'টি রুম খালি আছে' : 'সকল রুম বুকড' ?></span>
                        </div>
                    </div>

                    <p class="rl-desc">
                        <?= !empty($r['description']) ? htmlspecialchars($r['description']) : 'সেন্টমার্টিন দ্বীপে মনোরম পরিবেশে অবকাশ যাপনের জন্য নিরাপদ ও চমৎকার রিসোর্ট।' ?>
                    </p>

                    <!-- KEY AMENITIES / HIGHLIGHTS -->
                    <div class="rl-features">
                        <?php if($r_id == 1): ?>
                            <span class="rl-feature-pill"><i class="fa-solid fa-water text-teal"></i> ১০০% বিচফ্রন্ট ভিউ</span>
                            <span class="rl-feature-pill"><i class="fa-solid fa-bolt text-teal"></i> ২৪/৭ নিরবচ্ছিন্ন বিদ্যুৎ</span>
                            <span class="rl-feature-pill"><i class="fa-solid fa-utensils text-teal"></i> টাটকা সি-ফুড ও রেস্টুরেন্ট</span>
                            <span class="rl-feature-pill"><i class="fa-solid fa-shield-heart text-teal"></i> নিরাপদ ফ্যামিলি জোন</span>
                            <span class="rl-feature-pill"><i class="fa-solid fa-wifi text-teal"></i> হাই-স্পিড ওয়াইফাই</span>
                        <?php else: ?>
                            <span class="rl-feature-pill"><i class="fa-solid fa-mountain-sun text-teal"></i> নিরিবিলি ও ছায়াঘেরা পরিবেশ</span>
                            <span class="rl-feature-pill"><i class="fa-solid fa-solar-panel text-teal"></i> সৌর বিদ্যুৎ ও জেনারেটর ব্যাকআপ</span>
                            <span class="rl-feature-pill"><i class="fa-solid fa-bath text-teal"></i> আধুনিক এটাচড বাথরুম</span>
                            <span class="rl-feature-pill"><i class="fa-solid fa-users text-teal"></i> কাপল ও ফ্যামিলি ফ্রেন্ডলি</span>
                            <span class="rl-feature-pill"><i class="fa-solid fa-faucet text-teal"></i> ২৪/৭ মিঠা পানির সরবরাহ</span>
                        <?php endif; ?>
                    </div>

                    <!-- CARD FOOTER & ACTIONS -->
                    <div class="rl-card-footer">
                        <div class="rl-price-wrap">
                            <span class="rl-price-label">রুম ভাড়া শুরু হচ্ছে মাত্র</span>
                            <div class="rl-price">
                                ৳<?= number_format($item['min_price']) ?>
                                <small>/ রাত (ভ্যাট ও ট্যাক্স অন্তর্ভুক্ত)</small>
                            </div>
                        </div>

                        <div class="rl-action-wrap">
                            <a href="<?= $target_url ?>" class="rl-btn-select">
                                <span>রিসোর্ট নির্বাচন ও রুম দেখুন</span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- EXTRA ASSISTANCE BANNER -->
        <div class="rl-help-banner">
            <div class="rl-hb-left">
                <div class="rl-hb-icon">
                    <i class="fa-solid fa-headset"></i>
                </div>
                <div>
                    <h4>কোন রিসোর্টটি আপনার ভ্রমণের জন্য উপযুক্ত?</h4>
                    <p>সেন্টমার্টিন দ্বীপের ট্রাভেল ও রিসোর্ট গাইডলাইনে যেকোনো প্রয়োজনে কল করুন আমাদের অফিশিয়াল হেল্পলাইনে।</p>
                </div>
            </div>
            <div class="rl-hb-right">
                <a href="tel:01608011776" class="rl-call-btn">
                    <i class="fa-solid fa-phone"></i> 01608-011776
                </a>
            </div>
        </div>

    </div>
</main>

<style>
/* Reset & Theme Styles */
body {
    margin: 0;
    font-family: 'Poppins', 'Hind Siliguri', sans-serif;
    color: #ffffff;
    background-color: #06131f;
    overflow-x: hidden;
}

#bgVideo {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    z-index: -2;
    pointer-events: none;
}

.overlay-dark {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at 50% 10%, rgba(6, 19, 31, 0.78) 0%, rgba(3, 10, 18, 0.94) 100%);
    z-index: -1;
    pointer-events: none;
}

.rl-page-wrap {
    position: relative;
    padding-top: 25px;
    padding-bottom: 70px;
    min-height: 80vh;
}

.rl-container {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 20px;
}

/* Breadcrumb */
.rl-breadcrumb {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13.5px;
    color: #94a3b8;
    margin-bottom: 20px;
}
.rl-breadcrumb a {
    color: #38bdf8;
    text-decoration: none;
    transition: 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.rl-breadcrumb a:hover {
    color: #ffffff;
}
.rl-breadcrumb .separator {
    font-size: 11px;
    color: #64748b;
}

/* Top Search Form Card */
.rl-search-card {
    background: rgba(15, 23, 42, 0.85);
    border: 1px solid rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(16px);
    border-radius: 20px;
    padding: 20px 24px;
    margin-bottom: 30px;
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.4);
}

.rl-search-form {
    display: grid;
    grid-template-columns: 1.5fr 1.2fr 1.2fr 1fr;
    gap: 16px;
    align-items: flex-end;
}

.rl-input-group label {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: #cbd5e1;
    margin-bottom: 8px;
}

.text-teal {
    color: #38bdf8;
}

.rl-input {
    width: 100%;
    background: rgba(255, 255, 255, 0.07);
    border: 1px solid rgba(255, 255, 255, 0.18);
    color: #ffffff;
    font-size: 14px;
    padding: 12px 16px;
    border-radius: 12px;
    outline: none;
    box-sizing: border-box;
    transition: all 0.3s ease;
}

.rl-input:focus {
    border-color: #0284c7;
    background: rgba(255, 255, 255, 0.12);
    box-shadow: 0 0 12px rgba(2, 132, 199, 0.3);
}

.rl-input-with-icon {
    position: relative;
}

.rl-input-with-icon .rl-icon {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
}

.rl-submit-btn {
    width: 100%;
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    border: none;
    color: #ffffff;
    font-size: 15px;
    font-weight: 700;
    padding: 12px 20px;
    border-radius: 12px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    box-shadow: 0 6px 18px rgba(2, 132, 199, 0.4);
    transition: all 0.3s ease;
    height: 48px;
}

.rl-submit-btn:hover {
    background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(2, 132, 199, 0.55);
}

/* Results Header */
.rl-results-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 16px;
}

.rl-results-header h2 {
    font-size: 26px;
    font-weight: 800;
    margin: 0 0 8px;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.rl-count-badge {
    font-size: 13px;
    font-weight: 700;
    background: rgba(56, 189, 248, 0.15);
    border: 1px solid rgba(56, 189, 248, 0.4);
    color: #38bdf8;
    padding: 4px 12px;
    border-radius: 20px;
}

.rl-summary-pills {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.rl-pill {
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    color: #e2e8f0;
    font-size: 13px;
    font-weight: 600;
    padding: 5px 14px;
    border-radius: 20px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.rl-pill.night-pill {
    background: rgba(2, 132, 199, 0.2);
    border-color: rgba(56, 189, 248, 0.4);
    color: #38bdf8;
}

.rl-help-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(37, 211, 102, 0.15);
    border: 1px solid rgba(37, 211, 102, 0.4);
    color: #25d366;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
    padding: 8px 16px;
    border-radius: 12px;
    transition: 0.25s ease;
}

.rl-help-btn:hover {
    background: #25d366;
    color: #ffffff;
}

/* Resort Cards */
.rl-resort-list {
    display: flex;
    flex-direction: column;
    gap: 24px;
    margin-bottom: 40px;
}

.rl-card {
    display: grid;
    grid-template-columns: 380px 1fr;
    background: rgba(15, 23, 42, 0.88);
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.4);
    transition: all 0.35s ease;
}

.rl-card:hover {
    border-color: rgba(56, 189, 248, 0.5);
    box-shadow: 0 20px 50px rgba(2, 132, 199, 0.25);
    transform: translateY(-4px);
}

.rl-card-media {
    position: relative;
    min-height: 260px;
}

.rl-card-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.rl-card-tag {
    position: absolute;
    top: 16px;
    left: 16px;
    padding: 5px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    backdrop-filter: blur(8px);
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.rl-card-tag.tag-primary {
    background: rgba(2, 132, 199, 0.85);
    color: #ffffff;
    border: 1px solid rgba(56, 189, 248, 0.4);
}

.rl-card-tag.tag-secondary {
    background: rgba(15, 23, 42, 0.85);
    color: #38bdf8;
    border: 1px solid rgba(56, 189, 248, 0.4);
}

.rl-card-discount {
    position: absolute;
    bottom: 16px;
    left: 16px;
    background: #16a34a;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    padding: 5px 12px;
    border-radius: 20px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.3);
}

.rl-card-body {
    padding: 26px 30px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.rl-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 12px;
}

.rl-resort-name {
    font-size: 24px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 6px;
}

.rl-resort-location {
    font-size: 13.5px;
    color: #94a3b8;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.rl-dot {
    color: #475569;
}

.rl-rating {
    color: #f1f5f9;
    font-weight: 600;
}

.text-warning {
    color: #fbbf24;
}

/* Availability Box */
.rl-avail-box {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.rl-avail-box.is-available {
    background: rgba(16, 185, 129, 0.15);
    border: 1px solid rgba(16, 185, 129, 0.4);
    color: #34d399;
}

.rl-avail-box.is-booked {
    background: rgba(239, 68, 68, 0.15);
    border: 1px solid rgba(239, 68, 68, 0.4);
    color: #f87171;
}

.rl-desc {
    font-size: 14px;
    color: #cbd5e1;
    line-height: 1.6;
    margin: 0 0 16px;
}

/* Feature Pills */
.rl-features {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 22px;
}

.rl-feature-pill {
    font-size: 12px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #e2e8f0;
    padding: 6px 12px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Card Footer */
.rl-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    padding-top: 18px;
    flex-wrap: wrap;
    gap: 16px;
}

.rl-price-label {
    font-size: 12px;
    color: #94a3b8;
    display: block;
}

.rl-price {
    font-size: 26px;
    font-weight: 800;
    color: #38bdf8;
}

.rl-price small {
    font-size: 12px;
    color: #94a3b8;
    font-weight: 500;
}

.rl-btn-select {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    color: #ffffff;
    font-size: 15px;
    font-weight: 700;
    padding: 12px 26px;
    border-radius: 14px;
    text-decoration: none;
    box-shadow: 0 6px 18px rgba(2, 132, 199, 0.4);
    transition: all 0.3s ease;
}

.rl-btn-select:hover {
    background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%);
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(2, 132, 199, 0.55);
    color: #ffffff;
}

/* Bottom Help Banner */
.rl-help-banner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: linear-gradient(135deg, rgba(2, 132, 199, 0.15) 0%, rgba(15, 23, 42, 0.8) 100%);
    border: 1px solid rgba(56, 189, 248, 0.3);
    border-radius: 20px;
    padding: 24px 30px;
    flex-wrap: wrap;
    gap: 20px;
}

.rl-hb-left {
    display: flex;
    align-items: center;
    gap: 18px;
}

.rl-hb-icon {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: rgba(2, 132, 199, 0.3);
    border: 1px solid rgba(56, 189, 248, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    color: #38bdf8;
    flex-shrink: 0;
}

.rl-hb-left h4 {
    font-size: 18px;
    font-weight: 800;
    margin: 0 0 4px;
    color: #ffffff;
}

.rl-hb-left p {
    font-size: 13.5px;
    color: #cbd5e1;
    margin: 0;
}

.rl-call-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #ffffff;
    color: #0f172a;
    font-size: 15px;
    font-weight: 800;
    padding: 12px 24px;
    border-radius: 12px;
    text-decoration: none;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
    transition: 0.3s ease;
}

.rl-call-btn:hover {
    background: #38bdf8;
    color: #0f172a;
    transform: translateY(-2px);
}

/* Responsive */
@media (max-width: 992px) {
    .rl-search-form {
        grid-template-columns: 1fr 1fr;
    }
    .rl-card {
        grid-template-columns: 1fr;
    }
    .rl-card-media {
        height: 240px;
    }
}

@media (max-width: 600px) {
    .rl-search-form {
        grid-template-columns: 1fr;
    }
    .rl-card-top {
        flex-direction: column;
    }
    .rl-resort-name {
        font-size: 20px;
    }
    .rl-card-footer {
        flex-direction: column;
        align-items: flex-start;
    }
    .rl-btn-select {
        width: 100%;
        justify-content: center;
        box-sizing: border-box;
    }
    .rl-help-banner {
        flex-direction: column;
        align-items: flex-start;
    }
}

/* Flatpickr Dark Theme */
.flatpickr-calendar {
    background: #0f172a !important;
    border: 1px solid rgba(255, 255, 255, 0.15) !important;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6) !important;
    border-radius: 16px !important;
    color: #ffffff !important;
}
.flatpickr-day {
    color: #cbd5e1 !important;
    border-radius: 8px !important;
}
.flatpickr-day.today {
    border-color: #0284c7 !important;
}
.flatpickr-day.selected {
    background: #0284c7 !important;
    border-color: #0284c7 !important;
    color: #ffffff !important;
}
.flatpickr-day:hover {
    background: rgba(2, 132, 199, 0.3) !important;
}
.flatpickr-months .flatpickr-month {
    color: #ffffff !important;
}
.flatpickr-current-month .flatpickr-monthDropdown-months,
.flatpickr-current-month input.cur-year {
    color: #ffffff !important;
    font-weight: 700 !important;
}
span.flatpickr-weekday {
    color: #94a3b8 !important;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    function initDatePickers() {
        if (typeof flatpickr === 'undefined') {
            setTimeout(initDatePickers, 60);
            return;
        }

        const checkinInput = document.getElementById("rl_checkin");
        const checkoutInput = document.getElementById("rl_checkout");

        if (checkinInput && checkoutInput) {
            const initialCheckin = "<?= $checkin ?>";
            const initialCheckout = "<?= $checkout ?>";

            let checkoutPicker = flatpickr(checkoutInput, {
                dateFormat: "Y-m-d",
                altInput: true,
                altFormat: "d M, Y",
                defaultDate: initialCheckout,
                minDate: initialCheckout
            });

            flatpickr(checkinInput, {
                dateFormat: "Y-m-d",
                altInput: true,
                altFormat: "d M, Y",
                defaultDate: initialCheckin,
                minDate: "today",
                onChange: function(selectedDates) {
                    if (selectedDates[0]) {
                        const nextDay = new Date(selectedDates[0]);
                        nextDay.setDate(nextDay.getDate() + 1);
                        checkoutPicker.set('minDate', nextDay);
                        if (checkoutPicker.selectedDates[0] <= selectedDates[0]) {
                            checkoutPicker.setDate(nextDay);
                        }
                    }
                }
            });
        }
    }

    initDatePickers();
});
</script>

</body>
</html>
