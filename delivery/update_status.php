<?php
session_start();

require_once "../db.php";

if (!isset($_SESSION["delivery_staff_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dashboard.php");
    exit;
}

$staffId = (int)$_SESSION["delivery_staff_id"];
$assignmentId = (int)($_POST["assignment_id"] ?? 0);
$newStatus = "";

if (isset($_POST["delivery_status"])) {
    $newStatus = trim($_POST["delivery_status"]);
}

if ($assignmentId <= 0) {
    die("Invalid assignment ID.");
}

$validStatus = false;

if ($newStatus === "PICKED_UP") {
    $validStatus = true;
}
if ($newStatus === "ON_THE_WAY") {
    $validStatus = true;
}
if ($newStatus === "FAILED") {
    $validStatus = true;
}

if (!$validStatus) {
    die("Invalid delivery status.");
}

// Get assignment and verify staff ownership
$stmt = $conn->prepare(
    "SELECT da.order_id, da.delivery_status, ds.full_name
     FROM delivery_assignments da
     INNER JOIN delivery_staff ds ON ds.id = da.staff_id
     WHERE da.id = ? AND da.staff_id = ?"
);

$stmt->bind_param("ii", $assignmentId, $staffId);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    die("Assignment not found.");
}

$assignment = $result->fetch_assoc();
$stmt->close();

$orderId = (int)$assignment["order_id"];
$staffName = $assignment["full_name"];
$oldStatus = $assignment["delivery_status"];

// If status is unchanged, do not insert duplicate history
if ($oldStatus === $newStatus) {
    header("Location: dashboard.php?updated=1");
    exit;
}

// Save history first
$conn->begin_transaction();

$stmt = $conn->prepare(
    "INSERT INTO delivery_status_history
     (order_id, staff_id, staff_name, delivery_status)
     VALUES (?, ?, ?, ?)"
);

$stmt->bind_param(
    "iiss",
    $orderId,
    $staffId,
    $staffName,
    $newStatus
);

if (!$stmt->execute()) {
    $stmt->close();
    $conn->rollback();
    die("Could not save delivery history.");
}

$stmt->close();

// Update assignment
$stmt = $conn->prepare(
    "UPDATE delivery_assignments
     SET delivery_status = ?
     WHERE id = ? AND staff_id = ?"
);

$stmt->bind_param("sii", $newStatus, $assignmentId, $staffId);

if (!$stmt->execute()) {
    $stmt->close();
    $conn->rollback();
    die("Could not update delivery status.");
}

$stmt->close();

$conn->commit();

header("Location: dashboard.php?updated=1");
exit;
?>