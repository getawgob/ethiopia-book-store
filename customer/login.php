<?php
session_start();
require_once "../db.php";

$error = "";

if (isset($_SESSION["customer_id"])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($phone === "") {
        $error = "Please enter your phone number.";
    }

    if ($password === "" && $error === "") {
        $error = "Please enter your password.";
    }

    if ($error === "") {
        $stmt = $conn->prepare(
            "SELECT id, full_name, phone, password, status
             FROM customers
             WHERE phone = ?"
        );

        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $customer = $result->fetch_assoc();

            if ($customer["status"] !== "ACTIVE") {
                $error = "Your account is inactive. Please contact support.";
            } else {
                if (password_verify($password, $customer["password"])) {
                    session_regenerate_id(true);

                    $_SESSION["customer_id"] = $customer["id"];
                    $_SESSION["customer_name"] = $customer["full_name"];
                    $_SESSION["customer_phone"] = $customer["phone"];

                    $stmt->close();
                    header("Location: index.php");
                    exit;
                } else {
                    $error = "Incorrect phone number or password.";
                }
            }
        } else {
            $error = "Incorrect phone number or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - ETHIOPIA BOOK STORE</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #071a36;
            margin: 0;
            min-height: 100vh;
            padding: 40px 15px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-box {
            background: white;
            width: 100%;
            max-width: 430px;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        .brand {
            text-align: center;
            color: #071a36;
            font-size: 22px;
            font-weight: bold;
            white-space: nowrap;
            margin-bottom: 25px;
        }

        h1 {
            text-align: center;
            color: #071a36;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-top: 17px;
            font-weight: bold;
            color: #071a36;
        }

        input {
            width: 100%;
            padding: 13px;
            margin-top: 8px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #174b80;
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 65px;
        }

        .toggle-password {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-35%);
            background: transparent;
            color: #174b80;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }
 .login-button {
            width: 100%;
            padding: 14px;
            margin-top: 25px;
            background: #071a36;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .login-button:hover {
            background: #174b80;
        }

        .error {
            color: #b42318;
            background: #fee4e2;
            padding: 10px;
            text-align: center;
            border-radius: 6px;
        }

        .register-link {
            text-align: center;
            margin-top: 22px;
            color: #555;
        }

        a {
            color: #174b80;
            font-weight: bold;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        @media (max-width: 380px) {
            .login-box {
                padding: 22px 16px;
            }

            .brand {
                font-size: 19px;
            }
        }
    </style>
</head>

<body>

<div class="login-box">

    <div class="brand">ETHIOPIA BOOK STORE</div>

    <h1>Customer Login</h1>
    <p class="subtitle">Login to your customer account</p>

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

        <label>Phone Number</label>
        <input
            type="tel"
            name="phone"
            autocomplete="off"
            value=""
            placeholder="Enter your phone number"
            required
        >

        <label>Password</label>

        <div class="password-wrapper">
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="new-password"
                value=""
                placeholder="Enter your password"
                required
            >

            <button
                type="button"
                class="toggle-password"
                onclick="togglePassword()"
            >Show</button>
        </div>

        <button type="submit" class="login-button">
            Login
        </button>

    </form>

    <p class="register-link">
        Don't have an account?
        <a href="register.php">Create Account</a>
    </p>

    <p class="register-link">
        <a href="../index.php">Back to Home</a>
    </p>

</div>

<script>
function togglePassword() {
    const passwordInput = document.getElementById("password");
    const button = document.querySelector(".toggle-password");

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