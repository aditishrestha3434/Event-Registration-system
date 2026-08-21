<?php
// Step 1: Start session and check the user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Step 2: Connect to database
include '../config/db.php';

// Step 3: Khalti appends these to the return_url after payment
$pidx = $_GET['pidx'] ?? '';
$purchase_order_id = $_GET['purchase_order_id'] ?? '';

if (empty($pidx) || empty($purchase_order_id)) {
    header("Location: myregistration.php?error=payment_invalid");
    exit();
}

// purchase_order_id was sent as "REG-<id>" in khalti_pay.php
$reg_id = (int) str_replace('REG-', '', $purchase_order_id);

// Step 4: Load the registration and confirm it belongs to this user,
// is still Pending, and the pidx matches what we stored when we initiated payment.
// (Never trust the query string alone - always re-verify with Khalti's server.)
$stmt = mysqli_prepare($conn, "SELECT registrations.id, registrations.payment_status, registrations.khalti_pidx, events.price
                                FROM registrations
                                JOIN events ON registrations.event_id = events.id
                                WHERE registrations.id = ? AND registrations.user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $reg_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$reg = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$reg || $reg['khalti_pidx'] !== $pidx) {
    header("Location: myregistration.php?error=payment_mismatch");
    exit();
}

// Already processed (e.g. user hit back/refresh) - just send them onward
if ($reg['payment_status'] === 'Completed') {
    header("Location: myregistration.php?paid=1");
    exit();
}

// Step 5: Verify the payment status directly with Khalti's Lookup API.
// This is the step that actually confirms money changed hands - the
// redirect alone can be spoofed, this call cannot.
$khalti_secret_key = '697dd1e2fa4847a4a2488bc1b802d12f';

$curl = curl_init();
curl_setopt_array($curl, array(
    CURLOPT_URL => 'https://dev.khalti.com/api/v2/epayment/lookup/',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => json_encode(array("pidx" => $pidx)),
    CURLOPT_HTTPHEADER => array(
        'Authorization: Key ' . $khalti_secret_key,
        'Content-Type: application/json',
    ),
));

$response = curl_exec($curl);
curl_close($curl);

$lookup = json_decode($response, true);

// Step 6: Only mark it paid if Khalti confirms status = Completed
// and the amount matches what this registration actually owes.
$expected_paisa = (int) round(((float) $reg['price']) * 100);

if (
    isset($lookup['status']) &&
    $lookup['status'] === 'Completed' &&
    isset($lookup['total_amount']) &&
    (int) $lookup['total_amount'] === $expected_paisa
) {

    $paid_amount = $expected_paisa / 100;

    $update_stmt = mysqli_prepare($conn, "UPDATE registrations SET payment_status = 'Completed', paid_amount = ?, status = 'Confirmed' WHERE id = ?");
    mysqli_stmt_bind_param($update_stmt, "di", $paid_amount, $reg_id);
    mysqli_stmt_execute($update_stmt);

    header("Location: myregistration.php?paid=1");
    exit();
}

// Payment wasn't completed (cancelled, expired, or failed on Khalti's side)
header("Location: payment.php?reg_id=" . $reg_id . "&error=payment_not_completed");
exit();
?>