<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<header id="mainNavbar" class="floating-navbar">

    <a href="index.php" class="logo nav-brand">
        <img src="assets/logo.png" alt="Bondhu Travel">
        <span class="nav-brand-text">Bondhu Travel</span>
    </a>



    <nav class="nav-menu" id="navMenu">
        <div class="nav-indicator"></div>
        <a href="index.php" class="nav-item <?= $currentPage=='index.php'?'active':'' ?>">
            <i class="fa-solid fa-house"></i>
            <span>Home</span>
        </a>
        <a href="resorts.php" class="nav-item <?= $currentPage=='resorts.php'?'active':'' ?>">
            <i class="fa-solid fa-umbrella-beach"></i>
            <span color="#000">Resorts</span>
        </a>

        <a href="boats.php" class="nav-item <?= $currentPage=='boats.php'?'active':'' ?>">
            <i class="fa-solid fa-ship"></i>
            <span>Boats</span>
        </a>

        <a href="trips.php" class="nav-item <?= $currentPage=='trips.php'?'active':'' ?>">
            <i class="fa-solid fa-route"></i>
            <span>Trips</span>
        </a>



        <a href="contact.php" class="nav-item <?= $currentPage=='contact.php'?'active':'' ?>">
            <i class="fa-solid fa-envelope"></i>
            <span>Contact</span>
        </a>

        <a href="admin_login.php" class="nav-item admin-btn">
            <i class="fa-solid fa-user-shield"></i>
            <span>Admin</span>
        </a>

    </nav>

</header>
<div class="mobile-nav">

    <a href="resorts.php" class="m-item <?= $currentPage=='resorts.php'?'active':'' ?>">
        <i class="fa-solid fa-umbrella-beach"></i>
        <span>Resorts</span>
    </a>

    <a href="boats.php" class="m-item <?= $currentPage=='boats.php'?'active':'' ?>">
        <i class="fa-solid fa-ship"></i>
        <span>Boats</span>
    </a>

    <!-- ✅ CENTER HOME -->
    <a href="index.php" class="m-center <?= $currentPage=='index.php'?'active':'' ?>">
        <i class="fa-solid fa-house"></i>
    </a>

    <a href="trips.php" class="m-item <?= $currentPage=='trips.php'?'active':'' ?>">
        <i class="fa-solid fa-route"></i>
        <span>Trips</span>
    </a>

    <a href="contact.php" class="m-item <?= $currentPage=='contact.php'?'active':'' ?>">
        <i class="fa-solid fa-envelope"></i>
        <span>Contact</span>
    </a>

</div>
<style>
:root{
    --sea:#06b6d4;
    --sky:#3b82f6;
    --hill:#16a34a;
    --river:#0ea5e9;
    --boat:#1e293b;
    --travel:#7c3aed;
}
.floating-navbar{
    position:sticky;
    top:18px;
    width:95%;
    margin:auto;
    z-index:999;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:14px 22px;
    border-radius:28px;
    background:rgba(255,255,255,.75);
    backdrop-filter:blur(18px);
    box-shadow:0 15px 40px rgba(0,0,0,.08);
    border:1px solid rgba(255,255,255,.5);
    transition:.3s ease;
}

.floating-navbar .logo,
.floating-navbar .nav-brand{
    display:flex;
    align-items:center;
    gap:12px;
    font-size:20px;
    font-weight:700;
    text-decoration:none;
    opacity:1 !important;
    transform:none !important;
    color:#0f172a !important;
}

