<?php
// Step 0: If called via AJAX (for rendering a QR code), respond with JSON instead of redirecting
$is_ajax = isset($_GET['ajax']) && $_GET['ajax'] === '1';

// Step 1: Start session and check the user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(["error" => "not_logged_in"]);
        exit();
    }
    header("Location: login.php");
    exit();
}

// Step 2: Connect to database
include '../config/db.php';

// Step 3: Get the registration id from the URL and load it
$reg_id = isset($_GET['reg_id']) ? (int) $_GET['reg_id'] : 0;

$stmt = mysqli_prepare($conn, "SELECT registrations.id, registrations.payment_status,
                                       events.event_name, events.price,
                                       users.full_name, users.email, users.phone
                                FROM registrations
                                JOIN events ON registrations.event_id = events.id
                                JOIN users ON registrations.user_id = users.id
                                WHERE registrations.id = ? AND registrations.user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $reg_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$reg = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$reg || $reg['payment_status'] !== 'Pending') {
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(["error" => "invalid_registration"]);
        exit();
    }
    header("Location: myregistration.php");
    exit();
}

// Step 4: Khalti wants the amount in paisa (Rs. 1 = 100 paisa)
$amount_paisa = (int) round(((float) $reg['price']) * 100);

// Step 5: Sanitize & Fallback for Customer Info to avoid API 400 validation errors
$customer_name  = !empty($reg['full_name']) ? trim($reg['full_name']) : "Test User";
$customer_email = filter_var($reg['email'], FILTER_VALIDATE_EMAIL) ? $reg['email'] : "test@example.com";

// Khalti phone MUST be 10 digits starting with 98 or 97
$phone_digits   = preg_replace('/[^0-9]/', '', $reg['phone'] ?? '');
$customer_phone = (strlen($phone_digits) === 10) ? $phone_digits : "9800000000";

// Step 6: Build payload with unique purchase_order_id
$khalti_secret_key = '697dd1e2fa4847a4a2488bc1b802d12f';

$purchase_order_id = "REG-" . $reg['id'] . "-" . time(); // Unique per attempt

$payload = array(
    "return_url" => "http://localhost/projectEventRegistration/User/khalti_return.php",
    "website_url" => "http://localhost/projectEventRegistration/",
    "amount" => $amount_paisa,
    "purchase_order_id" => $purchase_order_id,
    "purchase_order_name" => $reg['event_name'],
    "customer_info" => array(
        "name" => $customer_name,
        "email" => $customer_email,
        "phone" => $customer_phone
    )
);


$curl = curl_init();

curl_setopt_array($curl, array(
    CURLOPT_URL => 'https://dev.khalti.com/api/v2/epayment/initiate/',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => array(
        'Authorization: Key ' . $khalti_secret_key,
        'Content-Type: application/json',
    ),
));

$response = curl_exec($curl);

$curl_error = curl_error($curl);
$curl_errno = curl_errno($curl);
$http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

curl_close($curl);

// Check connection error
if ($response === false) {

    $_SESSION['khalti_debug'] =
        "cURL Error Number: " . $curl_errno .
        " | Error: " . $curl_error .
        " | HTTP Code: " . $http_code;

    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode([
            "error" => "khalti_unreachable",
            "details" => $_SESSION['khalti_debug']
        ]);
        exit();
    }

    header("Location: payment.php?reg_id=" . $reg_id . "&error=khalti_unreachable");
    exit();
}

$result = json_decode($response, true);

// Check Khalti API response
if ($http_code !== 200 || !is_array($result)) {

    $_SESSION['khalti_debug'] =
        "HTTP Code: " . $http_code .
        " | Khalti Response: " . $response;

    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(["error" => "khalti_init_failed"]);
        exit();
    }

    header("Location: payment.php?reg_id=" . $reg_id . "&error=khalti_init_failed");
    exit();
}


$result = json_decode($response, true);

// Step 7: Save pidx securely and redirect user to pay
if (isset($result['payment_url']) && isset($result['pidx'])) {
    $pidx = $result['pidx'];

    $save_stmt = mysqli_prepare($conn, "UPDATE registrations SET khalti_pidx = ? WHERE id = ?");
    
    if ($save_stmt) {
        mysqli_stmt_bind_param($save_stmt, "si", $pidx, $reg_id);
        mysqli_stmt_execute($save_stmt);
        mysqli_stmt_close($save_stmt);
    } else {
        die("Database Error: " . mysqli_error($conn));
    }

    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(["payment_url" => $result['payment_url'], "pidx" => $pidx]);
        exit();
    }

    header('Location: ' . $result['payment_url']);
    exit();
}

// Step 8: Handle Khalti errors if request fails
if ($is_ajax) {
    header('Content-Type: application/json');
    echo json_encode(["error" => "khalti_init_failed"]);
    exit();
}
$_SESSION['khalti_debug'] = $response;
header("Location: payment.php?reg_id=" . $reg_id . "&error=khalti_init_failed");
exit();
?>