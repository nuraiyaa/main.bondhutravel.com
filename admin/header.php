<?php
if(!isset($_SESSION)){
    session_start();
}

// Robust database configuration loading
$config_path = dirname(__DIR__) . '/config/config.php';
if (file_exists($config_path)) {
    include_once $config_path;
}

// COUNT pending trip bookings
$tripPending = 0;
$packagePending = 0;

if (isset($mysqli)) {
    $tripPendingQuery = $mysqli->query("SELECT COUNT(*) as total FROM trip_bookings WHERE status='Pending'");
    if ($tripPendingQuery) {
        $tripPending = $tripPendingQuery->fetch_assoc()['total'];
    }

    $packagePendingQuery = $mysqli->query("SELECT COUNT(*) as total FROM bookings WHERE status='Pending' OR status=''"); // adjust if necessary, or just standard count
    // Wait, let's see how original is written:
    // $packagePending = $mysqli->query("SELECT COUNT(*) as total FROM bookings");
    // Let's check if there is a status field or if we should keep it exactly as the original count:
    $packagePendingQuery = $mysqli->query("SELECT COUNT(*) as total FROM bookings");
    if ($packagePendingQuery) {
        $packagePending = $packagePendingQuery->fetch_assoc()['total'];
    }
}

// TOTAL
$totalPending = $tripPending + $packagePending;

if(!isset($_SESSION['admin'])){
    if (!headers_sent()) {
        header("Location: login.php");
    } else {
        echo "<script>window.location.href='login.php';</script>";
    }
    exit();
}

$adminEmail = $_SESSION['admin'];
$adminName = explode('@', $adminEmail)[0];
$adminNameCapitalized = ucfirst($adminName);
?>

<!-- GOOGLE FONTS & font-awesome -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<div class="topbar-header">

    <!-- LEFT SECTION -->
    <div class="header-left">
        <div class="menu-btn" title="Toggle Sidebar">
            <i class="fa-solid fa-bars"></i>
        </div>

        <div class="welcome-text">
            <h3>Hello, <span><?php echo htmlspecialchars($adminNameCapitalized); ?> 👋</span></h3>
            <p>Welcome back!</p>
        </div>
    </div>

    <!-- CENTER SEARCH -->
    <div class="header-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" placeholder="Search here..." id="globalSearchInput">
    </div>

    <!-- RIGHT SECTION -->
    <div class="header-right">

        <!-- Notification Bell -->
        <div class="icon-btn-bell" onclick="toggleNotifications(event)" title="Notifications">
            <i class="fa-regular fa-bell"></i>
            <?php if($totalPending > 0): ?>
                <span class="bell-badge"><?php echo $totalPending; ?></span>
            <?php endif; ?>
        </div>

        <!-- Profile Box -->
        <a href="profile.php" class="profile-box-header">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($adminName, 0, 1)); ?>
            </div>
            <div class="profile-meta">
                <p><?php echo htmlspecialchars($adminNameCapitalized); ?></p>
                <small><?php echo htmlspecialchars(($_SESSION['admin_role'] ?? 'staff') == 'superadmin' ? 'Super Admin' : 'Staff Admin'); ?></small>
            </div>
        </a>

    </div>

    <!-- Notification Dropdown -->
    <div class="notification-dropdown" id="notificationDropdown">
        <h4>Notifications</h4>
        
        <?php if($tripPending > 0): ?>
            <a href="trip_booking.php">
                <span class="noti-icon">🧭</span>
                <span class="noti-text"><b><?= $tripPending ?></b> Pending Trip Bookings</span>
            </a>
        <?php endif; ?>

        <?php if($packagePending > 0): ?>
            <a href="package_booking.php">
                <span class="noti-icon">📦</span>
                <span class="noti-text"><b><?= $packagePending ?></b> Pending Package Bookings</span>
            </a>
        <?php endif; ?>

        <?php if($totalPending == 0): ?>
            <p class="empty-noti">No new notifications</p>
        <?php endif; ?>
    </div>

</div>

