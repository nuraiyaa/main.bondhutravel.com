<?php
session_start();
include '../config/config.php';

if(isset($_POST['login'])){

    $email = $mysqli->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    $result = $mysqli->query("SELECT * FROM admin WHERE email='$email'");

    if($result->num_rows > 0){

        $admin = $result->fetch_assoc();

        if(password_verify($password, $admin['password'])){
            $_SESSION['admin'] = $admin['email'];
            $_SESSION['admin_role'] = $admin['role'];
            $_SESSION['admin_id'] = $admin['id'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid Email or Password!";
        }

    } else {
        $error = "Invalid Email or Password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login - Bondhu Travel</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Poppins',sans-serif;
}

body{
    height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg,#0ea5e9,#2563eb);
}

/* GLASS CARD */
.login-box{
    width:380px;
    padding:40px;
    border-radius:20px;
    background:rgba(255,255,255,0.1);
    backdrop-filter:blur(20px);
    box-shadow:0 15px 40px rgba(0,0,0,.2);
    color:#fff;
    text-align:center;
}

/* TITLE */
.login-box h2{
    margin-bottom:20px;
    font-weight:600;
}

/* INPUT */
.input-group{
    position:relative;
    margin-bottom:20px;
}

.input-group input{
    width:100%;
    padding:12px 45px 12px 15px;
    border:none;
    border-radius:12px;
    outline:none;
    background:rgba(255,255,255,0.2);
    color:#fff;
}

.input-group i{
    position:absolute;
    right:15px;
    top:50%;
    transform:translateY(-50%);
}

/* BUTTON */
.login-btn{
    width:100%;
    padding:12px;
    border:none;
    border-radius:12px;
    background:#fff;
    color:#2563eb;
    font-weight:600;
    cursor:pointer;
    transition:.3s;
}

.login-btn:hover{
    background:#e0f2fe;
}

/* ERROR */
.error{
    background:rgba(255,0,0,0.2);
    padding:10px;
    border-radius:10px;
    margin-bottom:15px;
}
</style>

</head>
<body>

<div class="login-box">

    <h2><i class="fa-solid fa-user-shield"></i> Admin Login</h2>

    <?php if(isset($error)){ ?>
        <div class="error"><?php echo $error; ?></div>
    <?php } ?>

    <form method="POST">

        <div class="input-group">
            <input type="email" name="email" placeholder="Enter Email" required>
            <i class="fa-solid fa-envelope"></i>
        </div>

        <div class="input-group">
            <input type="password" name="password" placeholder="Enter Password" required>
            <i class="fa-solid fa-lock"></i>
        </div>

        <button type="submit" name="login" class="login-btn">
            Login
        </button>

    </form>

</div>

</body>
</html>