<?php
session_start();

require_once "../db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];

    if ($phone === "") {
        $error = "Please enter your phone number.";
    }

    if ($password === "") {
        $error = "Please enter your password.";
    }

    if ($error === "") {

        $stmt = $conn->prepare(
            "SELECT id, full_name, phone, password, status
             FROM delivery_staff
             WHERE phone = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $phone);
        $stmt->execute();

        $result = $stmt->get_result();
        $staff = $result->fetch_assoc();

        $stmt->close();

        if (!$staff) {
            $error = "Invalid phone number or password.";
        } else {

            if ($staff["status"] !== "ACTIVE") {
                $error = "Your account is inactive. Please contact Admin.";
            } else {

                if (password_verify($password, $staff["password"])) {

                    session_regenerate_id(true);

                    $_SESSION["delivery_staff_id"] = $staff["id"];
                    $_SESSION["delivery_staff_name"] = $staff["full_name"];

                    header("Location: dashboard.php");
                    exit;

                } else {
                    $error = "Invalid phone number or password.";
                }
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

    <title>Delivery Staff Login - ETHIOPIA BOOK STORE</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f4f8;
        }

        .login-box {
            width: 90%;
            max-width: 420px;
            margin: 80px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.12);
        }

        h1 {
            text-align: center;
            color: #071a36;
            font-size: 25px;
        }

        p {
            text-align: center;
            color: #555;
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
            font-size: 16px;
        }

        button:hover {
            background: #174b80;
        }

        .error {
            color: red;
            text-align: center;
            margin-top: 15px;
        }
    </style>
</head>

<body>

    <div class="login-box">

        <h1>Delivery Staff Login</h1>

        <p>ETHIOPIA BOOK STORE</p>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" autocomplete="off">

            <label>Phone Number</label>

            <input
                type="tel"
                name="phone"
                autocomplete="off"
                value=""
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                autocomplete="new-password"
                value=""
                required
            >

            <button type="submit">Login</button>

        </form>

    </div>

</body>
</html>