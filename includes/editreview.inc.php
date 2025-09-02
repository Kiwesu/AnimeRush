<?php
// Ensure session starts to access user data.
session_start();

// Process review edit submission.
if (isset($_POST['editReviewSubmit'])) {
    // Include database connection.
    require './connect.inc.php';

    // --- User Authentication ---
    // Redirect if user is not logged in.
    if (!isset($_SESSION['userId'])) {
        header("Location: ../login.php?error=" . urlencode("You must be logged in to edit reviews."));
        exit();
    }
    $userId = $_SESSION['userId']; // Get logged-in user's ID.

    // --- Get and Sanitise Form Data ---
    $reviewId = filter_var($_POST['reviewId'], FILTER_SANITIZE_NUMBER_INT);
    $reviewText = $_POST['reviewText'];
    $rating = filter_var($_POST['rating'], FILTER_SANITIZE_NUMBER_INT);
    $existingImagePath = $_POST['existingImagePath'] ?? '';
    $deleteExistingImage = isset($_POST['deleteExistingImage']);

    // --- Input Validation ---
    // Validate required fields and rating range.
    if (empty($reviewId) || $reviewId <= 0 || empty($reviewText) || empty($rating) || $rating < 1 || $rating > 5) {
        header("Location: ../editreview.php?id={$reviewId}&status=invalid&message=" . urlencode("Please fill all required fields correctly."));
        exit();
    }

    $imagePath = $existingImagePath; // Start with the existing image path.

    // --- Image Deletion Handling ---
    if ($deleteExistingImage && !empty($existingImagePath)) {
        $fullPathToDelete = '../' . $existingImagePath; // Path relative to this script.
        if (file_exists($fullPathToDelete)) {
            if (!unlink($fullPathToDelete)) {
                error_log("editreview.inc.php: Failed to delete old image: " . $fullPathToDelete);
            }
        }
        $imagePath = NULL; // Clear image path in DB.
    }

    // --- New Image Upload Handling ---
    if (isset($_FILES['reviewImage']) && $_FILES['reviewImage']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['reviewImage'];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];

        $fileExt = explode('.', $fileName);
        $fileActualExt = strtolower(end($fileExt)); // Get actual file extension.

        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        // Validate file type, size, and errors.
        if (in_array($fileActualExt, $allowed)) {
            if ($fileError === 0) {
                if ($fileSize < 5000000) { // Max 5MB.
                    $fileNameNew = uniqid('', true) . "." . $fileActualExt;
                    $uploadDirectory = '../uploads/reviews/'; // Target directory.
                    $fileDestination = $uploadDirectory . $fileNameNew;
                    
                    // Delete previous image if a new one is uploaded and not already deleted.
                    if (!empty($existingImagePath) && !$deleteExistingImage) {
                        $fullPathToDelete = '../' . $existingImagePath;
                        if (file_exists($fullPathToDelete)) {
                            if (!unlink($fullPathToDelete)) {
                                error_log("editreview.inc.php: Failed to delete old image before new upload: " . $fullPathToDelete);
                            }
                        }
                    }

                    // Move new uploaded file.
                    if (move_uploaded_file($fileTmpName, $fileDestination)) {
                        $imagePath = 'uploads/reviews/' . $fileNameNew; // Path for DB.
                    } else {
                        error_log("editreview.inc.php: Failed to move uploaded file: " . $fileDestination);
                        header("Location: ../editreview.php?id={$reviewId}&status=error&message=" . urlencode("Error uploading new image."));
                        exit();
                    }
                } else {
                    header("Location: ../editreview.php?id={$reviewId}&status=error&message=" . urlencode("Your image is too large!"));
                    exit();
                }
            } else {
                header("Location: ../editreview.php?id={$reviewId}&status=error&message=" . urlencode("There was an error uploading your image!"));
                exit();
            }
        } else {
            header("Location: ../editreview.php?id={$reviewId}&status=invalid&message=" . urlencode("You cannot upload files of this type for image!"));
            exit();
        }
    }

    // --- Update Review in Database ---
    // Update content, rating, image_path, and review_date for specified review_id and user_id.
    $sql = "UPDATE reviews SET content = ?, rating = ?, image_path = ?, review_date = CURRENT_TIMESTAMP WHERE review_id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("editreview.inc.php: Failed to prepare UPDATE statement - " . $conn->error);
        header("Location: ../editreview.php?id={$reviewId}&status=error&message=" . urlencode("An internal error occurred during update preparation."));
        exit();
    }

    // Bind parameters: string (content), integer (rating), string (image_path), integer (review_id), integer (user_id).
    $stmt->bind_param("sisii", $reviewText, $rating, $imagePath, $reviewId, $userId);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            header("Location: ../reviews.php?status=success&message=" . urlencode("Review updated successfully!"));
        } else {
            header("Location: ../reviews.php?status=success&message=" . urlencode("Review updated (or no changes were made).")); // User-friendly message.
        }
    } else {
        error_log("editreview.inc.php: Failed to execute UPDATE statement - " . $stmt->error);
        header("Location: ../editreview.php?id={$reviewId}&status=error&message=" . urlencode("An error occurred during review update."));
    }

    // Close statement and database connection.
    $stmt->close();
    $conn->close();

} else {
    // Redirect if not accessed via POST submission.
    header("Location: ../reviews.php?status=forbidden&message=" . urlencode("Direct access to this processing file is not allowed."));
    exit();
}