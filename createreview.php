<?php
// Establish DB connection before header for dark mode fetch.
require './includes/connect.inc.php';

// Fetch current dark mode setting.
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
    error_log("createreview.php: Dark mode select prepare failed: " . $conn->error);
}

// Include header (starts session, sets body class).
require "./templates/header.php";

// Redirect if user is not logged in.
if (!isset($_SESSION['userId'])) {
    header("Location: login.php?error=notloggedin&redirect=createreview"); 
    exit();
}

// Handle dark mode toggle form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dark_mode_toggle_form'])) {
    $dark_mode = isset($_POST['dark_mode']) ? 1 : 0;
    
    // Update dark mode setting in database.
    $stmt_update = $conn->prepare("UPDATE settings SET value = ? WHERE name = 'dark_mode'");
    if ($stmt_update === false) {
        error_log("createreview.php: Dark mode update prepare failed: " . $conn->error);
        header("Location: " . $_SERVER['PHP_SELF'] . "?status=error&message=" . urlencode("Failed to update dark mode setting."));
        exit();
    }
    $stmt_update->bind_param("i", $dark_mode);
    if (!$stmt_update->execute()) {
        error_log("createreview.php: Dark mode update execute failed: " . $stmt_update->error);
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
    <input class="form-check-input" type="checkbox" name="dark_mode" id="darkModeToggle" <?= $dark_mode_enabled ? 'checked' : '' ?>>
    <label class="form-check-label" for="darkModeToggle">
        <?php if ($dark_mode_enabled): ?>
            <i class="bi bi-moon-fill moon-icon"></i>
        <?php else: ?>
            <i class="bi bi-sun-fill sun-icon"></i>
        <?php endif; ?>
    </label>
</form>

<main class="container p-4 mt-3 <?= $dark_mode_enabled ? 'bg-dark text-white' : 'bg-light' ?>">
    <h2 class="mb-4">Create Review</h2>

    <?php
    // Display status messages from backend processing.
    if (isset($_GET['status'])) {
        $message = $_GET['message'] ?? '';
        if ($_GET['status'] == "error") {
            echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($message) . "</div>";
        } elseif ($_GET['status'] == "invalid") {
            echo "<div class='alert alert-warning'>Invalid Input: " . htmlspecialchars($message) . "</div>";
        } elseif ($_GET['status'] == "success") {
            echo "<div class='alert alert-success'>Success: " . htmlspecialchars($message) . "</div>";
        }
    }
    ?>

    <form action="includes/createreview.inc.php" method="POST" enctype="multipart/form-data" name="createReviewForm" novalidate>
        <div class="mb-3">
            <label for="reviewText" class="form-label">Your Review</label>
            <textarea 
                name="reviewText" 
                class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" 
                id="reviewText" 
                rows="5" 
                placeholder="Share your thoughts on the anime..."
                required></textarea>
        </div>

        <div class="mb-3">
            <label for="ratingInput" class="form-label">Rating:</label><br>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="rating" id="rating1" value="1" required>
                <label class="form-check-label" for="rating1">1 Star</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="rating" id="rating2" value="2">
                <label class="form-check-label" for="rating2">2 Stars</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="rating" id="rating3" value="3">
                <label class="form-check-label" for="rating3">3 Stars</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="rating" id="rating4" value="4">
                <label class="form-check-label" for="rating4">4 Stars</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="rating" id="rating5" value="5">
                <label class="form-check-label" for="rating5">5 Stars</label>
            </div>
        </div>

        <div class="mb-3">
            <label for="image" class="form-label">Upload an image (optional):</label>
            <input 
                type="file" 
                name="image" 
                class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" 
                id="image" 
                accept=".jpg, .jpeg, .png, .gif">
        </div>

        <button type="submit" name="review-submit" class="btn btn-primary w-100">Submit Review</button>
    </form>
</main>

<?php
// Close database connection.
if (isset($conn) && $conn) {
    $conn->close();
}
// Include footer template.
require "./templates/footer.php";
?>