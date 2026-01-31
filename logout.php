<?php
require_once 'includes/auth.php';

$auth = new Auth();

// Check for redirect
$redirect = $_GET['redirect'] ?? '';

$auth->logout();

// If there's a redirect, go to login with redirect
if ($redirect) {
    header("Location: login.php?redirect=" . urlencode($redirect));
} else {
    header("Location: login.php");
}
exit();
?>






































