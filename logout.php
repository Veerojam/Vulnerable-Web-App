<?php
session_start();

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie (set the expiration time to an hour in the past)
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

session_destroy();

header("Location: index.php");
exit; 