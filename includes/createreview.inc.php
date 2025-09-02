<?php
// Ensure session starts immediately.
session_start();

// Establish database connection.
require './connect.inc.php';

// Process review submission if form was posted.
if (isset($_POST['review-submit'])) {
    // --- User Authentication ---
    // Redirect if user is not logged in.
    if (!isset($_SESSION['userId'])) {
        header("Location: ../login.php?error=" . urlencode("not_logged_in_to_post"));
        exit();
    }
    $userId = $_SESSION['userId']; // Get logged-in user's ID.

    // --- Get and Sanitise Form Data ---
    $reviewContent = trim($_POST['reviewText']);
    $rating = $_POST['rating'];

    // --- Server-Side Input Validation ---
    // Validate required fields and rating range.
    if (empty($reviewContent) || !is_numeric($rating) || $rating < 1 || $rating > 5) {
        header("Location: ../createreview.php?status=invalid&message=" . urlencode("Please fill all required fields and select a valid rating (1-5 stars)."));
        exit();
    }

    $imagePath = null; // Default image path to NULL.

    // --- Image Upload Handling (if provided) ---
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];

        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = array('jpg', 'jpeg', 'png', 'gif');

        // Validate file type, size, and upload errors.
        if (in_array($fileExt, $allowed)) {
            if ($fileError === 0) {
                if ($fileSize < 5000000) { // Max 5MB.
                    $fileNameNew = uniqid('', true) . "." . $fileExt;
                    $fileSystemUploadDir = '../uploads/reviews/';
                    $databaseAndBrowserPath = 'uploads/reviews/' . $fileNameNew;

                    // Create upload directory if it doesn't exist.
                    if (!is_dir($fileSystemUploadDir)) {
                        if (!mkdir($fileSystemUploadDir, 0777, true)) {
                            error_log("createreview.inc.php: Failed to create uploads directory: " . $fileSystemUploadDir);
                            header("Location: ../createreview.php?status=error&message=" . urlencode("Server error: Could not create upload directory."));
                            exit();
                        }
                    }

                    $fileDestinationFS = $fileSystemUploadDir . $fileNameNew;

                    // Move uploaded file.
                    if (move_uploaded_file($fileTmpName, $fileDestinationFS)) {
                        $imagePath = $databaseAndBrowserPath;
                    } else {
                        error_log("createreview.inc.php: Failed to move uploaded file: " . error_get_last()['message']);
                        header("Location: ../createreview.php?status=error&message=" . urlencode("Image upload failed. Please try again."));
                        exit();
                    }
                } else {
                    header("Location: ../createreview.php?status=invalid&message=" . urlencode("Image file is too large (max 5MB)."));
                    exit();
                }
            } else {
                error_log("createreview.inc.php: Image upload error code: " . $fileError);
                header("Location: ../createreview.php?status=error&message=" . urlencode("Image upload error."));
                exit();
            }
        } else {
            header("Location: ../createreview.php?status=invalid&message=" . urlencode("Invalid image file type."));
            exit();
        }
    }

    // --- Insert Review into Database ---
    // SQL query matches confirmed 'reviews' table structure (no 'anime_title').
    $sql = "INSERT INTO reviews (user_id, content, rating, image_path, review_date) VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("createreview.inc.php: SQL prepare failed: " . $conn->error);
        header("Location: ../reviews.php?status=error&message=" . urlencode("Database error during review preparation."));
        exit();
    }

    // Bind parameters: integer (userId), string (reviewContent), integer (rating), string (imagePath).
    $stmt->bind_param("isis", $userId, $reviewContent, $rating, $imagePath);

    // Execute insertion.
    if ($stmt->execute()) {
        header("Location: ../reviews.php?status=success&message=" . urlencode("review_posted")); // Redirect on success.
        exit();
    } else {
        error_log("createreview.inc.php: SQL execute failed: " . $stmt->error);
        header("Location: ../createreview.php?status=error&message=" . urlencode("Failed to submit review."));
        exit();
    }

    // Close statement and database connection.
    $stmt->close();
    $conn->close();

} else {
    // Redirect if script accessed directly.
    header("Location: ../createreview.php?status=forbidden&message=" . urlencode("Direct access not allowed."));
    exit();
}