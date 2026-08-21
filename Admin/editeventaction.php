<?php

session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Adminlogin.php");
    exit();
}

include '../config/db.php';


$id = (int)($_POST['id'] ?? 0);

$event_name =
    trim($_POST['event_name'] ?? '');

$event_date =
    $_POST['event_date'] ?? '';

$event_time =
    $_POST['event_time'] ?? '';

$venue =
    trim($_POST['venue'] ?? '');

$description =
    trim($_POST['description'] ?? '');

$capacity =
    (int)($_POST['capacity'] ?? 0);

$price =
    (float)($_POST['price'] ?? 0);

$image_url =
    $_POST['existing_image'] ?? '';


if (
    $id <= 0 ||
    empty($event_name) ||
    empty($event_date) ||
    empty($event_time) ||
    empty($venue) ||
    $capacity <= 0 ||
    $price < 0
) {

    header(
        "Location: Editevent.php?id="
        . $id .
        "&error=1"
    );

    exit();

}


/*
|--------------------------------------------------------------------------
| Upload new image
|--------------------------------------------------------------------------
*/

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
            uniqid('event_')
            . '.'
            . $extension;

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
| Update Event
|--------------------------------------------------------------------------
*/

$stmt = mysqli_prepare(
    $conn,
    "UPDATE events
     SET
        event_name = ?,
        event_date = ?,
        event_time = ?,
        venue = ?,
        image_url = ?,
        description = ?,
        capacity = ?,
        price = ?
     WHERE id = ?"
);


mysqli_stmt_bind_param(
    $stmt,
    "ssssssidi",
    $event_name,
    $event_date,
    $event_time,
    $venue,
    $image_url,
    $description,
    $capacity,
    $price,
    $id
);


if (mysqli_stmt_execute($stmt)) {

    header(
        "Location: Adminevents.php?updated=1"
    );

    exit();

}


header(
    "Location: Editevent.php?id="
    . $id
    . "&error=1"
);

exit();

?>