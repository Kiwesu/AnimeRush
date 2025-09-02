<?php
// Ensure session starts immediately.
session_start();

// Process login form submission.
if (isset($_POST['login-submit'])) {
    // Include database connection.
    require './connect.inc.php';

    // Get and sanitise form data.
    $mailuid = trim($_POST['mailuid']);
    $password = $_POST['pwd'];

    // --- Input Validation ---
    // Check for empty fields.
    if (empty($mailuid) || empty($password)) {
        header("Location: ../login.php?error=emptyfields");
        exit();
    }

    // --- Database Authentication ---
    // Prepare SQL statement to fetch user by username or email.
    $sql = "SELECT user_id, username, email, password FROM users WHERE username = ? OR email = ?";
    $statement = $conn->prepare($sql);

    // Check if statement preparation was successful.
    if (!$statement->prepare($sql)) {
        error_log("login.inc.php: SQL prepare failed - " . $conn->error);
        header("Location: ../login.php?error=sqlerror");
        exit();
    }

    // Bind parameters and execute query.
    $statement->bind_param("ss", $mailuid, $mailuid);
    $statement->execute();
    $result = $statement->get_result();

    // Verify user found and password.
    if ($row = $result->fetch_assoc()) {
        // Verify password using password_verify().
        if (!password_verify($password, $row['password'])) {
            error_log("login.inc.php: Invalid password for user/email: " . $mailuid);
            header("Location: ../login.php?error=invalidcredentials");
            exit();
        }

        // --- SUCCESSFUL LOGIN ---
        // Regenerate session ID for security.
        session_regenerate_id(true);

        // Set session variables.
        $_SESSION['userId'] = $row['user_id'];
        $_SESSION['userUid'] = $row['username'];

        // Redirect to homepage on success.
        header("Location: ../index.php?login=success");
        exit();
    } else {
        // User not found.
        error_log("login.inc.php: User not found: " . $mailuid);
        header("Location: ../login.php?error=invalidcredentials");
        exit();
    }

    // Close statement and database connection.
    $statement->close();
    $conn->close();

} else {
    // Redirect if accessed directly.
    header("Location: ../login.php?error=forbidden_access");
    exit();
}