<?php
session_start();

// Remove delivery staff session data
unset($_SESSION["delivery_staff_id"]);
unset($_SESSION["delivery_staff_name"]);

// Destroy the session
session_destroy();

// Return to login page
header("Location: login.php");
exit;
?>