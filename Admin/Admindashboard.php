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

// Step 7: Get the 5 most recent registrations
$recent_sql = "SELECT users.full_name, users.email, events.event_name, registrations.registered_at
               FROM registrations
               JOIN users ON registrations.user_id = users.id
               JOIN events ON registrations.event_id = events.id
               ORDER BY registrations.registered_at DESC
               LIMIT 5";
$recent_result = mysqli_query($conn, $recent_sql);

// Step 8: Figure out which month to show in the mini calendar widget (defaults to current month)
$cal_month = isset($_GET['cmonth']) ? (int)$_GET['cmonth'] : (int)date('n');
$cal_year  = isset($_GET['cyear'])  ? (int)$_GET['cyear']  : (int)date('Y');
if ($cal_month < 1)  { $cal_month = 12; $cal_year--; }
if ($cal_month > 12) { $cal_month = 1;  $cal_year++; }

$prev_cal_month = $cal_month - 1; $prev_cal_year = $cal_year;
if ($prev_cal_month < 1) { $prev_cal_month = 12; $prev_cal_year--; }
$next_cal_month = $cal_month + 1; $next_cal_year = $cal_year;
if ($next_cal_month > 12) { $next_cal_month = 1; $next_cal_year++; }

// Step 9: Get every day in that month that has at least one event, so the widget can mark it with a dot
$days_stmt = mysqli_prepare($conn, "SELECT DISTINCT DAY(event_date) AS d FROM events WHERE MONTH(event_date) = ? AND YEAR(event_date) = ?");
mysqli_stmt_bind_param($days_stmt, "ii", $cal_month, $cal_year);
mysqli_stmt_execute($days_stmt);
$days_result = mysqli_stmt_get_result($days_stmt);
$days_with_events = [];
while ($row = mysqli_fetch_assoc($days_result)) {
    $days_with_events[(int)$row['d']] = true;
}

$first_weekday   = (int)date('w', mktime(0, 0, 0, $cal_month, 1, $cal_year));
$days_in_month   = (int)date('t', mktime(0, 0, 0, $cal_month, 1, $cal_year));
$prev_month_days = (int)date('t', mktime(0, 0, 0, $cal_month - 1, 1, $cal_year));
$today_day       = ((int)date('n') === $cal_month && (int)date('Y') === $cal_year) ? (int)date('j') : null;
$cal_month_label = date('F Y', mktime(0, 0, 0, $cal_month, 1, $cal_year));

// Step 10: Work out which date is currently selected (defaults to today).
// Clicking any day in the mini calendar passes ?date=YYYY-MM-DD, which we validate before using.
$today_sql_date = date('Y-m-d');
$selected_date = $today_sql_date;
if (isset($_GET['date'])) {
    $candidate = $_GET['date'];
    $d = DateTime::createFromFormat('Y-m-d', $candidate);
    if ($d && $d->format('Y-m-d') === $candidate) {
        $selected_date = $candidate;
    }
}
$selected_day_num   = (int)date('j', strtotime($selected_date));
$selected_month_num = (int)date('n', strtotime($selected_date));
$selected_year_num  = (int)date('Y', strtotime($selected_date));
$is_selected_today  = ($selected_date === $today_sql_date);

// Step 11: Get events for the selected date, to list under the mini calendar
$sel_stmt = mysqli_prepare($conn, "SELECT id, event_name, event_time, venue FROM events WHERE event_date = ? ORDER BY event_time ASC");
mysqli_stmt_bind_param($sel_stmt, "s", $selected_date);
mysqli_stmt_execute($sel_stmt);
$today_events_result = mysqli_stmt_get_result($sel_stmt);
$today_events = [];
while ($row = mysqli_fetch_assoc($today_events_result)) {
    $today_events[] = $row;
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

body{
    background:#f5f7fb;
    color:#333;
}

/* ---- Vertical sidebar layout, shared across all admin pages ---- */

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
    margin-bottom:6px;
}

.subtitle{
    color:#666;
    margin-bottom:25px;
}

