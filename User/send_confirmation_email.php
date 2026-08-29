<?php

function sendConfirmationEmail($email, $name, $event_name, $event_date, $event_time, $venue, $amount)
{
    // Email subject
    $subject = "Event Registration Confirmation - SmartEvents";

    // Email message
    $message = "
Hello " . htmlspecialchars($name) . ",

Your event registration has been successfully confirmed.

----------------------------------------
        SMART EVENTS
----------------------------------------

Event Name: " . htmlspecialchars($event_name) . "
Date: " . htmlspecialchars($event_date) . "
Time: " . htmlspecialchars($event_time) . "
Venue: " . htmlspecialchars($venue) . "
Amount Paid: Rs. " . htmlspecialchars($amount) . "

----------------------------------------

Thank you for registering with SmartEvents.

We look forward to seeing you at the event.

Regards,
SmartEvents Team
";

    // Email headers
    $headers = "From: SmartEvents <no-reply@smartevents.com>\r\n";
    $headers .= "Reply-To: no-reply@smartevents.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    // Send email
    return mail($email, $subject, $message, $headers);
}
?>