<?php
// Step 1: Start session and check the user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Step 2: Connect to database
include '../config/db.php';

// Step 3: Get the registration id from the URL
$reg_id = isset($_GET['reg_id']) ? (int) $_GET['reg_id'] : 0;

// Step 4: Fetch the registration, making sure it belongs to this user,
// joined with the event so we know the amount due.
$stmt = mysqli_prepare($conn, "SELECT registrations.id, registrations.payment_status, registrations.paid_amount,
                                       events.event_name, events.event_date, events.event_time, events.venue, events.price
                                FROM registrations
                                JOIN events ON registrations.event_id = events.id
                                WHERE registrations.id = ? AND registrations.user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $reg_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$reg = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Step 5: If it doesn't exist or doesn't belong to this user, bounce them away
if (!$reg) {
    header("Location:myregistration.php");
    exit();
}

// Step 6: If it's already paid (or never needed payment), nothing to do here
if ($reg['payment_status'] !== 'Pending') {
    header("Location: myregistration.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payment | SmartEvents</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Calibri','Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
}

body{
    background:#f5f7fb;
    color:#333;
}

header{
    background: rgba(15, 23, 42, 0.97);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 70px;
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
}

.logo{
    font-size: 26px;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.logo i{
    margin-right: 8px;
    color: #60a5fa;
}

.wrapper{
    width:90%;
    max-width:520px;
    margin:50px auto;
}

.pay-card{
    background:white;
    border-radius:15px;
    box-shadow:0 10px 20px rgba(0,0,0,.1);
    overflow:hidden;
}

.pay-card .summary{
    padding:25px 30px;
    border-bottom:1px dashed #e2e8f0;
}

.pay-card .summary h1{
    color:#1E3A8A;
    font-size:20px;
    margin-bottom:14px;
}

.pay-card .summary p{
    color:#555;
    margin:6px 0;
    font-size:14px;
}

.amount-box{
    padding:25px 30px;
    text-align:center;
    background:#f8fafc;
}

.amount-box .label{
    color:#64748b;
    font-size:13px;
    text-transform:uppercase;
    letter-spacing:.5px;
}

.amount-box .amount{
    color:#1E3A8A;
    font-size:34px;
    font-weight:800;
    margin-top:6px;
}

.methods{
    padding:25px 30px;
}

.methods h2{
    font-size:15px;
    color:#333;
    margin-bottom:14px;
}

.pay-btn{
    width:100%;
    padding:15px;
    margin-top:10px;
    background:#5C2D91;
    color:white;
    border:none;
    border-radius:8px;
    font-size:16px;
    font-weight:700;
    cursor:pointer;
}

.pay-btn:hover{
    background:#4a2374;
}

.demo-note{
    margin-top:14px;
    font-size:12px;
    color:#94a3b8;
    text-align:center;
    line-height:18px;
}

.demo-note i{
    color:#f59e0b;
}

.qr-section{
    margin-top:20px;
    padding-top:20px;
    border-top:1px dashed #e2e8f0;
    text-align:center;
}

.qr-section h3{
    font-size:14px;
    color:#555;
    margin-bottom:12px;
    font-weight:600;
}

#qr-box{
    display:inline-block;
    padding:12px;
    background:white;
    border:1px solid #e2e8f0;
    border-radius:10px;
    min-width:150px;
    min-height:150px;
}

#qr-status{
    font-size:12px;
    color:#94a3b8;
    margin-top:10px;
}

#qr-status.error{
    color:#dc2626;
}

@media(max-width:768px){
header{
    padding:16px 20px;
}
}

</style>
</head>
<body>

<header>
<div class="logo"><i class="fa-solid fa-calendar-days"></i> SmartEvents</div>
</header>

<div class="wrapper">

    <div class="pay-card">

        <div class="summary">
            <h1><?php echo htmlspecialchars($reg['event_name']); ?></h1>
            <p><i class="fa-solid fa-calendar"></i> <?php echo date("l, j F Y", strtotime($reg['event_date'])); ?></p>
            <p><i class="fa-solid fa-clock"></i> <?php echo date("g:i A", strtotime($reg['event_time'])); ?></p>
            <p><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($reg['venue']); ?></p>
        </div>

        <div class="amount-box">
            <div class="label">Amount Due</div>
            <div class="amount">Rs. <?php echo number_format((float) $reg['price'], 2); ?></div>
        </div>

        <div class="methods">

            <h2>Pay securely with Khalti</h2>

            <?php if (isset($_GET['error'])): ?>
                <div style="background:#fee2e2; color:#991b1b; padding:12px; border-radius:8px; margin-bottom:16px; font-size:14px;">
                    <?php
                    $error_messages = array(
                        'khalti_unreachable' => "Couldn't reach Khalti's server. Check your internet connection and that PHP's cURL extension is enabled.",
                        'khalti_init_failed' => "Khalti rejected the payment request. See the raw response below for the exact reason.",
                        'payment_not_completed' => "Khalti reports this payment was not completed (cancelled, expired, or failed).",
                    );
                    $error_code = $_GET['error'];
                    echo isset($error_messages[$error_code]) ? htmlspecialchars($error_messages[$error_code]) : 'Payment could not be completed. Please try again.';
                    ?>
                </div>

                <?php if (isset($_SESSION['khalti_debug'])): ?>
                    <div style="background:#1e293b; color:#e2e8f0; padding:14px; border-radius:8px; margin-bottom:16px; font-size:12px; font-family:monospace; white-space:pre-wrap; word-break:break-word;">
<?php
    echo htmlspecialchars($_SESSION['khalti_debug']);
    unset($_SESSION['khalti_debug']);
?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <a href="khalti_pay.php?reg_id=<?php echo $reg['id']; ?>" class="pay-btn" style="display:block; text-align:center; text-decoration:none;">
                <i class="fa-solid fa-lock"></i>
                Pay Rs. <?php echo number_format((float) $reg['price'], 2); ?> with Khalti
            </a>

            <div class="demo-note">
                <i class="fa-solid fa-circle-info"></i>
                You'll be redirected to Khalti's test payment page. Use Khalti's sandbox
                test credentials (test MPIN/OTP from Khalti's docs) to complete payment - no real money is charged.
            </div>

        <!-- <div class="qr-section">
                <h3><i class="fa-solid fa-qrcode"></i> Or scan with the Khalti app</h3>
                <div id="qr-box"></div>
                <div id="qr-status">Loading QR code...</div>
            </div>

        </div>

    </div>

</div>

<script>
fetch('khalti_pay.php?reg_id=<?php echo $reg['id']; ?>&ajax=1')
    .then(function (res) { return res.json(); })
    .then(function (data) {
        var statusEl = document.getElementById('qr-status');
        var boxEl = document.getElementById('qr-box');

        if (data.error || !data.payment_url) {
            statusEl.textContent = "Couldn't generate a QR code. Use the button above instead.";
            statusEl.classList.add('error');
            return;
        } -->

        <!-- new QRCode(boxEl, {
            text: data.payment_url,
            width: 150,
            height: 150
        });

        statusEl.textContent = 'Scan this with your phone camera or the Khalti app';
    })
    .catch(function () {
        var statusEl = document.getElementById('qr-status');
        statusEl.textContent = "Couldn't generate a QR code. Use the button above instead.";
        statusEl.classList.add('error');
    });
</script> -->

</body>
</html>