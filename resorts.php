<?php
include 'config/config.php';
require_once __DIR__ . '/config/resort_init.php';
if (function_exists('init_multi_resort_system')) {
    init_multi_resort_system($mysqli ?? ($conn ?? null));
}

if (isset($_GET['start_date']) || isset($_GET['checkin'])) {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    header("Location: resort-list.php" . ($qs ? '?' . $qs : ''));
    exit();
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
<html lang="en">
<?php
$page_title = "Best Resort in Saint Martin | Bondhu Travel";
$page_description = "Discover the best beach resorts in Saint Martin with affordable booking and premium stay experience.";
$page_keywords = "best resort in saint martin, saint martin resort booking, beach bindu resort, dipaloy resort saintmartin";
include 'head.php';
?>

<body>

<?php include 'header.php'; ?>

<!-- VIDEO BACKGROUND -->
<video autoplay muted loop playsinline id="bgVideo">
    <source src="assets/bg-video/resort-bg.mp4" type="video/mp4">
</video>

<div class="overlay-dark"></div>

<div class="resorts-page-wrap">
    
    <!-- TOP PROMO BANNER -->
    <div class="container promo-banner-container">
        <div class="promo-banner">
            <div class="promo-left">
                <span class="promo-sub"><i class="fa-solid fa-water"></i> এই মৌসুমে এক্সক্লুসিভ অফার</span>
                <h2 class="promo-title">সেন্টমার্টিন প্রবাল দ্বীপে</h2>
            </div>

            <div class="promo-right">
                <p class="promo-desc">বিচফ্রন্ট রিসোর্ট বুকিংয়ে পাচ্ছেন সর্বোচ্চ</p>
                <h3 class="promo-offer">৫০% পর্যন্ত ছাড়</h3>
            </div>

            <div class="promo-shine"></div>
        </div>
    </div>

    <!-- MAIN TWO-COLUMN CONTAINER -->
    <div class="container main-container">

        <!-- LEFT CONTENT AREA -->
        <div class="left-content">

            <!-- SEARCH SUMMARY BAR -->
            <div class="search-summary-bar">
                <div class="ss-left">
                    <span class="ss-pill"><i class="fa-solid fa-location-dot"></i> সেন্টমার্টিন দ্বীপ</span>
                    <span class="ss-pill"><i class="fa-solid fa-calendar-days"></i> <?= date("d M, Y", strtotime($checkin)) ?> — <?= date("d M, Y", strtotime($checkout)) ?> (<?= $total_nights ?> রাত)</span>
                </div>
                <div class="ss-right">
                    <span class="ss-count"><i class="fa-solid fa-hotel"></i> <?= $total_resorts ?>টি রিসোর্ট পাওয়া গেছে</span>
                </div>
            </div>

            <!-- SPECIAL OFFERS HEADER -->
            <div class="section-header">
                <div class="title-left">
                    <h3>
                        সেন্টমার্টিন স্পেশাল রিসোর্ট অফার
                        <span class="badge-count"><?= $total_resorts ?>টি রিসোর্ট উপলব্ধ</span>
                    </h3>
                    <p class="section-subtitle">সরাসরি সাগরের মুখোমুখি প্রিমিয়াম কটেজ ও আধুনিক সুযোগ-সুবিধা</p>
                </div>

                <div class="nav-btns">
                    <button type="button" class="nav-btn prev" aria-label="Previous Resort">
                        <i class="fa fa-chevron-left"></i>
                    </button>
                    <button type="button" class="nav-btn next" aria-label="Next Resort">
                        <i class="fa fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <!-- RESORT SWIPER -->
            <div class="swiper resortSwiper">
                <div class="swiper-wrapper">
                    <?php 
                    foreach($resorts_list as $r_id => $r_item):
                        $row = $r_item['info'];
                        $img_file = !empty($row['image']) && file_exists('assets/images/resort/' . $row['image'])
                            ? 'assets/images/resort/' . $row['image']
                            : ($r_id == 2 ? 'assets/images/resort/resort-2.webp' : 'assets/images/beach-bindu/1.jpeg');
                        $target_url = "resort-details.php?id={$r_id}&start_date=" . urlencode($checkin) . "&end_date=" . urlencode($checkout);
                    ?>
                    <div class="swiper-slide">
                        <a href="<?= $target_url ?>" class="resort-card-link">
                            <div class="resort-card">
                                <img src="<?= $img_file ?>" alt="<?= htmlspecialchars($row['name']) ?>" loading="lazy" decoding="async">
                                
                                <?php if(!empty($row['discount']) && $row['discount'] > 0): ?>
                                    <span class="discount-badge"><?= $row['discount'] ?>% ছাড়</span>
                                <?php endif; ?>

                                <span class="avail-float-badge <?= $r_item['available_rooms'] > 0 ? 'in-stock' : 'sold-out' ?>">
                                    <i class="fa-solid fa-bed"></i> 
                                    <?= $r_item['available_rooms'] > 0 ? $r_item['available_rooms'] . 'টি রুম খালি' : 'সব রুম বুকড' ?>
                                </span>

                                <div class="resort-card-scrim"></div>

                                <div class="resort-card-info">
                                    <h4 class="center-name"><?= htmlspecialchars($row['name']) ?></h4>
                                    
                                    <div class="resort-card-bottom">
                                        <div class="location-pill">
                                            <i class="fa-solid fa-location-dot"></i>
                                            <span>Saint Martin</span>
                                        </div>
                                        <div class="price-start-pill">
                                            <span>৳<?= number_format($r_item['min_price']) ?> / রাত</span>
                                        </div>
                                        <span class="view-btn-pill">বিস্তারিত ও রুম <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- DETAILED RESORT SHOWCASE CARDS -->
            <div class="resorts-showcase-grid">
                <?php foreach($resorts_list as $r_id => $r_item): 
                    $row = $r_item['info'];
                    $img_file = !empty($row['image']) && file_exists('assets/images/resort/' . $row['image'])
                        ? 'assets/images/resort/' . $row['image']
                        : ($r_id == 2 ? 'assets/images/resort/resort-2.webp' : 'assets/images/beach-bindu/1.jpeg');
                    $target_url = "resort-details.php?id={$r_id}&start_date=" . urlencode($checkin) . "&end_date=" . urlencode($checkout);
                ?>
                <div class="resort-detailed-card">
                    <div class="rd-media">
                        <img src="<?= $img_file ?>" alt="<?= htmlspecialchars($row['name']) ?>" loading="lazy">
                        <span class="rd-tag"><?= $r_id == 1 ? 'বিচফ্রন্ট ইকো রিসোর্ট' : 'জনপ্রিয় আধুনিক রিসোর্ট' ?></span>
                        <?php if(!empty($row['discount']) && $row['discount'] > 0): ?>
                            <span class="rd-discount"><?= $row['discount'] ?>% ছাড়</span>
                        <?php endif; ?>
                    </div>
                    <div class="rd-body">
                        <div class="rd-header">
                            <div>
                                <h4 class="rd-title"><?= htmlspecialchars($row['name']) ?></h4>
                                <div class="rd-loc">
                                    <i class="fa-solid fa-location-dot"></i> সেন্টমার্টিন দ্বীপ, বাংলাদেশ
                                </div>
                            </div>
                            <div class="rd-avail-box <?= $r_item['available_rooms'] > 0 ? 'avail-yes' : 'avail-no' ?>">
                                <i class="fa-solid fa-door-open"></i>
                                <span><?= $r_item['available_rooms'] > 0 ? $r_item['available_rooms'] . 'টি রুম খালি' : 'রুম খালি নেই' ?></span>
                            </div>
                        </div>

                        <p class="rd-desc">
                            <?= !empty($row['description']) ? htmlspecialchars($row['description']) : 'সেন্টমার্টিন দ্বীপে মনোরম পরিবেশে অবকাশ যাপনের জন্য সেরা রিসোর্ট।' ?>
                        </p>

                        <div class="rd-features">
                            <?php if($r_id == 1): ?>
                                <span><i class="fa-solid fa-umbrella-beach text-teal"></i> ১০০% বিচ ভিউ</span>
                                <span><i class="fa-solid fa-bolt text-teal"></i> ২৪/৭ বিদ্যুৎ</span>
                                <span><i class="fa-solid fa-utensils text-teal"></i> সি-ফুড ক্যাফে</span>
                                <span><i class="fa-solid fa-shield-halved text-teal"></i> ফ্যামিলি সেফ</span>
                            <?php else: ?>
                                <span><i class="fa-solid fa-mountain-sun text-teal"></i> নিরিবিলি পরিবেশ</span>
                                <span><i class="fa-solid fa-solar-panel text-teal"></i> সৌর বিদ্যুৎ ও জেনারেটর</span>
                                <span><i class="fa-solid fa-bath text-teal"></i> এটাচড বাথরুম</span>
                                <span><i class="fa-solid fa-users text-teal"></i> কাপল ও ফ্যামিলি ফ্রেন্ডলি</span>
                            <?php endif; ?>
                        </div>

                        <div class="rd-footer">
                            <div class="rd-price-wrap">
                                <span class="rd-price-sub">শুরু হচ্ছে মাত্র</span>
                                <div class="rd-price">৳<?= number_format($r_item['min_price']) ?> <small>/ রাত</small></div>
                            </div>
                            <a href="<?= $target_url ?>" class="rd-book-btn">
                                <span>রুম নির্বাচন করুন</span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- FEATURED DESTINATION: SAINT MARTIN ISLAND -->
            <div class="saintmartin-showcase-section">
                <div class="section-header">
                    <div class="title-left">
                        <h3>
                            একমাত্র গন্তব্য • <span>Saint Martin Island</span>
                        </h3>
                        <p class="section-subtitle">নারিকেল জিঞ্জিরা — বাংলাদেশের একমাত্র প্রবাল দ্বীপের অপূর্ব সৌন্দর্য</p>
                    </div>
                    <a href="resort-list.php" class="view-all-link">
                        <span>সব রিসোর্ট দেখুন</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>

                <div class="dest-single-card">
                    <div class="dest-card-media">
                        <img src="assets/images/destination/saintmartin.jpg" alt="Saint Martin Island" loading="lazy">
                        <div class="dest-card-gradient"></div>
                        <div class="dest-card-badge">
                            <i class="fa-solid fa-compass"></i> অফিশিয়াল গন্তব্য
                        </div>
                    </div>
                    
                    <div class="dest-card-content">
                        <h4>সেন্টমার্টিন দ্বীপ (Saint Martin Island)</h4>
                        <p>
                            স্বচ্ছ নীল জলরাশি, জীবন্ত প্রবাল প্রাচীর, নারিকেল কুঞ্জের ছায়া ও অবিস্মরণীয় সূর্যাস্ত। বন্ধু ট্রাভেলের সাথে সেন্টমার্টিনের সেরা বিচফ্রন্ট রিসোর্টে কাটুক আপনার ছুটির সেরা মুহূর্ত।
                        </p>
                        
                        <div class="dest-highlights">
                            <div class="dest-highlight-item">
                                <i class="fa-solid fa-umbrella-beach"></i>
                                <span>১০০% বিচফ্রন্ট ভিউ</span>
                            </div>
                            <div class="dest-highlight-item">
                                <i class="fa-solid fa-bolt"></i>
                                <span>২৪/৭ নিরবচ্ছিন্ন বিদ্যুৎ</span>
                            </div>
                            <div class="dest-highlight-item">
                                <i class="fa-solid fa-utensils"></i>
                                <span>টাটকা সামুদ্রিক সি-ফুড</span>
                            </div>
                            <div class="dest-highlight-item">
                                <i class="fa-solid fa-shield-halved"></i>
                                <span>নিরাপদ ফ্যামিলি পরিবেশ</span>
                            </div>
                        </div>

                        <a href="resort-list.php" class="dest-cta-btn">
                            <span>সেন্টমার্টিন রিসোর্ট সমূহ দেখুন</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- PROMO BANNER GRID -->
            <div class="promo-grid-section">
                <div class="promo-grid">
                    <div class="promo-card">
                        <img src="assets/images/resort/banner-1.png" alt="Easy Booking Solution" loading="lazy" decoding="async">
                        <div class="promo-overlay">
                            <h3>EASY BOOKING SOLUTION</h3>
                            <p>সহজে ও নিরাপদে সরাসরি রিসোর্ট কনফার্ম করুন</p>
                        </div>
                    </div>

                    <div class="promo-card">
                        <img src="assets/images/resort/banner-2.png" alt="Choose Your Own Room" loading="lazy" decoding="async">
                        <div class="promo-overlay">
                            <h3>CHOOSE YOUR OWN ROOM</h3>
                            <p>পছন্দের ওশান ভিউ কটেজ বা ফ্যামিলি স্যুট বেছে নিন</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- RIGHT SIDE: BOOKING SEARCH FORM -->
        <div class="right-form">
            <div class="modern-form">
                
                <div class="form-header">
                    <div class="form-icon">
                        <i class="fa-solid fa-hotel"></i>
                    </div>
                    <div>
                        <h3>রিসোর্ট অনুসন্ধান ও বুকিং</h3>
                        <p>সেন্টমার্টিনের সেরা অফারে রুম বেছে নিন</p>
                    </div>
                </div>

                <form action="resort-list.php" method="GET">

                    <!-- DESTINATION: SAINT MARTIN -->
                    <div class="field">
                        <label for="destinationSelect"><i class="fa-solid fa-location-dot"></i> গন্তব্য (Destination)</label>
                        <div class="input-box select-wrapper">
                            <select name="destination" id="destinationSelect" class="form-select">
                                <option value="Saint Martin" selected>Saint Martin</option>
                            </select>
                            <i class="fa-solid fa-chevron-down"></i>
                        </div>
                    </div>

                    <!-- RESORT SELECTION -->
                    <div class="field">
                        <label for="resortSelect"><i class="fa-solid fa-hotel"></i> রিসোর্ট নির্বাচন করুন</label>
                        <div class="input-box select-wrapper">
                            <select name="resort_id" id="resortSelect" class="form-select">
                                <option value="0" <?= $selected_resort_id === 0 ? 'selected' : '' ?>>সকল রিসোর্ট (All Resorts)</option>
                                <option value="1" <?= $selected_resort_id === 1 ? 'selected' : '' ?>>Beach Bindu Eco Resort</option>
                                <option value="2" <?= $selected_resort_id === 2 ? 'selected' : '' ?>>Dipaloy Resort Saintmartin</option>
                            </select>
                            <i class="fa-solid fa-chevron-down"></i>
                        </div>
                    </div>

                    <!-- CHECK-IN DATE -->
                    <div class="field">
                        <label for="checkin"><i class="fa-solid fa-calendar-check"></i> চেক-ইন তারিখ (Check-in)</label>
                        <div class="input-box">
                            <input type="text" id="checkin" name="start_date" value="<?= htmlspecialchars($checkin) ?>" readonly placeholder="তারিখ সিলেক্ট করুন">
                            <i class="fa-regular fa-calendar-days"></i>
                        </div>
                    </div>

                    <!-- CHECK-OUT DATE -->
                    <div class="field">
                        <label for="checkout"><i class="fa-solid fa-calendar-xmark"></i> চেক-আউট তারিখ (Check-out)</label>
                        <div class="input-box">
                            <input type="text" id="checkout" name="end_date" value="<?= htmlspecialchars($checkout) ?>" readonly placeholder="তারিখ সিলেক্ট করুন">
                            <i class="fa-regular fa-calendar-days"></i>
                        </div>
                    </div>

                    <button type="submit" class="search-btn">
                        <span>রিসোর্ট অনুসন্ধান করুন</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>

                </form>

                <div class="form-support-pill">
                    <i class="fa-solid fa-headset"></i>
                    <span>সরাসরি বুকিং ও সহযোগিতায়: <strong>01608-011776</strong></span>
                </div>

            </div>
        </div>

    </div>

</div>

<!-- STYLES -->
<style>
/* Base Reset & Fonts */
body {
    margin: 0;
    font-family: 'Poppins', 'Hind Siliguri', sans-serif;
    color: #ffffff;
    overflow-x: hidden;
    background-color: #06131f;
}

/* Background Video & Scrim */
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
    background: radial-gradient(circle at 50% 10%, rgba(6, 19, 31, 0.75) 0%, rgba(3, 10, 18, 0.92) 100%);
    z-index: -1;
    pointer-events: none;
}

