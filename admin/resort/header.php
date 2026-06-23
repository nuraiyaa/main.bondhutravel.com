<?php
if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}
?>

<div class="topbar">

    <div class="left-section">

        <button id="toggle-btn">
            <i class="fa-solid fa-bars"></i>
        </button>

        <h2>Bondhu Travel</h2>

    </div>

    <div class="right-section">

        <div class="admin-info">
            <i class="fa-solid fa-user"></i>
            <?php echo $_SESSION['admin_email']; ?>
        </div>

        <a href="logout.php" class="logout-btn">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>

    </div>

</div>