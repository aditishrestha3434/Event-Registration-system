<?php
// Step 1: Check admin is logged in
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Adminlogin.php");
    exit();
}

// Step 2: Connect to database
include '../config/db.php';

// Step 3: Get form values
$event_name = $_POST['event_name'];
$event_date = $_POST['event_date'];
$event_time = $_POST['event_time'];
$venue = $_POST['venue'];
$description = $_POST['description'];
$capacity = $_POST['capacity'];

// Step 4: Basic validation
if (empty($event_name) || empty($event_date) || empty($event_time) || empty($venue) || empty($capacity)) {
    header("Location: Addevent.php?error=1");
    exit();
}

// Step 5: Handle the image upload
// Default to a placeholder image in case nothing gets uploaded successfully below
$image_url = "https://picsum.photos/400/220?" . rand(1, 1000);

// The uploads folder lives at the project root (a sibling of Admin/, User/, and config/)
// so that both Admin pages and User pages can reach the same images via "../uploads/..."
$upload_dir = '../uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {

    $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $file_type = $_FILES['event_image']['type'];

    if (in_array($file_type, $allowed_types)) {
        // Step 6: Build a unique file name so uploads never overwrite each other
        $extension = pathinfo($_FILES['event_image']['name'], PATHINFO_EXTENSION);
        $unique_name = uniqid('event_') . '.' . $extension;
        $upload_path = $upload_dir . $unique_name;

        // Step 7: Move the uploaded file from its temporary location into /uploads
        if (move_uploaded_file($_FILES['event_image']['tmp_name'], $upload_path)) {
            $image_url = $upload_path;
        }
    }
}

// Step 8: Use a prepared statement to safely insert the data
$stmt = mysqli_prepare($conn, "INSERT INTO events (event_name, event_date, event_time, venue, description, capacity, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sssssis", $event_name, $event_date, $event_time, $venue, $description, $capacity, $image_url);

// Step 9: Execute and redirect
if (mysqli_stmt_execute($stmt)) {
    header("Location: Adminevents.php?added=1");
    exit();
} else {
    header("Location: Addevent.php?error=1");
    exit();
}
?>