<?php
require_once "auth.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once "../db.php";

$error = "";

// Add, update status, or delete staff
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Add delivery staff
    if (isset($_POST["add_staff"])) {

        $fullName = trim($_POST["full_name"]);
        $phone = trim($_POST["phone"]);
        $password = $_POST["password"];

        if ($fullName === "") {
            $error = "Please enter the staff name.";
        }

        if ($phone === "") {
            $error = "Please enter the phone number.";
        }

        if ($password === "") {
            $error = "Please enter a password.";
        }

        if ($error === "") {

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO delivery_staff (full_name, phone, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param("sss", $fullName, $phone, $passwordHash);

            if ($stmt->execute()) {
                $stmt->close();

                header("Location: delivery.php?added=1");
                exit;
            } else {
                $error = "Could not add staff. Phone number may already exist.";
                $stmt->close();
            }
        }
    }

    // Activate or deactivate staff
    if (isset($_POST["change_status"])) {

        $staffId = (int)$_POST["staff_id"];
        $newStatus = $_POST["new_status"];

        $validStatus = false;

        if ($newStatus === "ACTIVE") {
            $validStatus = true;
        }

        if ($newStatus === "INACTIVE") {
            $validStatus = true;
        }

        if ($validStatus) {

            $stmt = $conn->prepare(
                "UPDATE delivery_staff SET status = ? WHERE id = ?"
            );

            $stmt->bind_param("si", $newStatus, $staffId);
            $stmt->execute();
            $stmt->close();

            header("Location: delivery.php?updated=1");
            exit;
        }
    }

    // Delete delivery staff
    if (isset($_POST["delete_staff"])) {

        $staffId = (int)$_POST["staff_id"];

        $stmt = $conn->prepare(
            "DELETE FROM delivery_staff WHERE id = ?"
        );

        $stmt->bind_param("i", $staffId);

        if ($stmt->execute()) {
            header("Location: delivery.php?deleted=1");
            $stmt->close();
            exit;
        } else {
            $stmt->close();
            $error = "Cannot delete this staff member because delivery records may be linked to the account. Deactivate the staff instead.";
        }
    }
}

// Get delivery staff
$result = $conn->query(
    "SELECT id, full_name, phone, status, created_at
     FROM delivery_staff
     ORDER BY id DESC"
);

include "../includes/header.php";
?>

<section class="container">

    <h1>Delivery Management</h1>

    <p>Manage delivery staff in ETHIOPIA BOOK STORE.</p>

    <?php if (isset($_GET["added"])): ?>
        <p style="color:green;">Delivery staff added successfully!</p>
    <?php endif; ?>

    <?php if (isset($_GET["updated"])): ?>
        <p style="color:green;">Staff information updated successfully!</p>
    <?php endif; ?>

    <?php if (isset($_GET["deleted"])): ?>
        <p style="color:green;">Delivery staff deleted successfully!</p>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <p style="color:red;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <h2>Add Delivery Staff</h2>

    <form method="POST" action="delivery.php" autocomplete="off">

        <label>Full Name</label><br>
        <input
            type="text"
            name="full_name"
            autocomplete="off"
            value=""
            required
        >
        <br><br>
<label>Phone Number</label><br>
        <input
            type="tel"
            name="phone"
            autocomplete="off"
            value=""
            required
        >
        <br><br>

        <label>Password</label><br>
        <input
            type="password"
            name="password"
            autocomplete="new-password"
            value=""
            required
        >
        <br><br>

        <button type="submit" name="add_staff">
            Add Delivery Staff
        </button>

    </form>

    <hr>

    <h2>Delivery Staff List</h2>

    <table border="1" cellpadding="10" cellspacing="0" width="100%">

        <tr>
            <th>No.</th>
            <th>Full Name</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Date Added</th>
            <th>Actions</th>
        </tr>

        <?php if ($result && $result->num_rows > 0): ?>

            <?php $number = 0; ?>

            <?php while ($staff = $result->fetch_assoc()): ?>

                <?php $number++; ?>

                <tr>

                    <td><?php echo $number; ?></td>

                    <td>
                        <?php echo htmlspecialchars($staff["full_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($staff["phone"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($staff["status"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($staff["created_at"]); ?>
                    </td>

                    <td>

                        <a href="edit_delivery.php?id=<?php echo (int)$staff["id"]; ?>">
                            Edit
                        </a>

                        <br><br>

                        <form method="POST" action="delivery.php">

                            <input
                                type="hidden"
                                name="staff_id"
                                value="<?php echo (int)$staff["id"]; ?>"
                            >

                            <?php if ($staff["status"] === "ACTIVE"): ?>

                                <input type="hidden" name="new_status" value="INACTIVE">

                                <button type="submit" name="change_status">
                                    Deactivate
                                </button>

                            <?php else: ?>

                                <input type="hidden" name="new_status" value="ACTIVE">

                                <button type="submit" name="change_status">
                                    Activate
                                </button>

                            <?php endif; ?>

                        </form>

                        <form method="POST" action="delivery.php"
                            onsubmit="return confirm('Are you sure you want to delete this staff member?');">

                            <input
                                type="hidden"
                                name="staff_id"
                                value="<?php echo (int)$staff["id"]; ?>"
                            >

                            <button type="submit" name="delete_staff">
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="6">No delivery staff found.</td>
            </tr>

        <?php endif; ?>

    </table>

    <br>

    <a href="index.php" class="cart-btn">
        Back to Dashboard
    </a>

</section>

<?php include "../includes/footer.php"; ?>