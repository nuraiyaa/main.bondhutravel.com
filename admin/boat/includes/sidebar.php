<?php 
$admin_id = $_SESSION['admin_id'] ?? 0;
$isSuperAdmin = in_array($admin_id, [1,2,3]);
$adminName = $_SESSION['admin_name'] ?? 'Admin';
$roleName = $isSuperAdmin ? 'Super Admin' : 'Staff Admin';
?>

<div class="sidebar" id="sidebar">

    <!-- BRAND HEADER -->
    <div class="brand">
        <div class="logo-icon">🚤</div>
        <div class="brand-text text">
            <h3>Bondhu Travel</h3>
            <span>Boat Console</span>
        </div>
    </div>

    <!-- MENU LIST -->
    <ul class="menu">
        <?php if($isSuperAdmin){ ?>
        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
            <a href="dashboard.php">
                <i class="fas fa-chart-pie"></i> 
                <span class="text">Dashboard</span>
            </a>
        </li>
        <?php } ?>

        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'bookings.php') ? 'active' : ''; ?>">
            <a href="bookings.php">
                <i class="fas fa-calendar-check"></i> 
                <span class="text">Bookings</span>
            </a>
        </li>

        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'customers.php') ? 'active' : ''; ?>">
            <a href="customers.php">
                <i class="fas fa-user-friends"></i> 
                <span class="text">Customers</span>
            </a>
        </li>

        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'rooms.php') ? 'active' : ''; ?>">
            <a href="rooms.php">
                <i class="fas fa-door-open"></i> 
                <span class="text">Rooms</span>
            </a>
        </li>

        <li class="<?php echo (basename($_SERVER['PHP_SELF']) == 'settings.php') ? 'active' : ''; ?>">
            <a href="settings.php">
                <i class="fas fa-sliders-h"></i> 
                <span class="text">Settings</span>
            </a>
        </li>

        <li class="logout-item">
            <a href="logout.php">
                <i class="fas fa-power-off"></i> 
                <span class="text">Logout</span>
            </a>
        </li>
    </ul>

    <!-- PROFILE WIDGET -->
    <div class="sidebar-profile text">
        <div class="sidebar-profile-avatar">
            <?php echo strtoupper(substr($adminName, 0, 1)); ?>
        </div>
        <div class="sidebar-profile-info">
            <p><?php echo htmlspecialchars($adminName); ?></p>
            <small><?php echo $roleName; ?></small>
        </div>
    </div>

</div>

<style>
/* ===== PREMIUM SIDEBAR REDESIGN ===== */
.sidebar {
    width: 260px;
    height: 100vh;
    background: linear-gradient(185deg, #090d16 0%, #03050a 100%);
    color: #ffffff;
    padding: 24px 16px;
    position: fixed;
    top: 0;
    left: 0;
    transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    box-shadow: 4px 0 30px rgba(0, 0, 0, 0.4);
    z-index: 100;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-sizing: border-box;
    border-right: 1px solid rgba(255, 255, 255, 0.04);
}

/* Collapsed sidebar mode */
.sidebar.collapsed {
    width: 80px;
    padding: 24px 12px;
}

.sidebar.collapsed ~ .content {
    margin-left: 80px;
    width: calc(100% - 80px);
}

@media(max-width: 991px) {
    .sidebar {
        left: -270px;
    }
    .sidebar.active {
        left: 0;
    }
    .sidebar.collapsed {
        left: -80px;
    }
}

/* BRAND LOGO */
.brand {
    display: flex;
    align-items: center;
    gap: 14px;
    padding-bottom: 24px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    margin-bottom: 24px;
}

.logo-icon {
    font-size: 20px;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(37, 99, 235, 0.35);
    transition: all 0.3s ease;
}

.sidebar:not(.collapsed) .brand:hover .logo-icon {
    transform: rotate(10deg) scale(1.05);
}

.brand-text h3 {
    margin: 0;
    font-size: 15px;
    font-weight: 800;
    letter-spacing: 0.5px;
    color: #ffffff;
}

.brand-text span {
    font-size: 10px;
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* MENU LIST */
.menu {
    list-style: none;
    padding: 0;
    margin: 0;
    flex-grow: 1;
}

.menu li {
    margin: 4px 0;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 16px;
    border-radius: 12px;
    color: #94a3b8;
    text-decoration: none;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 13.5px;
    font-weight: 600;
}

.menu a i {
    font-size: 16px;
    width: 20px;
    text-align: center;
    transition: transform 0.25s ease;
}

/* Hover & Active States */
.menu a:hover {
    background: rgba(255, 255, 255, 0.03);
    color: #ffffff;
}

.menu a:hover i {
    transform: scale(1.1);
}

.menu li.active a {
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    color: #ffffff;
    box-shadow: 0 4px 18px rgba(37, 99, 235, 0.4);
    border: 1px solid rgba(255, 255, 255, 0.08);
}

.logout-item a {
    margin-top: 20px;
}

.logout-item a:hover {
    background: rgba(239, 68, 68, 0.08);
    color: #ef4444;
}

/* SIDEBAR PROFILE WIDGET */
.sidebar-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
    margin-top: 20px;
}

.sidebar-profile-avatar {
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, #1e293b, #0f172a);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-weight: 800;
    font-size: 15px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: var(--shadow-sm);
}

.sidebar.collapsed .sidebar-profile-avatar {
    width: 38px;
    height: 38px;
    margin: 0 auto;
}

.sidebar-profile-info p {
    margin: 0;
    font-size: 13px;
    font-weight: 700;
    color: #ffffff;
    max-width: 140px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sidebar-profile-info small {
    font-size: 10.5px;
    color: #64748b;
    font-weight: 600;
    display: block;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Collapsed Visibility */
.sidebar.collapsed .text {
    display: none;
}

.sidebar.collapsed .sidebar-profile-info {
    display: none;
}

.sidebar.collapsed .brand-text {
    display: none;
}
</style>

<script>
function toggleSidebar(){
    const sidebar = document.getElementById("sidebar");
    if(!sidebar) return;
    
    sidebar.classList.toggle("collapsed");

    // Save collapse state locally
    localStorage.setItem("sidebar", sidebar.classList.contains("collapsed"));
}

// Initialise saved collapse state
document.addEventListener("DOMContentLoaded", function(){
    if(localStorage.getItem("sidebar") === "true"){
        const sidebar = document.getElementById("sidebar");
        if(sidebar) sidebar.classList.add("collapsed");
    }
});
</script>