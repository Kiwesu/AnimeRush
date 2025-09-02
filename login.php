<?php
require "./templates/header.php";

// Handle dark mode toggle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dark_mode_toggle_form'])) {
    $dark_mode = isset($_POST['dark_mode']) ? 1 : 0;

    $stmt = $conn->prepare("UPDATE settings SET value = ? WHERE name = 'dark_mode'");
    if ($stmt !== false) {
        $stmt->bind_param("i", $dark_mode);
        $stmt->execute();
        $stmt->close();
    } else {
        error_log("login.php: Dark mode update prepare failed: " . $conn->error);
    }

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
    <div class="row justify-content-center align-items-center" style="min-height: 400px;">
        <div class="col-md-5 d-flex align-items-center">
            <div class="card p-5 shadow w-100 login-form-card" style="min-height: 400px; display: flex; flex-direction: column; justify-content: center;">

                <?php
                if (isset($_GET['error'])) {
                    $errorMsg = "";
                    switch ($_GET['error']) {
                        case "emptyfields":
                            $errorMsg = "Please fill in all fields.";
                            break;
                        case "invalidmailuid":
                            $errorMsg = "Invalid username or email and password combination.";
                            break;
                        case "invalidmail":
                            $errorMsg = "Invalid email format.";
                            break;
                        case "invaliduid":
                            $errorMsg = "Invalid username format.";
                            break;
                        case "invalidpwd":
                            $errorMsg = "Incorrect password.";
                            break;
                        case "passwordcheck":
                            $errorMsg = "Passwords do not match.";
                            break;
                        case "usertaken":
                            $errorMsg = "Username already taken.";
                            break;
                        case "sqlerror":
                            $errorMsg = "Internal server error - please try again later.";
                            break;
                        case "notloggedin":
                            $errorMsg = "You must be logged in to access that page.";
                            break;
                        case "invalidcredentials":
                            $errorMsg = "Invalid username/email or password.";
                            break;
                        case "forbidden_access":
                            $errorMsg = "You are not allowed to access this page directly.";
                            break;
                        default:
                            $errorMsg = "An unknown error occurred.";
                            break;
                    }
                    echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars($errorMsg) . '</div>';
                } else if (isset($_GET['signup']) && $_GET['signup'] === "success") {
                    echo '<div class="alert alert-success" role="alert">You have successfully signed up! Please log in.</div>';
                } else if (isset($_GET['status']) && $_GET['status'] === "forbidden") {
                    echo '<div class="alert alert-warning" role="alert">' . htmlspecialchars($_GET['message'] ?? "Access denied.") . '</div>';
                } else if (isset($_GET['status']) && $_GET['status'] === "error") {
                    echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars($_GET['message'] ?? "An error occurred.") . '</div>';
                }
                ?>

                <h2 class="mb-4 text-center">Login</h2>
                <form action="./includes/login.inc.php" method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username or Email</label>
                        <input type="text" name="mailuid" class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" id="username" placeholder="Enter username or email" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="pwd" class="form-control <?= $dark_mode_enabled ? 'bg-dark text-white border-secondary' : '' ?>" id="password" placeholder="Enter password" required>
                    </div>

                    <button type="submit" name="login-submit" class="btn btn-primary w-100">Login</button>
                    <p class="mt-3 text-center">
                        Don't have an account? <a href="register.php" class="<?= $dark_mode_enabled ? 'text-white' : '' ?>">Register here</a>
                    </p>
                </form>
            </div>
        </div>

        <div class="col-md-6 d-none d-md-flex justify-content-center align-items-center">
            <img src="img/anime_img4.jpg" alt="Saitama One Punch Man" class="img-fluid rounded shadow" style="max-height: 400px; object-fit: cover;">
        </div>
    </div>
</main>

<?php
if (isset($conn) && $conn) {
    $conn->close();
}
require "./templates/footer.php";
?>
