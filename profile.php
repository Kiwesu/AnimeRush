<?php
// Include header; handles session_start() and DB connection.
require "./templates/header.php";

// Redirect if user is not logged in.
if (!isset($_SESSION['userId'])) {
    header("Location: login.php?error=" . urlencode("You must be logged in to view your profile."));
    exit();
}

$currentUserId = $_SESSION['userId']; // Get current user's ID.

// Fetch user details from database.
$sql = "SELECT username, email, profile_img_path FROM users WHERE user_id = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    error_log("profile.php: User data fetch prepare failed: " . $conn->error);
    header("Location: index.php?status=error&message=" . urlencode("An internal error occurred while fetching your profile data."));
    exit();
}

$stmt->bind_param("i", $currentUserId); // Bind user ID.
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    error_log("profile.php: User ID " . $currentUserId . " not found for logged-in user.");
    header("Location: index.php?status=error&message=" . urlencode("Your user account could not be found. Please try logging in again."));
    exit();
}

$user = $result->fetch_assoc(); // Fetch user data.
$stmt->close(); // Close statement.

// Handle dark mode toggle form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dark_mode_toggle_form'])) {
    $dark_mode = isset($_POST['dark_mode']) ? 1 : 0;
    
    // Update dark mode setting in database.
    $stmt_update = $conn->prepare("UPDATE settings SET value = ? WHERE name = 'dark_mode'");
    if ($stmt_update === false) {
        error_log("profile.php: Dark mode update prepare failed: " . $conn->error);
        header("Location: " . $_SERVER['PHP_SELF'] . "?status=error&message=" . urlencode("Failed to update dark mode setting."));
        exit();
    }
    $stmt_update->bind_param("i", $dark_mode);
    if (!$stmt_update->execute()) {
        error_log("profile.php: Dark mode update execute failed: " . $stmt_update->error);
        header("Location: " . $_SERVER['PHP_SELF'] . "?status=error&message=" . urlencode("Failed to update dark mode setting."));
        exit();
    }
    $stmt_update->close();
    
    header("Location: " . $_SERVER['PHP_SELF']); // Prevent form resubmission.
    exit();
}
?>

<form method="POST" class="form-check form-switch m-4" onchange="this.submit()">
    <input type="hidden" name="dark_mode_toggle_form" value="1">
    <input class="form-check-input" type="checkbox" name="dark_mode" id="darkModeToggle" <?php echo $dark_mode_enabled ? 'checked' : ''; ?>>
    <label class="form-check-label" for="darkModeToggle">
        <?php if ($dark_mode_enabled): ?>
            <i class="bi bi-moon-fill moon-icon"></i>
        <?php else: ?>
            <i class="bi bi-sun-fill sun-icon"></i>
        <?php endif; ?>
    </label>
</form>

<main class="container p-4 mt-3 <?= $dark_mode_enabled ? 'bg-dark text-white' : 'bg-light' ?>">
    <h2>Your Profile</h2>

    <?php
    // Display status messages (success, error, invalid).
    if (isset($_GET['status'])) {
        if ($_GET['status'] == "invalid") {
            echo "<div class='alert alert-warning'>" . htmlspecialchars($_GET['message'] ?? 'Please fill all fields correctly.') . "</div>";
        } elseif ($_GET['status'] == "error") {
            echo "<div class='alert alert-danger'>" . htmlspecialchars($_GET['message'] ?? 'Something went wrong.') . "</div>";
        } elseif ($_GET['status'] == "success") {
            echo "<div class='alert alert-success'>" . htmlspecialchars($_GET['message'] ?? 'Profile updated successfully!') . "</div>";
        }
    }
    ?>

    <form action="./includes/profileupdate.inc.php" method="POST" enctype="multipart/form-data">
        
        <?php if (!empty($user['profile_img_path'])): ?>
            <div class="mb-3 text-center">
                <label class="form-label">Current Profile Picture:</label><br>
                <img src="<?= htmlspecialchars($user['profile_img_path']); ?>" alt="Profile Picture" class="img-thumbnail rounded-circle" style="width: 150px; height: 150px; object-fit: cover;">
                <input type="hidden" name="existingProfileImagePath" value="<?= htmlspecialchars($user['profile_img_path']); ?>">
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="deleteExistingProfileImage" id="deleteExistingProfileImage">
                    <label class="form-check-label" for="deleteExistingProfileImage">
                        Delete current profile picture
                    </label>
                </div>
            </div>
        <?php else: ?>
            <div class="mb-3 text-center">
                <label class="form-label">No Profile Picture set</label><br>
                <input type="hidden" name="existingProfileImagePath" value="">
            </div>
        <?php endif; ?>

        <div class="mb-3">
            <label for="profileImage" class="form-label">Upload New Profile Picture (Optional):</label>
            <input class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" type="file" id="profileImage" name="profileImage" accept="image/*">
            <small class="form-text text-muted">Max file size: 5MB. Allowed formats: JPG, JPEG, PNG, GIF.</small>
        </div>

        <div class="mb-3">
            <label for="username" class="form-label">Username:</label>
            <input 
                type="text" 
                name="username" 
                class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" 
                id="username" 
                value="<?= htmlspecialchars($user['username']); ?>" 
                readonly> <small class="form-text text-muted">Username cannot be changed.</small>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email:</label>
            <input 
                type="email" 
                name="email" 
                class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" 
                id="email" 
                value="<?= htmlspecialchars($user['email']); ?>" 
                required>
        </div>

        <h4 class="mt-4">Change Password</h4>
        <p class="text-muted">Fill these fields only if you want to change your password.</p>
        <div class="mb-3">
            <label for="currentPwd" class="form-label">Current Password:</label>
            <input 
                type="password" 
                name="currentPwd" 
                class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" 
                id="currentPwd" 
                placeholder="Enter current password">
        </div>
        <div class="mb-3">
            <label for="newPwd" class="form-label">New Password:</label>
            <input 
                type="password" 
                name="newPwd" 
                class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" 
                id="newPwd" 
                placeholder="Enter new password (min 8 characters, 1 uppercase, 1 number, 1 special char)">
        </div>
        <div class="mb-3">
            <label for="newPwdRepeat" class="form-label">Repeat New Password:</label>
            <input 
                type="password" 
                name="newPwdRepeat" 
                class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" 
                id="newPwdRepeat" 
                placeholder="Repeat new password">
        </div>

        <button type="submit" name="profileUpdateSubmit" class="btn btn-primary w-100">Update Profile</button>
        <a href="index.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
    </form>

</main>

<?php 
// Include footer template
require "./templates/footer.php"; 

// Close the database connection
if (isset($conn) && $conn) {
    $conn->close();
}
?>