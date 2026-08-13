<?php
// Step 1: Start session and check if already logged in
session_start();
if (isset($_SESSION['admin_logged_in'])) {
    header("Location: Admindashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
}

body{
    background:linear-gradient(135deg,#1E3A8A,#0f172a);
}

/* Centered login card */

.container{
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:100vh;
    padding:40px 20px;
}

.login-box{
    width:100%;
    max-width:400px;
    background:white;
    border-radius:14px;
    box-shadow:0 15px 35px rgba(0,0,0,.25);
    padding:40px;
}

.login-box .icon-badge{
    width:64px;
    height:64px;
    background:#DBEAFE;
    color:#1E3A8A;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:28px;
    margin:0 auto 18px auto;
}

.login-box h2{
    font-size:30px;
    color:#1E3A8A;
    margin-bottom:8px;
    text-align:center;
}

.login-box p{
    color:gray;
    margin-bottom:25px;
    text-align:center;
}

.input-group{
    margin-bottom:20px;
}

.input-group label{
    display:block;
    margin-bottom:8px;
    font-weight:600;
}

.input-group input{
    width:100%;
    padding:14px;
    border:1px solid #ccc;
    border-radius:8px;
    font-size:15px;
}

.login-btn{
    width:100%;
    padding:15px;
    border:none;
    background:#1E3A8A;
    color:white;
    font-size:17px;
    border-radius:8px;
    cursor:pointer;
}

.login-btn:hover{
    background:#0f172a;
}

.error-box{
    background:#fee2e2;
    color:#991b1b;
    padding:12px;
    border-radius:8px;
    margin-bottom:18px;
}

.hint{
    margin-top:20px;
    font-size:13px;
    color:#999;
    text-align:center;
}

@media(max-width:480px){
.login-box{
    padding:28px;
}
}

</style>
</head>
<body>

<div class="container">

    <div class="login-box">

        <div class="icon-badge">
            <i class="fa-solid fa-user-shield"></i>
        </div>

        <h2>Admin Login</h2>
      

        <?php if (isset($_GET['error'])): ?>
            <div class="error-box">Invalid username or password.</div>
        <?php endif; ?>

        <form action="Adminloginaction.php" method="POST">

            <div class="input-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>

            <button class="login-btn" type="submit">Login</button>

        </form>

    </div>

</div>

</body>
</html>