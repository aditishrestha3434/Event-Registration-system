<?php
// Step 1: Check admin is logged in
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Adminlogin.php");
    exit();
}

// Step 2: Connect to database
include '../config/db.php';

// Step 3: Get event id from URL
$id = $_GET['id'];

// Step 4: Fetch the event details
$stmt = mysqli_prepare($conn, "SELECT * FROM events WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$event = mysqli_fetch_assoc($result);

// Step 5: If no event found, go back to manage events
if (!$event) {
    header("Location: Adminevents.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Event | EventHub Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
}

body{
    background:#f5f7fb;
    color:#333;
}

.admin-layout{
    display:flex;
    min-height:100vh;
}

.sidebar{
    width:250px;
    flex-shrink:0;
    background:linear-gradient(180deg,#1E3A8A,#0f172a);
    color:white;
    padding:24px 16px;
    position:sticky;
    top:0;
    height:100vh;
}

.sidebar-brand{
    display:flex;
    align-items:center;
    gap:10px;
    font-size:18px;
    font-weight:700;
    padding:6px 8px;
    margin-bottom:26px;
}

.sidebar nav a{
    display:flex;
    align-items:center;
    gap:12px;
    color:#cbd5f5;
    padding:12px;
    border-radius:8px;
    font-size:14px;
    font-weight:500;
    margin-bottom:4px;
    text-decoration:none;
}

.sidebar nav a:hover{
    background:rgba(255,255,255,.08);
    color:white;
}

.sidebar nav a.active{
    background:white;
    color:#1E3A8A;
    font-weight:700;
}

.main-content{
    flex:1;
    padding:36px 44px;
}

.main-content h1{
    color:#1E3A8A;
    margin-bottom:20px;
}

.wrapper{
    max-width:650px;
}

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

/* Current image - object-fit:cover so it always fills the frame cleanly */
.current-image img{
    width:100%;
    height:220px;
    object-fit:cover;
    border-radius:10px;
    border:1px solid #e2e8f0;
}

.current-image p{
    font-size:12px;
    color:#94a3b8;
    margin-top:6px;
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

{
.admin-layout{
    flex-direction:column;
}
.sidebar{
    width:100%;
    height:auto;
    position:static;
}
}

</style>
</head>
<body>

<div class="admin-layout">

    <div class="sidebar">
        <div class="sidebar-brand"></i> Smartevent Admin</div>
        <nav>
            <a href="Admindashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a href="Adminevents.php" class="active"><i class="fa-solid fa-calendar-days"></i> Events</a>
            <a href="Adminregistrations.php"><i class="fa-solid fa-clipboard-list"></i> Registrations</a>
            <a href="Adminlogout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">

        <div class="wrapper">

            <a href="Adminevents.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Events</a>

            <h1>Edit Event</h1>

            <!-- enctype is required for file uploads to work -->
            <form action="editeventaction.php" method="POST" enctype="multipart/form-data">

                <input type="hidden" name="id" value="<?php echo $event['id']; ?>">
                <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($event['image_url']); ?>">

                <label>Event Name</label>
                <input type="text" name="event_name" value="<?php echo htmlspecialchars($event['event_name']); ?>" required>

                <div class="row">
                    <div>
                        <label>Event Date</label>
                        <input type="date" name="event_date" value="<?php echo $event['event_date']; ?>" required>
                    </div>
                    <div>
                        <label>Event Time</label>
                        <input type="time" name="event_time" value="<?php echo $event['event_time']; ?>" required>
                    </div>
                </div>

                <label>Venue</label>
                <input type="text" name="venue" value="<?php echo htmlspecialchars($event['venue']); ?>" required>

                <label>Current Image</label>
                <div class="current-image">
                    <img src="<?php echo htmlspecialchars($event['image_url']); ?>" alt="Current event image">
                    <p>Upload a new image below only if you want to replace this one.</p>
                </div>

                <div class="image-upload" onclick="document.getElementById('imageInput').click();">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <p>Click to upload a new image (JPG, PNG, or WEBP)</p>
                    <input type="file" name="event_image" id="imageInput" accept="image/*" onchange="previewImage(event)">
                </div>
                <div id="previewBox">
                    <img id="previewImg" src="" alt="New image preview">
                </div>

                <label>Description</label>
                <textarea name="description" rows="4"><?php echo htmlspecialchars($event['description']); ?></textarea>

                <label>Capacity</label>
                <input type="number" name="capacity" min="1" value="<?php echo $event['capacity']; ?>" required>
<label>Registration Fee (Rs.)</label>

<input
    type="number"
    name="price"
    min="0"
    step="0.01"
    value="<?php echo htmlspecialchars($event['price']); ?>"
    required
>

<small style="color:#64748b;">
    Enter 0 for a free event.
</small>
                <
                <button type="submit">Update Event</button>

            </form>

        </div>

    </div>

</div>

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

</body>
</html>