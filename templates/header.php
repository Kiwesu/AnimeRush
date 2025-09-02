<?php
// Start output buffering to prevent 'headers already sent' errors.
ob_start(); 
// Start PHP session; must be the very first output.
session_start(); 

// Include database connection; provides $conn variable.
require_once './includes/connect.inc.php';

// Fetch dark mode setting from the database for body class.
$dark_mode_enabled = 0; // Default to light mode.
$stmt_get_settings = $conn->prepare("SELECT value FROM settings WHERE name = 'dark_mode'");
if ($stmt_get_settings) {
    $stmt_get_settings->execute();
    $result_settings = $stmt_get_settings->get_result();
    if ($result_settings && $result_settings->num_rows > 0) {
        $row_settings = $result_settings->fetch_assoc();
        $dark_mode_enabled = $row_settings['value'];
    }
    $stmt_get_settings->close();
} else {
    error_log("header.php: Dark mode select prepare failed: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AnimeRush</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" xintegrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="<?= $dark_mode_enabled ? 'dark-mode' : '' ?>">
    <nav class="navbar navbar-expand-lg shadow-sm anime-navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php">AnimeRush</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="reviews.php">Reviews</a>
                    </li>
                    <?php if (isset($_SESSION['userId'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="createreview.php">Create Review</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">Profile</a>
                        </li>
                        <li class="nav-item">
                            <form action="./includes/logout.inc.php" method="POST" class="d-flex">
                                <button type="submit" name="logout-submit" class="btn btn-outline-danger">Logout</button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>