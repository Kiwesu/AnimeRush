<?php
// Ensure session and database connection are established.
require "./templates/header.php";
require "./includes/connect.inc.php";

// Define base directory for uploaded images.
$directory = "uploads";

// Handle dark mode toggle submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dark_mode_toggle_form'])) {
    $dark_mode = isset($_POST['dark_mode']) ? 1 : 0;
    
    // Update dark mode setting in database.
    $sql_update_settings = "UPDATE settings SET value = ? WHERE name = 'dark_mode'";
    $stmt_update = $conn->prepare($sql_update_settings);
    if ($stmt_update === false) {
        error_log("reviews.php: Dark mode update prepare failed: " . $conn->error);
        header("Location: " . $_SERVER['PHP_SELF'] . "?status=error&message=" . urlencode("Failed to update dark mode setting."));
        exit();
    }
    $stmt_update->bind_param("i", $dark_mode);
    if (!$stmt_update->execute()) {
        error_log("reviews.php: Dark mode update execute failed: " . $stmt_update->error);
        header("Location: " . $_SERVER['PHP_SELF'] . "?status=error&message=" . urlencode("Failed to update dark mode setting."));
        exit();
    }
    $stmt_update->close();
    
    header("Location: " . $_SERVER['PHP_SELF']); // Prevent form resubmission.
    exit();
}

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
    error_log("reviews.php: Dark mode select prepare failed: " . $conn->error);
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

<main class="container p-4 mt-3 <?php echo $dark_mode_enabled ? 'bg-dark text-white' : 'bg-light'; ?>">

    <h2 class="mb-4">Anime Reviews</h2>

    <?php
    // Display status messages from review operations.
    if (isset($_GET['status'])) {
        $message = $_GET['message'] ?? '';
        if ($_GET['status'] == "success") {
            if ($message == "review_deleted") {
                echo "<div class='alert alert-success'>Review deleted successfully!</div>";
            } elseif ($message == "review_updated") {
                echo "<div class='alert alert-success'>Review updated successfully!</div>";
            } elseif ($message == "review_posted") {
                echo "<div class='alert alert-success'>Review submitted successfully!</div>";
            } else {
                echo "<div class='alert alert-success'>Operation successful!</div>";
            }
        } elseif ($_GET['status'] == "error") {
            echo "<div class='alert alert-danger'>Something went wrong. Please try again. " . htmlspecialchars($message) . "</div>";
        } elseif ($_GET['status'] == "invalid") {
            echo "<div class='alert alert-warning'>Invalid input. Please check the provided information.</div>";
        }
    }
    ?>

    <?php if (isset($_SESSION['userId'])): // Display "Post a New Review" button if logged in. ?>
        <p>
            <a href="createreview.php" class="btn btn-primary mb-4">Post a New Review</a>
        </p>
    <?php else: ?>
        <p class="lead text-center">
            <a href="login.php" class="text-decoration-none">Log in</a> or <a href="register.php" class="text-decoration-none">register</a> to post your own reviews!
        </p>
    <?php endif; ?>

    <h3 class="mt-5">All User Reviews</h3>

    <?php
    // Fetch and display reviews from the database.
    // Joins 'reviews' and 'users' tables for review details and username.
    $sql = "SELECT r.review_id, r.rating, r.content, r.review_date, r.user_id, r.image_path, u.username
            FROM reviews r
            JOIN users u ON r.user_id = u.user_id
            ORDER BY r.review_date DESC";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        error_log("reviews.php: Review fetch prepare failed: " . $conn->error);
        echo "<div class='alert alert-danger'>Error fetching reviews. Please try again later.</div>";
    } else {
        if (!$stmt->execute()) {
            error_log("reviews.php: Review fetch execute failed: " . $stmt->error);
            echo "<div class='alert alert-danger'>Error fetching reviews. Please try again later.</div>";
        } else {
            $result = $stmt->get_result();
            if ($result === false) {
                error_log("reviews.php: Review fetch get_result failed: " . $stmt->error);
                echo "<div class='alert alert-danger'>Error fetching reviews. Please try again later.</div>";
            } else {
                if ($result->num_rows > 0) {
                    $review_count = 0;
                    while ($row = $result->fetch_assoc()) {
                        $review_count++;
                        $first_review_class = ($review_count === 1) ? 'first-review' : '';

                        // Display individual review item details.
                        echo '<div class="review-item mb-4 p-3 border rounded ' . ($dark_mode_enabled ? 'bg-secondary text-white' : 'bg-white') . ' ' . $first_review_class . '">';
                        echo '<h5>' . htmlspecialchars($row['username']) . ' <small class="text-muted">(' . htmlspecialchars($row['review_date']) . ')</small></h5>';
                        echo '<p>' . htmlspecialchars($row['content']) . '</p>';

                        // Display rating stars.
                        echo '<strong>Rating: ';
                        for ($i = 1; $i <= 5; $i++) {
                            echo ($i <= $row['rating']) ? '<span class="star-display active">&#9733;</span>' : '<span class="star-display">&#9733;</span>';
                        }
                        echo '</strong><br>';

                        // Validate and display review image.
                        $display_image_path = '';
                        if (!empty($row['image_path'])) {
                            $clean_path = $row['image_path'];
                            $fs_image_path = './' . $clean_path;
                            $real_directory_path = realpath($directory);
                            $full_image_fs_path = realpath($fs_image_path);
                            
                            if ($full_image_fs_path !== false && strpos($full_image_fs_path, $real_directory_path . DIRECTORY_SEPARATOR) === 0) {
                                if (file_exists($full_image_fs_path)) {
                                    $display_image_path = htmlspecialchars($clean_path);
                                } else {
                                    error_log("Image not found for review ID {$row['review_id']}: $full_image_fs_path");
                                }
                            } else {
                                error_log("Invalid image path for review ID {$row['review_id']}: " . $row['image_path']);
                            }
                        }
                        if (!empty($display_image_path)) {
                            echo '<img src="' . $display_image_path . '" alt="Review Image" class="img-fluid rounded mt-2" style="max-width: 300px; height: auto;">';
                        }

                        // Display edit and delete buttons for review owner.
                        if (isset($_SESSION['userId']) && $_SESSION['userId'] == $row['user_id']) {
                            echo '<div class="mt-2">';
                            echo ' <a href="editreview.php?id=' . htmlspecialchars($row['review_id']) . '" class="btn btn-sm btn-info me-2">Edit</a>';
                            echo ' <a href="./includes/deletereview.inc.php?id=' . htmlspecialchars($row['review_id']) . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Are you sure you want to delete this review?\');">Delete</a>';
                            echo '</div>';
                        }

                        echo '</div>'; // Close review-item div
                    }
                } else {
                    echo '<p>No reviews yet. Be the first to post one!</p>';
                }
            }
        }
        $stmt->close();
    }
    ?>

</main>

<?php
// Close database connection.
if (isset($conn) && $conn) {
    $conn->close();
}
require "./templates/footer.php";
?>