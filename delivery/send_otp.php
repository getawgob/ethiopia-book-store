<?php
session_start();

date_default_timezone_set("Africa/Addis_Ababa");

require_once "../db.php";
require_once "../config/sms_services.php";

// Check delivery staff login
if (!isset($_SESSION["delivery_staff_id"])) {
    header("Location: login.php");
    exit;
}

// Only POST requests are allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dashboard.php");
    exit;
}

$assignmentId = (int)($_POST["assignment_id"] ?? 0);
$staffId = (int)$_SESSION["delivery_staff_id"];

if ($assignmentId <= 0) {
    header("Location: dashboard.php?otp_error=invalid");
    exit;
}

// Get assigned order and customer phone
$stmt = $conn->prepare(
    "SELECT da.id, da.order_id, da.delivery_status, o.phone
     FROM delivery_assignments da
     INNER JOIN orders o ON o.id = da.order_id
     WHERE da.id = ? AND da.staff_id = ?
     LIMIT 1"
);

$stmt->bind_param("ii", $assignmentId, $staffId);
$stmt->execute();

$assignment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$assignment) {
    header("Location: dashboard.php?otp_error=assignment");
    exit;
}

if ($assignment["delivery_status"] !== "ON_THE_WAY") {
    header("Location: dashboard.php?otp_error=status");
    exit;
}

try {

    // Send real OTP through SMSHub
    $smsData = smsHubSendVerification(
        $assignment["phone"]
    );

    $verificationId = $smsData["verification_id"] ?? "";

    if (empty($verificationId)) {
        throw new Exception("Verification ID was not returned.");
    }

    // Set OTP expiration to 10 minutes
    $expiresAt = date(
        "Y-m-d H:i:s",
        time() + 600
    );

    // Save verification reference, never the OTP code
    $insert = $conn->prepare(
        "INSERT INTO delivery_otps
         (order_id, customer_phone, verification_id, expires_at)
         VALUES (?, ?, ?, ?)"
    );

    $insert->bind_param(
        "isss",
        $assignment["order_id"],
        $assignment["phone"],
        $verificationId,
        $expiresAt
    );

    $insert->execute();
    $insert->close();

    header("Location: dashboard.php?otp_sent=1");
    exit;

} catch (Exception $e) {

    error_log("SMSHub OTP Error: " . $e->getMessage());

    header("Location: dashboard.php?otp_error=sms");
    exit;
}