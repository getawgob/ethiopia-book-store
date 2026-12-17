<?php
session_start();

// Clear customer session data
unset($_SESSION["customer_id"]);
unset($_SESSION["customer_name"]);
unset($_SESSION["customer_phone"]);

// Regenerate session ID
session_regenerate_id(true);

// Redirect to customer login
header("Location: login.php");
exit;
?>