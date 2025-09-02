<?php
// Session must be active for $_SESSION usage.
session_start();

// Include database connection.
require './connect.inc.php';

// Process registration form submission.
if (isset($_POST['signup-submit'])) {
    // Get and sanitise form data.
    $username = trim($_POST['uid']);
    $email = trim($_POST['mail']);
    $password = $_POST['pwd'];
    $passwordRepeat = $_POST['pwd-repeat'];

    // --- Input Validation ---
    // Check for empty fields.
    if (empty($username) || empty($email) || empty($password) || empty($passwordRepeat)) {
        header("Location: ../register.php?error=" . urlencode("emptyfields") . "&uid=" . urlencode($username) . "&mail=" . urlencode($email));
        exit();
    }

    // Validate username format (alphanumeric only).
    if (!preg_match("/^[a-zA-Z0-9]*$/", $username)) {
        header("Location: ../register.php?error=" . urlencode("invaliduid") . "&mail=" . urlencode($email));
        exit();
    }

    // Validate email format.
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../register.php?error=" . urlencode("invalidmail") . "&uid=" . urlencode($username));
        exit();
    }

    // Check if passwords match.
    if ($password !== $passwordRepeat) {
        header("Location: ../register.php?error=" . urlencode("passwordcheck") . "&uid=" . urlencode($username) . "&mail=" . urlencode($email));
        exit();
    }

    // Validate password strength.
    if (!preg_match("/^(?=.*[0-9])(?=.*[A-Z])(?=.*[!@#$%^&*])[a-zA-Z0-9!@#$%^&*]{8,}$/", $password)) {
        header("Location: ../register.php?error=" . urlencode("invalidpwd") . "&uid=" . urlencode($username) . "&mail=" . urlencode($email));
        exit();
    }

    // --- Database Checks ---
    // Check if username or email already exists.
    $sql = "SELECT username, email FROM users WHERE username = ? OR email = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("register.inc.php: SQL prepare error for existence check - " . $conn->error);
        header("Location: ../register.php?error=" . urlencode("sqlerror"));
        exit();
    }
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($db_username, $db_email);
        $stmt->fetch();

        // Redirect with specific error if username or email is taken.
        if ($db_username === $username) {
            header("Location: ../register.php?error=" . urlencode("usertaken") . "&mail=" . urlencode($email));
        } elseif ($db_email === $email) {
            header("Location: ../register.php?error=" . urlencode("emailtaken") . "&uid=" . urlencode($username));
        } else {
            header("Location: ../register.php?error=" . urlencode("duplicateentry"));
        }
        exit();
    }
    $stmt->close(); // Close statement before new one.

    // --- Insert New User ---
    $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("register.inc.php: SQL prepare error for user insertion - " . $conn->error);
        header("Location: ../register.php?error=" . urlencode("sqlerror"));
        exit();
    }

    $hashedPwd = password_hash($password, PASSWORD_DEFAULT); // Hash password securely.
    $stmt->bind_param("sss", $username, $email, $hashedPwd); // Bind parameters.

    if ($stmt->execute()) {
        header("Location: ../login.php?signup=" . urlencode("success")); // Redirect on success.
    } else {
        error_log("register.inc.php: SQL execute error for user insertion - " . $stmt->error);
        header("Location: ../register.php?error=" . urlencode("sqlerror"));
    }

    // Close statement and database connection.
    $stmt->close();
    $conn->close();

} else {
    // Redirect if accessed directly.
    header("Location: ../register.php?error=" . urlencode("forbidden"));
    exit();
}