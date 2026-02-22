<?php
// Admin Logout
session_start();
session_destroy();

// Redirect to admin login
header("Location: login_en.php");
exit();
?>
