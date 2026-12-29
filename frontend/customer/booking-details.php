<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

$userId = (int) $_SESSION['user_id'];

$userSql = "SELECT user_id, full_name, email, phone
            FROM users
            WHERE user_id = ? AND role = 'customer' AND status = 'active'";

$userStmt = $conn->prepare($userSql);
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userResult = $userStmt->get_result();

if ($userResult->num_rows === 0) {
    session_destroy();
    header("Location: ../public/login.php");
    exit();
}

$customer = $userResult->fetch_assoc();
$userStmt->close();

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatBookingDate($date) {
    if (empty($date)) {
        return 'Not specified';
    }

    $timestamp = strtotime($date);

    return $timestamp ? date('M d, Y', $timestamp) : 'Not specified';
}

function formatBookingTime($time) {
    if (empty($time)) {
        return 'Not specified';
    }

    $timestamp = strtotime($time);

    return $timestamp ? date('h:i A', $timestamp) : 'Not specified';
}

function bookingStatusLabel($status) {
    $labels = [
        'pending' => 'Pending',
        'confirmed' => 'Approved',
        'rejected' => 'Rejected',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled'
    ];

    return $labels[$status] ?? ucfirst($status);
}

function bookingStatusIcon($status) {
    $icons = [
        'pending' => 'fa-clock',
        'confirmed' => 'fa-circle-check',
        'rejected' => 'fa-circle-xmark',
        'completed' => 'fa-flag-checkered',
        'cancelled' => 'fa-ban'
    ];

    return $icons[$status] ?? 'fa-circle-info';
}

function bookingStatusMessage($status) {
    $messages = [
        'pending' => 'Awaiting confirmation from our rental team.',
        'confirmed' => "Your booking is confirmed. Present your driver's license and ID at arrival.",
        'rejected' => 'This booking was rejected. Please contact our rental team for more information.',
        'completed' => 'This rental booking has been completed.',
        'cancelled' => 'This booking has been cancelled.'
    ];

    return $messages[$status] ?? '';
}

function bookingReference($booking) {
    $year = !empty($booking['created_at'])
        ? date('Y', strtotime($booking['created_at']))
        : date('Y');

    return 'TCR-' . $year . '-' . str_pad(
        (int) $booking['booking_id'],
        4,
        '0',
        STR_PAD_LEFT
    );
}

function bookingCarImage($image) {
    if (empty($image)) {
        return '../images/car-placeholder.png';
    }

    return '../' . ltrim($image, '/');
}

