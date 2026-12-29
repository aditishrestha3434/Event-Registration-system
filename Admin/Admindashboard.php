<?php
// Step 1: Check admin is logged in
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Adminlogin.php");
    exit();
}

// Step 2: Connect to database
include '../config/db.php';

// Step 3: Get total number of events
$event_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM events");
$total_events = mysqli_fetch_assoc($event_result)['total'];

// Step 4: Get total number of registered users
$user_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
$total_users = mysqli_fetch_assoc($user_result)['total'];

// Step 5: Get total number of registrations
$reg_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM registrations");
$total_registrations = mysqli_fetch_assoc($reg_result)['total'];

// Step 6: Get number of upcoming events
$upcoming_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM events WHERE event_date >= CURDATE()");
$upcoming_events = mysqli_fetch_assoc($upcoming_result)['total'];

// Step 6b: Get total revenue collected from completed payments
$revenue_result = mysqli_query($conn, "SELECT COALESCE(SUM(paid_amount), 0) AS total FROM registrations WHERE payment_status = 'Completed'");
$total_revenue = mysqli_fetch_assoc($revenue_result)['total'];

// Step 7: Get the 5 most recent registrations
$recent_sql = "SELECT users.full_name, users.email, events.event_name, registrations.registered_at
               FROM registrations
               JOIN users ON registrations.user_id = users.id
               JOIN events ON registrations.event_id = events.id
               ORDER BY registrations.registered_at DESC
               LIMIT 5";
$recent_result = mysqli_query($conn, $recent_sql);

// Step 8: Work out which month to show for the main dashboard calendar
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');

$first_day_timestamp = mktime(0, 0, 0, $month, 1, $year);
$days_in_month       = (int)date('t', $first_day_timestamp);
$first_day_of_week   = (int)date('w', $first_day_timestamp); // 0 = Sunday
$month_label         = date('F Y', $first_day_timestamp);

// Navigation links
$prev_month = $month - 1; $prev_year = $year;
if ($prev_month < 1) { $prev_month = 12; $prev_year--; }
$next_month = $month + 1; $next_year = $year;
if ($next_month > 12) { $next_month = 1; $next_year++; }

// Step 9: Fetch events for the calendar month
$month_start = sprintf('%04d-%02d-01', $year, $month);
$month_end   = sprintf('%04d-%02d-%02d', $year, $month, $days_in_month);
$cal_stmt = mysqli_prepare($conn, "SELECT id, event_name, event_date, event_time FROM events WHERE event_date BETWEEN ? AND ? ORDER BY event_date ASC, event_time ASC");
mysqli_stmt_bind_param($cal_stmt, "ss", $month_start, $month_end);
mysqli_stmt_execute($cal_stmt);
$cal_result = mysqli_stmt_get_result($cal_stmt);

$events_by_day = [];
while ($row = mysqli_fetch_assoc($cal_result)) {
    $day_num = (int)date('j', strtotime($row['event_date']));
    $events_by_day[$day_num][] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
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

/* ---- Vertical sidebar layout ---- */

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

/* ---- Page content ---- */

.main-content h1{
    color:#1E3A8A;
    margin-bottom:20px;
}

.cards{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;
    margin-bottom:30px;
}

.card{
    background:white;
    padding:22px;
    border-radius:12px;
    box-shadow:0 10px 20px rgba(0,0,0,.06);
    display:flex;
    align-items:center;
    gap:15px;
}

.card i{
    font-size:26px;
    color:#1E3A8A;
    background:#DBEAFE;
    padding:14px;
    border-radius:10px;
}

.card h2{
    font-size:26px;
    color:#1E3A8A;
}

.card p{
    color:#666;
    font-size:13px;
}

.quick-links{
    display:flex;
    gap:15px;
    margin-bottom:30px;
}

.quick-links a{
    background:#1E3A8A;
    color:white;
    padding:12px 20px;
    border-radius:8px;
    text-decoration:none;
    font-weight:600;
    font-size:14px;
}

.quick-links a:hover{
    background:#0f172a;
}

.quick-links a.secondary{
    background:white;
    color:#1E3A8A;
    border:2px solid #1E3A8A;
}

.panel{
    background:white;
    border-radius:12px;
    box-shadow:0 10px 20px rgba(0,0,0,.06);
    padding:20px;
    margin-bottom:30px;
}

/* Reduced width panel specifically for the calendar */
.calendar-panel {
    max-width: 650px;
}

.panel-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:18px;
}

