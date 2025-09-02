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
    error_log("editreview.php: Dark mode select prepare failed: " . $conn->error);
}

// Include header (starts session, sets body class).
require './templates/header.php'; 

// Redirect if user is not logged in.
if (!isset($_SESSION['userId'])) {
    header("Location: login.php?error=" . urlencode("You must be logged in to edit reviews."));
    exit();
}

$currentUserId = $_SESSION['userId']; // Get current user's ID.

// Validate review ID from URL.
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: reviews.php?status=error&message=" . urlencode("No review ID provided for editing."));
    exit();
}
$reviewId = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);
if ($reviewId === false || $reviewId <= 0) {
    header("Location: reviews.php?status=error&message=" . urlencode("Invalid review ID."));
    exit();
}

// Fetch review details from database.
// Ensures only owner can fetch their review for editing.
$sql = "SELECT review_id, content, rating, user_id, image_path FROM reviews WHERE review_id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    error_log("editreview.php: Review fetch prepare failed: " . $conn->error);
    header("Location: reviews.php?status=error&message=" . urlencode("An internal error occurred while fetching review data."));
    exit();
}

$stmt->bind_param("ii", $reviewId, $currentUserId); // Bind review_id and user_id.
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: reviews.php?status=error&message=" . urlencode("Review not found or you are not authorized to edit it."));
    exit();
}

$review = $result->fetch_assoc(); // Fetch review data.
$stmt->close(); // Close statement.

// No POST processing here. This file displays the form.
// Form submission is handled by editreview.inc.php.
?>

<main class="container p-4 mt-3 <?= $dark_mode_enabled ? 'bg-dark text-white' : 'bg-light' ?>">
    <h2>Edit Your Review</h2>

    <?php
    // Display status messages (success, error, invalid).
    if (isset($_GET['status'])) {
        $message = $_GET['message'] ?? '';
        if ($_GET['status'] == "invalid") {
            echo "<div class='alert alert-warning'>" . htmlspecialchars($message) . "</div>";
        } elseif ($_GET['status'] == "error") {
            echo "<div class='alert alert-danger'>" . htmlspecialchars($message) . "</div>";
        } elseif ($_GET['status'] == "success") {
            echo "<div class='alert alert-success'>" . htmlspecialchars($message) . "</div>";
        }
    }
    ?>

    <form action="./includes/editreview.inc.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="reviewId" value="<?= htmlspecialchars($review['review_id']); ?>">
        <input type="hidden" name="existingImagePath" value="<?= htmlspecialchars($review['image_path'] ?? ''); ?>">

        <div class="mb-3">
            <label for="reviewText" class="form-label">Edit your review:</label>
            <textarea
                class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>"
                name="reviewText"
                id="reviewText"
                rows="4"
                placeholder="Share your thoughts..."
                required><?= htmlspecialchars($review['content']); ?></textarea>
        </div>

        <div class="mb-3">
            <label for="ratingInput" class="form-label">Rating (1 to 5):</label><br>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="rating" id="editRating1" value="1" required <?= ($review['rating'] == 1) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="editRating1">1 Star</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="rating" id="editRating2" value="2" <?= ($review['rating'] == 2) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="editRating2">2 Stars</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="rating" id="editRating3" value="3" <?= ($review['rating'] == 3) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="editRating3">3 Stars</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="rating" id="editRating4" value="4" <?= ($review['rating'] == 4) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="editRating4">4 Stars</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="rating" id="editRating5" value="5" <?= ($review['rating'] == 5) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="editRating5">5 Stars</label>
            </div>
        </div>

        <div class="mb-3">
            <label for="reviewImage" class="form-label">Upload New Image (Optional):</label>
            <input class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" type="file" id="reviewImage" name="reviewImage" accept="image/*">
            <?php if (!empty($review['image_path'])): ?>
                <small class="form-text text-muted">Current image: <a href="<?= htmlspecialchars($review['image_path']); ?>" target="_blank">View Current Image</a></small><br>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="deleteExistingImage" id="deleteExistingImage">
                    <label class="form-check-label" for="deleteExistingImage">
                        Delete current image
                    </label>
                </div>
            <?php endif; ?>
        </div>

        <button type="submit" name="editReviewSubmit" class="btn btn-primary w-100">Update Review</button>
        <a href="reviews.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
    </form>

</main>

<?php 
// Close database connection.
if (isset($conn) && $conn) {
    $conn->close();
}
require "./templates/footer.php"; // Include footer
?>