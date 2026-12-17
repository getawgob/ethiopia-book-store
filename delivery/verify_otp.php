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
$code = trim($_POST["otp_code"] ?? "");
$staffId = (int)$_SESSION["delivery_staff_id"];

// Validate assignment ID
if ($assignmentId <= 0) {
    header("Location: dashboard.php?otp_error=invalid");
    exit;
}

// Validate six-digit OTP
if (!preg_match('/^[0-9]{6}$/', $code)) {
    header("Location: dashboard.php?otp_error=invalid");
    exit;
}

// Confirm assignment belongs to this staff member
$stmt = $conn->prepare(
    "SELECT da.id, da.order_id, da.delivery_status,
            o.phone, s.full_name
     FROM delivery_assignments da
     INNER JOIN orders o ON o.id = da.order_id
     INNER JOIN delivery_staff s ON s.id = da.staff_id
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

// Find the latest unused and unexpired OTP
$stmt = $conn->prepare(
    "SELECT id, verification_id
     FROM delivery_otps
     WHERE order_id = ?
       AND customer_phone = ?
       AND verified_at IS NULL
       AND expires_at > NOW()
     ORDER BY id DESC
     LIMIT 1"
);

$stmt->bind_param(
    "is",
    $assignment["order_id"],
    $assignment["phone"]
);

$stmt->execute();
$otpRecord = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$otpRecord) {
    header("Location: dashboard.php?otp_error=expired");
    exit;
}

try {

    // Verify OTP directly with SMSHub
    $checkData = smsHubCheckVerification(
        $otpRecord["verification_id"],
        $code
    );

    if (!isset($checkData["valid"])) {
        header("Location: dashboard.php?otp_error=wrong");
        exit;
    }

    if ($checkData["valid"] !== true) {
        header("Location: dashboard.php?otp_error=wrong");
        exit;
    }

    $conn->begin_transaction();

    // Mark OTP as used
    $updateOtp = $conn->prepare(
        "UPDATE delivery_otps
         SET verified_at = NOW()
         WHERE id = ? AND verified_at IS NULL"
    );

    $updateOtp->bind_param("i", $otpRecord["id"]);
    $updateOtp->execute();

    if ($updateOtp->affected_rows !== 1) {
        throw new Exception("OTP verification record could not be updated.");
    }

    $updateOtp->close();

    // Mark delivery as DELIVERED
    $updateDelivery = $conn->prepare(
        "UPDATE delivery_assignments
         SET delivery_status = 'DELIVERED'
         WHERE id = ? AND staff_id = ?
           AND delivery_status = 'ON_THE_WAY'"
    );

    $updateDelivery->bind_param("ii", $assignmentId, $staffId);
    $updateDelivery->execute();

    if ($updateDelivery->affected_rows !== 1) {
        throw new Exception("Delivery status could not be updated.");
    }

    $updateDelivery->close();

    // Record delivery history
    $history = $conn->prepare(
        "INSERT INTO delivery_status_history
         (order_id, staff_id, staff_name, delivery_status, changed_by)
         VALUES (?, ?, ?, 'DELIVERED', 'Delivery Staff')"
    );

    $history->bind_param(
        "iis",
        $assignment["order_id"],
        $staffId,
        $assignment["full_name"]
    );

    $history->execute();
    $history->close();

    $conn->commit();

    header("Location: dashboard.php?delivered=1");
    exit;

} catch (Exception $e) {

    $conn->rollback();

    error_log("OTP Verification Error: " . $e->getMessage());

    header("Location: dashboard.php?otp_error=verify");
    exit;
}