.resorts-page-wrap {
    position: relative;
    padding-top: 25px;
    padding-bottom: 70px;
}

/* Promo Banner */
.promo-banner-container {
    max-width: 1320px;
    margin: 0 auto 30px;
    padding: 0 20px;
}

.promo-banner {
    position: relative;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px 36px;
    border-radius: 24px;
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 60%, #075985 100%);
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35);
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.promo-sub {
    font-size: 14px;
    font-weight: 700;
    color: #e0f2fe;
    letter-spacing: 0.5px;
    display: inline-block;
    margin-bottom: 4px;
}

.promo-title {
    font-size: 36px;
    font-weight: 800;
    line-height: 1.2;
    margin: 0;
    color: #ffffff;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
}

.promo-right {
    background: rgba(255, 255, 255, 0.95);
    padding: 16px 28px;
    border-radius: 18px;
    text-align: right;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
    color: #0f172a;
    flex-shrink: 0;
}

.promo-desc {
    font-size: 13.5px;
    color: #475569;
    margin: 0 0 4px;
    font-weight: 600;
}

.promo-offer {
    font-size: 28px;
    font-weight: 800;
    color: #ea580c;
    margin: 0;
    letter-spacing: -0.5px;
}

.promo-shine {
    position: absolute;
    top: 0;
    left: -75%;
    width: 50%;
    height: 100%;
    background: linear-gradient(120deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    transform: skewX(-25deg);
    animation: promoShine 5s infinite;
}

@keyframes promoShine {
    0%, 70% { left: -75%; }
    100% { left: 125%; }
}

/* Two-Column Main Container */
.main-container {
    display: flex;
    align-items: flex-start;
    gap: 36px;
    max-width: 1320px;
    margin: 0 auto;
    padding: 0 20px;
    box-sizing: border-box;
}

.left-content {
    flex: 1;
    min-width: 0;
    width: 100%;
}

.right-form {
    width: 390px;
    max-width: 100%;
    position: sticky;
    top: 90px;
    flex-shrink: 0;
}

/* Section Header */
.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.title-left h3 {
    font-size: 24px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 6px;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.title-left h3 span {
    color: #38bdf8;
}

.badge-count {
    font-size: 12px;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 30px;
    background: rgba(56, 189, 248, 0.2);
    border: 1px solid rgba(56, 189, 248, 0.4);
    color: #38bdf8;
}

.section-subtitle {
    font-size: 14px;
    color: #94a3b8;
    margin: 0;
}

.nav-btns {
    display: flex;
    gap: 10px;
}

.nav-btn {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.nav-btn:hover {
    background: #0284c7;
    border-color: #38bdf8;
    color: #ffffff;
    transform: scale(1.08);
}

.nav-btn:active {
    transform: scale(0.95);
}

.view-all-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #38bdf8;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s ease;
}

.view-all-link:hover {
    color: #ffffff;
    transform: translateX(3px);
}

/* Resort Swiper */
.resortSwiper {
    padding: 10px 0 35px;
    width: 100%;
}

.resort-card-link {
    text-decoration: none;
    color: inherit;
    display: block;
}

.resort-card {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    height: 250px;
    background: #0f172a;
    border: 1px solid rgba(255, 255, 255, 0.14);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.4);
    transition: all 0.4s cubic-bezier(0.2, 0.8, 0.2, 1);
}

.resort-card:hover {
    transform: translateY(-6px);
    border-color: #38bdf8;
    box-shadow: 0 18px 45px rgba(2, 132, 199, 0.35);
}

.resort-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.7s cubic-bezier(0.2, 0.8, 0.2, 1);
}

