<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Adminlogin.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Event | SmartEvent Admin</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Calibri,Arial,sans-serif;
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
    background:linear-gradient(180deg,#1E3A8A,#0f172a);
    color:white;
    padding:24px 16px;
    position:sticky;
    top:0;
    height:100vh;
}

.sidebar-brand{
    font-size:18px;
    font-weight:700;
    margin-bottom:26px;
}

.sidebar nav a{
    display:flex;
    align-items:center;
    gap:12px;
    color:#cbd5f5;
    padding:12px;
    border-radius:8px;
    text-decoration:none;
    margin-bottom:5px;
}

.sidebar nav a:hover,
.sidebar nav a.active{
    background:white;
    color:#1E3A8A;
}

.main-content{
    flex:1;
    padding:40px;
}

.wrapper{
    max-width:700px;
    margin:auto;
}

.wrapper h1{
    color:#1E3A8A;
    margin-bottom:20px;
}

form{
    background:white;
    padding:30px;
    border-radius:12px;
    box-shadow:0 10px 20px rgba(0,0,0,.06);
}

label{
    display:block;
    margin-top:16px;
    margin-bottom:8px;
    font-weight:600;
}

input,
textarea{
    width:100%;
    padding:12px;
    border:1px solid #ccc;
    border-radius:8px;
    font-size:15px;
}

.row{
    display:flex;
    gap:16px;
}

.row > div{
    flex:1;
}

.price-help{
    font-size:12px;
    color:#64748b;
    margin-top:5px;
}

.image-upload{
    border:2px dashed #cbd5e1;
    border-radius:10px;
    padding:20px;
    text-align:center;
    cursor:pointer;
    margin-top:10px;
    position:relative;
}

.image-upload input{
    position:absolute;
    inset:0;
    opacity:0;
    cursor:pointer;
}

.image-upload i{
    font-size:25px;
    color:#94a3b8;
}

.image-upload p{
    margin-top:8px;
    color:#64748b;
}

#previewBox{
    display:none;
    margin-top:15px;
}

#previewBox img{
    width:100%;
    height:220px;
    object-fit:cover;
    border-radius:10px;
}

button{
    width:100%;
    padding:15px;
    margin-top:25px;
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

.alert{
    background:#fee2e2;
    color:#991b1b;
    padding:14px;
    border-radius:8px;
    margin-bottom:20px;
}

@media(max-width:800px){

    .admin-layout{
        flex-direction:column;
    }

    .sidebar{
        width:100%;
        height:auto;
        position:static;
    }

    .row{
        flex-direction:column;
        gap:0;
    }

    .main-content{
        padding:20px;
    }

}

</style>

</head>

<body>

<div class="admin-layout">

    <div class="sidebar">

        <div class="sidebar-brand">
            <i class="fa-solid fa-user-shield"></i>
            Admin
        </div>

        <nav>

            <a href="Admindashboard.php">
                <i class="fa-solid fa-gauge"></i>
                Dashboard
            </a>

            <a href="Adminevents.php" class="active">
                <i class="fa-solid fa-calendar-days"></i>
                Events
            </a>

            <a href="Adminregistrations.php">
                <i class="fa-solid fa-clipboard-list"></i>
                Registrations
            </a>

            <a href="Adminlogout.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                Logout
            </a>

        </nav>

    </div>


    <div class="main-content">

        <div class="wrapper">

            <h1>Add New Event</h1>

            <?php if (isset($_GET['error'])): ?>

                <div class="alert">
                    Please fill in all fields correctly.
                </div>

            <?php endif; ?>


            <form
                action="Addeventaction.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <label>Event Name</label>

                <input
                    type="text"
                    name="event_name"
                    required
                >


                <div class="row">

                    <div>

                        <label>Event Date</label>

                        <input
                            type="date"
                            name="event_date"
                            value="<?php
                                if (isset($_GET['date'])) {
                                    $d = DateTime::createFromFormat('Y-m-d', $_GET['date']);
                                    if ($d && $d->format('Y-m-d') === $_GET['date']) {
                                        echo htmlspecialchars($_GET['date']);
                                    }
                                }
                            ?>"
                            required
                        >

                    </div>


                    <div>

                        <label>Event Time</label>

                        <input
                            type="time"
                            name="event_time"
                            required
                        >

                    </div>

                </div>


                <label>Venue</label>

                <input
                    type="text"
                    name="venue"
                    required
                >


                <!-- PAYMENT FEE -->

                <label>
                    Registration Fee (Rs.)
                </label>

                <input
                    type="number"
                    name="price"
                    min="0"
                    step="0.01"
                    value="0"
                    required
                >

                <div class="price-help">
                    Enter 0 if the event is free.
                    Example: 500 means Rs. 500.
                </div>


                <label>Event Image</label>

                <div
                    class="image-upload"
                    onclick="document.getElementById('imageInput').click();"
                >

                    <i class="fa-solid fa-cloud-arrow-up"></i>

                    <p>
                        Click to upload event image
                    </p>

                    <input
                        type="file"
                        name="event_image"
                        id="imageInput"
                        accept="image/*"
                        onchange="previewImage(event)"
                    >

                </div>


                <div id="previewBox">

                    <img
                        id="previewImg"
                        src=""
                        alt="Image preview"
                    >

                </div>


                <label>Description</label>

                <textarea
                    name="description"
                    rows="5"
                ></textarea>


                <label>
                    Capacity
                </label>

                <input
                    type="number"
                    name="capacity"
                    min="1"
                    required
                >


                <button type="submit">

                    <i class="fa-solid fa-plus"></i>
                    Add Event

                </button>

            </form>

        </div>

    </div>

</div>


<script>

function previewImage(event){

    const file =
        event.target.files[0];

    if(!file){
        return;
    }

    const reader =
        new FileReader();

    reader.onload =
        function(e){

            document.getElementById(
                "previewImg"
            ).src = e.target.result;

            document.getElementById(
                "previewBox"
            ).style.display = "block";

        };

    reader.readAsDataURL(file);

}

</script>

</body>

</html>