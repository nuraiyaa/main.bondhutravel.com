<?php
include "config.php";

if(isset($_POST['login'])){

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Prepared Statement
    $stmt = $conn->prepare("SELECT id, email, password, name FROM admin WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    // FIX FOR SHARED HOSTING
    $stmt->store_result();

    if($stmt->num_rows > 0){

        $stmt->bind_result($id, $db_email, $db_password, $db_name);
        $stmt->fetch();

        if(password_verify($password, $db_password)){

            $_SESSION['admin'] = $db_email;
            $_SESSION['admin_name'] = !empty($db_name) ? $db_name : $db_email;
            $_SESSION['admin_id'] = $id;

            header("Location: dashboard.php");
            exit();

        } else {
            $error = "Invalid email or password!";
        }

    } else {
        $error = "Invalid email or password!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Login</title>

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        body{
            height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
            background:linear-gradient(135deg,#0f172a,#1e293b);
            font-family:'Segoe UI',sans-serif;
        }

        .login-box{
            width:380px;
            background:#fff;
            padding:40px;
            border-radius:20px;
            box-shadow:0 15px 40px rgba(0,0,0,0.25);
        }

        .login-box h2{
            text-align:center;
            margin-bottom:25px;
            color:#0f172a;
            font-size:28px;
        }

        .error{
            background:#fee2e2;
            color:#dc2626;
            padding:12px;
            border-radius:10px;
            margin-bottom:15px;
            text-align:center;
            font-size:14px;
        }

        .input-group{
            margin-bottom:18px;
        }

        .input-group input{
            width:100%;
            padding:14px;
            border:1px solid #d1d5db;
            border-radius:10px;
            font-size:15px;
            outline:none;
            transition:0.3s;
        }

        .input-group input:focus{
            border-color:#3b82f6;
            box-shadow:0 0 0 3px rgba(59,130,246,0.15);
        }

        button{
            width:100%;
            padding:14px;
            border:none;
            border-radius:10px;
            background:#2563eb;
            color:white;
            font-size:16px;
            font-weight:600;
            cursor:pointer;
            transition:0.3s;
        }

        button:hover{
            background:#1d4ed8;
        }

    </style>
</head>

<body>

<div class="login-box">

    <h2>🚤 Admin Login</h2>

    <?php if(isset($error)) { ?>
        <div class="error"><?php echo $error; ?></div>
    <?php } ?>

    <form method="POST">

        <div class="input-group">
            <input type="email" name="email" placeholder="Enter Email" required>
        </div>

        <div class="input-group">
            <input type="password" name="password" placeholder="Enter Password" required>
        </div>

        <button type="submit" name="login">
            Login
        </button>

    </form>

</div>

</body>
</html>