.resort-card:hover img {
    transform: scale(1.08);
}

.resort-card-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(6, 19, 31, 0.1) 0%, rgba(6, 19, 31, 0.5) 50%, rgba(6, 19, 31, 0.95) 100%);
    pointer-events: none;
}

.discount-badge {
    position: absolute;
    top: 14px;
    left: 14px;
    z-index: 2;
    padding: 5px 12px;
    border-radius: 30px;
    background: #16a34a;
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 700;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
}

.resort-card-info {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 18px;
    z-index: 2;
}

.center-name {
    font-size: 18px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 10px;
    text-shadow: 0 2px 8px rgba(0, 0, 0, 0.8);
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.resort-card-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.location-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #cbd5e1;
    font-size: 12.5px;
    font-weight: 600;
}

.location-pill i {
    color: #38bdf8;
}

.view-btn-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 20px;
    background: rgba(2, 132, 199, 0.8);
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 700;
    transition: background 0.3s ease;
}

.resort-card:hover .view-btn-pill {
    background: #0284c7;
}

/* Floating Availability & Price Pills in Swiper */
.avail-float-badge {
    position: absolute;
    top: 14px;
    right: 14px;
    z-index: 2;
    padding: 5px 12px;
    border-radius: 30px;
    font-size: 11.5px;
    font-weight: 700;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.avail-float-badge.in-stock {
    background: #0284c7;
    color: #ffffff;
}
.avail-float-badge.sold-out {
    background: #ef4444;
    color: #ffffff;
}
.price-start-pill {
    font-size: 12px;
    font-weight: 700;
    color: #38bdf8;
    background: rgba(15, 23, 42, 0.7);
    padding: 3px 10px;
    border-radius: 12px;
    border: 1px solid rgba(56, 189, 248, 0.3);
}

/* Search Summary Bar */
.search-summary-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding: 12px 20px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 16px;
    margin-bottom: 24px;
    backdrop-filter: blur(10px);
}
.ss-left {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.ss-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(2, 132, 199, 0.2);
    border: 1px solid rgba(56, 189, 248, 0.3);
    color: #e0f2fe;
    font-size: 13px;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 20px;
}
.ss-pill i {
    color: #38bdf8;
}
.ss-count {
    font-size: 13px;
    font-weight: 700;
    color: #10b981;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Detailed Resort Showcase Grid */
.resorts-showcase-grid {
    display: flex;
    flex-direction: column;
    gap: 24px;
    margin-top: 10px;
    margin-bottom: 35px;
}
.resort-detailed-card {
    display: grid;
    grid-template-columns: 320px 1fr;
    background: rgba(15, 23, 42, 0.85);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35);
    transition: all 0.35s ease;
}
.resort-detailed-card:hover {
    border-color: rgba(56, 189, 248, 0.5);
    transform: translateY(-4px);
    box-shadow: 0 20px 50px rgba(2, 132, 199, 0.25);
}
.rd-media {
    position: relative;
    min-height: 220px;
}
.rd-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.rd-tag {
    position: absolute;
    top: 14px;
    left: 14px;
    background: rgba(15, 23, 42, 0.85);
    border: 1px solid rgba(56, 189, 248, 0.4);
    color: #38bdf8;
    font-size: 11.5px;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 20px;
    backdrop-filter: blur(8px);
}
.rd-discount {
    position: absolute;
    bottom: 14px;
    left: 14px;
    background: #16a34a;
    color: #ffffff;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 20px;
}
.rd-body {
    padding: 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.rd-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 12px;
}
.rd-title {
    font-size: 22px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 6px;
}
.rd-loc {
    font-size: 13px;
    color: #94a3b8;
    display: flex;
    align-items: center;
    gap: 6px;
}
.rd-loc i {
    color: #38bdf8;
}
.rd-avail-box {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 700;
    white-space: nowrap;
}
.rd-avail-box.avail-yes {
    background: rgba(16, 185, 129, 0.15);
    border: 1px solid rgba(16, 185, 129, 0.4);
    color: #34d399;
}
.rd-avail-box.avail-no {
    background: rgba(239, 68, 68, 0.15);
    border: 1px solid rgba(239, 68, 68, 0.4);
    color: #f87171;
}
.rd-desc {
    font-size: 14px;
    color: #cbd5e1;
    line-height: 1.6;
    margin: 0 0 16px;
}
.rd-features {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 20px;
}
.rd-features span {
    font-size: 12px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    color: #e2e8f0;
    padding: 5px 12px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.rd-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    padding-top: 16px;
}
.rd-price-wrap {
    display: flex;
    flex-direction: column;
}
.rd-price-sub {
    font-size: 11.5px;
    color: #94a3b8;
}
.rd-price {
    font-size: 24px;
    font-weight: 800;
    color: #38bdf8;
}
.rd-price small {
    font-size: 12px;
    color: #94a3b8;
    font-weight: 500;
}
.rd-book-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    color: #ffffff;
    padding: 10px 22px;
    border-radius: 14px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 6px 18px rgba(2, 132, 199, 0.35);
    transition: all 0.3s ease;
}
.rd-book-btn:hover {
    background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%);
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(2, 132, 199, 0.45);
    color: #ffffff;
}

