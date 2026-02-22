<?php
// STRICT SECURITY CHECK FOR ADMIN PANEL
// This file must be included at the top of every admin page

session_start();

// CRITICAL: Check if user is logged in AND has admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // IMMEDIATELY redirect to homepage with access denied message
    $_SESSION['access_denied'] = true;
    header("Location: ../index.php");
    exit();
}

// Additional security checks
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Regenerate session ID periodically to prevent session fixation
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}
?>