.floating-navbar .logo img,
.floating-navbar .nav-brand img{
    width:48px;
    height:48px;
    border-radius:50%;
    object-fit:cover;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.floating-navbar .nav-brand-text,
.floating-navbar .logo span{
    font-family:'Poppins', sans-serif !important;
    font-size:20px !important;
    font-weight:800 !important;
    letter-spacing:-0.5px !important;
    color:#0f172a !important;
    opacity:1 !important;
    transform:none !important;
    display:inline-block !important;
    background:linear-gradient(135deg, #0f172a 40%, #0284c7 100%) !important;
    -webkit-background-clip:text !important;
    -webkit-text-fill-color:transparent !important;
}

.nav-menu{
    position:relative;
    display:flex;
    align-items:center;
    gap:8px;
    padding:10px;
    border-radius:60px;
    background:linear-gradient(135deg,#e0f2fe,#f0f9ff);
    box-shadow:
        inset 2px 2px 8px rgba(0,0,0,.05),
        inset -2px -2px 8px rgba(255,255,255,.9);
}

.nav-indicator{
    position:absolute;
    top:10px;
    left:10px;
    height:52px;
    border-radius:50px;
    background:linear-gradient(135deg,var(--sea),var(--sky));
    box-shadow:0 10px 25px rgba(14,165,233,.35);
    transition:.45s cubic-bezier(.68,-0.6,.32,1.6);
    z-index:1;
}

.nav-item{
    position:relative;
    z-index:2;
    min-width:105px;
    height:52px;
    padding:0 18px;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:2px;
    text-decoration:none;
    color:#1f2937;
    font-size:14px;
    font-weight:600;
    border-radius:50px;
    transition:.3s;
}

.nav-item i{
    font-size:16px;
    color:inherit;
}

.nav-item.active{
    color:#ffffff;
}
.nav-item.active{
    color:#fff !important;
}

.nav-item.active i{
    color:#fff !important;
}
.nav-item:hover{
    transform:translateY(-2px);
}
.nav-item{
    transition:all .3s ease;
}

.nav-item:hover{
    transform:translateY(-3px) scale(1.05);
    color:var(--sky);
}
.nav-item:not(.active){
    opacity:1;
}
.nav-item:hover:not(.active){
    color:#0ea5e9;
}
/* Default Color 
.nav-item,
.nav-item i,
.nav-item span{
    color:#374151;
}
*/
/* Default */
.nav-item{
    color:#1f2937;
}

/* Hover */
.nav-item:hover{
    color:#0ea5e9;
}

/* Active only when indicator is under it */
.nav-item.active{
    color:#fff;
}

.nav-indicator{
    position:absolute;
    top:10px;
    left:10px;
    height:52px;
    border-radius:50px;

    background:linear-gradient(135deg,#0ea5e9,#2563eb);
    
    box-shadow:
        0 8px 25px rgba(14,165,233,.45),
        inset 0 1px 1px rgba(255,255,255,.2);

    transition:.45s cubic-bezier(.68,-0.6,.32,1.6);
    z-index:1;
}
.admin-btn{
    background:linear-gradient(135deg,var(--travel),var(--sky));
    color:#fff;
    padding:0 22px;
    box-shadow:0 6px 15px rgba(124,58,237,.3);
}

/* HAMBURGER */
.hamburger{
    display:none;
    background:none;
    border:none;
    cursor:pointer;
    width:44px;
    height:44px;
    position:relative;
}

.hamburger span{
    position:absolute;
    width:28px;
    height:3px;
    background:var(--boat);
    border-radius:5px;
    left:8px;
    transition:.4s cubic-bezier(.68,-0.6,.32,1.6);
}

/* ACTIVE ANIMATION */
.hamburger.active span:nth-child(1){
    transform:rotate(45deg);
    top:20px;
}
.hamburger.active span:nth-child(2){
    opacity:0;
    transform:translateX(10px);
}
.hamburger.active span:nth-child(3){
    transform:rotate(-45deg);
    top:20px;
}

/* MOBILE */
@media(max-width:992px){

    .hamburger{
        display:block;
        z-index:1001;
    }

    .nav-menu{
        position:absolute;
        top:85px;
        left:0;
        right:0;
        width:92%;
        margin:auto;
        flex-direction:column;
        padding:20px;
        border-radius:26px;

        background:linear-gradient(135deg,#f0f9ff,#e0f2fe);

        /* smooth animation */
        opacity:0;
        visibility:hidden;
        transform:translateY(-20px) scale(.95);
        transition:all .4s cubic-bezier(.68,-0.6,.32,1.6);
    }

    .nav-menu.open{
        opacity:1;
        visibility:visible;
        transform:translateY(0) scale(1);
    }

    .nav-item{
        width:100%;
        flex-direction:row;
        justify-content:flex-start;
        gap:14px;
        padding:14px 18px;
        border-radius:14px;
    }

    .nav-item:hover{
        background:rgba(14,165,233,.1);
    }

    .nav-indicator{
        display:none;
    }
}
.nav-item{
    color:#334155;
}

.nav-item i{
    color:inherit;
}

/* Active item (on gradient bg) */
.nav-item.active{
    color:#ffffff;
}

/* Hover item (NOT active) */
.nav-item:hover:not(.active){
    color:#0ea5e9;
}
.nav-item{
    transition:all .3s ease;
}
.nav-item.temp-inactive{
    color:#1f2937 !important;
}
.nav-item:hover{
    transform:translateY(-3px) scale(1.06);
}

/* glow effect */
.nav-item:hover:not(.active){
    text-shadow:0 0 8px rgba(14,165,233,.6);
}
.nav-item{
    position:relative;
    z-index:2;
}

.nav-indicator{
    z-index:1;
}
.nav-menu::after{
    content:'';
    position:absolute;
    inset:0;
    border-radius:60px;
    background:rgba(255,255,255,.2);
    backdrop-filter:blur(10px);
    z-index:0;
}


.mobile-nav{
    position:fixed;
    bottom:20px;
    left:50%;
    transform:translateX(-50%);
    width:90%;
    max-width:420px;

    background:#f8fafc;
    border-radius:28px;
    padding:12px;

    display:none;
    justify-content:space-around;
    align-items:center;
    z-index:9999;
    box-shadow:0 15px 40px rgba(0,0,0,.15);
}

/* items */
.m-item{
    display:flex;
    flex-direction:column;
    align-items:center;
    font-size:12px;
    color:#64748b;
    text-decoration:none;
    transition:.3s;
}
/* ACTIVE */
.m-item.active{
    color:#0ea5e9;
    font-weight:600;
    transform:translateY(-3px);
    text-shadow:0 0 8px rgba(14,165,233,.4);
}

/* ICON */
.m-item.active i{
    color:#0ea5e9;
}
.m-item i{
    font-size:18px;
}

/* center button */
/* DEFAULT (inactive home) */
.m-center{
    position:relative;
    top:-25px;

    width:60px;
    height:60px;
    background:#e2e8f0; /* 🔥 normal color */
    color:#334155;

    display:flex;
    align-items:center;
    justify-content:center;

    border-radius:50%;
    font-size:20px;

    box-shadow:none; /* ❌ remove premium look */
    transition:.3s ease;
}

/* ACTIVE ONLY */
.m-center.active{
    background:linear-gradient(135deg,#0ea5e9,#2563eb);
    color:#fff;
    transform:scale(1.05);
    box-shadow:0 10px 25px rgba(0,0,0,.3);
}
@media(max-width:992px){

    .floating-navbar{
        display:block; /* ❗ hide করো না */
        padding-bottom:80px; /* space for bottom nav */
    }

    .nav-menu{
        display:none; /* শুধু menu hide করো */
    }

    .mobile-nav{
        display:flex;
    }
}
.m-item.active{
    color:#0ea5e9;
}
@media(max-width:992px){
    body{
        padding-bottom:110px;
    }
}
@media(max-width:992px){

    .floating-navbar{
        padding:10px 16px; /* reduce space */
        border-radius:20px;
    }

    .logo img{
        width:36px;
        height:36px;
    }

    .logo span{
        font-size:16px;
    }

}
@media(max-width:992px){
    .floating-navbar{
        margin-top:8px;
    }
}

</style>

<script>

document.addEventListener('DOMContentLoaded',()=>{

    const items=document.querySelectorAll('.nav-item:not(.admin-btn)');
    const indicator=document.querySelector('.nav-indicator');
    const navMenu=document.getElementById('navMenu');


function moveIndicator(target){
    if(window.innerWidth<=992 || !indicator) return;

    indicator.style.width = target.offsetWidth + 'px';
    indicator.style.height = target.offsetHeight + 'px';
    indicator.style.left = target.offsetLeft + 'px';
}
    const active=document.querySelector('.nav-item.active');
    if(active) moveIndicator(active);

items.forEach(item=>{
    item.addEventListener('mouseenter',()=>{

        // temporarily remove active color
        document.querySelectorAll('.nav-item.active')
        .forEach(el=>el.classList.add('temp-inactive'));

        moveIndicator(item);
    });
});

navMenu.addEventListener('mouseleave',()=>{
    const active=document.querySelector('.nav-item.active');

    // restore active color
    document.querySelectorAll('.temp-inactive')
    .forEach(el=>el.classList.remove('temp-inactive'));

    if(active) moveIndicator(active);
});


    window.addEventListener('resize',()=>{
        const active=document.querySelector('.nav-item.active');
        if(active) moveIndicator(active);
    });


});

</script>
