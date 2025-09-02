<?php
// Start the session.
session_start();

// Unset all session variables.
session_unset();

// Destroy the session.
session_destroy();

// Redirect to homepage after logout.
header("Location: ../index.php?logout=" . urlencode("success"));
exit();