$bookingId = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$bookingId || $bookingId <= 0) {
    header("Location: bookings.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $postBookingId = filter_var(
        $_POST['booking_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !$postBookingId ||
        $postBookingId !== $bookingId ||
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        $_SESSION['booking_message'] = [
            'type' => 'error',
            'text' => 'Invalid request. Please try again.'
        ];
    } else {
        $cancelSql = "UPDATE bookings
                      SET booking_status = 'cancelled'
                      WHERE booking_id = ?
                      AND user_id = ?
                      AND booking_status = 'pending'";

        $cancelStmt = $conn->prepare($cancelSql);
        $cancelStmt->bind_param("ii", $bookingId, $userId);
        $cancelStmt->execute();

        if ($cancelStmt->affected_rows === 1) {
            $_SESSION['booking_message'] = [
                'type' => 'success',
                'text' => 'Your booking has been cancelled successfully.'
            ];
        } else {
            $_SESSION['booking_message'] = [
                'type' => 'error',
                'text' => 'This booking cannot be cancelled. It may no longer be pending.'
            ];
        }

        $cancelStmt->close();
    }

    header("Location: booking-details.php?id=" . $bookingId);
    exit();
}

$bookingSql = "SELECT
                    b.booking_id,
                    b.user_id,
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
                    c.brand,
                    c.model,
                    c.year,
                    c.image,
                    c.transmission,
                    c.fuel_type,
                    c.seating_capacity,
                    cat.category_name,
                    pickup.location_name AS pickup_location,
                    pickup.address AS pickup_address,
                    return_loc.location_name AS return_location,
                    return_loc.address AS return_address
                FROM bookings b
                INNER JOIN cars c ON b.car_id = c.car_id
                LEFT JOIN categories cat ON c.category_id = cat.category_id
                LEFT JOIN locations pickup ON b.pickup_location_id = pickup.location_id
                LEFT JOIN locations return_loc ON b.return_location_id = return_loc.location_id
                WHERE b.booking_id = ? AND b.user_id = ?
                LIMIT 1";

$bookingStmt = $conn->prepare($bookingSql);
$bookingStmt->bind_param("ii", $bookingId, $userId);
$bookingStmt->execute();

$bookingResult = $bookingStmt->get_result();

if ($bookingResult->num_rows === 0) {
    $bookingStmt->close();

    header("Location: bookings.php");
    exit();
}

$booking = $bookingResult->fetch_assoc();
$bookingStmt->close();

$status = strtolower($booking['booking_status']);
$reference = bookingReference($booking);
$carName = trim($booking['brand'] . ' ' . $booking['model']);
$carImage = bookingCarImage($booking['image']);

$category = !empty($booking['category_name'])
    ? $booking['category_name']
    : 'Car';

$rentalDays = (int) $booking['rental_days'];
$dailyRate = (float) $booking['daily_rate'];
$locationFee = (float) $booking['location_fee'];
$rentalSubtotal = $dailyRate * $rentalDays;
$totalAmount = (float) $booking['total_amount'];

$bookingMessage = $_SESSION['booking_message'] ?? null;
unset($_SESSION['booking_message']);

$pickupDate = formatBookingDate($booking['pickup_date']);
$returnDate = formatBookingDate($booking['return_date']);
$pickupTime = formatBookingTime($booking['pickup_time']);
$returnTime = formatBookingTime($booking['return_time']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Booking Details | TanaCarRental</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../css/customer/customer-layout.css">
    <link rel="stylesheet" href="../css/customer/booking-details.css">
</head>

<body>

<div class="dashboard-layout">

    <aside class="dashboard-sidebar" id="dashboard-sidebar">

        <div class="sidebar-header">
            <a href="../public/index.php" class="sidebar-brand">
                <img src="../images/logo/logo (2).png" alt="TanaCarRental Logo">
            </a>

            <button type="button" id="sidebar-close" class="sidebar-close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <nav class="sidebar-navigation">
            <a href="dashboard.php" class="sidebar-link">
                <i class="fa-solid fa-house"></i>
                <span>Dashboard</span>
            </a>

            <a href="wishlist.php" class="sidebar-link">
                <i class="fa-regular fa-heart"></i>
                <span>My Wishlist</span>
            </a>

            <a href="bookings.php" class="sidebar-link active">
                <i class="fa-solid fa-calendar-check"></i>
                <span>My Bookings</span>
            </a>

            <a href="profile.php" class="sidebar-link">
                <i class="fa-regular fa-user"></i>
                <span>My Profile</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../public/logout.php" class="sidebar-link logout-link">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>

    </aside>

    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <div class="dashboard-content">

        <header class="dashboard-header">

            <button type="button" id="sidebar-toggle" class="sidebar-toggle">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="header-right">

                <div class="profile-dropdown">

                    <button type="button" class="profile-button" id="profile-button">
                        <div class="profile-avatar">
                            <i class="fa-solid fa-user"></i>
                        </div>

                        <span><?= e($customer['full_name']) ?></span>

                        <i class="fa-solid fa-chevron-down"></i>
                    </button>

                    <div class="profile-menu" id="profile-menu" hidden>
                        <a href="profile.php">
                            <i class="fa-regular fa-user"></i>
                            My Profile
                        </a>

                        <a href="../public/logout.php">
                            <i class="fa-solid fa-right-from-bracket"></i>
                            Logout
                        </a>
                    </div>

                </div>

            </div>

        </header>

        <main class="booking-details-main">

            <div class="booking-breadcrumb">
                <a href="dashboard.php">Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>

                <a href="bookings.php">My Bookings</a>
                <i class="fa-solid fa-chevron-right"></i>

                <span>Booking Details</span>
            </div>

            <section class="booking-details-heading">

                <div>
                    <h1>Booking Details</h1>
                    <p>View your booking information and current booking status.</p>
                </div>

                <a href="bookings.php" class="back-bookings-btn">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back to My Bookings
                </a>

            </section>

            <?php if ($bookingMessage): ?>
                <div class="booking-details-alert <?= e($bookingMessage['type']) ?>">
                    <i class="fa-solid fa-circle-info"></i>
                    <span><?= e($bookingMessage['text']) ?></span>
                </div>
            <?php endif; ?>

            <section class="booking-overview-card">

                <div class="booking-overview-top">

                    <div>
                        <span class="overview-label">Booking Reference</span>
                        <h2><?= e($reference) ?></h2>
                    </div>

                    <span class="booking-status-badge <?= e($status) ?>">
                        <i class="fa-solid <?= e(bookingStatusIcon($status)) ?>"></i>
                        <?= e(bookingStatusLabel($status)) ?>
                    </span>

                </div>

                <div class="booking-overview-bottom">

                    <p class="booking-overview-message <?= e($status) ?>">
                        <i class="fa-solid <?= e(bookingStatusIcon($status)) ?>"></i>
                        <?= e(bookingStatusMessage($status)) ?>
                    </p>

                    <?php if ($status === 'pending'): ?>
                        <form method="POST"
                              action="booking-details.php?id=<?= (int) $booking['booking_id'] ?>"
                              class="details-cancel-form"
                              id="details-cancel-form">

                            <input type="hidden"
                                   name="booking_id"
                                   value="<?= (int) $booking['booking_id'] ?>">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="cancel_booking" value="1">

                            <button type="button" class="details-cancel-btn" id="cancel-booking-trigger">
                                <i class="fa-solid fa-xmark"></i>
                                Cancel Booking
                            </button>

                        </form>
                    <?php endif; ?>

                </div>

            </section>

            <div class="booking-details-layout">

                <div class="booking-details-left">

                    <section class="details-section vehicle-section">

                        <div class="details-section-heading">
                            <div class="section-icon">
                                <i class="fa-solid fa-car"></i>
                            </div>

                            <div>
                                <h2>Vehicle Information</h2>
                                <p>Details of your reserved vehicle.</p>
                            </div>
                        </div>

                        <div class="vehicle-information">

                            <div class="details-car-image">
                                <img
                                    src="<?= e($carImage) ?>"
                                    alt="<?= e($carName) ?>"
                                    onerror="this.onerror=null; this.src='../images/car-placeholder.png';"
                                >
                            </div>

                            <div class="vehicle-information-content">

                                <span class="vehicle-category"><?= e($category) ?></span>

                                <h3><?= e($carName) ?> <?= e($booking['year']) ?></h3>

                                <div class="vehicle-specifications">

                                    <div>
                                        <i class="fa-solid fa-layer-group"></i>
                                        <span><?= e($category) ?></span>
                                    </div>

                                    <div>
                                        <i class="fa-solid fa-gears"></i>
                                        <span><?= e($booking['transmission']) ?></span>
                                    </div>

                                    <div>
                                        <i class="fa-solid fa-users"></i>
                                        <span><?= (int) $booking['seating_capacity'] ?> Seats</span>
                                    </div>

                                    <div>
                                        <i class="fa-solid fa-gas-pump"></i>
                                        <span><?= e($booking['fuel_type']) ?></span>
                                    </div>

                                </div>

                                <div class="vehicle-daily-rate">
                                    <strong><?= number_format($dailyRate, 2) ?> ETB</strong>
                                    <span>/ day</span>
                                </div>

                            </div>

                        </div>

                    </section>

                    <section class="details-section rental-section">

                        <div class="details-section-heading">
                            <div class="section-icon">
                                <i class="fa-solid fa-calendar-days"></i>
                            </div>

                            <div>
                                <h2>Rental Information</h2>
                                <p>Your rental period and schedule.</p>
                            </div>
                        </div>

                        <div class="rental-duration-card">

                            <div class="duration-icon">
                                <i class="fa-solid fa-clock"></i>
                            </div>

                            <div>
                                <span>Total Rental Duration</span>
                                <strong>
                                    <?= $rentalDays ?>
                                    <?= $rentalDays === 1 ? 'Day' : 'Days' ?>
                                </strong>
                            </div>

                        </div>

                        <div class="rental-details-grid">

                            <div class="rental-detail-item">
                                <span class="detail-label">Pickup Date</span>
                                <strong><?= e($pickupDate) ?></strong>
                            </div>

                            <div class="rental-detail-item">
                                <span class="detail-label">Pickup Time</span>
                                <strong><?= e($pickupTime) ?></strong>
                            </div>

                            <div class="rental-detail-item">
                                <span class="detail-label">Return Date</span>
                                <strong><?= e($returnDate) ?></strong>
                            </div>

                            <div class="rental-detail-item">
                                <span class="detail-label">Return Time</span>
                                <strong><?= e($returnTime) ?></strong>
                            </div>

                        </div>

                    </section>

                    <section class="details-section locations-section">

                        <div class="details-section-heading">
                            <div class="section-icon">
                                <i class="fa-solid fa-location-dot"></i>
                            </div>

                            <div>
                                <h2>Pickup and Return Details</h2>
                                <p>Your selected pickup and return locations.</p>
                            </div>
                        </div>

                        <div class="location-details-grid">

                            <div class="location-detail-card">

                                <div class="location-card-heading">
                                    <span class="location-icon pickup-icon">
                                        <i class="fa-solid fa-location-dot"></i>
                                    </span>

                                    <span>Pickup Location</span>
                                </div>

                                <h3><?= e($booking['pickup_location'] ?? 'Not specified') ?></h3>

                                <p><?= e($booking['pickup_address'] ?? '') ?></p>

                                <div class="location-date">
                                    <i class="fa-regular fa-calendar"></i>
                                    <?= e($pickupDate) ?>
                                </div>

                                <div class="location-date">
                                    <i class="fa-regular fa-clock"></i>
                                    <?= e($pickupTime) ?>
                                </div>

                            </div>

                            <div class="location-detail-card">

                                <div class="location-card-heading">
                                    <span class="location-icon return-icon">
                                        <i class="fa-solid fa-flag-checkered"></i>
                                    </span>

                                    <span>Return Location</span>
                                </div>

                                <h3><?= e($booking['return_location'] ?? 'Not specified') ?></h3>

                                <p><?= e($booking['return_address'] ?? '') ?></p>

                                <div class="location-date">
                                    <i class="fa-regular fa-calendar"></i>
                                    <?= e($returnDate) ?>
                                </div>

                                <div class="location-date">
                                    <i class="fa-regular fa-clock"></i>
                                    <?= e($returnTime) ?>
                                </div>

                            </div>

                        </div>

                    </section>

                    <section class="details-section customer-section">

                        <div class="details-section-heading">
                            <div class="section-icon">
                                <i class="fa-solid fa-user"></i>
                            </div>

                            <div>
                                <h2>Customer Information</h2>
                                <p>Customer details associated with this booking.</p>
                            </div>
                        </div>

                        <div class="customer-information-grid">

                            <div class="customer-information-item">
                                <span class="detail-label">Full Name</span>
                                <strong><?= e($customer['full_name']) ?></strong>
                            </div>

                            <div class="customer-information-item">
                                <span class="detail-label">Email Address</span>
                                <strong><?= e($customer['email']) ?></strong>
                            </div>

                            <div class="customer-information-item">
                                <span class="detail-label">Phone Number</span>
                                <strong><?= e($customer['phone']) ?></strong>
                            </div>

                        </div>

                    </section>

                </div>

                <aside class="booking-details-right">

                    <section class="details-section price-section">

                        <div class="details-section-heading">
                            <div class="section-icon">
                                <i class="fa-solid fa-receipt"></i>
                            </div>

                            <div>
                                <h2>Price Breakdown</h2>
                                <p>Summary of your rental cost.</p>
                            </div>
                        </div>

                        <div class="price-breakdown">

                            <div class="price-row">
                                <span>Daily Rental Price</span>
                                <strong><?= number_format($dailyRate, 2) ?> ETB</strong>
                            </div>

                            <div class="price-row">
                                <span>Rental Duration</span>
                                <strong><?= $rentalDays ?> Days</strong>
                            </div>

                            <div class="price-row">
                                <span>Rental Subtotal</span>
                                <strong><?= number_format($rentalSubtotal, 2) ?> ETB</strong>
                            </div>

                            <div class="price-row">
                                <span>Pickup and Return Location Fees</span>
                                <strong><?= number_format($locationFee, 2) ?> ETB</strong>
                            </div>

                            <div class="price-divider"></div>

                            <div class="price-total-row">
                                <span>Total Amount</span>
                                <strong><?= number_format($totalAmount, 2) ?> ETB</strong>
                            </div>

                        </div>

                        <p class="price-note">
                            Location fees are displayed together as one combined booking fee.
                        </p>

                    </section>

                    <section class="booking-reference-card">

                        <div class="reference-card-icon">
                            <i class="fa-solid fa-file-invoice"></i>
                        </div>

                        <h3>Booking Reference</h3>

                        <strong><?= e($reference) ?></strong>

                        <p>Keep this reference number for future communication with our rental team.</p>

                    </section>

                </aside>

            </div>

        </main>

        <footer class="dashboard-footer">
            <p>&copy; 2026 TanaCarRental. All rights reserved.</p>
        </footer>

    </div>

</div>

<div class="details-cancel-modal-overlay" id="cancel-modal" hidden>

    <div class="details-cancel-modal">

        <div class="details-cancel-modal-icon">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>

        <h2>Cancel this booking?</h2>

        <p>
            Are you sure you want to cancel booking
            <strong><?= e($reference) ?></strong>?
            This action cannot be undone.
        </p>

        <div class="details-cancel-modal-actions">

            <button type="button" id="cancel-modal-close" class="cancel-modal-close">
                Keep Booking
            </button>

            <button type="button" id="cancel-modal-confirm" class="cancel-modal-confirm">
                Confirm Cancellation
            </button>

        </div>

    </div>

</div>

<script src="../js/customer/booking-details.js"></script>

</body>
</html>