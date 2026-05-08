<?php
// ============================================================
// logout.php — Secure Logout Handler
// ============================================================
session_start();

require_once 'config/db.php';
require_once 'includes/auth.php';

// Call logout method to destroy session and log the action
Auth::logout();

// Redirect to login page with logout confirmation
header('Location: /maq/index.php?logged_out=1');
exit;
?>