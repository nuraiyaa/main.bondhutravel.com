<?php
if(!isset($_SESSION['dipaloy_admin_id']) && !isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}
$dipaloy_admin_email = $_SESSION['dipaloy_admin_email'] ?? ($_SESSION['admin_email'] ?? 'Dipaloy Admin');
?>

<div class="topbar">

    <div class="left-section">

        <button id="toggle-btn" type="button" aria-label="Toggle Navigation">
            <i class="fa-solid fa-bars"></i>
        </button>

        <h2>Dipaloy Resort Saintmartin</h2>

    </div>

    <div class="right-section">

        <div class="admin-info" title="<?php echo htmlspecialchars($dipaloy_admin_email); ?>">
            <i class="fa-solid fa-user"></i>
            <span class="admin-email-text"><?php echo htmlspecialchars($dipaloy_admin_email); ?></span>
        </div>

        <a href="logout.php" class="logout-btn" title="Sign Out">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>

    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const toggleBtn = document.getElementById('toggle-btn');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const closeBtn = document.getElementById('sidebarCloseBtn');
    const topbar = document.querySelector('.topbar');
    const main = document.querySelector('.main');

    function toggleNav(e) {
        if (window.innerWidth <= 992) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            const isOpen = sidebar.classList.contains('mobile-open') || sidebar.classList.contains('open');
            if (isOpen) {
                sidebar.classList.remove('mobile-open', 'open', 'close');
                if (overlay) overlay.classList.remove('active');
                document.body.classList.remove('nav-locked');
            } else {
                sidebar.classList.add('mobile-open');
                sidebar.classList.remove('close');
                if (overlay) overlay.classList.add('active');
                document.body.classList.add('nav-locked');
            }
        }
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', toggleNav, true);
    }

    if (overlay) {
        overlay.addEventListener('click', function() {
            if (sidebar) sidebar.classList.remove('mobile-open', 'open', 'close');
            overlay.classList.remove('active');
            document.body.classList.remove('nav-locked');
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (sidebar) sidebar.classList.remove('mobile-open', 'open', 'close');
            if (overlay) overlay.classList.remove('active');
            document.body.classList.remove('nav-locked');
        });
    }

    window.addEventListener('resize', function() {
        if (window.innerWidth > 992) {
            if (sidebar) sidebar.classList.remove('mobile-open', 'open');
            if (overlay) overlay.classList.remove('active');
            document.body.classList.remove('nav-locked');
        }
    });
});
</script>