
<?php
session_start();

// Clear all session variables.
$_SESSION = [];

// Destroy the current session.
session_destroy();

// Return the user to the login page.
header("Location: login.php");
exit();
?>