@media (max-width: 900px) {
    .resort-detailed-card {
        grid-template-columns: 1fr;
    }
    .rd-media {
        height: 220px;
    }
}

/* Featured Destination: Saint Martin Card */
.saintmartin-dest-section {
    margin-top: 15px;
    margin-bottom: 35px;
}

.dest-single-card {
    display: grid;
    grid-template-columns: 1fr 1.25fr;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 24px;
    overflow: hidden;
    backdrop-filter: blur(16px);
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.3);
    transition: all 0.35s ease;
}

.dest-single-card:hover {
    border-color: rgba(56, 189, 248, 0.4);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
}

.dest-card-media {
    position: relative;
    min-height: 240px;
    background: #0f172a;
}

.dest-card-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.dest-card-gradient {
    position: absolute;
    inset: 0;
    background: linear-gradient(to right, transparent 50%, rgba(15, 23, 42, 0.8) 100%);
}

.dest-card-badge {
    position: absolute;
    top: 14px;
    left: 14px;
    padding: 6px 14px;
    border-radius: 30px;
    background: rgba(15, 23, 42, 0.8);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: #38bdf8;
    font-size: 12px;
    font-weight: 700;
}

.dest-card-content {
    padding: 28px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.dest-card-content h4 {
    font-size: 22px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 10px;
}

.dest-card-content p {
    font-size: 14px;
    color: #94a3b8;
    line-height: 1.65;
    margin: 0 0 18px;
}

.dest-highlights {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px 14px;
    margin-bottom: 22px;
}

.dest-highlight-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #cbd5e1;
    font-size: 13px;
    font-weight: 600;
}

