
<?php
session_start();
require_once __DIR__ . "/../../config/database.php";

// Generate CSRF token
if (empty($_SESSION['contact_csrf'])) {
    $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
}

// Form variables
$fullName = "";
$email = "";
$subject = "General Inquiry";
$message = "";
$error = "";
$success = isset($_GET['sent']) && $_GET['sent'] === "1";

// Allowed subjects
$allowedSubjects = [
    "General Inquiry",
    "Car Rental Information",
    "Booking Support",
    "Payment Questions",
    "Other"
];

// Process form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullName = trim($_POST['fullName'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $subject = trim($_POST['subject'] ?? "");
    $message = trim($_POST['message'] ?? "");
    $csrfToken = $_POST['csrf_token'] ?? "";

    // Validate CSRF token
    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['contact_csrf'], $csrfToken)
    ) {
        $error = "Invalid form submission. Please refresh the page and try again.";
    }

    // Validate required fields
    elseif (
        empty($fullName) ||
        empty($email) ||
        empty($subject) ||
        empty($message)
    ) {
        $error = "Please complete all required fields.";
    }

    // Validate full name
    elseif (strlen($fullName) > 100) {
        $error = "Your name must not exceed 100 characters.";
    }

    // Validate email
    elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {
        $error = "Please enter a valid email address.";
    }

    // Validate subject
    elseif (
        !in_array($subject, $allowedSubjects, true) ||
        strlen($subject) > 150
    ) {
        $error = "Please select a valid subject.";
    }

    // Validate message
    elseif (strlen($message) > 5000) {
        $error = "Your message must not exceed 5000 characters.";
    }

    else {
        // Get logged-in customer ID if available
        $userId = isset($_SESSION['user_id'])
            ? (int) $_SESSION['user_id']
            : null;

        // Insert contact message into database
        $sql = "INSERT INTO contact_messages
                (user_id, full_name, email, subject, message)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param(
                "issss",
                $userId,
                $fullName,
                $email,
                $subject,
                $message
            );

            if ($stmt->execute()) {
                if ($stmt->affected_rows === 1) {
                    $stmt->close();
                    header("Location: contact.php?sent=1");
                    exit();
                } else {
                    $error = "The message was not inserted into the database.";
                }
            } else {
                $error = "Database error: " . $stmt->error;
            }

            $stmt->close();
        } else {
            $error = "Something went wrong. Please try again later.";
        }
    }
}

