<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/db.php';
require_once '../mailer/mailer.php';

$user_id = $_SESSION['user_id'];
$event_id = $_POST['event_id'];
$message = $_POST['message'];

// Step 1: Get event details (including date/time/venue for the confirmation email)
$stmt = mysqli_prepare($conn, "SELECT event_name, event_date, event_time, venue, capacity, price, (SELECT COUNT(*) FROM registrations WHERE event_id = ?) AS taken FROM events WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ii", $event_id, $event_id);
mysqli_stmt_execute($stmt);
$event = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$event || $event['taken'] >= $event['capacity']) {
    header("Location: eventdetail.php?id=" . $event_id . "&full=1");
    exit();
}

$price = (float) $event['price'];

if ($price > 0) {
    $status = 'Pending';
    $payment_status = 'Pending';
} else {
    $status = 'Confirmed';
    $payment_status = 'Not Required';
}

$insert_stmt = mysqli_prepare($conn, "INSERT INTO registrations (user_id, event_id, message, status, payment_status, paid_amount) VALUES (?, ?, ?, ?, ?, 0)");
mysqli_stmt_bind_param($insert_stmt, "iisss", $user_id, $event_id, $message, $status, $payment_status);

if (mysqli_stmt_execute($insert_stmt)) {

    $registration_id = mysqli_insert_id($conn);

    if ($price > 0) {
        // Paid event: no email yet. It's sent once Khalti confirms payment
        // in khalti_return.php, since that's when the booking is actually confirmed.
        header("Location: payment.php?reg_id=" . $registration_id);
        exit();
    }

    // Free event: booking is confirmed immediately, so send the email now.
    $user_stmt = mysqli_prepare($conn, "SELECT full_name, email FROM users WHERE id = ?");
    mysqli_stmt_bind_param($user_stmt, "i", $user_id);
    mysqli_stmt_execute($user_stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($user_stmt));

    if ($user) {
        send_registration_email(
            $user['email'],
            $user['full_name'],
            $event['event_name'],
            $event['event_date'],
            $event['event_time'],
            $event['venue'],
            0
        );
    }

    header("Location: myregistration.php?registered=1");
    exit();

} else {
    header("Location: eventdetail.php?id=" . $event_id . "&error=1");
    exit();
}
?>