.dest-highlight-item i {
    color: #38bdf8;
    font-size: 14px;
}

.dest-cta-btn {
    align-self: flex-start;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 10px 24px;
    border-radius: 50px;
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    color: #ffffff;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 4px 15px rgba(2, 132, 199, 0.35);
    transition: all 0.3s ease;
}

.dest-cta-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(2, 132, 199, 0.5);
    background: linear-gradient(135deg, #00c6ff 0%, #0284c7 100%);
}

/* Promo Grid Banners */
.promo-grid-section {
    margin-top: 25px;
}

.promo-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.promo-card {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    height: 150px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
}

.promo-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.promo-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(6, 19, 31, 0.3) 0%, rgba(6, 19, 31, 0.85) 100%);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 18px;
}

.promo-overlay h3 {
    font-size: 16px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 4px;
    letter-spacing: 0.5px;
}

.promo-overlay p {
    font-size: 12.5px;
    color: #94a3b8;
    margin: 0;
}

/* Modern Right Form */
.modern-form {
    padding: 28px;
    border-radius: 24px;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.15);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
    box-sizing: border-box;
}

.form-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.form-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #0284c7, #0369a1);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 20px;
    flex-shrink: 0;
    box-shadow: 0 4px 15px rgba(2, 132, 199, 0.4);
}