.panel-header h2{
    color:#1E3A8A;
    font-size:19px;
}

.panel-header a{
    color:#1E3A8A;
    text-decoration:none;
    font-weight:bold;
    font-size:14px;
}

/* ---- Compact Google Calendar Style ---- */

.calendar-toolbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:12px;
}

.calendar-toolbar h2{
    font-size:16px;
    color:#1E3A8A;
}

.nav-buttons{
    display:flex;
    align-items:center;
    gap:6px;
}

.nav-buttons a, .today-btn{
    display:inline-block;
    padding:4px 10px;
    border-radius:4px;
    background:#DBEAFE;
    color:#1E3A8A;
    text-decoration:none;
    font-size:12px;
    font-weight:600;
}

.nav-buttons a:hover, .today-btn:hover{
    background:#1E3A8A;
    color:white;
}

table.cal{
    width:100%;
    border-collapse:collapse;
    table-layout:fixed;
}

table.cal th{
    padding:6px;
    font-size:11px;
    color:dark blue;
    text-transform:uppercase;
    text-align:left;
    border-bottom:1px solid #eee;
}

table.cal td{
    vertical-align:top;
    height:55px;
    border:1px solid #eee;
    padding:4px;
}

table.cal td.other-month{
    background:#fafbfc;
}

table.cal td{
    position:relative;
}

.add-day-btn{
    position:absolute;
    top:2px;
    right:2px;
    width:14px;
    height:14px;
    line-height:14px;
    text-align:center;
    border-radius:50%;
    background:#DBEAFE;
    color:#1E3A8A;
    font-size:9px;
    text-decoration:none;
    opacity:0;
    transition:opacity .15s;
}

table.cal td:hover .add-day-btn{
    opacity:1;
}

.add-day-btn:hover{
    background:#1E3A8A;
    color:white;
}

.day-number{
    font-size:11px;
    color:dark blue;
    margin-bottom:2px;
    font-weight:600;
}

td.today .day-number{
    color:white;
    background:#1E3A8A;
    display:inline-block;
    width:18px;
    height:18px;
    line-height:18px;
    text-align:center;
    border-radius:50%;
}

.event-bar{
    display:block;
    font-size:10px;
    font-weight:600;
    color:#1E3A8A;
    background:#DBEAFE;
    padding:2px 4px;
    border-radius:3px;
    margin-bottom:2px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
    text-decoration:none;
}

.event-bar:hover{
    background:#1E3A8A;
    color:white;
}

/* ---- Recent Registrations Table ---- */

table.recent-table{
    width:100%;
    border-collapse:collapse;
}

table.recent-table th, table.recent-table td{
    padding:12px;
    text-align:left;
    border-bottom:1px solid #eee;
}

table.recent-table th{
    color:#999;
    font-size:12px;
    text-transform:uppercase;
}

.empty{
    text-align:center;
    color:#999;
    padding:30px;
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
.cards{
    grid-template-columns:repeat(2,1fr);
}
.calendar-panel {
    max-width: 100%;
}
}
</style>
</head>
<body>

