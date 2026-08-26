<?php
// This file gives you one function - send_registration_email() - that any
// page can call to email a user after they register/pay for an event.

require_once __DIR__ . '/src/exception.php';
require_once __DIR__ . '/src/PHPMailer.php';
require_once __DIR__ . '/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ---- Your Gmail SMTP settings ----
// For Gmail: turn on 2-Step Verification, then create an App Password at
// https://myaccount.google.com/apppasswords and paste the 16-char code below.
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'shresthatisa98@gmail.com');
define('SMTP_PASSWORD', 'xxnkiegjjwhugvde'); // your App Password, no spaces
define('SMTP_FROM_EMAIL', 'shresthatisa98@gmail.com');
define('SMTP_FROM_NAME', 'SmartEvents');

/**
 * Sends a registration confirmation email.
 */
function send_registration_email($to_email, $to_name, $event_name, $event_date, $event_time, $venue, $amount_paid = 0) {

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $to_name);

        $mail->isHTML(true);
        $mail->Subject = "Registration Confirmed: " . $event_name;

        $payment_line = ($amount_paid > 0)
            ? "<p><strong>Amount Paid:</strong> Rs. " . number_format($amount_paid, 2) . "</p>"
            : "<p><strong>Fee:</strong> Free</p>";

        $mail->Body = "
            <div style='font-family:Segoe UI, Arial, sans-serif; max-width:500px; margin:auto;'>
                <h2 style='color:#1E3A8A;'>You're registered!</h2>
                <p>Hi " . htmlspecialchars($to_name) . ",</p>
                <p>Your registration for the following event is confirmed:</p>
                <div style='background:#f8fafc; border-radius:10px; padding:16px 20px; margin:16px 0;'>
                    <p style='margin:4px 0;'><strong>Event:</strong> " . htmlspecialchars($event_name) . "</p>
                    <p style='margin:4px 0;'><strong>Date:</strong> " . htmlspecialchars($event_date) . "</p>
                    <p style='margin:4px 0;'><strong>Time:</strong> " . htmlspecialchars($event_time) . "</p>
                    <p style='margin:4px 0;'><strong>Venue:</strong> " . htmlspecialchars($venue) . "</p>
                    " . $payment_line . "
                </div>
                <p>We look forward to seeing you there!</p>
                <p style='color:#94a3b8; font-size:12px;'>- SmartEvents Team</p>
            </div>
        ";
        $mail->AltBody = "You're registered for {$event_name} on {$event_date} at {$event_time}, {$venue}.";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("Registration email failed to send: " . $mail->ErrorInfo);
        return false;
    }
}
?>