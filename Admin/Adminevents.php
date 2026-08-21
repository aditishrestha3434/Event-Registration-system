<?php
// Step 1: Check admin is logged in
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Adminlogin.php");
    exit();
}

// Step 2: Connect to database
include '../config/db.php';

// Step 3: Fetch all events with a live count of how many people registered
$sql = "SELECT events.*, COUNT(registrations.id) AS registered_count
        FROM events
        LEFT JOIN registrations ON registrations.event_id = events.id
        GROUP BY events.id
        ORDER BY events.event_date ASC";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Events SmartEvents</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'calibri',sans-serif;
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

.page-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:22px;
}

.page-header h1{
    color:#1E3A8A;
}

.add-btn{
    background:#1E3A8A;
    color:white;
    padding:12px 20px;
    border-radius:8px;
    text-decoration:none;
    font-weight:600;
}

.add-btn:hover{
    background:#0f172a;
}

.alert{
    padding:14px;
    border-radius:8px;
    margin-bottom:20px;
}

.alert.success{ background:#dcfce7; color:#166534; }

.panel{
    background:white;
    border-radius:12px;
    box-shadow:0 10px 20px rgba(0,0,0,.06);
    padding:10px 25px;
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
}

th, td{
    padding:14px;
    text-align:left;
    border-bottom:1px solid #eee;
    white-space:nowrap;
}

th{
    color:#999;
    font-size:12px;
    text-transform:uppercase;
}

/* Thumbnail - object-fit:cover keeps every image a clean, consistent square
   regardless of the original photo's shape */
.thumb{
    width:50px;
    height:50px;
    object-fit:cover;
    border-radius:8px;
    display:block;
}

.badge{
    padding:5px 12px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
}

.badge.upcoming{ background:#DBEAFE; color:#1E3A8A; }
.badge.past{ background:#f1f5f9; color:#64748b; }

.action-icons a{
    display:inline-block;
    width:32px;
    height:32px;
    line-height:32px;
    text-align:center;
    border-radius:7px;
    margin-right:6px;
    text-decoration:none;
}

.action-icons .edit{ background:#DBEAFE; color:#2563EB; }
.action-icons .delete{ background:#fee2e2; color:#ef4444; }

.empty{
    text-align:center;
    color:#999;
    padding:40px;
}

@media(max-width:900px){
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
        <div class="sidebar-brand">
           <i class="fa-solid fa-user-shield">

            </i>  Admin</div>
        <nav>
            <a href="admindashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a href="Adminevents.php" class="active"><i class="fa-solid fa-calendar-days"></i> Events</a>
            <a href="Adminregistrations.php"><i class="fa-solid fa-clipboard-list"></i> Registrations</a>
            <a href="Adminlogout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">

        <div class="page-header">
            <h1>Manage Events</h1>
            <a href="addevent.php" class="add-btn"><i class="fa-solid fa-plus"></i> Add Event</a>
        </div>

        <?php if (isset($_GET['added'])): ?>
            <div class="alert success">Event added successfully.</div>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert success">Event updated successfully.</div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert success">Event deleted successfully.</div>
        <?php endif; ?>

        <div class="panel">

            <?php if (mysqli_num_rows($result) === 0): ?>

                <div class="empty">No events yet. Click "Add Event" to create your first one.</div>

            <?php else: ?>

                <table>
                    <tr>
                        <th>Image</th>
                        <th>Event Name</th>
                        <th>Date & Time</th>
                        <th>Venue</th>
                        <th>Fee</th>
                        <th>Registered</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <?php $is_upcoming = strtotime($row['event_date']) >= strtotime(date('Y-m-d')); ?>
                    <tr>
                        <td><img src="<?php echo htmlspecialchars($row['image_url']); ?>" class="thumb" alt=""></td>
                        <td><strong><?php echo htmlspecialchars($row['event_name']); ?></strong></td>
                        <td><?php echo date("M j, Y", strtotime($row['event_date'])); ?> &middot; <?php echo date("g:i A", strtotime($row['event_time'])); ?></td>
                        <td><?php echo htmlspecialchars($row['venue']); ?></td>
                        <td><?php echo ((float)$row['price'] > 0) ? 'Rs. ' . number_format((float)$row['price'], 2) : 'Free'; ?></td>
                        <td><?php echo $row['registered_count']; ?> / <?php echo $row['capacity']; ?></td>
                        <td>
                            <?php if ($is_upcoming): ?>
                                <span class="badge upcoming">Upcoming</span>
                            <?php else: ?>
                                <span class="badge past">Past</span>
                            <?php endif; ?>
                        </td>
                        <td class="action-icons">
                            <a href="Editevent.php?id=<?php echo $row['id']; ?>" class="edit" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <a href="deleteevent.php?id=<?php echo $row['id']; ?>" class="delete" title="Delete" onclick="return confirm('Delete this event? This will also remove its registrations.');"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>
</html>