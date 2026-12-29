
<?php
session_start();

require_once __DIR__ . "/../../config/database.php";

// Redirect destination.
$redirect = !empty($_POST['redirect'])
    ? $_POST['redirect']
    : ($_GET['redirect'] ?? '');

// Default login messages.
$error_message = '';

// Check whether a pending booking exists.
$pending_booking_exists = isset($_SESSION['pending_booking'])
    && is_array($_SESSION['pending_booking'])
    && isset($_SESSION['pending_booking']['car_id']);

// Redirect already authenticated users.
if (isset($_SESSION['user_id'])) {

    // Return customers to their pending booking.
    if (
        ($_SESSION['role'] ?? '') === 'customer'
        && $redirect === 'booking'
        && $pending_booking_exists
    ) {
        $car_id = (int) $_SESSION['pending_booking']['car_id'];

        header("Location: booking.php?id=" . $car_id);
        exit;
    }

    // Redirect according to user role.
    if (($_SESSION['role'] ?? '') === 'admin') {

        header("Location: ../admin/dashboard.php");
        exit;

    } elseif (($_SESSION['role'] ?? '') === 'customer') {

        header("Location: ../customer/dashboard.php");
        exit;
    }
}

// Process login form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate submitted information.
    if (empty($email) || empty($password)) {

        $error_message = "Please enter your email address and password.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error_message = "Please enter a valid email address.";

    } else {

        // Find the user using a prepared statement.
        $sql = "SELECT user_id, full_name, email, password, role, status
                FROM users
                WHERE email = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Unable to process your login request.");
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        // Verify the password.
        if (!$user || !password_verify($password, $user['password'])) {

            $error_message = "Invalid email address or password.";

        } elseif ($user['status'] !== 'active') {

            $error_message = "Your account is currently inactive. Please contact support.";

        } else {

            // Regenerate the session ID after successful login.
            session_regenerate_id(true);

            // Store authenticated user information.
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Return customer to the pending booking.
            // This must come before the dashboard redirect.
            if (
                $user['role'] === 'customer'
                && $redirect === 'booking'
                && isset($_SESSION['pending_booking']['car_id'])
            ) {
                $car_id = (int) $_SESSION['pending_booking']['car_id'];

                header("Location: booking.php?id=" . $car_id);
                exit;
            }

            // Redirect according to user role.
            if ($user['role'] === 'admin') {

                header("Location: ../admin/dashboard.php");
                exit;

            } elseif ($user['role'] === 'customer') {

                header("Location: ../customer/dashboard.php");
                exit;

            } else {

                // Reject unsupported account roles.
                session_unset();
                session_destroy();

                header("Location: login.php");
                exit;
            }
        }
    }
}

// Helper function for safe HTML output.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In | TanaCarRental</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/login.css">
</head>
<body id="top">

