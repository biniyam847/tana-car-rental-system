
<?php
session_start();

require_once __DIR__ . "/../../config/database.php";

// Get the redirect value.
$redirect = !empty($_POST['redirect'])
    ? $_POST['redirect']
    : ($_GET['redirect'] ?? '');

$error_message = '';

// Check whether a valid pending booking exists.
$pending_booking_exists =
    isset($_SESSION['pending_booking']) &&
    is_array($_SESSION['pending_booking']) &&
    isset($_SESSION['pending_booking']['car_id']) &&
    (int) $_SESSION['pending_booking']['car_id'] > 0;

// If a pending booking exists, recognize the booking flow
// even when the redirect parameter is missing.
if ($pending_booking_exists) {
    $redirect = 'booking';
}

// Redirect users who are already logged in.
if (isset($_SESSION['user_id'])) {

    if (
        ($_SESSION['role'] ?? '') === 'customer' &&
        $pending_booking_exists
    ) {
        $car_id = (int) $_SESSION['pending_booking']['car_id'];

        header("Location: booking.php?id=" . $car_id);
        exit;
    }

    if (($_SESSION['role'] ?? '') === 'admin') {
        header("Location: ../admin/dashboard.php");
        exit;

    } elseif (($_SESSION['role'] ?? '') === 'customer') {
        header("Location: ../customer/dashboard.php");
        exit;
    }
}

// Process the registration form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirmPassword'] ?? '';

    if (
        empty($full_name) ||
        empty($email) ||
        empty($phone) ||
        empty($password) ||
        empty($confirm_password)
    ) {
        $error_message = "Please complete all required fields.";

    } elseif (strlen($full_name) < 2) {
        $error_message = "Please enter your full name.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";

    } elseif (!preg_match('/^\+?[\d\s\-()]{9,18}$/', $phone)) {
        $error_message = "Please enter a valid phone number.";

    } elseif (strlen($password) < 8) {
        $error_message = "Password must be at least 8 characters long.";

    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";

    } else {

        // Check whether the email already exists.
        $check_sql = "SELECT user_id FROM users WHERE email = ? LIMIT 1";

        $check_stmt = $conn->prepare($check_sql);

        if (!$check_stmt) {
            die("Unable to process your registration.");
        }

        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();

        $result = $check_stmt->get_result();
        $existing_user = $result->fetch_assoc();

        $check_stmt->close();

        if ($existing_user) {

            $error_message = "This email address is already registered.";

        } else {

            // Securely hash the password.
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert the new customer into the database.
            $insert_sql = "INSERT INTO users
                (full_name, email, phone, password, role, status)
                VALUES (?, ?, ?, ?, 'customer', 'active')";

            $insert_stmt = $conn->prepare($insert_sql);

            if (!$insert_stmt) {
                die("Unable to create your account.");
            }

            $insert_stmt->bind_param(
                "ssss",
                $full_name,
                $email,
                $phone,
                $hashed_password
            );

            if ($insert_stmt->execute()) {

                $new_user_id = $conn->insert_id;

                // Create a secure session for the new customer.
                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $new_user_id;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = 'customer';

                $insert_stmt->close();

                // Check the pending booking again after registration.
                if (
                    isset($_SESSION['pending_booking']) &&
                    is_array($_SESSION['pending_booking']) &&
                    isset($_SESSION['pending_booking']['car_id']) &&
                    (int) $_SESSION['pending_booking']['car_id'] > 0
                ) {

                    $car_id = (int) $_SESSION['pending_booking']['car_id'];

                    header("Location: booking.php?id=" . $car_id);
                    exit;
                }

                // No pending booking: open the customer dashboard.
                header("Location: ../customer/dashboard.php");
                exit;

            } else {

                if ($insert_stmt->errno === 1062) {
                    $error_message = "This email address is already registered.";
                } else {
                    $error_message = "Registration failed. Please try again.";
                }

                $insert_stmt->close();
            }
        }
    }
}

// Escape output before displaying it in HTML.
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>tanaCarRental</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/signup.css">
</head>
<body id="top">