<style>
/* ===== GLOBAL STYLES OVERRIDE ===== */
:root {
    --primary: #2563eb;
    --primary-hover: #1d4ed8;
    --primary-light: rgba(37, 99, 235, 0.06);
    --success: #10b981;
    --success-light: rgba(16, 185, 129, 0.06);
    --warning: #f59e0b;
    --warning-light: rgba(245, 158, 11, 0.06);
    --danger: #ef4444;
    --danger-light: rgba(239, 68, 68, 0.06);
    --info: #0ea5e9;
    --info-light: rgba(14, 165, 233, 0.06);
    --dark: #0f172a;
    --slate-50: #f8fafc;
    --slate-100: #f1f5f9;
    --slate-200: #e2e8f0;
    --slate-600: #475569;
    --slate-700: #334155;
    --slate-800: #1e293b;
    --shadow-sm: 0 2px 4px rgba(0,0,0,0.02);
    --shadow-md: 0 10px 20px rgba(15, 23, 42, 0.04);
    --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.06), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    --radius-sm: 8px;
    --radius-md: 14px;
    --radius-lg: 18px;
    --radius-xl: 28px;
}

body {
    font-family: 'Plus Jakarta Sans', sans-serif !important;
    background: #f8fafc !important;
    color: var(--slate-800) !important;
}

/* Enforce layout rules across all admin pages */
.main {
    margin-left: 260px !important;
    padding: 30px 40px !important;
    width: calc(100% - 260px) !important;
    box-sizing: border-box !important;
    min-height: calc(100vh - 75px) !important;
    transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1) !important;
}

body.sidebar-collapsed .main {
    margin-left: 80px !important;
    width: calc(100% - 80px) !important;
}

@media (max-width: 991px) {
    .main {
        margin-left: 0 !important;
        width: 100% !important;
        padding: 24px 15px !important;
    }
}

/* ===== PREMIUM TOPBAR REDESIGN ===== */
.topbar-header {
    margin-left: 260px;
    height: 75px;
    padding: 0 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: rgba(255, 255, 255, 0.75);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(226, 232, 240, 0.8);
    position: sticky;
    top: 0;
    z-index: 999;
    transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    box-sizing: border-box;
}

body.sidebar-collapsed .topbar-header {
    margin-left: 80px;
}

@media (max-width: 991px) {
    .topbar-header {
        margin-left: 0;
        padding: 0 20px;
    }
}

/* LEFT SECTION */
.header-left {
    display: flex;
    align-items: center;
    gap: 20px;
}

.menu-btn {
    font-size: 15px;
    cursor: pointer;
    background: #ffffff;
    color: #475569;
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    transition: all 0.2s ease;
    border: 1px solid #e2e8f0;
    box-shadow: var(--shadow-sm);
}

.menu-btn:hover {
    background: var(--primary);
    color: #ffffff;
    border-color: var(--primary);
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
}

.welcome-text h3 {
    margin: 0;
    font-size: 14.5px;
    font-weight: 700;
    color: var(--dark);
    letter-spacing: -0.2px;
}

.welcome-text h3 span {
    color: var(--primary);
}

.welcome-text p {
    margin: 1px 0 0 0;
    font-size: 11.5px;
    color: var(--slate-600);
}

/* SEARCH */
.header-search {
    flex: 1;
    max-width: 380px;
    display: flex;
    align-items: center;
    gap: 10px;
    background: #ffffff;
    padding: 8px 14px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    transition: all 0.25s ease;
    box-shadow: var(--shadow-sm);
}

.header-search i {
    color: #94a3b8;
    font-size: 13px;
}

.header-search input {
    border: none;
    outline: none;
    background: transparent;
    width: 100%;
    font-family: inherit;
    font-size: 13px;
    color: var(--slate-800);
}

.header-search input::placeholder {
    color: #94a3b8;
}

.header-search:focus-within {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12), 0 4px 10px rgba(0,0,0,0.02);
}

@media (max-width: 768px) {
    .header-search {
        display: none;
    }
}

/* RIGHT SECTION */
.header-right {
    display: flex;
    align-items: center;
    gap: 16px;
}

