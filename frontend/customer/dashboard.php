<?php
// Start the session
session_start();

// Connect to the database
require_once __DIR__ . '/../../config/database.php';

// Check if the customer is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

// Get the logged-in customer ID
$userId = (int) $_SESSION['user_id'];

// Get customer information
$userSql = "SELECT * FROM users
            WHERE user_id = $userId
            AND role = 'customer'
            AND status = 'active'";

$userResult = $conn->query($userSql);

// Check if the customer exists
if (!$userResult || $userResult->num_rows === 0) {
    session_destroy();
    header("Location: ../public/login.php");
    exit();
}

$customer = $userResult->fetch_assoc();

// Escape output safely
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Get customer's booking statistics
$statsSql = "SELECT
                COUNT(*) AS total_bookings,
                SUM(booking_status IN ('pending', 'confirmed')) AS active_bookings,
                SUM(booking_status = 'completed') AS completed_bookings,
                SUM(booking_status = 'cancelled') AS cancelled_bookings
             FROM bookings
             WHERE user_id = $userId";

$statsResult = $conn->query($statsSql);

$stats = [
    'total_bookings' => 0,
    'active_bookings' => 0,
    'completed_bookings' => 0,
    'cancelled_bookings' => 0
];

if ($statsResult) {
    $stats = $statsResult->fetch_assoc();
}

// Get the customer's recent bookings
$bookingSql = "SELECT
                    bookings.*,
                    cars.brand,
                    cars.model
               FROM bookings
               INNER JOIN cars ON bookings.car_id = cars.car_id
               WHERE bookings.user_id = $userId
               ORDER BY bookings.created_at DESC
               LIMIT 3";

$bookingResult = $conn->query($bookingSql);

// Store recent bookings
$recentBookings = [];

if ($bookingResult) {
    while ($row = $bookingResult->fetch_assoc()) {
        $recentBookings[] = $row;
    }
}

// Get available cars
$carSql = "SELECT
                cars.*,
                categories.category_name
           FROM cars
           INNER JOIN categories ON cars.category_id = categories.category_id
           WHERE cars.availability_status = 'available'
           ORDER BY cars.featured DESC, cars.car_id ASC
           LIMIT 3";

$carResult = $conn->query($carSql);

// Store available cars
$availableCars = [];

