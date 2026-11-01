<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">
<title>Bondhu Travel Admin Login</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial,sans-serif;
}

body{
    min-height:100vh;
    background:
    linear-gradient(rgba(15,23,42,0.85),
    rgba(15,23,42,0.85)),
    url('https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=1920&auto=format&fit=crop');
    background-size:cover;
    background-position:center;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
}

/* CONTAINER */

.login-wrapper{
    width:100%;
    max-width:1200px;
}

/* TOP */

.top-content{
    text-align:center;
    margin-bottom:50px;
}

.logo{
    width:90px;
    height:90px;
    border-radius:28px;
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
    margin:auto;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:38px;
    color:#fff;
    box-shadow:0 20px 40px rgba(37,99,235,0.3);
    margin-bottom:25px;
}

.top-content h1{
    color:#fff;
    font-size:52px;
    margin-bottom:12px;
    font-weight:800;
}

.top-content p{
    color:#cbd5e1;
    font-size:18px;
}

/* GRID */

.category-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(280px,1fr));
    gap:30px;
}

/* CARD */

.category-card{
    background:rgba(255,255,255,0.08);
    backdrop-filter:blur(14px);
    border:1px solid rgba(255,255,255,0.12);
    border-radius:32px;
    padding:40px 30px;
    text-decoration:none;
    transition:0.35s;
    position:relative;
    overflow:hidden;
}

.category-card::before{
    content:'';
    position:absolute;
    top:-80px;
    right:-80px;
    width:180px;
    height:180px;
    border-radius:50%;
    background:rgba(255,255,255,0.05);
}

.category-card:hover{
    transform:translateY(-10px);
    background:rgba(255,255,255,0.12);
    box-shadow:0 25px 50px rgba(0,0,0,0.25);
}

/* ICON */

.card-icon{
    width:90px;
    height:90px;
    border-radius:28px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:38px;
    color:#fff;
    margin-bottom:28px;
}

.boat{
    background:linear-gradient(135deg,#0ea5e9,#0284c7);
}

.trip{
    background:linear-gradient(135deg,#7c3aed,#6d28d9);
}

.resort{
    background:linear-gradient(135deg,#16a34a,#15803d);
}

.dipaloy{
    background:linear-gradient(135deg,#0284c7,#0369a1);
}

/* TEXT */

.category-card h2{
    color:#fff;
    font-size:30px;
    margin-bottom:14px;
}

.category-card p{
    color:#cbd5e1;
    line-height:1.7;
    margin-bottom:28px;
    font-size:15px;
}

/* BUTTON */

.enter-btn{
    display:inline-flex;
    align-items:center;
    gap:10px;
    padding:14px 22px;
    border-radius:16px;
    background:rgba(255,255,255,0.12);
    color:#fff;
    font-weight:700;
    transition:0.3s;
}

.category-card:hover .enter-btn{
    background:#fff;
    color:#0f172a;
}

/* MOBILE */

@media(max-width:768px){

    .top-content h1{
        font-size:38px;
    }

    .top-content p{
        font-size:16px;
    }

    .category-card{
        padding:30px 25px;
    }

}

</style>

</head>
<body>

<div class="login-wrapper">

    <!-- TOP -->

    <div class="top-content">

        <div class="logo">
            <i class="fa-solid fa-earth-asia"></i>
        </div>

        <h1>Bondhu Travel</h1>

        <p>
            Select your admin category to continue
        </p>

    </div>

    <!-- CATEGORIES -->

    <div class="category-grid">

        <!-- HOUSE BOAT -->

        <a href="admin/boat/login.php"
        class="category-card">

            <div class="card-icon boat">
                <i class="fa-solid fa-ship"></i>
            </div>

            <h2>House Boat</h2>

            <p>
                Manage house boat bookings, customers,
                schedules and operations.
            </p>

            <div class="enter-btn">

                Enter Panel

                <i class="fa-solid fa-arrow-right"></i>

            </div>

        </a>

        <!-- TRIPS -->

        <a href="admin/login.php"
        class="category-card">

            <div class="card-icon trip">
                <i class="fa-solid fa-map-location-dot"></i>
            </div>

            <h2>Trips</h2>

            <p>
                Control trip packages, bookings,
                payments and trip management.
            </p>

            <div class="enter-btn">

                Enter Panel

                <i class="fa-solid fa-arrow-right"></i>

            </div>

        </a>

        <!-- BEACH BINDU ECO RESORT -->

        <a href="admin/resort/login.php"
        class="category-card">

            <div class="card-icon resort">
                <i class="fa-solid fa-umbrella-beach"></i>
            </div>

            <h2>Beach Bindu</h2>

            <p>
                Manage Beach Bindu Eco Resort rooms, bookings,
                customers and resort operations.
            </p>

            <div class="enter-btn">

                Enter Panel

                <i class="fa-solid fa-arrow-right"></i>

            </div>

        </a>

        <!-- DIPALOY RESORT SAINTMARTIN -->

        <a href="admin/dipaloy/login.php"
        class="category-card">

            <div class="card-icon dipaloy">
                <i class="fa-solid fa-hotel"></i>
            </div>

            <h2>Dipaloy Resort</h2>

            <p>
                Manage Dipaloy Resort Saintmartin rooms, bookings,
                guest services and operations.
            </p>

            <div class="enter-btn">

                Enter Panel

                <i class="fa-solid fa-arrow-right"></i>

            </div>

        </a>

    </div>

</div>

</body>
</html>