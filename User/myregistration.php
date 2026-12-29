<?php
// Step 1: Start session and require login
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$is_logged_in = true;

// Step 2: Connect to database
include '../config/db.php';
// Step 3: Fetch this user's registrations, joined with event details
$stmt = mysqli_prepare($conn, "SELECT registrations.id, registrations.status, registrations.registered_at,
                                       registrations.payment_status, registrations.paid_amount,
                                       events.id AS event_id, events.event_name, events.event_date, events.venue, events.price
                                FROM registrations
                                JOIN events ON registrations.event_id = events.id
                                WHERE registrations.user_id = ?
                                ORDER BY events.event_date ASC");
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Registrations | SmartEvents</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Calibri','Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
}

body{
    background:#f5f7fb;
    color:#333;
}

header{
    background: rgba(15, 23, 42, 0.97);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 70px;
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
}

.logo{
    font-size: 26px;
    font-weight: 800;
    letter-spacing: -0.5px;
    white-space: nowrap;
}

.logo i{
    margin-right: 8px;
    color: #60a5fa;
}

nav a{
    color:white;
    text-decoration:none;
    margin-left:25px;
    font-size:16px;
    transition:.3s;
}

nav a:hover{
    color: #60a5fa;
}

.wrapper{
    width:88%;
    max-width:1000px;
    margin:40px auto;
}

.wrapper h1{
    color:#1E3A8A;
    margin-bottom:20px;
}

table{
    width:100%;
    border-collapse:collapse;
    background:white;
    border-radius:12px;
    overflow:hidden;
    box-shadow:0 10px 20px rgba(0,0,0,.08);
}

th, td{
    padding:15px;
    text-align:center;
    border-bottom:1px solid #eee;
}

th{
    background:#2563EB;
    color:white;
}

.badge{
    padding:6px 14px;
    border-radius:20px;
    color:#fff;
    font-size:13px;
    font-weight:600;
}

.badge.confirmed{ background:#22C55E; }
.badge.pending{ background:#F59E0B; }

.cancel-btn{
    padding:8px 16px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    background:#EF4444;
    color:white;
}

.cancel-btn:hover{
    background:#DC2626;
}

.empty{
    background:white;
    padding:40px;
    border-radius:12px;
    text-align:center;
    color:#666;
}

.alert{
    padding:14px;
    border-radius:8px;
    margin-bottom:20px;
}

.alert.success{ background:#dcfce7; color:#166534; }

@media(max-width:768px){
header{
    flex-direction:column;
    gap:15px;
    padding:20px;
}
.wrapper{
    width:94%;
}
table{
    font-size:13px;
}
}

</style>
</head>
<body>

<header>

<div class="logo">
<i class="fa-solid fa-calendar-days"></i>
SmartEvents
</div>

<nav>
<a href="index.php">Home</a>
<a href="event.php">Events</a>
<a href="myregistration.php">My Registration</a>
<a href="profile.php">Profile</a>
<a href="logout.php">Logout</a>
</nav>

</header>

<div class="wrapper">

    <h1>My Registered Events</h1>

    <?php if (isset($_GET['registered'])): ?>
        <div class="alert success">You're registered! It shows up in the table below.</div>
    <?php endif; ?>

    <?php if (isset($_GET['cancelled'])): ?>
        <div class="alert success">Registration cancelled.</div>
    <?php endif; ?>

    <?php if (isset($_GET['paid'])): ?>
        <div class="alert success">Payment successful! Your registration is now confirmed.</div>
    <?php endif; ?>

    <?php if (mysqli_num_rows($result) === 0): ?>

        <div class="empty">
            You haven't registered for any events yet. <a href="event.php" style="color:#2563EB; font-weight:bold;">Browse events</a>.
        </div>

    <?php else: ?>

        <table>
            <tr>
                <th>Event</th>
                <th>Date</th>
                <th>Venue</th>
                <th>Fee</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <?php $is_past = strtotime($row['event_date']) < strtotime(date('Y-m-d')); ?>
            <tr>
                <td><?php echo htmlspecialchars($row['event_name']); ?></td>
                <td><?php echo date("j F Y", strtotime($row['event_date'])); ?></td>
                <td><?php echo htmlspecialchars($row['venue']); ?></td>
                <td><?php echo ((float) $row['price'] > 0) ? 'Rs. ' . number_format((float) $row['price'], 2) : 'Free'; ?></td>
                <td>
                    <?php if ($row['payment_status'] === 'Completed'): ?>
                        <span class="badge confirmed">Paid</span>
                    <?php elseif ($row['payment_status'] === 'Pending'): ?>
                        <span class="badge pending">Unpaid</span>
                    <?php else: ?>
                        &mdash;
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($is_past): ?>
                        <span class="badge" style="background:#6366F1;">Completed</span>
                    <?php elseif ($row['status'] === 'Confirmed'): ?>
                        <span class="badge confirmed">Confirmed</span>
                    <?php else: ?>
                        <span class="badge pending">Pending</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="eventdetail.php?id=<?php echo $row['event_id']; ?>" style="margin-right:8px; color:#2563EB; font-weight:600;">View</a>
                    <?php if (!$is_past && $row['payment_status'] !== 'Completed' && (float)$row['price'] > 0): ?>

    <a href="payment.php?reg_id=<?php echo (int)$row['id']; ?>"
       style="margin-right:8px; color:#fff; background:#2563EB; padding:8px 14px; border-radius:6px; text-decoration:none; font-weight:600; display:inline-block;">
       Pay Now
    </a>

<?php endif; ?>
                    <?php if (!$is_past): ?>
                        <a href="cancelregistration.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Cancel this registration?');">
                            <button class="cancel-btn" type="button">Cancel</button>
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>

    <?php endif; ?>

</div>

</body>
</html>