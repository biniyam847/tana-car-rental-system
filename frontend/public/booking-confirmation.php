
<?php
session_start();

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../config/auth.php";

require_role('customer');

// Escape output safely.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Format money.
function formatETB($amount)
{
    return number_format((float) $amount, 2) . " ETB";
}

// Format date.
function formatDate($date)
{
    if (empty($date)) {
        return "—";
    }

    return date("M d, Y", strtotime($date));
}

// Format time.
function formatTime($time)
{
    if (empty($time)) {
        return "—";
    }

    return date("h:i A", strtotime($time));
}

$booking = null;
$error_message = "We could not find a booking record to display. Please select a vehicle and submit a booking request first.";

// Get booking ID from URL.
$booking_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$user_id = (int) $_SESSION['user_id'];

// Retrieve the booking only if it belongs to the logged-in customer.
if ($booking_id > 0) {
    $sql = "
        SELECT
            b.booking_id,
            b.pickup_date,
            b.return_date,
            b.pickup_time,
            b.return_time,
            b.rental_days,
            b.daily_rate,
            b.location_fee,
            b.total_amount,
            b.booking_status,
            b.created_at,
            u.full_name,
            u.email,
            u.phone,
            c.brand,
            c.model,
            c.year,
            c.image,
            c.transmission,
            c.fuel_type,
            c.seating_capacity,
            cat.category_name,
            pickup.location_name AS pickup_location,
            pickup.additional_fee AS pickup_fee,
            return_location.location_name AS return_location,
            return_location.additional_fee AS return_fee
        FROM bookings b
        INNER JOIN users u
            ON b.user_id = u.user_id
        INNER JOIN cars c
            ON b.car_id = c.car_id
        INNER JOIN categories cat
            ON c.category_id = cat.category_id
        INNER JOIN locations pickup
            ON b.pickup_location_id = pickup.location_id
        INNER JOIN locations return_location
            ON b.return_location_id = return_location.location_id
        WHERE b.booking_id = ?
        AND b.user_id = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("ii", $booking_id, $user_id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $booking = $result->fetch_assoc();
        }

        $stmt->close();
    }

    if (!$booking) {
        $error_message = "We could not verify this booking under your account. Please check your bookings or contact support.";
    }
} else {
    $error_message = "Invalid booking reference. Please select a vehicle and submit a booking request first.";
}

