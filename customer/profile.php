<?php
session_start();

require_once "../db.php";

if (!isset($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit;
}

$customerId = (int)$_SESSION["customer_id"];

$error = "";
$success = "";

$stmt = $conn->prepare(
    "SELECT full_name, phone, email
     FROM customers
     WHERE id = ?"
);

$stmt->bind_param("i", $customerId);
$stmt->execute();

$result = $stmt->get_result();
$customer = $result->fetch_assoc();
$stmt->close();

if (!$customer) {
    session_destroy();
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["full_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($fullName === "") {
        $error = "Please enter your full name.";
    }

    if ($phone === "" && $error === "") {
        $error = "Please enter your phone number.";
    }

    if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL) && $error === "") {
        $error = "Please enter a valid email address.";
    }

    if ($error === "") {

        $check = $conn->prepare(
            "SELECT id FROM customers
             WHERE phone = ? AND id != ?"
        );

        $check->bind_param("si", $phone, $customerId);
        $check->execute();

        $duplicate = $check->get_result();

        if ($duplicate->num_rows > 0) {
            $error = "This phone number is already registered.";
        }

        $check->close();
    }

    if ($error === "") {

        $update = $conn->prepare(
            "UPDATE customers
             SET full_name = ?, phone = ?, email = ?
             WHERE id = ?"
        );

        $update->bind_param(
            "sssi",
            $fullName,
            $phone,
            $email,
            $customerId
        );

        if ($update->execute()) {

            $_SESSION["customer_name"] = $fullName;
            $_SESSION["customer_phone"] = $phone;

            $customer["full_name"] = $fullName;
            $customer["phone"] = $phone;
            $customer["email"] = $email;

            $success = "Profile updated successfully.";

        } else {
            $error = "Unable to update your profile.";
        }

        $update->close();
    }

    if ($error !== "") {
        $customer["full_name"] = $fullName;
        $customer["phone"] = $phone;
        $customer["email"] = $email;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - ETHIOPIA BOOK STORE</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px 15px;
            font-family: Arial, sans-serif;
            background: #f2f4f8;
        }

        .profile-box {
            max-width: 500px;
            margin: 25px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        h1 {
            color: #071a36;
            text-align: center;
        }

        label {
            display: block;
            margin-top: 18px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 25px;
            background: #071a36;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #174b80;
        }

        .success {
            color: green;
            text-align: center;
        }

        .error {
            color: red;
            text-align: center;
        }
.back-link {
            display: block;
            margin-top: 20px;
            text-align: center;
            color: #174b80;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="profile-box">

    <h1>My Profile</h1>

    <p class="success">
        <?php echo htmlspecialchars($success); ?>
    </p>

    <p class="error">
        <?php echo htmlspecialchars($error); ?>
    </p>

    <form method="POST" autocomplete="off">

        <label>Full Name</label>

        <input
            type="text"
            name="full_name"
            value="<?php echo htmlspecialchars($customer["full_name"]); ?>"
            required
        >

        <label>Phone Number</label>

        <input
            type="tel"
            name="phone"
            value="<?php echo htmlspecialchars($customer["phone"]); ?>"
            required
        >

        <label>Email Address (Optional)</label>

        <input
            type="email"
            name="email"
            value="<?php echo htmlspecialchars($customer["email"] ?? ""); ?>"
        >

        <button type="submit">Save Changes</button>

    </form>

    <a href="index.php" class="back-link">
        Back to Dashboard
    </a>

</div>

</body>
</html>

<?php
$conn->close();
?>