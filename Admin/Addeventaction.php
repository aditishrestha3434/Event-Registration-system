<?php

session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Adminlogin.php");
    exit();
}

include '../config/db.php';


/*
|--------------------------------------------------------------------------
| Get form values
|--------------------------------------------------------------------------
*/

$event_name = trim($_POST['event_name'] ?? '');
$event_date = $_POST['event_date'] ?? '';
$event_time = $_POST['event_time'] ?? '';
$venue = trim($_POST['venue'] ?? '');
$description = trim($_POST['description'] ?? '');
$capacity = (int)($_POST['capacity'] ?? 0);
$price = (float)($_POST['price'] ?? 0);


/*
|--------------------------------------------------------------------------
| Validate
|--------------------------------------------------------------------------
*/

if (
    empty($event_name) ||
    empty($event_date) ||
    empty($event_time) ||
    empty($venue) ||
    $capacity <= 0 ||
    $price < 0
) {

    header("Location: Addevent.php?error=1");
    exit();

}


/*
|--------------------------------------------------------------------------
| Upload image
|--------------------------------------------------------------------------
*/

$image_url =
    "https://picsum.photos/400/220?" . rand(1,1000);

$upload_dir = '../uploads/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir,0755,true);
}


if (
    isset($_FILES['event_image']) &&
    $_FILES['event_image']['error'] === UPLOAD_ERR_OK
) {

    $allowed_types = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif'
    ];

    $file_type =
        $_FILES['event_image']['type'];

    if (in_array($file_type,$allowed_types)) {

        $extension =
            strtolower(
                pathinfo(
                    $_FILES['event_image']['name'],
                    PATHINFO_EXTENSION
                )
            );

        $unique_name =
            uniqid('event_') . '.' . $extension;

        $upload_path =
            $upload_dir . $unique_name;

        if (
            move_uploaded_file(
                $_FILES['event_image']['tmp_name'],
                $upload_path
            )
        ) {

            $image_url =
                $upload_path;

        }

    }

}


/*
|--------------------------------------------------------------------------
| Insert Event
|--------------------------------------------------------------------------
*/

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO events
    (
        event_name,
        event_date,
        event_time,
        venue,
        description,
        capacity,
        price,
        image_url
    )
    VALUES
    (?, ?, ?, ?, ?, ?, ?, ?)"
);


mysqli_stmt_bind_param(
    $stmt,
    "sssssids",
    $event_name,
    $event_date,
    $event_time,
    $venue,
    $description,
    $capacity,
    $price,
    $image_url
);


if (mysqli_stmt_execute($stmt)) {

    header(
        "Location: Adminevents.php?added=1"
    );

    exit();

}


header("Location: Addevent.php?error=1");
exit();

?>