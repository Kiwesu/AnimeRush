<?php
// Ensure session starts immediately.
session_start();

// Process profile update submission.
if (isset($_POST['profileUpdateSubmit'])) {
    // Include database connection.
    require './connect.inc.php';

    // --- User Authentication ---
    // Redirect if user is not logged in.
    if (!isset($_SESSION['userId'])) {
        header("Location: ../login.php?error=" . urlencode("You must be logged in to update your profile."));
        exit();
    }
    $currentUserId = $_SESSION['userId']; // Get current user's ID.

    // --- Fetch User's Current Data ---
    // Needed for password verification, email uniqueness, and existing image path.
    $sql_fetch_user = "SELECT username, email, password, profile_img_path FROM users WHERE user_id = ?";
    $stmt_fetch = $conn->prepare($sql_fetch_user);
    if (!$stmt_fetch) {
        error_log("profile_update.inc.php: User fetch prepare failed: " . $conn->error);
        header("Location: ../profile.php?status=error&message=" . urlencode("An internal error occurred."));
        exit();
    }
    $stmt_fetch->bind_param("i", $currentUserId);
    $stmt_fetch->execute();
    $result_fetch = $stmt_fetch->get_result();
    if ($result_fetch->num_rows === 0) {
        error_log("profile_update.inc.php: User ID " . $currentUserId . " not found for profile update.");
        header("Location: ../profile.php?status=error&message=" . urlencode("User account not found. Please re-login."));
        exit();
    }
    $user = $result_fetch->fetch_assoc();
    $stmt_fetch->close();

    // --- Get Form Data ---
    $newEmail = trim($_POST['email']);
    $currentPwd = $_POST['currentPwd'] ?? '';
    $newPwd = $_POST['newPwd'] ?? '';
    $newPwdRepeat = $_POST['newPwdRepeat'] ?? '';
    $deleteExistingProfileImage = isset($_POST['deleteExistingProfileImage']);
    
    // Initial image path from DB.
    $profileImagePathToSave = $user['profile_img_path']; 

    $errors = []; // Collect validation errors.

    // --- Validation & Logic ---
    // Validate Email.
    if (empty($newEmail)) {
        $errors[] = "Email cannot be empty.";
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    } else {
        // Check for email uniqueness if changed.
        if ($newEmail !== $user['email']) {
            $sql_check_email = "SELECT user_id FROM users WHERE email = ? AND user_id != ?";
            $stmt_check_email = $conn->prepare($sql_check_email);
            if ($stmt_check_email) {
                $stmt_check_email->bind_param("si", $newEmail, $currentUserId);
                $stmt_check_email->execute();
                $stmt_check_email->store_result();
                if ($stmt_check_email->num_rows > 0) {
                    $errors[] = "Email is already taken.";
                }
                $stmt_check_email->close();
            } else {
                error_log("profile_update.inc.php: Email check prepare failed: " . $conn->error);
                $errors[] = "An internal error occurred during email validation.";
            }
        }
    }

    // Password Change Validation.
    if (!empty($currentPwd) || !empty($newPwd) || !empty($newPwdRepeat)) {
        if (empty($currentPwd) || empty($newPwd) || empty($newPwdRepeat)) {
            $errors[] = "To change password, fill all three password fields.";
        } elseif (!password_verify($currentPwd, $user['password'])) {
            $errors[] = "Current password is incorrect.";
        } elseif ($newPwd !== $newPwdRepeat) {
            $errors[] = "New password and repeated new password do not match.";
        } elseif (strlen($newPwd) < 8 || !preg_match("/[A-Z]/", $newPwd) || !preg_match("/[0-9]/", $newPwd) || !preg_match("/[^a-zA-Z0-9\s]/", $newPwd)) {
            $errors[] = "New password must be at least 8 chars, 1 uppercase, 1 number, 1 special char.";
        }
    }

    // --- Profile Image Handling ---
    if ($deleteExistingProfileImage) {
        // Delete existing file from server if checked.
        if (!empty($user['profile_img_path']) && file_exists("../" . $user['profile_img_path'])) {
            if (!unlink("../" . $user['profile_img_path'])) {
                error_log("profile_update.inc.php: Failed to delete old profile image: ../" . $user['profile_img_path']);
                $errors[] = "Failed to delete current profile picture.";
            }
        }
        $profileImagePathToSave = NULL; // Clear path in DB.
    }

    // Handle new profile image upload.
    if (isset($_FILES['profileImage']) && $_FILES['profileImage']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profileImage'];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];

        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($fileExt, $allowed)) {
            $errors[] = "Invalid image file type. Only JPG, JPEG, PNG, GIF allowed.";
        } elseif ($fileError !== 0) {
            $errors[] = "Error uploading file. Code: " . $fileError;
            error_log("profile_update.inc.php: Profile image upload error for user " . $currentUserId . " - Code: " . $fileError);
        } elseif ($fileSize > 5000000) { // 5MB limit.
            $errors[] = "Profile image file is too large (max 5MB).";
        } else {
            // Process upload if no errors.
            $fileNameNew = uniqid('profile_', true) . "." . $fileExt;
            $uploadDirectory = '../uploads/profiles/';
            $fileDestinationFS = $uploadDirectory . $fileNameNew;

            // Create directory if needed.
            if (!is_dir($uploadDirectory)) {
                if (!mkdir($uploadDirectory, 0777, true)) {
                    error_log("profile_update.inc.php: Failed to create profile uploads directory: " . $uploadDirectory);
                    $errors[] = "Server error: Could not create profile upload directory.";
                }
            }

            if (empty($errors)) { // Proceed only if no prior errors.
                if (move_uploaded_file($fileTmpName, $fileDestinationFS)) {
                    // Delete old image if new one uploaded successfully (and not marked for deletion).
                    if (!empty($user['profile_img_path']) && file_exists("../" . $user['profile_img_path']) && !$deleteExistingProfileImage) {
                         if (!unlink("../" . $user['profile_img_path'])) {
                             error_log("profile_update.inc.php: Failed to delete old profile image during replacement: ../" . $user['profile_img_path']);
                         }
                    }
                    $profileImagePathToSave = 'uploads/profiles/' . $fileNameNew; // Path for DB.
                } else {
                    error_log("profile_update.inc.php: Failed to move uploaded profile image for user " . $currentUserId . " to " . $fileDestinationFS);
                    $errors[] = "Failed to upload new profile picture.";
                }
            }
        }
    }


    // --- If Validation Errors Exist, Redirect with Errors ---
    if (!empty($errors)) {
        header("Location: ../profile.php?status=invalid&message=" . urlencode(implode(" ", $errors)));
        exit();
    }

    // --- Prepare and Execute Database Update ---
    $updateFields = []; // Fields to update.
    $bindTypes = '';    // String for bind_param types.
    $bindParams = [];   // Array for bind_param values.

    // Always update email.
    $updateFields[] = "email = ?";
    $bindTypes .= "s";
    $bindParams[] = $newEmail;

    // Update password if new password fields filled and valid.
    if (!empty($newPwd)) {
        $hashedNewPwd = password_hash($newPwd, PASSWORD_DEFAULT);
        $updateFields[] = "password = ?";
        $bindTypes .= "s";
        $bindParams[] = $hashedNewPwd;
    }

    // Update profile image path.
    $updateFields[] = "profile_img_path = ?";
    $bindTypes .= "s";
    $bindParams[] = $profileImagePathToSave;

    // Check if any actual changes were made to avoid unnecessary DB write.
    $no_actual_changes = true;
    if ($newEmail !== $user['email']) { $no_actual_changes = false; }
    if (!empty($newPwd)) { $no_actual_changes = false; }
    if ($profileImagePathToSave !== $user['profile_img_path']) { $no_actual_changes = false; }

    if ($no_actual_changes) {
        header("Location: ../profile.php?status=invalid&message=" . urlencode("No changes detected or submitted."));
        exit();
    }

    // Construct SQL UPDATE query.
    $sql_update = "UPDATE users SET " . implode(", ", $updateFields) . " WHERE user_id = ?";
    $bindTypes .= "i"; // Add 'i' for user_id.
    $bindParams[] = $currentUserId; // Add user_id to parameters.

    $stmt_update = $conn->prepare($sql_update);
    if (!$stmt_update) {
        error_log("profile_update.inc.php: Update prepare failed: " . $conn->error);
        header("Location: ../profile.php?status=error&message=" . urlencode("An internal database error occurred."));
        exit();
    }

    // Dynamically bind parameters.
    call_user_func_array([$stmt_update, 'bind_param'], array_merge([$bindTypes], $bindParams));

    if ($stmt_update->execute()) {
        header("Location: ../profile.php?status=success&message=" . urlencode("Profile updated successfully!"));
        exit();
    } else {
        error_log("profile_update.inc.php: Update execute failed: " . $stmt_update->error);
        header("Location: ../profile.php?status=error&message=" . urlencode("Error updating profile. Please try again."));
        exit();
    }

    // Close statement and database connection.
    $stmt_update->close();
    $conn->close();

} else {
    // Redirect if accessed directly.
    header("Location: ../profile.php?status=forbidden&message=" . urlencode("Direct access not allowed."));
    exit();
}