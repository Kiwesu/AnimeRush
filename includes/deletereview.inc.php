<?php
// Start session to access user data.
session_start();

// Process review deletion if ID is provided.
if (isset($_GET['id']) && !empty($_GET['id'])) {
    // Include database connection.
    require './connect.inc.php';

    $reviewId = $_GET['id'];

    // --- User Authentication ---
    // Redirect if user is not logged in.
    if (!isset($_SESSION['userId'])) {
        header("Location: ../reviews.php?status=error&message=" . urlencode("You must be logged in to delete reviews."));
        exit();
    }
    $userId = $_SESSION['userId']; // Get logged-in user's ID.

    // --- Delete Review from Database ---
    // Ensure only review owner can delete; uses prepared statement.
    $sql = "DELETE FROM reviews WHERE review_id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("deletereview.inc.php: SQL prepare failed: " . $conn->error);
        header("Location: ../reviews.php?status=error&message=" . urlencode("An internal error occurred."));
        exit();
    }

    // Bind parameters: integer (review_id), integer (user_id).
    $stmt->bind_param("ii", $reviewId, $userId);

    // Execute deletion.
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            header("Location: ../reviews.php?status=success&message=" . urlencode("Review deleted successfully!"));
        } else {
            // Review not found or user unauthorized.
            header("Location: ../reviews.php?status=error&message=" . urlencode("Review not found or you are not authorized to delete it."));
        }
    } else {
        error_log("deletereview.inc.php: SQL execute failed: " . $stmt->error);
        header("Location: ../reviews.php?status=error&message=" . urlencode("An error occurred during deletion."));
    }

    // Close statement and database connection.
    $stmt->close();
    $conn->close();
} else {
    // Redirect if no review ID or direct access.
    header("Location: ../reviews.php?status=error&message=" . urlencode("Invalid request: No review ID provided."));
    exit();
}