if ($carResult) {
    while ($row = $carResult->fetch_assoc()) {
        $availableCars[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Dashboard | TanaCarRental</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link rel="stylesheet" href="../css/customer/customer-layout.css">
<link rel="stylesheet" href="../css/customer/dashboard.css">    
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

                <a href="dashboard.php" class="sidebar-link active">
                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>
                </a>

                <a href="wishlist.php" class="sidebar-link">
                    <i class="fa-regular fa-heart"></i>
                    <span>My Wishlist</span>
                </a>

                <a href="bookings.php" class="sidebar-link">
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


            <!-- Dashboard Main -->
            <main class="dashboard-main">

                <!-- Welcome Section -->
                <section class="welcome-section">

                    <div class="welcome-text">

                        <h1>
                            Welcome back, <?= e($customer['full_name']) ?>!
                        </h1>

                        <p>
                            Manage your bookings and find your next ride with TanaCarRental.
                        </p>

                    </div>

                    <a href="../public/cars.php" class="btn btn-primary">
                        <i class="fa-solid fa-car"></i>
                        Book a Car
                    </a>

                </section>


                <!-- Booking Statistics -->
                <section class="stats-grid">

                    <div class="stat-card">

                        <div class="stat-icon total-icon">
                            <i class="fa-solid fa-calendar"></i>
                        </div>

                        <div class="stat-info">
                            <p>Total Bookings</p>
                            <h2><?= (int)$stats['total_bookings'] ?></h2>
                        </div>

                    </div>


                    <div class="stat-card">

                        <div class="stat-icon active-icon">
                            <i class="fa-solid fa-clock"></i>
                        </div>

                        <div class="stat-info">
                            <p>Active Bookings</p>
                            <h2><?= (int)$stats['active_bookings'] ?></h2>
                        </div>

                    </div>


                    <div class="stat-card">

                        <div class="stat-icon completed-icon">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>

                        <div class="stat-info">
                            <p>Completed Bookings</p>
                            <h2><?= (int)$stats['completed_bookings'] ?></h2>
                        </div>

                    </div>


                    <div class="stat-card">

                        <div class="stat-icon cancelled-icon">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </div>

                        <div class="stat-info">
                            <p>Cancelled Bookings</p>
                            <h2><?= (int)$stats['cancelled_bookings'] ?></h2>
                        </div>

                    </div>

                </section>


                <!-- Recent Bookings -->
                <section class="dashboard-section">

                    <div class="section-heading">

                        <div>
                            <h2>Recent Bookings</h2>

                            <p>
                                Your latest vehicle reservations and rental status.
                            </p>
                        </div>

                        <a href="bookings.php" class="text-link">
                            View All Bookings
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>

                    </div>


                    <div class="table-container">

                        <table class="bookings-table">

                            <thead>
                                <tr>
                                    <th>Car</th>
                                    <th>Booking ID</th>
                                    <th>Pickup Date</th>
                                    <th>Return Date</th>
                                    <th>Total Price</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (count($recentBookings) > 0): ?>

                                    <?php foreach ($recentBookings as $booking): ?>

                                        <tr>

                                            <td>
                                                <strong>
                                                    <?= e($booking['brand'] . ' ' . $booking['model']) ?>
                                                </strong>
                                            </td>

                                            <td>
                                                TCR-<?= str_pad((int)$booking['booking_id'], 5, '0', STR_PAD_LEFT) ?>
                                            </td>

                                            <td>
                                                <?= date('M d, Y', strtotime($booking['pickup_date'])) ?>
                                            </td>

                                            <td>
                                                <?= date('M d, Y', strtotime($booking['return_date'])) ?>
                                            </td>

                                            <td>
                                                <?= number_format((float)$booking['total_amount']) ?> ETB
                                            </td>

                                            <td>

                                                <span class="status-badge <?= e(strtolower($booking['booking_status'])) ?>">
                                                    <?= e(ucfirst($booking['booking_status'])) ?>
                                                </span>

                                            </td>

                                            <td>
                                                <a href="booking-details.php?id=<?= (int)$booking['booking_id'] ?>" class="view-details-link">
                                                    View Details
                                                </a>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="7" class="empty-message">
                                            You have not made any bookings yet.
                                            <a href="../public/cars.php">Browse available cars</a>.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>


                <!-- Available Cars -->
                <section class="dashboard-section">

                    <div class="section-heading">

                        <div>
                            <h2>Find Your Next Ride</h2>

                            <p>
                                Explore our available cars and choose the perfect vehicle for your journey.
                            </p>
                        </div>

                        <a href="../public/cars.php" class="text-link">
                            Browse All Cars
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>

                    </div>


                    <div class="dashboard-cars-grid">

                        <?php if (count($availableCars) > 0): ?>

                            <?php foreach ($availableCars as $car): ?>

                                <?php
                                    $carName = $car['brand'] . ' ' . $car['model'];
                                    $imagePath = '../' . ltrim($car['image'], '/');
                                ?>

                                <article class="dashboard-car-card">

                                    <div class="dashboard-car-image">

                                        <img
                                            src="<?= e($imagePath) ?>"
                                            alt="<?= e($carName) ?>"
                                        >

                                        <span class="car-category">
                                            <?= e($car['category_name']) ?>
                                        </span>

                                        <a href="wishlist.php" class="car-wishlist-btn" aria-label="My Wishlist">
                                            <i class="fa-regular fa-heart"></i>
                                        </a>

                                    </div>


                                    <div class="dashboard-car-info">

                                        <h3><?= e($carName) ?></h3>

                                        <div class="dashboard-car-specs">

                                            <span>
                                                <i class="fa-solid fa-gear"></i>
                                                <?= e($car['transmission']) ?>
                                            </span>

                                            <span>
                                                <i class="fa-solid fa-user"></i>
                                                <?= e($car['seating_capacity']) ?> Seats
                                            </span>

                                        </div>


                                        <div class="dashboard-car-footer">

                                            <div class="dashboard-car-price">

                                                <strong>
                                                    <?= number_format((float)$car['price_per_day']) ?> ETB
                                                </strong>

                                                <span>/day</span>

                                            </div>

                                            <a
                                                href="../public/car-details.php?id=<?= (int)$car['car_id'] ?>"
                                                class="btn btn-outline"
                                            >
                                                View Details
                                            </a>

                                        </div>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <p class="empty-message">
                                No available cars at the moment.
                            </p>

                        <?php endif; ?>

                    </div>

                </section>

            </main>


            <!-- Footer -->
            <footer class="dashboard-footer">

                <p>
                    &copy; 2026 TanaCarRental. All rights reserved.
                </p>

            </footer>

        </div>

    </div>


    <script src="../js/customer/dashboard.js"></script>

</body>
</html>