.form-header h3 {
    font-size: 19px;
    font-weight: 800;
    color: #ffffff;
    margin: 0 0 4px;
}

.form-header p {
    font-size: 12.5px;
    color: #94a3b8;
    margin: 0;
}

.field {
    margin-bottom: 18px;
}

.field label {
    font-size: 13px;
    font-weight: 700;
    color: #cbd5e1;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.field label i {
    color: #38bdf8;
    font-size: 12px;
}

/* Destination Selected Box (Sole Destination: Saint Martin) */
.dest-selected-box {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 14px;
    background: rgba(2, 132, 199, 0.15);
    border: 1.5px solid #0284c7;
    box-sizing: border-box;
}

.dest-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #0284c7;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 16px;
    flex-shrink: 0;
}

.dest-info {
    flex: 1;
    display: flex;
    flex-direction: column;
    line-height: 1.25;
}

.dest-title {
    font-size: 15px;
    font-weight: 800;
    color: #ffffff;
    font-family: 'Poppins', sans-serif;
}

.dest-tag {
    font-size: 11px;
    color: #7dd3fc;
    font-weight: 600;
}

.dest-check {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #10b981;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    flex-shrink: 0;
}

/* Input Boxes */
.input-box {
    position: relative;
    width: 100%;
    box-sizing: border-box;
}

