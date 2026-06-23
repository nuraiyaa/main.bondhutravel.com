<?php
$pendingCount = 0;
$adminName = $_SESSION['admin_name'] ?? '';

if(isset($conn)){
    // Fetch pending count
    $res = $conn->query("SELECT COUNT(*) as total FROM boat_bookings WHERE status='Pending'");
    $pendingCount = $res->fetch_assoc()['total'] ?? 0;

    // Resolve admin name if not in session
    if(empty($adminName) && isset($_SESSION['admin'])){
        $email = $conn->real_escape_string($_SESSION['admin']);
        $adminRes = $conn->query("SELECT name FROM admin WHERE email='$email'");
        if($adminRes && $adminRes->num_rows > 0){
            $adminRow = $adminRes->fetch_assoc();
            $_SESSION['admin_name'] = !empty($adminRow['name']) ? $adminRow['name'] : $_SESSION['admin'];
            $adminName = $_SESSION['admin_name'];
        } else {
            $_SESSION['admin_name'] = $_SESSION['admin'];
            $adminName = $_SESSION['admin'];
        }
    }
}
?>

<div class="topbar">

    <!-- LEFT SECTION -->
    <div class="left-section">
        <div class="menu-toggle" onclick="toggleSidebar()" title="Toggle Sidebar">
            <i class="fas fa-bars"></i>
        </div>

        <div class="welcome-text">
            <h3>Welcome Back 👋</h3>
            <span class="admin-display-name"><?php echo htmlspecialchars($adminName); ?></span>
        </div>
    </div>

    <!-- RIGHT SECTION -->
    <div class="right-section">

        <!-- Search Box -->
        <div class="header-search-box">
            <i class="fas fa-search"></i>
            <input type="text" placeholder="Search reservations..." id="headerSearchInput">
        </div>

        <!-- Notification Bell -->
        <a href="bookings.php?status=Pending" class="icon-btn-bell" title="Pending Bookings">
            <i class="fas fa-bell"></i>
            <?php if($pendingCount > 0){ ?>
                <span class="bell-badge"><?php echo $pendingCount; ?></span>
            <?php } ?>
        </a>

        <!-- Profile Box -->
        <div class="profile-box-header">
            <div class="profile-avatar">
                <?php 
                $first_letter = !empty($adminName) ? strtoupper(substr($adminName, 0, 1)) : 'A';
                echo $first_letter;
                ?>
            </div>

            <div class="profile-meta">
                <p><?php echo htmlspecialchars($adminName); ?></p>
                <small><?php echo htmlspecialchars($_SESSION['admin'] ?? 'Administrator'); ?></small>
            </div>
        </div>

    </div>

</div>

<style>
/* ===== PREMIUM TOPBAR HEADER REDESIGN ===== */
.topbar {
    margin-left: 260px;
    height: 75px;
    padding: 0 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: rgba(255, 255, 255, 0.75);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-bottom: 1px solid rgba(226, 232, 240, 0.8);
    position: sticky;
    top: 0;
    z-index: 99;
    transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
}

/* Collapse Adjustments */
.sidebar.collapsed ~ .topbar {
    margin-left: 80px;
}

.left-section {
    display: flex;
    align-items: center;
    gap: 20px;
}

.menu-toggle {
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
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}

.menu-toggle:hover {
    background: #2563eb;
    color: #ffffff;
    border-color: #2563eb;
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
}

.welcome-text h3 {
    margin: 0;
    font-size: 14.5px;
    font-weight: 700;
    color: #0f172a;
    letter-spacing: -0.2px;
}

.welcome-text span.admin-display-name {
    font-size: 12px;
    color: #2563eb;
    font-weight: 700;
    display: block;
    margin-top: 1px;
}

.right-section {
    display: flex;
    align-items: center;
    gap: 20px;
}

/* Header Search */
.header-search-box {
    display: flex;
    align-items: center;
    background: #ffffff;
    padding: 8px 14px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    width: 220px;
    transition: all 0.25s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}

.header-search-box i {
    color: #94a3b8;
    font-size: 13px;
}

.header-search-box input {
    border: none;
    outline: none;
    background: transparent;
    margin-left: 8px;
    font-family: inherit;
    font-size: 13px;
    color: #1e293b;
    width: 100%;
}

.header-search-box input::placeholder {
    color: #94a3b8;
}

.header-search-box:focus-within {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12), 0 4px 10px rgba(0,0,0,0.02);
}

@media (max-width: 768px) {
    .header-search-box {
        display: none;
    }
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
    text-decoration: none;
    transition: all 0.2s ease;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}

.icon-btn-bell:hover {
    background: rgba(37, 99, 235, 0.05);
    color: #2563eb;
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
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}

.profile-box-header:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    transform: translateY(-1px);
}

.profile-avatar {
    width: 34px;
    height: 34px;
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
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
    color: #0f172a;
    line-height: 1.2;
}

.profile-meta small {
    margin: 2px 0 0 0;
    font-size: 10.5px;
    color: #64748b;
    display: block;
    max-width: 120px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-weight: 500;
}

@media (max-width: 991px) {
    .topbar {
        margin-left: 0;
        padding: 0 15px;
    }
}
</style>

<script>
// Search triggers redirect to bookings.php with search term
document.getElementById('headerSearchInput')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        const query = encodeURIComponent(this.value.trim());
        if (query) {
            window.location.href = `bookings.php?search=${query}`;
        }
    }
});
</script>