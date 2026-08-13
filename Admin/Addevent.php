<?php
// Step 1: Check admin is logged in
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Adminlogin.php");
    exit();
}
?>
<html>
<head>
<title> SmartEvent Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'calibri',sans-serif;

body{
    background:#f5f7fb;
    color:#333;
}

header{
    background:#1E3A8A;
    color:white;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:18px 70px;
    position:sticky;
    top:0;
    z-index:1000;
}

.logo{
    font-size:26px;
    font-weight:bold;
}

.logo i{
    margin-right:10px;
}

nav a{
    color:white;
    text-decoration:none;
    margin-left:22px;
    font-size:15px;
}

nav a:hover{
    color:#FFD700;
}

.wrapper{
    width:90%;
    max-width:650px;
    margin:40px auto;
}

.wrapper h1{
    color:#1E3A8A;
    margin-bottom:20px;
}

.alert{
    padding:14px;
    border-radius:8px;
    margin-bottom:20px;
}

.alert.error{ background:#fee2e2; color:#991b1b; }

form{
    background:white;
    border-radius:12px;
    box-shadow:0 10px 20px rgba(0,0,0,.06);
    padding:30px;
}

label{
    display:block;
    margin-top:16px;
    margin-bottom:8px;
    font-weight:600;
    font-size:14px;
}

input, textarea{
    width:100%;
    padding:12px;
    border:1px solid #ccc;
    border-radius:8px;
    font-size:15px;
    font-family:inherit;
}

.row{
    display:flex;
    gap:16px;
}

.row > div{
    flex:1;
}

button{
    margin-top:24px;
    width:100%;
    padding:15px;
    background:#1E3A8A;
    color:white;
    border:none;
    border-radius:8px;
    font-size:16px;
    cursor:pointer;
}

button:hover{
    background:#0f172a;
}

.back-link{
    display:inline-block;
    margin-bottom:16px;
    color:#1E3A8A;
    text-decoration:none;
    font-weight:600;
}

.image-upload{
    border:2px dashed #cbd5e1;
    border-radius:10px;
    padding:18px;
    text-align:center;
    cursor:pointer;
    position:relative;
    margin-top:10px;
}

.image-upload input[type="file"]{
    position:absolute;
    inset:0;
    opacity:0;
    cursor:pointer;
}

.image-upload i{
    font-size:22px;
    color:#94a3b8;
    margin-bottom:6px;
    display:block;
}

.image-upload p{
    color:#64748b;
    font-size:13px;
}

#previewBox{
    display:none;
    margin-top:14px;
}

#previewBox img{
    width:100%;
    height:220px;
    object-fit:cover;
    border-radius:10px;
    border:1px solid #e2e8f0;
}

</style>
</head>
<body>

<header>
     <div class="sidebar-brand"><i class="fa-solid fa-user-shield"></i> Admin</div>
   
    <nav>
        <a href="admindashboard.php">Dashboard</a>
        <a href="Adminevents.php">Events</a>
        <a href="Adminregistrations.php">Registrations</a>
        <a href="Adminlogout.php">Logout</a>
    </nav>
</header>

<div class="wrapper">

    <!-- <a href="Adminevents.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Events</a> -->

    <h1>Add New Event</h1>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert error">Please fill in all fields correctly.</div>
    <?php endif; ?>

    <!-- enctype is required for file uploads to work -->
    <form action="Addeventaction.php" method="POST" enctype="multipart/form-data">

        <label>Event Name</label>
        <input type="text" name="event_name" required>

        <div class="row">
            <div>
                <label>Event Date</label>
                <input type="date" name="event_date" required>
            </div>
            <div>
                <label>Event Time</label>
                <input type="time" name="event_time" required>
            </div>
        </div>

        <label>Venue</label>
        <input type="text" name="venue" required>

        <label>Event Image</label>
        <div class="image-upload" onclick="document.getElementById('imageInput').click();">
          </i>
            <p>Click to upload an image </p>
            <input type="file" name="event_image" id="imageInput" accept="image/*" onchange="previewImage(event)">
        </div>
        <div id="previewBox">
            <img id="previewImg" src="" alt="Image preview">
        </div>

        <label>Description</label>
        <textarea name="description" rows="4"></textarea>

        <label>Capacity (number of seats)</label>
        <input type="number" name="capacity" min="1" required>

        <button type="submit">Add Event</button>

    </form>

    <script>
    function previewImage(event) {
        var file = event.target.files[0];
        if (!file) return;

        var reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('previewBox').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
    </script>

</div>

</body>
</html>