// Escape output
function escape($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us — TanaCarRental</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/contact.css">
    <link rel="stylesheet" href="../css/style.css">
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
            <a href="contact.php" class="nav-link active">Contact</a>
        </nav>
        <div class="header-actions">
            <a href="login.php" class="btn btn-ghost">Login</a>
            <a href="signup.php" class="btn btn-primary">Sign Up</a>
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
            <a href="contact.php" class="nav-link active">Contact</a>
        </nav>
        <div class="mobile-nav-actions">
            <a href="login.php" class="btn btn-ghost">Login</a>
            <a href="signup.php" class="btn btn-primary">Sign Up</a>
        </div>
    </div>
</header>

<main>
    <section class="page-hero">
        <div class="container">
            <div class="page-hero-text">
                <h1>Get in Touch</h1>
                <p>
                    Have questions about renting a car? Our team is ready to help you with bookings, rental information, and any assistance you need.
                </p>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="contact-grid">
                <div class="contact-form-card">
                    <h2>Send Us a Message</h2>
                    <p class="contact-subtitle">
                        Fill out the form below and our team will respond as soon as possible.
                    </p>

                    <!-- Error Message -->
                    <div id="contact-error-alert" class="alert alert-error <?= !empty($error) ? '' : 'hidden' ?>">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <p id="contact-error-text"><?= escape($error) ?></p>
                    </div>

                    <!-- Success Message -->
                    <div id="contact-success-alert" class="alert alert-success <?= $success ? '' : 'hidden' ?>">
                        <i class="fa-solid fa-circle-check"></i>
                        <p>
                            Thank you! Your message has been sent and our team will get back to you shortly.
                        </p>
                    </div>

                    <form id="contact-form" class="contact-form" method="POST" action="contact.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['contact_csrf']) ?>">

                        <div class="form-row">
                            <div class="form-field">
                                <label for="contact-fullname">
                                    Full Name <span class="required-mark">*</span>
                                </label>
                                <input
                                    id="contact-fullname"
                                    name="fullName"
                                    type="text"
                                    required
                                    maxlength="100"
                                    placeholder="Enter your full name"
                                    class="contact-input"
                                    value="<?= escape($fullName) ?>"
                                >
                            </div>

                            <div class="form-field">
                                <label for="contact-email">
                                    Email Address <span class="required-mark">*</span>
                                </label>
                                <input
                                    id="contact-email"
                                    name="email"
                                    type="email"
                                    required
                                    maxlength="100"
                                    placeholder="name@example.com"
                                    class="contact-input"
                                    value="<?= escape($email) ?>"
                                >
                            </div>
                        </div>

                        <div class="form-field">
                            <label for="contact-subject">
                                Subject <span class="required-mark">*</span>
                            </label>
                            <select id="contact-subject" name="subject" required class="contact-input">
                                <?php foreach ($allowedSubjects as $option): ?>
                                    <option
                                        value="<?= escape($option) ?>"
                                        <?= $subject === $option ? 'selected' : '' ?>
                                    >
                                        <?= escape($option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="contact-message">
                                Message <span class="required-mark">*</span>
                            </label>
                            <textarea
                                id="contact-message"
                                name="message"
                                rows="5"
                                required
                                maxlength="5000"
                                placeholder="Write your message or rental inquiry here..."
                                class="contact-input contact-textarea"
                            ><?= escape($message) ?></textarea>
                        </div>

                        <div class="form-submit-wrap">
                            <button type="submit" class="btn btn-primary btn-lg contact-submit-btn">
                                Send Message
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Contact Information -->
                <aside class="contact-info-card">
                    <div class="contact-info-header">
                        <h2>Contact Information</h2>
                        <p class="contact-subtitle">
                            Reach out to us directly using the details below.
                        </p>
                    </div>

                    <div class="contact-info-list">
                        <div class="contact-info-item">
                            <div class="contact-info-icon">
                                <i class="fa-solid fa-phone"></i>
                            </div>
                            <div class="contact-info-text">
                                <span class="info-label">Phone Number</span>
                                <a href="tel:+251972058707" class="info-value info-link">
                                    +251 972 058 707
                                </a>
                            </div>
                        </div>

                        <div class="contact-info-item">
                            <div class="contact-info-icon">
                                <i class="fa-solid fa-envelope"></i>
                            </div>
                            <div class="contact-info-text">
                                <span class="info-label">Email Address</span>
                                <a href="mailto:tanacarrental@gmail.com" class="info-value info-email">
                                    tanacarrental@gmail.com
                                </a>
                            </div>
                        </div>

                        <div class="contact-info-item">
                            <div class="contact-info-icon">
                                <i class="fa-solid fa-location-dot"></i>
                            </div>
                            <div class="contact-info-text">
                                <span class="info-label">Office Location</span>
                                <p class="info-value">Bahir Dar, Ethiopia</p>
                            </div>
                        </div>

                        <div class="contact-info-item">
                            <div class="contact-info-icon">
                                <i class="fa-solid fa-clock"></i>
                            </div>
                            <div class="contact-info-text">
                                <span class="info-label">Working Hours</span>
                                <p class="info-hours">
                                    Monday to Saturday, 8:00 AM to 6:00 PM
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="contact-social-box">
                        <span class="info-label">Follow Us</span>
                        <div class="contact-social-links">
                            <a href="#footer-contact" class="social-pill">
                                <i class="fa-brands fa-facebook-f"></i>
                                <span>Facebook</span>
                            </a>
                            <a href="#footer-contact" class="social-pill">
                                <i class="fa-brands fa-instagram"></i>
                                <span>Instagram</span>
                            </a>
                            <a href="#footer-contact" class="social-pill">
                                <i class="fa-brands fa-telegram"></i>
                                <span>Telegram</span>
                            </a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="section section-alt">
        <div class="container faq-container">
            <div class="section-header faq-header">
                <h2>Frequently Asked Questions</h2>
            </div>

            <div id="faq-accordion" class="faq-list">
                <div class="faq-item active">
                    <button type="button" class="faq-trigger">
                        <span>How can I book a car?</span>
                        <i class="fa-solid fa-chevron-up faq-icon"></i>
                    </button>
                    <div class="faq-panel">
                        <p>
                            Visit our Our Cars page, choose the vehicle that fits your trip, select your pickup dates in Bahir Dar, and complete your reservation online.
                        </p>
                    </div>
                </div>

                <div class="faq-item">
                    <button type="button" class="faq-trigger">
                        <span>What documents are required to rent a car?</span>
                        <i class="fa-solid fa-chevron-down faq-icon"></i>
                    </button>
                    <div class="faq-panel hidden">
                        <p>
                            You will need a valid driver's license and a national ID or passport at the time of vehicle pickup.
                        </p>
                    </div>
                </div>

                <div class="faq-item">
                    <button type="button" class="faq-trigger">
                        <span>Can I cancel my reservation?</span>
                        <i class="fa-solid fa-chevron-down faq-icon"></i>
                    </button>
                    <div class="faq-panel hidden">
                        <p>
                            Yes. You can cancel or adjust your booking from your account or by contacting our support team before your scheduled pickup time.
                        </p>
                    </div>
                </div>

                <div class="faq-item">
                    <button type="button" class="faq-trigger">
                        <span>How can I contact customer support?</span>
                        <i class="fa-solid fa-chevron-down faq-icon"></i>
                    </button>
                    <div class="faq-panel hidden">
                        <p>
                            You can call us at +251 972 058 707, email tanacarrental@gmail.com, or send us a message using the contact form above.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Footer -->
<footer id="footer-contact" class="site-footer">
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
                    <a href="#footer-contact">Facebook</a>
                    <a href="#footer-contact">Instagram</a>
                    <a href="#footer-contact">Telegram</a>
                    <a href="#footer-contact">LinkedIn</a>
                </div>
            </div>

            <div class="footer-links">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="cars.php">Our Cars</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="#top">Contact Us</a></li>
                </ul>
            </div>

            <div class="footer-contact">
                <h3>Contact Information</h3>
                <ul>
                    <li>
                        <i class="fa-solid fa-phone"></i>
                        <span>+251 972 058 707</span>
                    </li>
                    <li>
                        <i class="fa-solid fa-envelope"></i>
                        <span>tanacarrental@gmail.com</span>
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
<script src="../js/contact.js"></script>
</body>
</html>