// Prepare values for display.
if ($booking) {
    $booking_reference = "TAN-" .
        date("Y", strtotime($booking['created_at'])) .
        "-" .
        str_pad($booking['booking_id'], 6, "0", STR_PAD_LEFT);

    $booking_status = ucfirst($booking['booking_status']);

    $status_message = "Your booking request is currently " .
        strtolower($booking_status) .
        ". You can check your booking status from your customer dashboard.";

    $car_name = $booking['brand'] . " " .
        $booking['model'] . " " .
        $booking['year'];

    $car_image = trim($booking['image'] ?? '');

    // Support relative image paths and external image URLs.
    if (
        !empty($car_image) &&
        !preg_match('/^(https?:\/\/|\/)/i', $car_image) &&
        !str_starts_with($car_image, '../')
    ) {
        $car_image = "../" . $car_image;
    }

    $base_cost = (float) $booking['daily_rate'] *
        (int) $booking['rental_days'];

    $pickup_fee = (float) $booking['pickup_fee'];
    $return_fee = (float) $booking['return_fee'];

    $final_total = (float) $booking['total_amount'];

    $rental_days = (int) $booking['rental_days'];

    $duration_text = $rental_days .
        ($rental_days === 1 ? " Day" : " Days");

    $seats_text = $booking['seating_capacity'] .
        " Seats";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $booking ? "Booking " . e($booking_reference) : "Booking Not Found" ?>
        — TanaCarRental
    </title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/booking-confirmation.css">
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
            <div class="header-spacer"></div>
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
        </div>
    </header>
    <main class="confirm-main">
        <?php if (!$booking): ?>
            <!-- Booking Error State -->
            <section id="booking-error-state" class="confirm-error-section">
                <div class="container">
                    <div class="confirm-error-card">
                        <div class="confirm-error-icon">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>
                        <h1>Unable to Retrieve Booking</h1>
                        <p id="booking-error-text">
                            <?= e($error_message) ?>
                        </p>
                        <div class="confirm-error-actions">
                            <a href="cars.php" class="btn btn-primary btn-lg">
                                Browse Our Cars
                            </a>
                            <a href="index.php" class="btn btn-outline btn-lg">
                                Return to Homepage
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        <?php else: ?>
            <!-- Booking Confirmation Content -->
            <div id="booking-confirmed-content">
                <!-- Confirmation Hero -->
                <section class="confirm-hero">
                    <div class="container confirm-hero-inner">
                        <div class="confirm-hero-left">
                            <div class="confirm-success-icon">
                                <i class="fa-solid fa-circle-check"></i>
                            </div>
                            <div>
                                <div class="confirm-title-row">
                                    <h1>Booking Request Submitted!</h1>
                                    <span class="confirm-status-badge">
                                        <i class="fa-solid fa-clock"></i>
                                        <span id="hero-booking-status">
                                            <?= e($booking_status) ?>
                                        </span>
                                    </span>
                                </div>
                                <p class="confirm-subtitle">
                                    Thank you for choosing TanaCarRental.
                                    Your booking request has been successfully received.
                                </p>
                            </div>
                        </div>
                        <div class="confirm-ref-box">
                            <span class="confirm-ref-label">
                                Booking Reference
                            </span>
                            <strong id="hero-booking-ref" class="confirm-ref-value">
                                <?= e($booking_reference) ?>
                            </strong>
                        </div>
                    </div>
                </section>
                <!-- Confirmation Workspace -->
                <section class="confirm-workspace">
                    <div class="container">
                        <div class="confirm-grid">
                            <div class="confirm-left-col">
                                <!-- Customer Information -->
                                <article class="confirm-card">
                                    <div class="confirm-card-head">
                                        <i class="fa-solid fa-user"></i>
                                        <h2>Customer Information</h2>
                                    </div>
                                    <dl class="confirm-customer-grid">
                                        <div class="confirm-customer-item">
                                            <div class="confirm-small-icon">
                                                <i class="fa-solid fa-id-card"></i>
                                            </div>
                                            <div>
                                                <dt>Full Name</dt>
                                                <dd id="customer-full-name">
                                                    <?= e($booking['full_name']) ?>
                                                </dd>
                                            </div>
                                        </div>
                                        <div class="confirm-customer-item">
                                            <div class="confirm-small-icon">
                                                <i class="fa-solid fa-phone"></i>
                                            </div>
                                            <div>
                                                <dt>Phone Number</dt>
                                                <dd id="customer-phone">
                                                    <?= e($booking['phone']) ?>
                                                </dd>
                                            </div>
                                        </div>
                                        <div class="confirm-customer-item confirm-customer-full">
                                            <div class="confirm-small-icon">
                                                <i class="fa-solid fa-envelope"></i>
                                            </div>
                                            <div>
                                                <dt>Email Address</dt>
                                                <dd id="customer-email">
                                                    <?= e($booking['email']) ?>
                                                </dd>
                                            </div>
                                        </div>
                                    </dl>
                                </article>
                                <!-- Booking Details -->
                                <article class="confirm-card">
                                    <div class="confirm-card-head">
                                        <i class="fa-solid fa-calendar-check"></i>
                                        <h2>Booking Details</h2>
                                    </div>
                                    <dl class="confirm-details-grid">
                                        <div class="confirm-detail-box">
                                            <dt>
                                                <i class="fa-solid fa-location-dot"></i>
                                                <span>Pickup Location</span>
                                            </dt>
                                            <dd id="detail-pickup-location">
                                                <?= e($booking['pickup_location']) ?>
                                            </dd>
                                        </div>
                                        <div class="confirm-detail-box">
                                            <dt>
                                                <i class="fa-solid fa-hourglass-half"></i>
                                                <span>Total Rental Duration</span>
                                            </dt>
                                            <dd id="detail-duration">
                                                <?= e($duration_text) ?>
                                            </dd>
                                        </div>
                                        <div class="confirm-detail-box">
                                            <dt>
                                                <i class="fa-solid fa-calendar-day"></i>
                                                <span>Pickup Date</span>
                                            </dt>
                                            <dd id="detail-pickup-date">
                                                <?= e(formatDate($booking['pickup_date'])) ?>
                                            </dd>
                                        </div>
                                        <div class="confirm-detail-box">
                                            <dt>
                                                <i class="fa-solid fa-clock"></i>
                                                <span>Pickup Time</span>
                                            </dt>
                                            <dd id="detail-pickup-time">
                                                <?= e(formatTime($booking['pickup_time'])) ?>
                                            </dd>
                                        </div>
                                        <div class="confirm-detail-box">
                                            <dt>
                                                <i class="fa-solid fa-calendar-days icon-dark"></i>
                                                <span>Return Date</span>
                                            </dt>
                                            <dd id="detail-return-date">
                                                <?= e(formatDate($booking['return_date'])) ?>
                                            </dd>
                                        </div>
                                        <div class="confirm-detail-box">
                                            <dt>
                                                <i class="fa-solid fa-clock icon-dark"></i>
                                                <span>Return Time</span>
                                            </dt>
                                            <dd id="detail-return-time">
                                                <?= e(formatTime($booking['return_time'])) ?>
                                            </dd>
                                        </div>
                                        <div class="confirm-detail-box">
                                            <dt>
                                                <i class="fa-solid fa-location-dot"></i>
                                                <span>Return Location</span>
                                            </dt>
                                            <dd>
                                                <?= e($booking['return_location']) ?>
                                            </dd>
                                        </div>
                                    </dl>
                                </article>
                                <!-- Price Summary -->
                                <article class="confirm-card">
                                    <div class="confirm-card-head">
                                        <i class="fa-solid fa-receipt"></i>
                                        <h2>Price Summary</h2>
                                    </div>
                                    <div class="confirm-price-list">
                                        <div class="confirm-price-row">
                                            <span>Daily rental rate</span>
                                            <strong id="pay-price-per-day">
                                                <?= e(formatETB($booking['daily_rate'])) ?>
                                            </strong>
                                        </div>
                                        <div class="confirm-price-row">
                                            <span>Number of rental days</span>
                                            <strong id="pay-rental-days">
                                                <?= e($duration_text) ?>
                                            </strong>
                                        </div>
                                        <div class="confirm-price-row">
                                            <span>Total rental cost</span>
                                            <strong id="pay-base-cost">
                                                <?= e(formatETB($base_cost)) ?>
                                            </strong>
                                        </div>
                                        <div id="pay-pickup-fee-row" class="confirm-price-row">
                                            <span id="pay-pickup-fee-label">
                                                Pickup location fee
                                            </span>
                                            <strong id="pay-pickup-fee">
                                                <?= e(formatETB($pickup_fee)) ?>
                                            </strong>
                                        </div>
                                        <div id="pay-return-fee-row" class="confirm-price-row">
                                            <span id="pay-return-fee-label">
                                                Return location fee
                                            </span>
                                            <strong id="pay-return-fee">
                                                <?= e(formatETB($return_fee)) ?>
                                            </strong>
                                        </div>
                                    </div>
                                    <div class="confirm-price-total">
                                        <span>Final Total (ETB)</span>
                                        <strong id="pay-final-total">
                                            <?= e(formatETB($final_total)) ?>
                                        </strong>
                                    </div>
                                </article>
                                <!-- Booking Status Information -->
                                <div class="confirm-status-card">
                                    <div class="confirm-info-icon">
                                        <i class="fa-solid fa-circle-info"></i>
                                    </div>
                                    <div class="confirm-status-copy">
                                        <div class="confirm-status-head">
                                            <h3>Booking Status Information</h3>
                                            <span class="confirm-status-badge confirm-status-badge-sm">
                                                <i class="fa-solid fa-clock"></i>
                                                <span id="status-info-label">
                                                    <?= e($booking_status) ?>
                                                </span>
                                            </span>
                                        </div>
                                        <p>
                                            <?= e($status_message) ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <!-- Vehicle Information -->
                            <div class="confirm-right-col">
                                <article class="confirm-vehicle-card">
                                    <div class="confirm-vehicle-head">
                                        <h2>Vehicle Information</h2>
                                        <span id="car-category-badge" class="confirm-category-badge">
                                            <?= e($booking['category_name']) ?>
                                        </span>
                                    </div>
                                    <div class="confirm-vehicle-image-box">
                                        <img
                                            id="reserved-car-image"
                                            src="<?= e($car_image) ?>"
                                            alt="<?= e($car_name) ?>"
                                            class="confirm-vehicle-image"
                                        >
                                    </div>
                                    <div class="confirm-vehicle-body">
                                        <div>
                                            <h3 id="reserved-car-name">
                                                <?= e($car_name) ?>
                                            </h3>
                                            <div class="confirm-vehicle-specs">
                                                <span>
                                                    <i class="fa-solid fa-gears"></i>
                                                    <span id="reserved-car-transmission">
                                                        <?= e($booking['transmission']) ?>
                                                    </span>
                                                </span>
                                                <span>
                                                    <i class="fa-solid fa-users"></i>
                                                    <span id="reserved-car-seats">
                                                        <?= e($seats_text) ?>
                                                    </span>
                                                </span>
                                                <span>
                                                    <i id="reserved-car-fuel-icon" class="fa-solid fa-gas-pump"></i>
                                                    <span id="reserved-car-fuel">
                                                        <?= e($booking['fuel_type']) ?>
                                                    </span>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="confirm-vehicle-rate">
                                            <span class="confirm-rate-label">
                                                Daily Rental Price
                                            </span>
                                            <div class="confirm-rate-value">
                                                <strong id="reserved-car-rate">
                                                    <?= e(formatETB($booking['daily_rate'])) ?>
                                                </strong>
                                                <span>/day</span>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                                <!-- Confirmation Actions -->
                                <div class="confirm-actions">
                                    <a
                                        id="view-my-bookings-btn"
                                         href="../customer/bookings.php"
                                        class="btn btn-primary btn-lg btn-full"
                                    >
                                        <i class="fa-solid fa-list-check"></i>
                                        <span>View My Bookings</span>
                                    </a>
                                    <a
                                        id="back-to-home-btn"
                                        href="index.php"
                                        class="btn btn-outline btn-lg btn-full"
                                    >
                                        <i class="fa-solid fa-house"></i>
                                        <span>Return to Homepage</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        <?php endif; ?>
    </main>
    <!-- Footer -->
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
                        Reliable commercial car rentals with transparent daily pricing,
                        well-maintained vehicles, and dedicated customer care.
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
                            <span>TanaCarRental@gmail.com</span>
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
    <!-- Shared JavaScript -->
    <script src="../js/script.js"></script>
</body>
</html>
