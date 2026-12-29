
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

// Check customer login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

$userId = (int) $_SESSION['user_id'];

// Get active customer information
$userSql = "SELECT user_id, full_name FROM users WHERE user_id = ? AND role = 'customer' AND status = 'active'";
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

// Escape output
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle booking cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!$bookingId || !is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $_SESSION['booking_message'] = [
            'type' => 'error',
            'text' => 'Invalid request. Please try again.'
        ];
    } else {
        // Cancel only the logged-in customer's pending booking
        $cancelSql = "UPDATE bookings SET booking_status = 'cancelled' WHERE booking_id = ? AND user_id = ? AND booking_status = 'pending'";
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

    header("Location: bookings.php");
    exit();
}

// Format date
function formatBookingDate($date) {
    if (empty($date)) {
        return 'Not specified';
    }

    return date('M d, Y', strtotime($date));
}

// Format time
function formatBookingTime($time) {
    if (empty($time)) {
        return 'Not specified';
    }

    return date('h:i A', strtotime($time));
}

// Get all bookings belonging to the logged-in customer
$bookingSql = "SELECT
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
                    c.brand,
                    c.model,
                    c.year,
                    c.image,
                    c.transmission,
                    cat.category_name,
                    pickup.location_name AS pickup_location,
                    return_loc.location_name AS return_location
                FROM bookings b
                INNER JOIN cars c ON b.car_id = c.car_id
                LEFT JOIN categories cat ON c.category_id = cat.category_id
                LEFT JOIN locations pickup ON b.pickup_location_id = pickup.location_id
                LEFT JOIN locations return_loc ON b.return_location_id = return_loc.location_id
                WHERE b.user_id = ?
                ORDER BY b.created_at DESC";

$bookingStmt = $conn->prepare($bookingSql);
$bookingStmt->bind_param("i", $userId);
$bookingStmt->execute();
$bookingResult = $bookingStmt->get_result();

$bookings = [];

while ($row = $bookingResult->fetch_assoc()) {
    $bookings[] = $row;
}

$bookingStmt->close();

// Display database status using the wording in the design
function bookingStatusLabel($status) {
    if ($status === 'confirmed') {
        return 'Approved';
    }

    return ucfirst($status);
}

// Get status icon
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

// Get a short message for each booking status
function bookingStatusMessage($status) {
    $messages = [
        'pending' => 'Awaiting confirmation from our rental team.',
        'confirmed' => "Confirmed for pickup. Present your driver's license and ID at arrival.",
        'rejected' => 'This booking was rejected. Please contact our rental team for more information.',
        'completed' => 'This rental booking has been completed.',
        'cancelled' => 'This booking has been cancelled.'
    ];

    return $messages[$status] ?? '';
}

// Build the booking reference
function bookingReference($booking) {
    $year = date('Y', strtotime($booking['created_at']));

    return 'TCR-' . $year . '-' . str_pad((int) $booking['booking_id'], 4, '0', STR_PAD_LEFT);
}