<header class="site-header">
    <div class="container header-inner">
      <a href="index.php">
        <img src="../images/logo/logo (2).png" alt="TanaCarRental logo" class="brand-logo">
      </a>

      <nav class="main-nav">
        <a href="index.php" class="nav-link">Home</a>
        <a href="cars.php" class="nav-link">Our Cars</a>
        <a href="about.php" class="nav-link">About Us</a>
        <a href="contact.php" class="nav-link">Contact</a>
      </nav>

      <div class="header-actions">
        <a href="signup.php" class="btn btn-primary">Register</a>
      </div>

      <button type="button" id="mobile-menu-toggle" class="mobile-menu-toggle">
        <i class="fa-solid fa-bars"></i>
      </button>
    </div>

    <div id="mobile-nav" class="mobile-nav">
      <nav class="mobile-nav-links">
        <a href="index.php" class="nav-link">Home</a>
        <a href="cars.php" class="nav-link">Our Cars</a>
        <a href="about.php" class="nav-link">About Us</a>
        <a href="contact.php" class="nav-link">Contact</a>
      </nav>
      <div class="mobile-nav-actions">
        <a href="signup.php" class="btn btn-primary">Register</a>
      </div>
    </div>
  </header>

  <main class="auth-main">
    <div class="auth-image-side">
      <img
        src="../images/cars/form-page-image.jpg"
        alt="Modern white SUV rental vehicle"
        class="auth-image"
      >
    </div>

    <div class="auth-form-side">
      <div class="auth-box">
        <h1>Sign in to your account</h1>
        <p class="auth-subtitle">Sign in to your account to manage your reservations and access our rental services.</p>

        <?php if ($redirect === 'booking' && $pending_booking_exists): ?>
          <div id="pending-booking-notice" class="alert-box alert-info">
            <i class="fa-solid fa-car"></i>
            <p id="pending-booking-text">Sign in to return to your booking. Your selected car, pickup location, and dates are saved.</p>
          </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
          <div id="login-error-alert" class="alert-box alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <p id="login-error-message"><?php echo e($error_message); ?></p>
          </div>
        <?php endif; ?>

        <div id="login-success-alert" class="alert-box alert-success hidden">
          <i class="fa-solid fa-circle-check"></i>
          <p id="login-success-message">Signed in successfully. Redirecting...</p>
        </div>

        <form id="login-form" class="auth-form" method="POST" action="login.php" novalidate>

          <input
            type="hidden"
            name="redirect"
            value="<?php echo e($redirect); ?>"
          >

          <div class="form-group">
            <label for="login-email">Email Address</label>
            <div class="input-with-icon">
              <i class="fa-solid fa-envelope input-icon"></i>
              <input id="login-email" name="email" type="email" autocomplete="email" required placeholder="name@company.com" class="form-control auth-input" value="<?php echo e($_POST['email'] ?? ''); ?>">
            </div>
          </div>

          <div class="form-group">
            <div class="label-row">
              <label for="login-password">Password</label>
              <button id="forgot-password-trigger" type="button" class="forgot-link">Forgot password?</button>
            </div>
            <div class="input-with-icon">
              <i class="fa-solid fa-lock input-icon"></i>
              <input id="login-password" name="password" type="password" autocomplete="current-password" required placeholder="Enter your password" class="form-control auth-input password-input">
              <button id="toggle-password-visibility" type="button" class="toggle-password-btn">
                <i id="password-visibility-icon" class="fa-regular fa-eye"></i>
              </button>
            </div>
          </div>

          <div class="remember-password-row">
            <label class="remember-password-label">
              <input id="remember-me" name="remember_me" type="checkbox">
              <span>Remember Me</span>
            </label>
          </div>

          <div id="forgot-password-panel" class="alert-box alert-info hidden">
            <i class="fa-solid fa-circle-info"></i>
            <p>Password recovery is currently unavailable. Please contact our support team for assistance.</p>
          </div>

          <button id="login-submit-btn" type="submit" class="btn btn-primary btn-submit">
            <i id="login-spinner" class="fa-solid fa-spinner fa-spin hidden"></i>
            <span id="login-btn-label">Sign In</span>
          </button>

        </form>

        <p class="auth-switch-text">
          Don't have an account?
          <a href="signup.php" class="auth-switch-link">Register now</a>
        </p>
      </div>
    </div>

  </main>

  <footer id="contact" class="site-footer">
    <div class="container">
      <div class="footer-grid">

        <div class="footer-company">
          <a href="index.php" class="footer-brand">
            <span class="footer-logo">
              <i class="fa-solid fa-car-side"></i>
            </span>
            <span>TanaCarRental</span>
          </a>
          <p class="footer-desc">
            Reliable commercial car rentals with transparent daily pricing, well-maintained vehicles, and dedicated customer care.
          </p>
          <div class="social-links">
            <a href="#contact">Facebook</a>
            <a href="#contact">Instagram</a>
            <a href="#contact">Telegram</a>
            <a href="#contact">LinkedIn</a>
          </div>
        </div>

        <div class="footer-links">
          <h3>Quick Links</h3>
          <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="cars.php">Our Cars</a></li>
            <li><a href="about.php">About Us</a></li>
            <li><a href="contact.php">Contact Us</a></li>
          </ul>
        </div>

        <div class="footer-contact">
          <h3>Contact Information</h3>
          <ul>
            <li>
              <i class="fa-solid fa-phone"></i>
              <span>+251972058707</span>
            </li>
            <li>
              <i class="fa-solid fa-envelope"></i>
              <span>polycarrental@gmail.com</span>
            </li>
            <li>
              <i class="fa-solid fa-location-dot"></i>
              <span>Bahir Dar, Ethiopia</span>
            </li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <p>&copy; 2026 TanaCarRental. All rights reserved.</p>
        <p>Commercial Car Rental Management System</p>
      </div>
    </div>
  </footer>

<script src="../js/script.js"></script>
<script src="../js/login.js"></script>
</body>
</html>
