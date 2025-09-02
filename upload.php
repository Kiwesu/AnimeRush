<?php
// Ensure session and database connection are established.
require "./templates/header.php";
require "./includes/connect.inc.php";

// Define base directory for uploaded files.
$directory = "uploads";
$uploadOk = 1; // Flag for upload status.
$uploadMessage = ""; // Success/error message for user.

// PHP's built-in file upload error messages.
$phpFileUploadErrors = array(
    0 => 'File uploaded successfully',
    1 => 'File exceeds upload_max_filesize in php.ini',
    2 => 'File exceeds MAX_FILE_SIZE in HTML form',
    3 => 'File partially uploaded',
    4 => 'No file was uploaded',
    6 => 'Missing temporary folder',
    7 => 'Failed to write file to disk',
    8 => 'A PHP extension stopped the file upload',
);

// --- Dark Mode Toggle Logic ---
// Handles toggling dark mode setting in database.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dark_mode_toggle_form'])) {
    $dark_mode = isset($_POST['dark_mode']) ? 1 : 0;
    
    $stmt = $conn->prepare("UPDATE settings SET value = ? WHERE name = 'dark_mode'");
    if ($stmt === false) {
        error_log("upload.php: Dark mode update prepare failed: " . $conn->error);
        header("Location: " . $_SERVER['PHP_SELF'] . "?status=error&message=" . urlencode("Failed to update dark mode setting."));
        exit();
    }
    $stmt->bind_param("i", $dark_mode);
    if (!$stmt->execute()) {
        error_log("upload.php: Dark mode update execute failed: " . $stmt->error);
        header("Location: " . $_SERVER['PHP_SELF'] . "?status=error&message=" . urlencode("Failed to update dark mode setting."));
        exit();
    }
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']); // Prevent form resubmission.
    exit();
}

// Fetch current dark mode setting.
$dark_mode_enabled = 0; // Default to light mode.
$stmt = $conn->prepare("SELECT value FROM settings WHERE name = 'dark_mode'");
if ($stmt === false) {
    error_log("upload.php: Dark mode select prepare failed: " . $conn->error);
} else {
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $dark_mode_enabled = $row['value'];
        }
    } else {
        error_log("upload.php: Dark mode select get_result failed: " . $stmt->error);
    }
    $stmt->close();
}
// --- End Dark Mode Toggle Logic ---


// === START OF FILE UPLOAD LOGIC ===
// Process file upload if form was submitted.
if (isset($_POST['submit'])) {
    // Check for fundamental PHP upload errors or no file selected.
    if (!isset($_FILES['fileToUpload']) || $_FILES['fileToUpload']['error'] === UPLOAD_ERR_NO_FILE) {
        $uploadMessage = "No file was selected for upload.";
        $uploadOk = 0;
    } else if ($_FILES['fileToUpload']['error'] !== UPLOAD_ERR_OK) {
        $uploadMessage = $phpFileUploadErrors[$_FILES['fileToUpload']['error']];
        $uploadOk = 0;
    }

    // Continue with validation if no initial PHP upload errors.
    if ($uploadOk == 1) {
        $fileName = $_FILES['fileToUpload']['name'];
        $fileTempName = $_FILES['fileToUpload']['tmp_name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedFiles = array('jpg', 'jpeg', 'png', 'gif');
        $fileSize = $_FILES['fileToUpload']['size'];
        $maxSize = 1024 * 1024 * 2; // 2MB max size.

        // Generate a unique filename for security and to prevent overwrites.
        $newFileName = uniqid('upload_', true) . '.' . $fileExt;
        $fileDownloadUrl = $directory . DIRECTORY_SEPARATOR . $newFileName;

        // Validate file extension.
        if (!in_array($fileExt, $allowedFiles)) {
            $uploadMessage = "File type not allowed. Please choose JPG, PNG, JPEG, or GIF.";
            $uploadOk = 0;
        }

        // Validate file size.
        if ($fileSize > $maxSize) {
            $uploadMessage = "File is too large (max 2MB allowed).";
            $uploadOk = 0;
        }

        // Attempt to move file if all validations pass.
        if ($uploadOk == 1) {
            if (move_uploaded_file($fileTempName, $directory . DIRECTORY_SEPARATOR . $newFileName)) {
                $uploadMessage = "<p>File uploaded successfully.</p>";
                $uploadMessage .= '<p>Preview:</p>';
                $uploadMessage .= '<img src="' . htmlspecialchars($fileDownloadUrl) . '" alt="Uploaded Image" class="img-fluid rounded shadow my-3" style="max-height: 400px; object-fit: contain;">';
                $uploadMessage .= '<a href="' . htmlspecialchars($fileDownloadUrl) . '" target="_blank" class="btn btn-sm btn-outline-primary mt-2">Open Image in New Tab</a>';
            } else {
                $uploadMessage = "Error uploading file to server. Check folder permissions.";
                $uploadOk = 0;
                error_log("upload.php: Failed to move uploaded file. Check permissions for: " . $directory);
            }
        } else {
            // Display specific validation error message if uploadOk is 0 from a prior check.
            $uploadMessage = "<p>Sorry, your file was not uploaded.</p><strong>Error: </strong>" . htmlspecialchars($uploadMessage);
        }
    }
}
// === END OF FILE UPLOAD LOGIC ===
?>

<form method="POST" class="form-check form-switch m-4" onchange="this.submit()">
    <input type="hidden" name="dark_mode_toggle_form" value="1">
    <input class="form-check-input" type="checkbox" name="dark_mode" id="darkModeToggle" <?= $dark_mode_enabled ? 'checked' : '' ?>>
    <label class="form-check-label" for="darkModeToggle">
        <?php if ($dark_mode_enabled): ?>
            <i class="bi bi-moon-fill moon-icon"></i>
        <?php else: ?>
            <i class="bi bi-sun-fill sun-icon"></i>
        <?php endif; ?>
    </label>
</form>

<main class="container my-5 <?= $dark_mode_enabled ? 'bg-dark text-white' : '' ?>">
    <div class="text-center mb-4">
        <h1 class="display-4 mb-2">
            Image<span class="text-primary">Push</span> <i class="bi bi-cloud-arrow-up-fill" style="font-size: 60px; vertical-align: middle; color: orangered;"></i> </h1>
        <p class="lead <?= $dark_mode_enabled ? 'text-light' : 'text-muted' ?>">Select image to upload:</p>
        <?php if (isset($_GET['status']) && $_GET['status'] == "error") : ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($_GET['message'] ?? "An error occurred.") ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <form action="upload.php" method="POST" enctype="multipart/form-data" class="bg-light p-4 rounded shadow-sm <?= $dark_mode_enabled ? 'bg-dark text-white' : '' ?>">
                <div class="mb-3">
                    <label for="inputGroupFile" class="form-label">Choose File</label>
                    <input type="file" class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" id="inputGroupFile" name="fileToUpload">
                </div>
                <button type="submit" name="submit" class="btn btn-primary w-100">Upload Image</button>
            </form>

            <?php
            // Display upload feedback to user.
            if (!empty($uploadMessage)) {
                if ($uploadOk == 0) {
                    echo '<div class="alert alert-danger mt-4" role="alert">' . $uploadMessage . '</div>';
                } else {
                    echo '<div class="alert alert-success mt-4" role="alert">' . $uploadMessage . '</div>';
                }
            }
            ?>
        </div>
    </div>
</main>

<?php
// Close database connection.
if (isset($conn) && $conn) {
    $conn->close();
}
require "./templates/footer.php";
?>