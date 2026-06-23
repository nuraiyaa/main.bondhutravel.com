<?php
include '../config/config.php';

/* 🔐 CHANGE THIS SECRET KEY */
$secret = "bondhu_secure_key_123";

if(isset($_POST['create'])){

    if($_POST['secret_key'] !== $secret){
        $error = "Unauthorized Access!";
    } else {

        $email = $mysqli->real_escape_string($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $check = $mysqli->query("SELECT * FROM admin WHERE email='$email'");

        if($check->num_rows > 0){
            $error = "Admin already exists!";
        } else {
            $mysqli->query("INSERT INTO admin (email, password) VALUES ('$email','$password')");
            $success = "Admin Created Successfully!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Create Admin</title>
<style>
body{
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
    background:#0ea5e9;
    font-family:sans-serif;
}
.box{
    background:#fff;
    padding:30px;
    border-radius:15px;
    width:350px;
}
input{
    width:100%;
    padding:10px;
    margin:10px 0;
}
button{
    width:100%;
    padding:10px;
    background:#2563eb;
    color:#fff;
    border:none;
}
.msg{
    padding:10px;
    margin-bottom:10px;
}
.error{ background:#f87171; color:#fff; }
.success{ background:#22c55e; color:#fff; }
</style>
</head>
<body>

<div class="box">

    <h2>Create Admin</h2>

    <?php if(isset($error)){ ?>
        <div class="msg error"><?php echo $error; ?></div>
    <?php } ?>

    <?php if(isset($success)){ ?>
        <div class="msg success"><?php echo $success; ?></div>
    <?php } ?>

    <form method="POST">
        <input type="text" name="secret_key" placeholder="Secret Key" required>
        <input type="email" name="email" placeholder="Admin Email" required>
        <input type="password" name="password" placeholder="Password" required>

        <button type="submit" name="create">Create Admin</button>
    </form>

</div>

</body>
</html>