/* Notification Button */
.icon-btn-bell {
    position: relative;
    font-size: 15px;
    cursor: pointer;
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: #ffffff;
    color: #475569;
    transition: all 0.2s ease;
    border: 1px solid #e2e8f0;
    box-shadow: var(--shadow-sm);
}

.icon-btn-bell:hover {
    background: rgba(37, 99, 235, 0.05);
    color: var(--primary);
    border-color: rgba(37, 99, 235, 0.15);
    transform: translateY(-1px);
}

.bell-badge {
    position: absolute;
    top: -3px;
    right: -3px;
    background: #ef4444;
    color: white;
    font-size: 9px;
    font-weight: 800;
    width: 16px;
    height: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    border: 2px solid #ffffff;
    box-shadow: 0 2px 5px rgba(239, 68, 68, 0.2);
}

/* Profile header widget */
.profile-box-header {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 5px 12px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    transition: all 0.2s ease;
    box-shadow: var(--shadow-sm);
    cursor: pointer;
    text-decoration: none;
}

.profile-box-header:hover {
    background: var(--slate-50);
    border-color: #cbd5e1;
    transform: translateY(-1px);
}

.profile-avatar {
    width: 34px;
    height: 34px;
    background: linear-gradient(135deg, var(--primary), #1d4ed8);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-weight: 800;
    font-size: 15px;
    box-shadow: 0 3px 8px rgba(37, 99, 235, 0.25);
}

.profile-meta p {
    margin: 0;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--dark);
    line-height: 1.2;
}

.profile-meta small {
    margin: 2px 0 0 0;
    font-size: 10.5px;
    color: var(--slate-600);
    display: block;
    font-weight: 500;
}

/* Dropdown */
.notification-dropdown {
    position: absolute;
    top: 80px;
    right: 40px;
    width: 280px;
    background: #ffffff;
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-lg);
    border: 1px solid var(--slate-200);
    padding: 18px;
    display: none;
    z-index: 1001;
}

.notification-dropdown h4 {
    margin: 0 0 14px 0;
    font-size: 14px;
    font-weight: 800;
    color: var(--dark);
    border-bottom: 1px solid var(--slate-100);
    padding-bottom: 8px;
}

.notification-dropdown a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    border-radius: 8px;
    text-decoration: none;
    color: var(--slate-800);
    font-size: 13px;
    margin-bottom: 8px;
    background: var(--slate-50);
    border: 1px solid var(--slate-100);
    transition: all 0.2s ease;
}

.notification-dropdown a:hover {
    background: var(--primary-light);
    border-color: rgba(37, 99, 235, 0.15);
    color: var(--primary);
}

.notification-dropdown a:last-child {
    margin-bottom: 0;
}

.notification-dropdown .noti-icon {
    font-size: 16px;
}

.notification-dropdown .empty-noti {
    font-size: 12.5px;
    color: var(--slate-600);
    margin: 10px 0;
    text-align: center;
}
</style>

<script>
// Toggle sidebar collapsed state on body
document.querySelector('.menu-btn')?.addEventListener('click', function(){
    document.body.classList.toggle('sidebar-collapsed');
    
    // Check if on mobile view
    if (window.innerWidth <= 991) {
        document.body.classList.toggle('sidebar-active');
    }
    
    localStorage.setItem("sidebar-collapsed", document.body.classList.contains("sidebar-collapsed"));
});

// Toggle notifications dropdown
function toggleNotifications(event){
    event.stopPropagation();
    const dropdown = document.getElementById('notificationDropdown');
    if (dropdown) {
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }
}

// Close dropdown on outside click
document.addEventListener('click', function(e){
    const dropdown = document.getElementById('notificationDropdown');
    const bellBtn = document.querySelector('.icon-btn-bell');
    
    if(dropdown && bellBtn && !bellBtn.contains(e.target) && !dropdown.contains(e.target)){
        dropdown.style.display = 'none';
    }
});

// Search filter for lists (if input is present)
document.getElementById('globalSearchInput')?.addEventListener('keyup', function() {
    const value = this.value.toLowerCase();
    
    // Look for rows inside any table with ID tripTable or similar tables
    const tableRows = document.querySelectorAll('table tbody tr');
    tableRows.forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(value) ? '' : 'none';
    });
});
</script>