.cards{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;
    margin-bottom:35px;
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

.panel{
    background:white;
    border-radius:12px;
    box-shadow:0 10px 20px rgba(0,0,0,.06);
    padding:25px;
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

table{
    width:100%;
    border-collapse:collapse;
}

th, td{
    padding:12px;
    text-align:left;
    border-bottom:1px solid #eee;
}

th{
    color:#999;
    font-size:12px;
    text-transform:uppercase;
}

.empty{
    text-align:center;
    color:#999;
    padding:30px;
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

/* ---- Dashboard bottom row: Recent Registrations + Calendar side by side ---- */

.dashboard-grid{
    display:grid;
    grid-template-columns:1.4fr 1fr;
    gap:20px;
    align-items:start;
}

/* ---- Mini calendar widget ---- */

.cal-widget-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:16px;
}

.cal-widget-header h2{
    color:#1E3A8A;
    font-size:19px;
}

.cal-widget-header .cal-nav{
    display:flex;
    align-items:center;
    gap:6px;
}

.cal-widget-header .cal-nav a{
    width:26px;
    height:26px;
    border-radius:6px;
    display:flex;
    align-items:center;
    justify-content:center;
    color:#1E3A8A;
    text-decoration:none;
    font-size:12px;
}

.cal-widget-header .cal-nav a:hover{
    background:#DBEAFE;
}

.cal-widget-header .cal-nav span{
    font-size:13px;
    font-weight:600;
    color:#1E3A8A;
    min-width:100px;
    text-align:center;
}

.mini-cal-grid{
    display:grid;
    grid-template-columns:repeat(7,1fr);
    row-gap:6px;
    text-align:center;
    margin-bottom:20px;
}

.mini-cal-grid .dow{
    font-size:11px;
    font-weight:700;
    color:#999;
    padding-bottom:4px;
}

.mini-cal-grid .day{
    position:relative;
    font-size:13px;
    color:#333;
    padding:8px 0;
    border-radius:50%;
    text-decoration:none;
}

.mini-cal-grid .day.dim{
    color:#ccc;
}

.mini-cal-grid .day:hover:not(.today){
    background:#DBEAFE;
}

.mini-cal-grid .day.today{
    background:#1E3A8A;
    color:white;
    font-weight:700;
}

.mini-cal-grid .day.selected{
    background:#DBEAFE;
    color:#1E3A8A;
    font-weight:700;
    box-shadow:inset 0 0 0 2px #9494b1;
}

.mini-cal-grid .day .dot{
    position:absolute;
    bottom:1px;
    left:50%;
    transform:translateX(-50%);
    width:5px;
    height:5px;
    border-radius:50%;
    background:#F59E0B;
}

.mini-cal-grid .day.today .dot{
    background:#FFD700;
}

.today-events-title{
    font-size:13px;
    font-weight:700;
    color:#999;
    text-transform:uppercase;
    letter-spacing:.5px;
    margin-bottom:10px;
}

.today-event-row{
    display:flex;
    gap:12px;
    padding:10px 0;
    border-top:1px solid #eee;
    text-decoration:none;
    color:#333;
}

.today-event-row:first-of-type{
    border-top:none;
}

.today-event-row .time-badge{
    flex-shrink:0;
    background:#DBEAFE;
    color:#1E3A8A;
    font-size:11px;
    font-weight:700;
    padding:6px 8px;
    border-radius:6px;
    height:fit-content;
    white-space:nowrap;
}

.today-event-row .ev-name{
    font-size:13.5px;
    font-weight:600;
}

.today-event-row .ev-venue{
    font-size:12px;
    color:#999;
}

.no-events-today{
    text-align:center;
    color:#999;
    font-size:13px;
    padding:16px 0 4px;
}

@media(max-width:1100px){
.dashboard-grid{
    grid-template-columns:1fr;
}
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
}

</style>
</head>
<body>

<div class="admin-layout">

    <div class="sidebar">
        <div class="sidebar-brand"><i class="fa-solid fa-user-shield"></i> Admin</div>
        <nav>
            <a href="admindashboard.php" class="active"><i class="fa-solid fa-gauge"></i> Dashboard</a>
            <a href="Adminevents.php"><i class="fa-solid fa-calendar-days"></i> Events</a>
            <a href="Adminregistrations.php"><i class="fa-solid fa-clipboard-list"></i> Registrations</a>
            <a href="Adminlogout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">

        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></h1>
        <!-- //<p class="subtitle">Here's what's happening across Smart event.</p> -->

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
        </div>

        <div class="quick-links">
            <a href="Addevent.php"><i class="fa-solid fa-plus"></i> Add Event</a>
            <a href="Adminevents.php" class="secondary">Manage Events</a>
            <a href="Adminregistrations.php" class="secondary">View Registrations</a>
        </div>

        <div class="dashboard-grid">

            <div class="panel">
                <div class="panel-header">
                    <h2>Recent Registrations</h2>
                    <a href="Adminregistrations.php">View All</a>
                </div>

                <?php if (mysqli_num_rows($recent_result) === 0): ?>
                    <div class="empty">No registrations yet.</div>
                <?php else: ?>
                    <table>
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

            <div class="panel">
                <div class="cal-widget-header">
                    <h2>Calendar</h2>
                    <div class="cal-nav">
                        <a href="Admindashboard.php?cmonth=<?php echo $prev_cal_month; ?>&cyear=<?php echo $prev_cal_year; ?>"><i class="fa-solid fa-chevron-left"></i></a>
                        <span><?php echo $cal_month_label; ?></span>
                        <a href="Admindashboard.php?cmonth=<?php echo $next_cal_month; ?>&cyear=<?php echo $next_cal_year; ?>"><i class="fa-solid fa-chevron-right"></i></a>
                    </div>
                </div>

                <div class="mini-cal-grid">
                    <div class="dow">Sun</div><div class="dow">Mon</div><div class="dow">Tue</div><div class="dow">Wed</div><div class="dow">Thu</div><div class="dow">Fri</div><div class="dow">Sat</div>

                    <?php
                    // Leading days from the previous month
                    for ($i = $first_weekday - 1; $i >= 0; $i--) {
                        echo '<div class="day dim">' . ($prev_month_days - $i) . '</div>';
                    }
                    // Days of the displayed month - each one links back here with its own date selected
                    for ($d = 1; $d <= $days_in_month; $d++) {
                        $is_today = ($d === $today_day);
                        $is_selected = ($d === $selected_day_num && $cal_month === $selected_month_num && $cal_year === $selected_year_num);
                        $classes = 'day' . ($is_today ? ' today' : '') . ($is_selected && !$is_today ? ' selected' : '');
                        $dot = isset($days_with_events[$d]) ? '<span class="dot"></span>' : '';
                        $day_date = sprintf('%04d-%02d-%02d', $cal_year, $cal_month, $d);
                        echo '<a class="' . $classes . '" href="Admindashboard.php?cmonth=' . $cal_month . '&cyear=' . $cal_year . '&date=' . $day_date . '">' . $d . $dot . '</a>';
                    }
                    // Trailing days from the next month
                    $total = $first_weekday + $days_in_month;
                    $remaining = (7 - ($total % 7)) % 7;
                    for ($i = 1; $i <= $remaining; $i++) {
                        echo '<div class="day dim">' . $i . '</div>';
                    }
                    ?>
                </div>

                <div class="today-events-title">
                    <?php echo $is_selected_today ? "Today's Events" : 'Events on ' . date('j M Y', strtotime($selected_date)); ?>
                </div>

                <?php if (empty($today_events)): ?>
                    <div class="no-events-today">No result found.</div>
                <?php else: ?>
                    <?php foreach ($today_events as $ev): ?>
                        <a class="today-event-row" href="Editevent.php?id=<?php echo $ev['id']; ?>">
                            <span class="time-badge"><?php echo date('g:i A', strtotime($ev['event_time'])); ?></span>
                            <span>
                                <span class="ev-name"><?php echo htmlspecialchars($ev['event_name']); ?></span><br>
                                <span class="ev-venue"><?php echo htmlspecialchars($ev['venue']); ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>

    </div>

</div>

</body>
</html>