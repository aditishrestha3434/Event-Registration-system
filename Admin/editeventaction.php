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
$id = $_POST['id'];
$event_name = $_POST['event_name'];
$event_date = $_POST['event_date'];
$event_time = $_POST['event_time'];
$venue = $_POST['venue'];
$description = $_POST['description'];
$capacity = $_POST['capacity'];

// Step 4: Start with the existing image (in case no new file is uploaded)
$image_url = $_POST['existing_image'];

// Step 5: If a new image was uploaded, use that instead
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
        $extension = pathinfo($_FILES['event_image']['name'], PATHINFO_EXTENSION);
        $unique_name = uniqid('event_') . '.' . $extension;
        $upload_path = $upload_dir . $unique_name;

        if (move_uploaded_file($_FILES['event_image']['tmp_name'], $upload_path)) {
            $image_url = $upload_path;
        }
    }
}

// Step 6: Use a prepared statement to safely update the data
$stmt = mysqli_prepare($conn, "UPDATE events SET event_name=?, event_date=?, event_time=?, venue=?, image_url=?, description=?, capacity=? WHERE id=?");
mysqli_stmt_bind_param($stmt, "ssssssii", $event_name, $event_date, $event_time, $venue, $image_url, $description, $capacity, $id);

// Step 7: Execute and redirect
if (mysqli_stmt_execute($stmt)) {
    header("Location: Adminevents.php?updated=1");
    exit();
} else {
    header("Location: Editevent.php?id=" . $id . "&error=1");
    exit();
}
?>