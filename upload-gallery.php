<?php
$message = "";

if(isset($_POST['upload'])){

    $roomNo = intval($_POST['room']);

    if($roomNo < 1 || $roomNo > 12){
        $message = "Invalid room number";
    } else {

        $targetDir = "assets/images/rooms/" . $roomNo . "/";

        if(!is_dir($targetDir)){
            mkdir($targetDir, 0777, true);
        }

        $imageIndex = 1;

        foreach($_FILES['files']['tmp_name'] as $key => $tmp_name){

            if(empty($tmp_name)) continue;

            $fileName = $_FILES['files']['name'][$key];
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            // IMAGE
            if(in_array($ext, ['jpg','jpeg','png','webp'])){

                $newName = $imageIndex . ".webp"; // শুধু নাম webp রাখছি
                $targetPath = $targetDir . $newName;

                move_uploaded_file($tmp_name, $targetPath);

                $imageIndex++;
            }

            // VIDEO
            if(in_array($ext, ['mp4','webm'])){
                move_uploaded_file($tmp_name, $targetDir . "video." . $ext);
            }
        }

        $message = "Upload সফল হয়েছে ✔️";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Upload Room Gallery</title>
    <style>
        body{
            font-family:Poppins;
            background:#0b1c26;
            color:#fff;
            display:flex;
            justify-content:center;
            align-items:center;
            height:100vh;
        }

        .box{
            background:#122c3c;
            padding:30px;
            border-radius:20px;
            width:400px;
        }

        h2{
            text-align:center;
        }

        select, input{
            width:100%;
            padding:10px;
            margin:10px 0;
            border-radius:10px;
            border:none;
        }

        button{
            width:100%;
            padding:12px;
            border:none;
            border-radius:10px;
            background:linear-gradient(135deg,#00c6ff,#0072ff);
            color:#fff;
            font-weight:600;
            cursor:pointer;
        }

        .msg{
            margin-top:10px;
            text-align:center;
            color:#00ffcc;
        }
    </style>
</head>
<body>

<div class="box">

    <h2>Upload Room Gallery</h2>

    <form method="POST" enctype="multipart/form-data">

        <label>Select Room</label>
        <select name="room" required>
            <?php for($i=1;$i<=12;$i++): ?>
                <option value="<?= $i ?>">Room <?= $i ?></option>
            <?php endfor; ?>
        </select>

        <label>Upload Images / Video</label>
        <input type="file" name="files[]" multiple required>

        <button name="upload">Upload Now</button>

    </form>

    <?php if($message): ?>
        <div class="msg"><?= $message ?></div>
    <?php endif; ?>

</div>

</body>
</html>