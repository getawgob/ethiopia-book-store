<?php
require_once "auth.php";
require_once "../db.php";

$error = "";
$staffId = 0;

// Get staff ID
if (isset($_GET["id"])) {
    $staffId = (int)$_GET["id"];
}

if ($staffId <= 0) {
    die("Invalid delivery staff ID.");
}

// Get current staff details
$stmt = $conn->prepare(
    "SELECT id, full_name, phone
     FROM delivery_staff
     WHERE id = ?"
);

$stmt->bind_param("i", $staffId);
$stmt->execute();

$result = $stmt->get_result();
$staff = $result->fetch_assoc();

$stmt->close();

if (!$staff) {
    die("Delivery staff not found.");
}

// Update staff details
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["full_name"]);
    $phone = trim($_POST["phone"]);

    if ($fullName === "") {
        $error = "Please enter the full name.";
    }

    if ($phone === "") {
        $error = "Please enter the phone number.";
    }

    if ($error === "") {

        $update = $conn->prepare(
            "UPDATE delivery_staff
             SET full_name = ?, phone = ?
             WHERE id = ?"
        );

        $update->bind_param(
            "ssi",
            $fullName,
            $phone,
            $staffId
        );

        if ($update->execute()) {
            $update->close();

            header("Location: delivery.php?updated=1");
            exit;
        } else {
            $error = "Could not update staff. The phone number may already exist.";
        }

        $update->close();
    }

    $staff["full_name"] = $fullName;
    $staff["phone"] = $phone;
}

include "../includes/header.php";
?>

<section class="container">

    <h1>Edit Delivery Staff</h1>

    <p>Update delivery staff information.</p>

    <?php if ($error !== ""): ?>
        <p style="color:red;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="edit_delivery.php?id=<?php echo $staffId; ?>">

        <label>Full Name</label><br>

        <input
            type="text"
            name="full_name"
            value="<?php echo htmlspecialchars($staff["full_name"]); ?>"
            required
        >

        <br><br>

        <label>Phone Number</label><br>

        <input
            type="text"
            name="phone"
            value="<?php echo htmlspecialchars($staff["phone"]); ?>"
            required
        >

        <br><br>

        <button type="submit">Save Changes</button>

    </form>

    <br>

    <a href="delivery.php" class="cart-btn">
        Back to Delivery Management
    </a>

</section>

<?php include "../includes/footer.php"; ?>