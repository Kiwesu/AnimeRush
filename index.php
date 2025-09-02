<?php
// Include header; handles session_start(), DB connection, and dark mode initialisation.
require "./templates/header.php";

// Handle dark mode toggle form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dark_mode_toggle_form'])) {
    $dark_mode = isset($_POST['dark_mode']) ? 1 : 0;

    // Update dark mode setting in database.
    $stmt = $conn->prepare("UPDATE settings SET value = ? WHERE name = 'dark_mode'");
    if ($stmt) {
        $stmt->bind_param("i", $dark_mode);
        $stmt->execute();
        $stmt->close();
    } else {
        error_log("index.php: Dark mode update prepare failed: " . $conn->error);
    }

    // Redirect to prevent form resubmission.
    header("Location: " . $_SERVER['PHP_SELF']);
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

<main class="container my-5 <?= $dark_mode_enabled ? 'bg-dark text-white' : '' ?>">
    <div class="text-center mb-5">
        <h1 class="display-4 fw-bold">Welcome to AnimeRush</h1>
        <p class="lead <?= $dark_mode_enabled ? 'text-light' : 'text-muted' ?>">Discover, Review, and Share your favorite Anime!</p>
        <a href="reviews.php" class="btn-gradient">Browse Reviews</a>
    </div>

    <?php if (isset($_GET['login']) && $_GET['login'] == "success"): ?>
        <div class="alert alert-success text-center">
            You have successfully logged in! Welcome back!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['logout']) && $_GET['logout'] == "success"): ?>
        <div class="alert alert-info text-center">
            You have been successfully logged out.
        </div>
    <?php endif; ?>

    <?php
    // Display general status messages (error/success).
    if (isset($_GET['status'])) {
        $message = htmlspecialchars($_GET['message'] ?? 'An unknown status occurred.');
        if ($_GET['status'] == "error") {
            echo '<div class="alert alert-danger text-center" role="alert">' . $message . '</div>';
        } elseif ($_GET['status'] == "success") {
            echo '<div class="alert alert-success text-center" role="alert">' . $message . '</div>';
        }
    }
    ?>

    <section class="row g-4">
        <div class="col-md-4">
            <div class="card anime-card h-100">
                <img src="img/anime_img1.jpg" class="card-img-top" alt="Top Rated">
                <div class="card-body">
                    <h5 class="card-title">Top Rated Anime</h5>
                    <p class="card-text">Explore the highest rated anime based on user reviews.</p>
                    <a href="reviews.php" class="btn-gradient">See More</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card anime-card h-100">
                <img src="img/anime_img2.jpg" class="card-img-top" alt="Latest Reviews">
                <div class="card-body">
                    <h5 class="card-title">Latest Reviews</h5>
                    <p class="card-text">Check out the latest reviews and see what others think.</p>
                    <a href="reviews.php" class="btn-gradient">View Reviews</a>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card anime-card h-100">
                <img src="img/anime_img3.jpg" class="card-img-top" alt="Join Community">
                <div class="card-body">
                    <h5 class="card-title">Join the Community</h5>
                    <p class="card-text">Sign up today and share your own anime reviews.</p>
                    <a href="register.php" class="btn-gradient">Register Now</a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php
// Close database connection.
if (isset($conn) && $conn) {
    $conn->close();
}
require "./templates/footer.php";
?>