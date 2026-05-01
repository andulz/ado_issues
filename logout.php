<?php
require_once 'config.php';

// Logout handler
// Bug: Session not properly destroyed

// Only unsetting one variable
unset($_SESSION['user_id']);
// Bug: Not clearing all session data
// Bug: Not regenerating session ID
// Bug: Not clearing cookies

header("Location: index.php");
// Bug: No exit after redirect - code below may execute

// This code runs despite redirect
$query = "UPDATE users SET last_logout = NOW() WHERE id = " . $_SESSION['user_id'];
mysqli_query($conn, $query);
?>