<header class="site-header">
    <div class="container header-inner">
      <a href="index.php">
        <img src="../images/logo/logo (2).png" alt="logo" class="brand-logo">
      </a>

      <nav class="main-nav">
        <a href="index.php" class="nav-link">Home</a>
        <a href="cars.php" class="nav-link">Our Cars</a>
        <a href="about.php" class="nav-link">About Us</a>
        <a href="contact.php" class="nav-link">Contact</a>
      </nav>

      <div class="header-actions">
        <a href="login.php" class="btn btn-primary">Login</a>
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
        <a href="login.php" class="btn btn-primary">Login</a>
      </div>
    </div>
  </header>

  <main class="signup-main">

    <div class="signup-image-side">
      <img
        src="../images/cars/form-page-image.jpg"
        alt="Sleek white modern SUV parked outside a contemporary car rental hub"
        class="signup-image"
      >
    </div>

    <div class="signup-form-side">
      <div class="signup-box">
        <h1>Create Your Account</h1>
        <p class="signup-subtitle">Register today and make your next journey easier.</p>

       <?php if ($pending_booking_exists): ?>
        <div id="pending-booking-notice" class="alert-box alert-info">
          <i class="fa-solid fa-car"></i>
          <p id="pending-booking-text">
            Create an account to return to your booking. Your selected car, pickup location, and dates are saved.
          </p>
        </div>
        <?php endif; ?>

       <div id="register-error-alert"
     class="alert-box alert-error <?php echo empty($error_message) ? 'hidden' : ''; ?>">

  <i class="fa-solid fa-circle-exclamation"></i>

  <p id="register-error-message">
    <?php echo e($error_message); ?>
  </p>

</div>

        <div id="register-success-alert" class="alert-box alert-success hidden">
          <i class="fa-solid fa-circle-check"></i>
          <p id="register-success-message">Account created successfully! Redirecting...</p>
        </div>

        <form id="register-form" class="signup-form" method="POST" action="signup.php" novalidate>

          <input type="hidden" name="redirect" value="<?php echo e($redirect); ?>">

          <div class="form-group">
            <label for="reg-fullname">Full Name</label>
            <div class="input-with-icon">
              <i class="fa-solid fa-user input-icon"></i>
              <input id="reg-fullname" name="fullName" type="text" autocomplete="name" required placeholder="Enter your full name" class="form-control signup-input" value="<?php echo e($_POST['fullName'] ?? ''); ?>">
            </div>
          </div>

          <div class="form-group">
            <label for="reg-email">Email Address</label>
            <div class="input-with-icon">
              <i class="fa-solid fa-envelope input-icon"></i>
              <input id="reg-email" name="email" type="email" autocomplete="email" required placeholder="Enter your email address" class="form-control signup-input" value="<?php echo e($_POST['email'] ?? ''); ?>">
            </div>
          </div>

          <div class="form-group">
            <label for="reg-phone">Phone Number</label>
            <div class="input-with-icon">
              <i class="fa-solid fa-phone input-icon"></i>
              <input id="reg-phone" name="phone" type="tel" autocomplete="tel" required placeholder="Enter your phone number" class="form-control signup-input" value="<?php echo e($_POST['phone'] ?? ''); ?>">
            </div>
          </div>

          <div class="form-group">
            <label for="reg-password">Password</label>
            <div class="input-with-icon">
              <i class="fa-solid fa-lock input-icon"></i>
              <input id="reg-password" name="password" type="password" autocomplete="new-password" required placeholder="Create a password" class="form-control signup-input password-input">
              <button id="toggle-reg-password" type="button" class="toggle-password-btn">
                <i id="reg-password-icon" class="fa-regular fa-eye"></i>
              </button>
            </div>
          </div>

          <div class="form-group">
            <label for="reg-confirm-password">Confirm Password</label>
            <div class="input-with-icon">
              <i class="fa-solid fa-lock input-icon"></i>
              <input id="reg-confirm-password" name="confirmPassword" type="password" autocomplete="new-password" required placeholder="Confirm your password" class="form-control signup-input password-input">
              <button id="toggle-confirm-password" type="button" class="toggle-password-btn">
                <i id="confirm-password-icon" class="fa-regular fa-eye"></i>
              </button>
            </div>
          </div>

          <button id="register-submit-btn" type="submit" class="btn btn-primary btn-submit">
            <i id="register-spinner" class="fa-solid fa-spinner fa-spin hidden"></i>
            <span id="register-btn-label">Create Account</span>
          </button>

        </form>

        <p class="signin-text">
          Already have an account?
          <a
    href="login.php<?php echo $pending_booking_exists ? '?redirect=booking' : ''; ?>"
    class="signin-link">
    Sign in
</a>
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
              <span>Bahir Dar,Ethiopia</span>
            </li>
          </ul>
        </div>

      </div>

      <div class="footer-bottom">
        <p>&copy; 2026 PolyCarRental. All rights reserved.</p>
        <p>Commercial Car Rental Management System</p>
      </div>
    </div>
  </footer>

<script src="../js/script.js"></script>
<script src="../js/signup.js"></script>
</body>
</html>
