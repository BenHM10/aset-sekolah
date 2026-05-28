<?php
session_start();
include 'config/koneksi.php';

if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM user WHERE username='$username' AND password='$password'");
    $cek = mysqli_num_rows($query);

    if($cek > 0){
        $user = mysqli_fetch_assoc($query);
        $_SESSION['admin'] = $user['username'];
        $_SESSION['role']  = $user['role'];
        header("Location: index.php");
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login Admin</title>
    <style>
        body{
            font-family:Arial;
            background:#f1f5f9;
            display:flex;
            justify-content:center;
            align-items:center;
            height:100vh;
        }

        .box{
            background:white;
            padding:30px;
            border-radius:20px;
            width:300px;
            box-shadow:0 4px 12px rgba(0,0,0,0.1);
        }

        input{
            width:100%;
            padding:10px;
            margin-bottom:10px;
            border-radius:10px;
            border:1px solid #ddd;
        }

        button{
            width:100%;
            padding:10px;
            background:#2563eb;
            color:white;
            border:none;
            border-radius:10px;
            cursor:pointer;
        }

        .error{
            color:red;
            font-size:12px;
        }
    </style>
</head>
<body>

<div class="box">
    <div style="text-align: center; margin-bottom: 20px;">
        <img src="assets/logo_sma.png" alt="Logo SMA" style="width: 100px; height: auto;">
    </div>
    <h2 style="text-align: center; margin-top: 0;">Login Admin</h2>

    <?php if(isset($error)) { echo "<p class='error'>$error</p>"; } ?>

    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
    </form>
</div>

</body>
</html>
