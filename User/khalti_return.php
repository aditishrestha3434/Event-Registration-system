<?php

// Start session
session_start();

// Check user login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database
include '../config/db.php';

// Email function

require_once '../mailer/mailer.php';

$user_id = (int) $_SESSION['user_id'];


// =====================================================
// STEP 1: GET KHALTI RETURN DATA
// =====================================================

$pidx = $_GET['pidx'] ?? '';
$purchase_order_id = $_GET['purchase_order_id'] ?? '';

if (empty($pidx) || empty($purchase_order_id)) {
    header("Location: myregistration.php?error=payment_invalid");
    exit();
}


// =====================================================
// STEP 2: GET REGISTRATION ID
// =====================================================
//
// khalti_pay.php creates:
// REG-123
//
// So we extract 123.
//

$reg_id = (int) str_replace('REG-', '', $purchase_order_id);

if ($reg_id <= 0) {
    header("Location: myregistration.php?error=invalid_registration");
    exit();
}


// =====================================================
// STEP 3: GET REGISTRATION INFORMATION
// =====================================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        registrations.id,
        registrations.user_id,
        registrations.event_id,
        registrations.payment_status,
        registrations.khalti_pidx,
        events.event_name,
        events.event_date,
        events.event_time,
        events.venue,
        events.price
     FROM registrations
     JOIN events
        ON registrations.event_id = events.id
     WHERE registrations.id = ?
     AND registrations.user_id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $reg_id,
    $user_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$reg = mysqli_fetch_assoc($result);


// =====================================================
// STEP 4: CHECK REGISTRATION
// =====================================================

if (!$reg) {
    header("Location: myregistration.php?error=payment_mismatch");
    exit();
}


// Check PIDX
if ($reg['khalti_pidx'] !== $pidx) {
    header("Location: myregistration.php?error=payment_mismatch");
    exit();
}


// =====================================================
// STEP 5: IF ALREADY PAID
// =====================================================

if ($reg['payment_status'] === 'Completed') {

    header("Location: myregistration.php?paid=1");
    exit();
}


// =====================================================
// STEP 6: KHALTI SECRET KEY
// =====================================================
//
// IMPORTANT:
// Put your NEW Khalti TEST secret key here.
//

$khalti_secret_key = '697dd1e2fa4847a4a2488bc1b802d12f';


// =====================================================
// STEP 7: VERIFY PAYMENT WITH KHALTI
// =====================================================

$curl = curl_init();

curl_setopt_array(
    $curl,
    array(

        CURLOPT_URL =>
            'https://dev.khalti.com/api/v2/epayment/lookup/',

        CURLOPT_RETURNTRANSFER =>
            true,

        CURLOPT_TIMEOUT =>
            30,

        CURLOPT_CUSTOMREQUEST =>
            'POST',

        CURLOPT_POSTFIELDS =>
            json_encode(
                array(
                    "pidx" => $pidx
                )
            ),

        CURLOPT_HTTPHEADER =>
            array(

                'Authorization: Key ' .
                $khalti_secret_key,

                'Content-Type: application/json'

            )
    )
);


$response = curl_exec($curl);

$curl_error = curl_error($curl);

curl_close($curl);


// =====================================================
// STEP 8: CURL ERROR
// =====================================================

if ($curl_error) {

    die(
        "Khalti verification error: "
        . htmlspecialchars($curl_error)
    );
}


// =====================================================
// STEP 9: DECODE RESPONSE
// =====================================================

$lookup = json_decode(
    $response,
    true
);


if (!is_array($lookup)) {

    die("Invalid response from Khalti.");
}


// =====================================================
// STEP 10: CHECK EVENT PRICE
// =====================================================
//
// events.price is assumed to be in rupees.
// Khalti amount is in paisa.
//
// Example:
// Rs. 100 -> 10000 paisa
//

$expected_paisa =
    (int) round(
        ((float) $reg['price']) * 100
    );


// =====================================================
// STEP 11: CHECK PAYMENT SUCCESS
// =====================================================

if (
    isset($lookup['status']) &&
    $lookup['status'] === 'Completed' &&
    isset($lookup['total_amount']) &&
    (int) $lookup['total_amount'] === $expected_paisa
) {


    // =================================================
    // PAYMENT SUCCESSFUL
    // =================================================

    $paid_amount =
        (float) $reg['price'];


    // Transaction ID from Khalti
    $transaction_id =
        isset($lookup['transaction_id'])
        ? $lookup['transaction_id']
        : '';



    // =================================================
    // STEP 12: UPDATE REGISTRATION
    // =================================================

    $update_stmt = mysqli_prepare(
        $conn,
        "UPDATE registrations
         SET
            payment_status = 'Completed',
            paid_amount = ?,
            transaction_id = ?,
            payment_method = 'Khalti',
            status = 'Confirmed'
         WHERE id = ?"
    );

    if (!$update_stmt) {
        die(
            "Payment was successful but registration could not be updated "
            . "(database error: " . htmlspecialchars(mysqli_error($conn)) . "). "
            . "This usually means the 'registrations' table is missing the "
            . "'transaction_id' or 'payment_method' column."
        );
    }

    mysqli_stmt_bind_param(
        $update_stmt,
        "dsi",
        $paid_amount,
        $transaction_id,
        $reg_id
    );


    if (!mysqli_stmt_execute($update_stmt)) {

        die(
            "Payment was successful but registration "
            . "could not be updated."
        );
    }



    // =================================================
    // STEP 13: GET USER INFORMATION
    // =================================================

    $user_stmt = mysqli_prepare(
        $conn,
        "SELECT full_name, email
         FROM users
         WHERE id = ?"
    );


    mysqli_stmt_bind_param(
        $user_stmt,
        "i",
        $user_id
    );


    mysqli_stmt_execute($user_stmt);


    $user_result =
        mysqli_stmt_get_result(
            $user_stmt
        );


    $user =
        mysqli_fetch_assoc(
            $user_result
        );


    // =================================================
    // STEP 14: SEND CONFIRMATION EMAIL
    // =================================================

    if ($user) {

        send_registration_email(

            $user['email'],

            $user['full_name'],

            $reg['event_name'],

            $reg['event_date'],

            $reg['event_time'],

            $reg['venue'],

            $paid_amount

        );
    }



    // =================================================
    // STEP 15: CLEAR PAYMENT SESSION
    // =================================================

    unset(
        $_SESSION['khalti_event_id'],
        $_SESSION['khalti_amount'],
        $_SESSION['khalti_order_id'],
        $_SESSION['khalti_pidx'],
        $_SESSION['payment_registration_id']
    );



    // =================================================
    // STEP 16: PAYMENT SUCCESS PAGE
    // =================================================

    header(
        "Location: myregistration.php?paid=1"
    );

    exit();

}


// =====================================================
// STEP 17: PAYMENT FAILED / CANCELLED
// =====================================================

$_SESSION['khalti_debug'] = "Lookup response: " . $response;

header(
    "Location: payment.php?reg_id="
    . $reg_id
    . "&error=payment_not_completed"
);

exit();

?>