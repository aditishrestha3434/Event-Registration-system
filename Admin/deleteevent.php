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

// Step 4: Look up the event first, so we know which image file to clean up
$lookup = mysqli_prepare($conn, "SELECT image_url FROM events WHERE id = ?");
mysqli_stmt_bind_param($lookup, "i", $id);
mysqli_stmt_execute($lookup);
$event = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));

// Step 5: Delete the event (registrations for this event are deleted automatically
// because of ON DELETE CASCADE in the database)
$stmt = mysqli_prepare($conn, "DELETE FROM events WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

// Step 6: If the image was an uploaded file (contains "uploads/"), delete it from disk too
// (external placeholder URLs like picsum.photos are left alone - nothing to delete)
if ($event && strpos($event['image_url'], 'uploads/') !== false && file_exists($event['image_url'])) {
    unlink($event['image_url']);
}

// Step 7: Redirect back to manage events
header("Location: Adminevents.php?deleted=1");
exit();
?>