<div class="admin-layout">

    <div class="sidebar">
        <div class="sidebar-brand"><i class="fa-solid fa-user-shield"></i> Admin</div>
        <nav>
            <a href="Admindashboard.php" class="active"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a href="Adminevents.php"><i class="fa-solid fa-calendar-days"></i> Events</a>
            <a href="Adminregistrations.php"><i class="fa-solid fa-clipboard-list"></i> Registrations</a>
            <a href="Adminlogout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">

        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></h1>

        <div class="cards">
            <div class="card">
                <i class="fa-solid fa-calendar-days"></i>
                <div>
                    <h2><?php echo $total_events; ?></h2>
                    <p>Total Events</p>
                </div>
            </div>
            <div class="card">
                <i class="fa-solid fa-clock"></i>
                <div>
                    <h2><?php echo $upcoming_events; ?></h2>
                    <p>Upcoming Events</p>
                </div>
            </div>
            <div class="card">
                <i class="fa-solid fa-users"></i>
                <div>
                    <h2><?php echo $total_users; ?></h2>
                    <p>Registered Users</p>
                </div>
            </div>
            <div class="card">
                <i class="fa-solid fa-clipboard-list"></i>
                <div>
                    <h2><?php echo $total_registrations; ?></h2>
                    <p>Total Registrations</p>
                </div>
            </div>
            <div class="card">
                <i class="fa-solid fa-sack-dollar"></i>
                <div>
                    <h2>Rs. <?php echo number_format((float) $total_revenue, 2); ?></h2>
                    <p>Revenue Collected</p>
                </div>
            </div>
        </div>

        <div class="quick-links">
            <a href="Addevent.php"><i class="fa-solid fa-plus"></i> Add Event</a>
            <a href="Adminevents.php" class="secondary">Manage Events</a>
            <a href="Adminregistrations.php" class="secondary">View Registrations</a>
        </div>

        <!-- Reduced Width Calendar Panel -->
        <div class="panel calendar-panel">
            <div class="calendar-toolbar">
                <h2><?php echo $month_label; ?></h2>
                <div class="nav-buttons">
                    <a href="Admindashboard.php?month=<?php echo (int)date('n'); ?>&year=<?php echo (int)date('Y'); ?>" class="today-btn">Today</a>
                    <a href="Admindashboard.php?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>"><i class="fa-solid fa-chevron-left"></i></a>
                    <a href="Admindashboard.php?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>"><i class="fa-solid fa-chevron-right"></i></a>
                </div>
            </div>

            <table class="cal">
                <tr>
                    <th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th>
                </tr>

                <?php
                $day_counter = 1;
                $total_cells = $first_day_of_week + $days_in_month;
                $total_rows  = ceil($total_cells / 7);
                ?>

                <?php for ($row = 0; $row < $total_rows; $row++): ?>
                <tr>
                    <?php for ($col = 0; $col < 7; $col++): ?>
                        <?php
                        $cell_index   = ($row * 7) + $col;
                        $is_valid_day = $cell_index >= $first_day_of_week && $day_counter <= $days_in_month;
                        $is_today     = $is_valid_day && ($year == date('Y') && $month == date('n') && $day_counter == date('j'));
                        ?>
                        <td class="<?php echo !$is_valid_day ? 'other-month' : ''; ?> <?php echo $is_today ? 'today' : ''; ?>">
                            <?php if ($is_valid_day): ?>
                                <div class="day-number"><?php echo $day_counter; ?></div>

                                <?php
                                $cell_date = sprintf('%04d-%02d-%02d', $year, $month, $day_counter);
                                ?>
                                <a href="Addevent.php?date=<?php echo $cell_date; ?>" class="add-day-btn" title="Add event on this day"><i class="fa-solid fa-plus"></i></a>

                                <?php if (isset($events_by_day[$day_counter])): ?>
                                    <?php foreach ($events_by_day[$day_counter] as $event): ?>
                                        <a href="Editevent.php?id=<?php echo $event['id']; ?>" class="event-bar" title="<?php echo htmlspecialchars($event['event_name']); ?>">
                                            <?php echo htmlspecialchars($event['event_name']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <?php $day_counter++; ?>
                            <?php endif; ?>
                        </td>
                    <?php endfor; ?>
                </tr>
                <?php endfor; ?>
            </table>
        </div>

        <!-- Recent Registrations -->
        <div class="panel">
            <div class="panel-header">
                <h2>Recent Registrations</h2>
                <a href="Adminregistrations.php">View All</a>
            </div>

            <?php if (mysqli_num_rows($recent_result) === 0): ?>
                <div class="empty">No registrations yet.</div>
            <?php else: ?>
                <table class="recent-table">
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Event</th>
                        <th>Date</th>
                    </tr>
                    <?php while ($row = mysqli_fetch_assoc($recent_result)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['event_name']); ?></td>
                        <td><?php echo date("j M Y", strtotime($row['registered_at'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            <?php endif; ?>
        </div>

    </div>

</div>

</body>
</html>