<?php
session_start();
require_once "../db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["full_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if ($fullName === "") {
        $error = "Please enter your full name.";
    }

    if ($phone === "" && $error === "") {
        $error = "Please enter your phone number.";
    }

    if ($password === "" && $error === "") {
        $error = "Please enter a password.";
    }

    if ($confirmPassword === "" && $error === "") {
        $error = "Please confirm your password.";
    }

    if ($error === "" && strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    }

    if ($error === "" && $password !== $confirmPassword) {
        $error = "Passwords do not match.";
    }

    if ($error === "") {

        $check = $conn->prepare(
            "SELECT id FROM customers WHERE phone = ?"
        );

        $check->bind_param("s", $phone);
        $check->execute();

        $existing = $check->get_result();

        if ($existing->num_rows > 0) {

            $error = "This phone number is already registered.";
            $check->close();

        } else {

            $check->close();

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO customers
                (full_name, phone, email, password)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $fullName,
                $phone,
                $email,
                $hashedPassword
            );

            if ($stmt->execute()) {

                $customerId = $stmt->insert_id;

                session_regenerate_id(true);

                $_SESSION["customer_id"] = $customerId;
                $_SESSION["customer_name"] = $fullName;
                $_SESSION["customer_phone"] = $phone;

                $stmt->close();

                header("Location: index.php");
                exit;

            } else {
                $error = "Registration failed. Please try again.";
                $stmt->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Registration - ETHIOPIA BOOK STORE</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #071a36;
            margin: 0;
            padding: 35px 15px;
        }

        .register-box {
            background: white;
            max-width: 430px;
            margin: auto;
            padding: 30px;
            border-radius: 10px;
        }

        h1 {
            text-align: center;
            color: #071a36;
        }

        .subtitle {
            text-align: center;
            color: #555;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            box-sizing: border-box;
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 55px;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-35%);
            width: auto;
            margin: 0;
            padding: 5px 8px;
            background: transparent;
            color: #071a36;
            border: none;
            cursor: pointer;
            font-size: 13px;
        }
.create-button {
            width: 100%;
            padding: 13px;
            margin-top: 22px;
            background: #071a36;
            color: white;
            border: none;
            cursor: pointer;
        }

        .error {
            color: red;
            text-align: center;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        a {
            color: #174b80;
        }
    </style>
</head>

<body>

<div class="register-box">

    <h1>Create Account</h1>

    <p class="subtitle">ETHIOPIA BOOK STORE</p>

    <?php if ($error !== ""): ?>
        <p class="error">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <form method="POST" autocomplete="off">

        <input type="text" name="fake_username"
               style="display:none" autocomplete="username">

        <input type="password" name="fake_password"
               style="display:none" autocomplete="new-password">

        <label>Full Name</label>
        <input
            type="text"
            name="full_name"
            autocomplete="off"
            value=""
            required
        >

        <label>Phone Number</label>
        <input
            type="tel"
            name="phone"
            autocomplete="off"
            value=""
            required
        >

        <label>Email (Optional)</label>
        <input
            type="email"
            name="email"
            autocomplete="off"
            value=""
        >

        <label>Password</label>
        <div class="password-wrapper">
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                autocomplete="new-password"
                value=""
                required
            >

            <button
                type="button"
                class="toggle-password"
                onclick="togglePassword('password', this)"
            >Show</button>
        </div>

        <label>Confirm Password</label>
        <div class="password-wrapper">
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="8"
                autocomplete="new-password"
                value=""
                required
            >

            <button
                type="button"
                class="toggle-password"
                onclick="togglePassword('confirm_password', this)"
            >Show</button>
        </div>

        <button type="submit" class="create-button">
            Create Account
        </button>

    </form>

    <p class="login-link">
        Already have an account?
        <a href="login.php">Login</a>
    </p>

</div>

<script>
function togglePassword(inputId, button) {

    const passwordInput = document.getElementById(inputId);

    if (passwordInput.type === "password") {
        passwordInput.type = "text";
        button.textContent = "Hide";
    } else {
        passwordInput.type = "password";
        button.textContent = "Show";
    }
}
</script>

</body>
</html>