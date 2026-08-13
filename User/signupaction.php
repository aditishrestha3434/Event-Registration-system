<?php
// Step 1: Start session and connect to database
session_start();
include '../config/db.php';

// Step 2: Get form values
$full_name = trim($_POST['full_name']);
$email = trim($_POST['email']);
$phone = trim($_POST['phone']);
$password = $_POST['password'];
$confirm_password = $_POST['confirm_password'];

// Step 3: Basic validation - make sure nothing is empty
if (empty($full_name) || empty($email) || empty($phone) || empty($password)) {
    header("Location: registration.php?error=1");
    exit();
}

// Step 4: Full name must contain only letters and spaces
// (never trust the browser's pattern="" alone - someone could submit the form without JS)
if (!preg_match('/^[A-Za-z ]+$/', $full_name)) {
    header("Location: registration.php?error=invalidname");
    exit();
}

// Step 5: Phone number must be exactly 10 digits, starting with 98 or 97
if (!preg_match('/^(98|97)[0-9]{8}$/', $phone)) {
    header("Location: registration.php?error=invalidphone");
    exit();
}

// Step 6: Email must be a valid email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: registration.php?error=invalidemail");
    exit();
}
// Step 7: Password must be at least 6 characters
if (strlen($password) < 6) {
    header("Location: registration.php?error=shortpassword");
    exit();
}

// Step 8: Make sure both passwords match
if ($password !== $confirm_password) {
    header("Location: registration.php?error=mismatch");
    exit();
}

// Step 9: Check if the email is already registered
$check_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
mysqli_stmt_bind_param($check_stmt, "s", $email);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) > 0) {
    header("Location: registration.php?error=exists");
    exit();
}

// Step 11: Hash the password before saving it (never store plain-text passwords)
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Step 12: Insert the new user
$stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, phone, password) VALUES (?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "ssss", $full_name, $email, $phone, $hashed_password);

if (mysqli_stmt_execute($stmt)) {
    // Step 13: Log the user in right away and send them to the events page
    $new_user_id = mysqli_insert_id($conn);
    $_SESSION['user_id'] = $new_user_id;
    $_SESSION['user_name'] = $full_name;
    header("Location: event.php");
    exit();
} else {
    header("Location: registration.php?error=1");
    exit();
}
?>#24315E;