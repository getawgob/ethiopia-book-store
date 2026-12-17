<?php
session_start();
require_once "../db.php";

$error = "";
$maxAttempts = 5;
$lockDuration = 900;

if (!isset($_SESSION["admin_login_attempts"])) {
    $_SESSION["admin_login_attempts"] = 0;
}
if (!isset($_SESSION["admin_locked_until"])) {
    $_SESSION["admin_locked_until"] = 0;
}

if (isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit;
}

if ($_SESSION["admin_locked_until"] > time()) {
    $remaining = ceil(($_SESSION["admin_locked_until"] - time()) / 60);
    $error = "Too many failed attempts. Try again in " . $remaining . " minutes.";
} else {
    if ($_SESSION["admin_locked_until"] > 0) {
        $_SESSION["admin_login_attempts"] = 0;
        $_SESSION["admin_locked_until"] = 0;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $error === "") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "") {
        $error = "Please enter your username.";
    } elseif ($password === "") {
        $error = "Please enter your password.";
    } else {
        $stmt = $conn->prepare(
            "SELECT id, username, password FROM admins WHERE username = ?"
        );
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin["password"])) {
                session_regenerate_id(true);
                $_SESSION["admin_id"] = $admin["id"];
                $_SESSION["admin_username"] = $admin["username"];

                unset($_SESSION["admin_login_attempts"]);
                unset($_SESSION["admin_locked_until"]);

                $stmt->close();
                header("Location: index.php");
                exit;
            }
        }

        $stmt->close();
        $_SESSION["admin_login_attempts"]++;

        if ($_SESSION["admin_login_attempts"] >= $maxAttempts) {
            $_SESSION["admin_locked_until"] = time() + $lockDuration;
            $error = "Login locked for 15 minutes after too many failed attempts.";
        } else {
            $remainingAttempts = $maxAttempts - $_SESSION["admin_login_attempts"];
            $error = "Incorrect username or password. " . $remainingAttempts . " attempts remaining.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login | ETHIOPIA BOOK STORE</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    min-height: 100vh;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #06152e, #102f59, #071a36);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px;
}
.login-card {
    width: 100%;
    max-width: 440px;
    background: #fff;
    border-radius: 20px;
    padding: 38px;
    box-shadow: 0 25px 70px rgba(0,0,0,.35);
}
.brand {
    text-align: center;
    color: #102f59;
    font-size: 14px;
    font-weight: bold;
    letter-spacing: 2px;
}
.logo {
    width: 66px;
    height: 66px;
    margin: 0 auto 18px;
    border-radius: 18px;
    background: #071a36;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 27px;
    font-weight: bold;
}
h1 {
    text-align: center;
    color: #071a36;
    margin: 20px 0 8px;
    font-size: 28px;
}
.subtitle {
    text-align: center;
    color: #718096;
    margin-bottom: 30px;
    font-size: 14px;
}
label {
    display: block;
    color: #253858;
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 9px;
}
.input-wrap {
    margin-bottom: 22px;
}
input {
    width: 100%;
    height: 49px;
    padding: 0 14px;
    border: 1px solid #d8e0eb;
border-radius: 9px;
    font-size: 15px;
    outline: none;
}
input:focus {
    border-color: #2463a6;
    box-shadow: 0 0 0 3px rgba(36,99,166,.12);
}
.password-row {
    display: flex;
    gap: 8px;
}
.password-row input {
    flex: 1;
    min-width: 0;
}
.show-btn {
    border: 1px solid #d8e0eb;
    background: #f3f6fa;
    color: #102f59;
    border-radius: 9px;
    padding: 0 12px;
    cursor: pointer;
    font-weight: bold;
}
.login-btn {
    width: 100%;
    height: 50px;
    background: #071a36;
    color: white;
    border: 0;
    border-radius: 9px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}
.login-btn:hover {
    background: #174477;
    transform: translateY(-1px);
}
.error {
    background: #fff0f0;
    border: 1px solid #ffcaca;
    color: #b42318;
    border-radius: 9px;
    padding: 12px;
    font-size: 14px;
    margin-bottom: 20px;
    text-align: center;
}
.footer {
    text-align: center;
    color: #8793a5;
    font-size: 12px;
    margin-top: 26px;
}
@media(max-width:480px) {
    .login-card { padding: 28px 22px; }
    h1 { font-size: 24px; }
}
</style>
</head>
<body>
<div class="login-card">
    <div class="logo">E</div>
    <div class="brand">ETHIOPIA BOOK STORE</div>
    <h1>Admin Login</h1>
    <p class="subtitle">Sign in to access your administration dashboard.</p>

    <?php if ($error !== ""): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <div class="input-wrap">
            <label for="username">Username</label>
            <input id="username" type="text" name="username"
                   placeholder="Enter your username"
                   autocomplete="off" required>
        </div>

        <div class="input-wrap">
            <label for="password">Password</label>
            <div class="password-row">
                <input id="password" type="password" name="password"
                       placeholder="Enter your password"
                       autocomplete="new-password" required>
                <button class="show-btn" type="button" id="togglePassword">Show</button>
            </div>
        </div>

        <button class="login-btn" type="submit">LOGIN</button>
    </form>

    <div class="footer">© 2026 ETHIOPIA BOOK STORE. All rights reserved.</div>
</div>

<script>
const passwordInput = document.getElementById("password");
const toggleButton = document.getElementById("togglePassword");

toggleButton.addEventListener("click", function () {
    if (passwordInput.type === "password") {
        passwordInput.type = "text";
        toggleButton.textContent = "Hide";
    } else {
        passwordInput.type = "password";
        toggleButton.textContent = "Show";
    }
});
</script>
</body>
</html>