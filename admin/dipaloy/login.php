<?php
include 'config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if(isset($_POST['login'])){

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT id, email, password FROM admin WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    // STORE RESULT
    $stmt->store_result();

    if($stmt->num_rows > 0){

        // BIND RESULT
        $stmt->bind_result($id, $db_email, $db_password);
        $stmt->fetch();

        // VERIFY HASH PASSWORD
        if(password_verify($password, $db_password)){

            $_SESSION['dipaloy_admin_id'] = $id;
            $_SESSION['dipaloy_admin_email'] = $db_email;
            $_SESSION['dipaloy_resort_id'] = 2;

            header("Location: dashboard.php");
            exit();

        } else {
            $error = "Incorrect Password!";
        }

    } else {
        $error = "Email Not Found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dipaloy Resort Admin Login - Bondhu Travel</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
        }

        body{
            min-height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
            background:#f4f7fb;
            padding: 16px;
        }

        .login-box{
            width:100%;
            max-width:390px;
            background:#fff;
            padding:35px 25px;
            border-radius:15px;
            box-shadow:0 5px 20px rgba(0,0,0,0.08);
        }

        .login-box h2{
            text-align:center;
            margin-bottom:25px;
            color:#222;
        }

        .input-group{
            margin-bottom:20px;
        }

        .input-group label{
            display:block;
            margin-bottom:8px;
            font-weight:600;
            color:#444;
        }

        .input-group input{
            width:100%;
            padding:12px;
            border:1px solid #ddd;
            border-radius:10px;
            outline:none;
            font-size:15px;
        }

        .login-btn{
            width:100%;
            padding:12px;
            border:none;
            background:#0d6efd;
            color:#fff;
            font-size:16px;
            border-radius:10px;
            cursor:pointer;
            transition:0.3s;
        }

        .login-btn:hover{
            background:#0b5ed7;
        }

        .error{
            background:#ffebee;
            color:#c62828;
            padding:10px;
            border-radius:8px;
            margin-bottom:15px;
            text-align:center;
        }

        .logo{
            text-align:center;
            margin-bottom:15px;
            font-size:45px;
            color:#0d6efd;
        }

    </style>
</head>
<body>

<div class="login-box">

    <div class="logo">
        <i class="fa-solid fa-umbrella-beach"></i>
    </div>

    <h2>Dipaloy Resort Admin</h2>
    <p style="text-align: center; color: #64748b; font-size: 13.5px; margin-top: -15px; margin-bottom: 22px;">Dipaloy Resort Saintmartin</p>

    <?php if(isset($error)){ ?>
        <div class="error">
            <?php echo $error; ?>
        </div>
    <?php } ?>

    <form method="POST">

        <div class="input-group">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>

        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>

        <button type="submit" name="login" class="login-btn">
            Login
        </button>

    </form>

</div>

</body>
</html>