// Build the car image path
function bookingCarImage($image) {
    if (empty($image)) {
        return '../images/car-placeholder.png';
    }

    return '../' . ltrim($image, '/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | TanaCarRental</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/customer/customer-layout.css">
        <link rel="stylesheet" href="../css/customer/bookings.css">
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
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

        <!-- Sidebar Overlay -->
        <div class="sidebar-overlay" id="sidebar-overlay"></div>

        <!-- Main Dashboard Content -->
        <div class="dashboard-content">
            <!-- Top Header -->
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

            <!-- Main Bookings Content -->
            <main class="bookings-main">
                <!-- Page Heading -->
                <section class="bookings-heading">
                    <div class="bookings-heading-text">
                        <h1 id="bookings-heading">My Bookings</h1>
                        <p>View and manage all your car rental bookings in one place.</p>
                    </div>
                    <a href="../public/cars.php" class="btn btn-primary new-booking-btn">
                        <i class="fa-solid fa-plus"></i>
                        New Booking
                    </a>
                </section>

                <!-- Cancellation Feedback Message -->
                <?php if (isset($_SESSION['booking_message'])): ?>
                    <div class="booking-alert <?= e($_SESSION['booking_message']['type']) ?>">
                        <i class="fa-solid fa-circle-info"></i>
                        <?= e($_SESSION['booking_message']['text']) ?>
                    </div>
                    <?php unset($_SESSION['booking_message']); ?>
                <?php endif; ?>

                <!-- Booking Status Filter Tabs -->
                <section class="booking-filters" aria-label="Filter bookings by status">
                    <button type="button" class="booking-filter-tab active" data-filter="all" aria-pressed="true">All Bookings</button>
                    <button type="button" class="booking-filter-tab" data-filter="pending" aria-pressed="false">Pending</button>
                    <button type="button" class="booking-filter-tab" data-filter="confirmed" aria-pressed="false">Approved</button>
                    <button type="button" class="booking-filter-tab" data-filter="rejected" aria-pressed="false">Rejected</button>
                    <button type="button" class="booking-filter-tab" data-filter="completed" aria-pressed="false">Completed</button>
                    <button type="button" class="booking-filter-tab" data-filter="cancelled" aria-pressed="false">Cancelled</button>
                </section>

                <!-- Booking List -->
                <section class="bookings-list" id="bookings-list" aria-label="Booking list">
                    <?php if (count($bookings) > 0): ?>
                        <?php foreach ($bookings as $booking): ?>
                            <?php
                            $status = strtolower($booking['booking_status']);
                            $carName = $booking['brand'] . ' ' . $booking['model'];
                            $category = !empty($booking['category_name']) ? $booking['category_name'] : 'Car';
                            $carImage = bookingCarImage($booking['image']);
                            $reference = bookingReference($booking);
                            $pickupDateTime = formatBookingDate($booking['pickup_date']) . ' · ' . formatBookingTime($booking['pickup_time']);
                            $returnDateTime = formatBookingDate($booking['return_date']) . ' · ' . formatBookingTime($booking['return_time']);
                            ?>
                            <article class="booking-card" data-status="<?= e($status) ?>">
                                <!-- Car Image -->
                                <div class="booking-car-image">
                                    <img src="<?= e($carImage) ?>" alt="<?= e($carName) ?>" onerror="this.onerror=null; this.src='../images/car-placeholder.png';">
                                </div>

                                <!-- Booking Information -->
                                <div class="booking-card-content">
                                    <!-- Car Name and Amount -->
                                    <div class="booking-card-top">
                                        <div class="booking-car-heading">
                                            <div class="booking-title-row">
                                                <h2><?= e($carName) ?></h2>
                                                <span class="booking-status-badge <?= e($status) ?>">
                                                    <i class="fa-solid <?= e(bookingStatusIcon($status)) ?>"></i>
                                                    <?= e(bookingStatusLabel($status)) ?>
                                                </span>
                                            </div>
                                            <p class="booking-reference">
                                                Booking Ref: <strong><?= e($reference) ?></strong>
                                                · <?= e($category) ?>
                                                <?php if (!empty($booking['transmission'])): ?>
                                                    · <?= e($booking['transmission']) ?>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <div class="booking-total">
                                            <span>Total Amount</span>
                                            <strong><?= number_format((float) $booking['total_amount'], 2) ?> ETB</strong>
                                        </div>
                                    </div>

                                    <!-- Booking Details -->
                                    <div class="booking-details-grid">
                                        <div class="booking-detail-item">
                                            <span class="detail-label">Pickup Date &amp; Time</span>
                                            <strong><?= e($pickupDateTime) ?></strong>
                                        </div>
                                        <div class="booking-detail-item">
                                            <span class="detail-label">Return Date &amp; Time</span>
                                            <strong><?= e($returnDateTime) ?></strong>
                                        </div>
                                        <div class="booking-detail-item">
                                            <span class="detail-label">Pickup Location</span>
                                            <strong><?= e($booking['pickup_location'] ?? 'Not specified') ?></strong>
                                        </div>
                                        <div class="booking-detail-item">
                                            <span class="detail-label">Return Location</span>
                                            <strong><?= e($booking['return_location'] ?? 'Not specified') ?></strong>
                                        </div>
                                    </div>

                                    <!-- Booking Footer -->
                                    <div class="booking-card-footer">
                                        <p class="booking-status-message <?= e($status) ?>">
                                            <?php if ($status === 'confirmed'): ?>
                                                <i class="fa-solid fa-id-card"></i>
                                            <?php endif; ?>
                                            <?= e(bookingStatusMessage($status)) ?>
                                        </p>
                                        <div class="booking-actions">
                                            <?php if ($status === 'pending'): ?>
                                                <form action="bookings.php" method="POST" class="booking-cancel-form">
                                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="cancel_booking" value="1">
                                                    <button type="button" class="booking-cancel-btn cancel-booking-trigger">
                                                        <i class="fa-solid fa-xmark"></i>
                                                        Cancel Booking
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <a href="booking-details.php?id=<?= (int) $booking['booking_id'] ?>" class="booking-details-btn">
                                                View Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- Empty State -->
                    <div class="bookings-empty-state" id="bookings-empty-state" <?= count($bookings) > 0 ? 'hidden' : '' ?>>
                        <div class="empty-bookings-icon">
                            <i class="fa-regular fa-calendar-xmark"></i>
                        </div>
                        <h2 id="empty-bookings-title">No bookings found</h2>
                        <p id="empty-bookings-message">
                            You do not have any car rental bookings in this category yet.
                            Browse our available fleet to reserve your next ride.
                        </p>
                        <a href="../public/cars.php" class="btn btn-primary">
                            <i class="fa-solid fa-car"></i>
                            Browse Available Cars
                        </a>
                    </div>
                </section>

                <!-- Booking Cancellation Confirmation Modal -->
                <div class="cancel-modal-overlay" id="cancel-modal" hidden>
                    <div class="cancel-modal" role="dialog" aria-modal="true" aria-labelledby="cancel-modal-title">
                        <div class="cancel-modal-icon">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <h2 id="cancel-modal-title">Cancel Booking?</h2>
                        <p>Are you sure you want to cancel this booking? This action cannot be undone.</p>
                        <div class="cancel-modal-actions">
                            <button type="button" class="cancel-modal-close" id="cancel-modal-close">Keep Booking</button>
                            <button type="button" class="cancel-modal-confirm" id="cancel-modal-confirm">Yes, Cancel Booking</button>
                        </div>
                    </div>
                </div>
            </main>

            <!-- Footer -->
            <footer class="dashboard-footer">
                <p>&copy; 2026 TanaCarRental. All rights reserved.</p>
            </footer>
        </div>
    </div>

    <!-- Bookings JavaScript -->
    <script src="../js/customer/bookings.js"></script>
</body>
</html>
