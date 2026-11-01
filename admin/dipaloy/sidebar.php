<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Mobile Sidebar Backdrop Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="sidebar" id="sidebar">

    <div class="sidebar-top">

        <div class="logo">
            <i class="fa-solid fa-umbrella-beach"></i>
            <span>Dipaloy Resort</span>
        </div>

        <button class="sidebar-close-btn" id="sidebarCloseBtn" type="button" aria-label="Close Sidebar">
            <i class="fa-solid fa-xmark"></i>
        </button>

    </div>

    <ul class="menu">

        <li class="<?php if($current_page == 'dashboard.php') echo 'active'; ?>">
            <a href="dashboard.php">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="<?php if($current_page == 'reports.php') echo 'active'; ?>">
            <a href="reports.php">
                <i class="fa-solid fa-hotel"></i>
                <span>Reports</span>
            </a>
        </li>

        <li class="<?php if($current_page == 'bookings.php') echo 'active'; ?>">
            <a href="bookings.php">
                <i class="fa-solid fa-calendar-check"></i>
                <span>Bookings</span>
            </a>
        </li>

        <li class="<?php if($current_page == 'rooms.php') echo 'active'; ?>">
            <a href="rooms.php">
                <i class="fa-solid fa-bed"></i>
                <span>Manage Rooms</span>
            </a>
        </li>

        <li class="<?php if($current_page == 'coupons.php') echo 'active'; ?>">
            <a href="coupons.php">
                <i class="fa-solid fa-ticket"></i>
                <span>Coupons</span>
            </a>
        </li>

        <li class="<?php if($current_page == 'customers.php') echo 'active'; ?>">
            <a href="customers.php">
                <i class="fa-solid fa-users"></i>
                <span>Customers</span>
            </a>
        </li>

        <li class="<?php if($current_page == 'communication.php' || $current_page == 'smtp_settings.php') echo 'active'; ?>">
            <a href="communication.php">
                <i class="fa-solid fa-paper-plane"></i>
                <span>SMS & Email Setup</span>
            </a>
        </li>

        <li class="<?php if($current_page == 'settings.php') echo 'active'; ?>">
            <a href="settings.php">
                <i class="fa-solid fa-gear"></i>
                <span>Settings</span>
            </a>
        </li>

        <li>
            <a href="logout.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </li>

    </ul>

</div>