.input-box input,
.form-select {
    width: 100%;
    box-sizing: border-box;
    height: 50px;
    border: 1px solid rgba(255, 255, 255, 0.15);
    outline: none;
    border-radius: 14px;
    padding: 0 42px 0 16px;
    background: rgba(255, 255, 255, 0.08);
    color: #ffffff;
    font-size: 14.5px;
    font-family: inherit;
    transition: all 0.3s ease;
}

.input-box input:hover,
.form-select:hover {
    background: rgba(255, 255, 255, 0.12);
    border-color: rgba(255, 255, 255, 0.25);
}

.input-box input:focus,
.form-select:focus {
    background: rgba(255, 255, 255, 0.15);
    border-color: #0284c7;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.3);
}

.input-box i {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 15px;
    color: #94a3b8;
    pointer-events: none;
}

.select-wrapper select {
    appearance: none;
    -webkit-appearance: none;
    cursor: pointer;
}

.select-wrapper select option {
    background: #0f172a;
    color: #ffffff;
    padding: 8px;
}

/* Search Submit Button */
.search-btn {
    width: 100%;
    height: 52px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%);
    color: #ffffff;
    font-size: 15.5px;
    font-weight: 700;
    font-family: inherit;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    box-shadow: 0 8px 24px rgba(0, 198, 255, 0.35);
    transition: all 0.35s ease;
    margin-top: 10px;
}

