<?php
// Include header; handles session_start(), DB connection, and dark mode initialisation.
require "./templates/header.php";
require "./includes/connect.inc.php";

// Handle dark mode toggle form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dark_mode_toggle_form'])) {
    $dark_mode = isset($_POST['dark_mode']) ? 1 : 0;
    
    // Update dark mode setting in database.
    $stmt = $conn->prepare("UPDATE settings SET value = ? WHERE name = 'dark_mode'");
    if ($stmt === false) {
        error_log("register.php: Dark mode update prepare failed: " . $conn->error);
        header("Location: " . $_SERVER['PHP_SELF'] . "?status=error&message=" . urlencode("Failed to update dark mode setting."));
        exit();
    }
    $stmt->bind_param("i", $dark_mode);
    if (!$stmt->execute()) {
        error_log("register.php: Dark mode update execute failed: " . $stmt->error);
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
    error_log("register.php: Dark mode select prepare failed: " . $conn->error);
} else {
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $dark_mode_enabled = $row['value'];
        }
    } else {
        error_log("register.php: Dark mode select get_result failed: " . $stmt->error);
    }
    $stmt->close();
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

<main class="d-flex align-items-center justify-content-center min-vh-100 <?php echo $dark_mode_enabled ? 'bg-dark text-light' : 'bg-light'; ?>">
    <div class="card border-0 rounded-4 overflow-hidden register-card-glow <?php echo $dark_mode_enabled ? 'bg-secondary text-white' : 'bg-white'; ?>" style="max-width: 900px; width: 100%;">
        <div class="row g-0">

            <div class="col-md-6 p-4">
                <h2 class="mb-4 text-center">Awaken Your Inner Critic!</h2>

                <?php
                // Display error/success messages based on GET parameters.
                if(isset($_GET['error'])){
                    $msg = match($_GET['error']) {
                        "emptyfields" => "Please fill in all fields.",
                        "invalidmailuid" => "Invalid email and username.",
                        "invalidmail" => "Invalid email format.",
                        "invaliduid" => "Username must be alphanumeric (letters and numbers only).",
                        "invalidpwd" => "Password must be at least 8 characters, include 1 capital letter, 1 number & 1 special character.",
                        "passwordcheck" => "Passwords do not match.",
                        "usertaken" => "Username already taken.",
                        "sqlerror" => "An internal server error occurred. Please try again later.",
                        "dark_mode_update_failed" => "Failed to update dark mode setting.",
                        default => null
                    };
                    if ($msg) echo '<div class="alert alert-danger">' . htmlspecialchars($msg) . '</div>';
                } else if (isset($_GET['signup']) && $_GET['signup'] == "success") {
                    echo '<div class="alert alert-success">You have successfully signed up!</div>';
                }
                ?>

                <form action="includes/register.inc.php" method="POST" name="registerForm" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="uid">Username</label>
                        <input
                            type="text"
                            name="uid"
                            id="uid"
                            class="form-control <?php echo $dark_mode_enabled ? 'bg-dark text-light border-light' : ''; ?>"
                            placeholder="Username"
                            value="<?php echo isset($_GET['uid']) ? htmlspecialchars($_GET['uid']) : ''; ?>"
                            required
                        >
                        <div class="invalid-feedback" id="uidFeedback"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="mail">Email</label>
                        <input
                            type="email"
                            name="mail"
                            id="mail"
                            class="form-control <?php echo $dark_mode_enabled ? 'bg-dark text-light border-light' : ''; ?>"
                            placeholder="Email Address"
                            value="<?php echo isset($_GET['mail']) ? htmlspecialchars($_GET['mail']) : ''; ?>"
                            required
                        >
                        <div class="invalid-feedback" id="mailFeedback"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="pwd">Password</label>
                        <input type="password" name="pwd" id="pwd" class="form-control <?php echo $dark_mode_enabled ? 'bg-dark text-light border-light' : ''; ?>" placeholder="Password" required>
                        <div class="invalid-feedback" id="pwdFeedback"></div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="pwd-repeat">Confirm Password</label>
                        <input type="password" name="pwd-repeat" id="pwd-repeat" class="form-control <?php echo $dark_mode_enabled ? 'bg-dark text-light border-light' : ''; ?>" placeholder="Confirm Password" required>
                        <div class="invalid-feedback" id="pwdRepeatFeedback"></div>
                    </div>

                    <button type="submit" name="signup-submit" class="btn-gradient w-100">Register</button>
                </form>
            </div>

            <div class="col-md-6 d-none d-md-block" style="background-color: <?php echo $dark_mode_enabled ? '#111' : '#000'; ?>; position: relative;">
                <img
                    src="img/anime_gif1.gif"
                    alt="Signup Visual"
                    style="object-fit: cover; width: 100%; height: 100%; opacity: 0.85;"
                >
            </div>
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