.search-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(0, 198, 255, 0.55);
    background: linear-gradient(135deg, #38bdf8 0%, #0284c7 100%);
}

.search-btn:active {
    transform: translateY(0);
}

.search-btn i {
    transition: transform 0.25s ease;
}

.search-btn:hover i {
    transform: translateX(4px);
}

.form-support-pill {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    font-size: 13px;
    color: #94a3b8;
}

.form-support-pill i {
    color: #00c6ff;
}

.form-support-pill strong {
    color: #e2e8f0;
    font-family: 'Poppins', sans-serif;
}

/* Flatpickr Styling Overrides for Dark/Glass theme */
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

/* ==========================================================================
   RESPONSIVE BREAKPOINTS
   ========================================================================== */

/* Tablet & Smaller Desktops */
@media (max-width: 1024px) {
    .main-container {
        flex-direction: column;
        gap: 30px;
    }

    .right-form {
        width: 100%;
        position: static;
        order: 1; /* Form comes first on tablet/mobile so search is immediate */
        margin-bottom: 10px;
    }

    .left-content {
        order: 2;
    }

    .dest-single-card {
        grid-template-columns: 1fr;
    }

    .dest-card-media {
        min-height: 220px;
    }
}

/* Mobile Devices */
@media (max-width: 768px) {
    .resorts-page-wrap {
        padding-top: 15px;
        padding-bottom: 50px;
    }

    .promo-banner-container,
    .main-container {
        padding: 0 14px;
    }

    .promo-banner {
        flex-direction: column;
        text-align: center;
        gap: 16px;
        padding: 20px 18px;
    }

    .promo-title {
        font-size: 26px;
    }

    .promo-right {
        width: 100%;
        text-align: center;
        box-sizing: border-box;
        padding: 14px 18px;
    }

    .promo-offer {
        font-size: 24px;
    }

    .modern-form {
        padding: 20px 16px;
        border-radius: 20px;
    }

    .form-header h3 {
        font-size: 17px;
    }

    .title-left h3 {
        font-size: 20px;
    }

    .dest-card-content {
        padding: 20px 16px;
    }

    .dest-card-content h4 {
        font-size: 19px;
    }

    .dest-highlights {
        grid-template-columns: 1fr;
        gap: 8px;
    }

    .promo-grid {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .resort-card {
        height: 230px;
    }
}

@media (max-width: 480px) {
    .promo-title {
        font-size: 23px;
    }

    .resort-card {
        height: 215px;
    }

    .center-name {
        font-size: 16px;
    }
}
</style>

<?php include 'footer.php'; ?>

<!-- SCRIPTS -->
<script>
document.addEventListener("DOMContentLoaded", function() {

    // Swiper Initializer
    function initResortSwiper() {
        if (typeof Swiper === 'undefined') {
            setTimeout(initResortSwiper, 60);
            return;
        }

        new Swiper(".resortSwiper", {
            slidesPerView: 1.15,
            spaceBetween: 14,
            loop: true,
            grabCursor: true,
            autoplay: {
                delay: 3500,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            },
            navigation: {
                nextEl: ".nav-btn.next",
                prevEl: ".nav-btn.prev"
            },
            breakpoints: {
                540: {
                    slidesPerView: 1.6,
                    spaceBetween: 16
                },
                768: {
                    slidesPerView: 2.2,
                    spaceBetween: 18
                },
                1024: {
                    slidesPerView: 2.8,
                    spaceBetween: 20
                }
            }
        });
    }

    initResortSwiper();

    // Flatpickr Initializer
    function initDatePickers() {
        if (typeof flatpickr === 'undefined') {
            setTimeout(initDatePickers, 60);
            return;
        }

        const checkinInput = document.getElementById("checkin");
        const checkoutInput = document.getElementById("checkout");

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
