
<?php
session_start();

require_once __DIR__ . "/../../config/database.php";

// Check whether the user is logged in.
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit;
}

// Check whether the logged-in user is an admin.
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../public/login.php");
    exit;
}

// Get the logged-in admin from the database.
$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT user_id, full_name, email
     FROM users
     WHERE user_id = ?
     AND role = 'admin'
     AND status = 'active'
     LIMIT 1"
);

if (!$stmt) {
    die("Unable to verify administrator account.");
}

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();
$admin = $result->fetch_assoc();

$stmt->close();

// Reject inactive or invalid admin accounts.
if (!$admin) {
    $_SESSION = [];
    session_destroy();

    header("Location: ../public/login.php");
    exit;
}

// Helper function for safe HTML output.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Helper function for retrieving dashboard counts.
function getCount($conn, $sql)
{
    $result = $conn->query($sql);

    if (!$result) {
        error_log("Dashboard query failed: " . $conn->error);
        die("Unable to load dashboard information.");
    }

    $row = $result->fetch_assoc();

    return (int) ($row['total'] ?? 0);
}

// -----------------------------------------
// 1. Dashboard summary statistics
// -----------------------------------------

// Total registered cars.
$totalCars = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM cars"
);

// Total bookings.
$totalBookings = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM bookings"
);

// Total registered customers.
$totalCustomers = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'customer'"
);

// Total pending bookings.
$pendingBookings = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM bookings
     WHERE booking_status = 'pending'"
);

// -----------------------------------------
// 2. Vehicle availability statistics
// -----------------------------------------

$availabilitySql = "
    SELECT
        COUNT(*) AS total_fleet,

        SUM(
            CASE
                WHEN availability_status = 'available'
                THEN 1 ELSE 0
            END
        ) AS available_cars,

        SUM(
            CASE
                WHEN availability_status = 'rented'
                THEN 1 ELSE 0
            END
        ) AS rented_cars,

        SUM(
            CASE
                WHEN availability_status = 'maintenance'
                THEN 1 ELSE 0
            END
        ) AS maintenance_cars

    FROM cars
";

$availabilityResult = $conn->query($availabilitySql);

if (!$availabilityResult) {
    error_log("Availability query failed: " . $conn->error);
    die("Unable to load vehicle availability.");
}

$availability = $availabilityResult->fetch_assoc();

$totalFleet = (int) ($availability['total_fleet'] ?? 0);
$availableCars = (int) ($availability['available_cars'] ?? 0);
$rentedCars = (int) ($availability['rented_cars'] ?? 0);
$maintenanceCars = (int) ($availability['maintenance_cars'] ?? 0);

// -----------------------------------------
// 3. Retrieve recent bookings
// -----------------------------------------

$recentBookingsSql = "
    SELECT
        bookings.booking_id,
        bookings.pickup_date,
        bookings.return_date,
        bookings.total_amount,
        bookings.booking_status,
        bookings.created_at,

        users.full_name,

        cars.brand,
        cars.model,
        cars.year

    FROM bookings

    INNER JOIN users
        ON bookings.user_id = users.user_id

    INNER JOIN cars
        ON bookings.car_id = cars.car_id

    ORDER BY bookings.created_at DESC

    LIMIT 5
";

$recentBookingsResult = $conn->query($recentBookingsSql);

if (!$recentBookingsResult) {
    error_log("Recent bookings query failed: " . $conn->error);
    die("Unable to load recent bookings.");
}

$recentBookings = [];

while ($booking = $recentBookingsResult->fetch_assoc()) {
    $recentBookings[] = $booking;
}

// -----------------------------------------
// 4. Format booking status
// -----------------------------------------

function bookingStatusClass($status)
{
    $allowedStatuses = [
        "pending",
        "confirmed",
        "rejected",
        "cancelled",
        "completed"
    ];

    return in_array($status, $allowedStatuses, true)
        ? $status
        : "pending";
}

// -----------------------------------------
// 5. Format booking dates
// -----------------------------------------

function formatDate($date)
{
    if (empty($date)) {
        return "Not available";
    }

    return date("M d, Y", strtotime($date));
}

// Admin display name.
$adminName = $admin['full_name'];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | TanaCarRental</title>

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap"
        rel="stylesheet"
    >

    <!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >

    <!-- Admin Dashboard CSS -->
    <link rel="stylesheet" href="../css/admin/dashboard.css">

</head>

<body>

    <div class="dashboard-layout">

        <!-- Sidebar -->
        <aside class="dashboard-sidebar" id="dashboard-sidebar">

            <div class="sidebar-header">

                <a href="dashboard.php" class="sidebar-brand">
                    <img
                        src="../images/logo/logo (2).png"
                        alt="TanaCarRental Logo"
                    >
                </a>

                <button
                    type="button"
                    id="sidebar-close"
                    class="sidebar-close"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>

            </div>

            <div class="sidebar-portal">
                <span>Admin Portal</span>
            </div>

            <nav class="sidebar-navigation">

                <a href="dashboard.php" class="sidebar-link active">
                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>
                </a>

                <a href="manage-cars.php" class="sidebar-link">
                    <i class="fa-solid fa-car"></i>
                    <span>Manage Cars</span>
                </a>

                <a href="manage-bookings.php" class="sidebar-link">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Manage Bookings</span>
                </a>

                <a href="manage-customers.php" class="sidebar-link">
                    <i class="fa-solid fa-users"></i>
                    <span>Manage Customers</span>
                </a>
                <a href="messages.php" class="sidebar-link">
                <i class="fa-solid fa-envelope"></i>
                <span>Messages</span>
                </a>

                <a href="profile.php" class="sidebar-link">
                    <i class="fa-regular fa-user"></i>
                    <span>My Profile</span>
                </a>

            </nav>

            <div class="sidebar-bottom">

                <a
                    href="../public/logout.php"
                    class="sidebar-link logout-link"
                >
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>
                </a>

            </div>

        </aside>

        <!-- Sidebar Overlay -->
        <div
            class="sidebar-overlay"
            id="sidebar-overlay"
            hidden
        ></div>


        <!-- Main Dashboard Content -->
        <div class="dashboard-content">

            <!-- Top Header -->
            <header class="dashboard-header">

                <div class="header-left">

                    <button
                        type="button"
                        id="sidebar-toggle"
                        class="sidebar-toggle"
                    >
                        <i class="fa-solid fa-bars"></i>
                    </button>

                    <h2 class="header-page-title">
                        Dashboard
                    </h2>

                </div>

                <div class="header-right">

                    <div class="admin-header-info">

                        <span class="admin-header-role">
                            Administrator
                        </span>

                    </div>

                    <div class="profile-dropdown">

                        <button
                            type="button"
                            class="profile-button"
                            id="profile-button"
                        >

                            <span class="profile-avatar">
                                <i class="fa-solid fa-user"></i>
                            </span>

                            <span class="profile-name">
                                <?php echo e($adminName); ?>
                            </span>

                            <i class="fa-solid fa-chevron-down profile-chevron"></i>

                        </button>

                        <div
                            class="profile-menu"
                            id="profile-menu"
                            hidden
                        >

                            <a href="profile.php">
                                <i class="fa-regular fa-user"></i>
                                My Profile
                            </a>

                            <a
                                href="../public/logout.php"
                                class="profile-logout"
                            >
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

                    <div class="welcome-content">

                        <h1>
                            Welcome Back, <?php echo e($adminName); ?>!
                        </h1>

                        <p>
                            Manage your vehicles, bookings, and customers
                            from your TanaCarRental administration dashboard.
                        </p>

                    </div>

                </section>


                <!-- Summary Statistics -->
                <section class="statistics-grid">

                    <!-- Total Cars -->
                    <div class="stat-card">

                        <div class="stat-icon cars-icon">
                            <i class="fa-solid fa-car"></i>
                        </div>

                        <div class="stat-information">

                            <p>Total Cars</p>

                            <h2>
                                <?php echo number_format($totalCars); ?>
                            </h2>

                            <span>Vehicles in your fleet</span>

                        </div>

                    </div>


                    <!-- Total Bookings -->
                    <div class="stat-card">

                        <div class="stat-icon bookings-icon">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>

                        <div class="stat-information">

                            <p>Total Bookings</p>

                            <h2>
                                <?php echo number_format($totalBookings); ?>
                            </h2>

                            <span>All recorded reservations</span>

                        </div>

                    </div>


                    <!-- Total Customers -->
                    <div class="stat-card">

                        <div class="stat-icon customers-icon">
                            <i class="fa-solid fa-users"></i>
                        </div>

                        <div class="stat-information">

                            <p>Total Customers</p>

                            <h2>
                                <?php echo number_format($totalCustomers); ?>
                            </h2>

                            <span>Registered customer accounts</span>

                        </div>

                    </div>


                    <!-- Pending Bookings -->
                    <div class="stat-card">

                        <div class="stat-icon pending-icon">
                            <i class="fa-solid fa-clock"></i>
                        </div>

                        <div class="stat-information">

                            <p>Pending Bookings</p>

                            <h2>
                                <?php echo number_format($pendingBookings); ?>
                            </h2>

                            <span>Awaiting admin approval</span>

                        </div>

                    </div>

                </section>


                <!-- Vehicle Availability -->
                <section class="dashboard-section availability-section">

                    <div class="section-heading">

                        <div>

                            <h2>
                                <i class="fa-solid fa-chart-pie"></i>
                                Vehicle Availability
                            </h2>

                            <p>
                                Live availability status across your
                                TanaCarRental fleet.
                            </p>

                        </div>

                        <div class="fleet-total">

                            <strong>
                                <?php echo number_format($totalFleet); ?>
                            </strong>

                            <span>Total Fleet</span>

                        </div>

                    </div>


                    <div class="availability-grid">

                        <!-- Available Cars -->
                        <div class="availability-card">

                            <div class="availability-icon available-icon">
                                <i class="fa-solid fa-circle-check"></i>
                            </div>

                            <div>

                                <p>Available Cars</p>

                                <h3>
                                    <?php echo number_format($availableCars); ?>
                                </h3>

                            </div>

                        </div>


                        <!-- Rented Cars -->
                        <div class="availability-card">

                            <div class="availability-icon rented-icon">
                                <i class="fa-solid fa-key"></i>
                            </div>

                            <div>

                                <p>Rented Cars</p>

                                <h3>
                                    <?php echo number_format($rentedCars); ?>
                                </h3>

                            </div>

                        </div>


                        <!-- Maintenance Cars -->
                        <div class="availability-card">

                            <div class="availability-icon maintenance-icon">
                                <i class="fa-solid fa-screwdriver-wrench"></i>
                            </div>

                            <div>

                                <p>Maintenance</p>

                                <h3>
                                    <?php echo number_format($maintenanceCars); ?>
                                </h3>

                            </div>

                        </div>

                    </div>

                </section>


                <!-- Quick Actions -->
                <section class="dashboard-section quick-actions-section">

                    <div class="section-heading">

                        <div>

                            <h2>Quick Actions</h2>

                            <p>
                                Common daily administrative tasks.
                            </p>

                        </div>

                    </div>


                    <div class="quick-actions-grid">

                        <a href="add-car.php" class="quick-action-card">

                            <span class="quick-action-icon">
                                <i class="fa-solid fa-plus"></i>
                            </span>

                            <span class="quick-action-text">
                                Add New Car
                            </span>

                            <i class="fa-solid fa-arrow-right"></i>

                        </a>


                        <a href="manage-bookings.php" class="quick-action-card">

                            <span class="quick-action-icon">
                                <i class="fa-solid fa-calendar-check"></i>
                            </span>

                            <span class="quick-action-text">
                                Manage Bookings
                            </span>

                            <i class="fa-solid fa-arrow-right"></i>

                        </a>


                        <a href="manage-customers.php" class="quick-action-card">

                            <span class="quick-action-icon">
                                <i class="fa-solid fa-users"></i>
                            </span>

                            <span class="quick-action-text">
                                View Customers
                            </span>

                            <i class="fa-solid fa-arrow-right"></i>

                        </a>

                    </div>

                </section>


                <!-- Recent Bookings -->
                <section class="dashboard-section recent-bookings-section">

                    <div class="section-heading">

                        <div>

                            <h2>
                                <i class="fa-solid fa-calendar-days"></i>
                                Recent Bookings
                            </h2>

                            <p>
                                Latest customer reservations and their
                                current status.
                            </p>

                        </div>

                        <a href="manage-bookings.php" class="text-link">

                            View All Bookings

                            <i class="fa-solid fa-arrow-right"></i>

                        </a>

                    </div>


                    <div class="table-container">

                        <table class="bookings-table">

                            <thead>

                                <tr>

                                    <th>Booking ID</th>

                                    <th>Customer Name</th>

                                    <th>Car</th>

                                    <th>Pickup Date</th>

                                    <th>Return Date</th>

                                    <th>Total Price</th>

                                    <th>Status</th>

                                    <th>Action</th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php if (!empty($recentBookings)): ?>

                                    <?php foreach ($recentBookings as $booking): ?>

                                        <?php
                                        $status = $booking['booking_status'];
                                        $statusClass = bookingStatusClass($status);
                                        ?>

                                        <tr>

                                            <td>
                                                #<?php echo (int) $booking['booking_id']; ?>
                                            </td>

                                            <td>
                                                <?php echo e($booking['full_name']); ?>
                                            </td>

                                            <td>

                                                <?php
                                                echo e(
                                                    $booking['brand'] . " " .
                                                    $booking['model'] . " " .
                                                    $booking['year']
                                                );
                                                ?>

                                            </td>

                                            <td>
                                                <?php echo e(formatDate($booking['pickup_date'])); ?>
                                            </td>

                                            <td>
                                                <?php echo e(formatDate($booking['return_date'])); ?>
                                            </td>

                                            <td>
                                                <?php
                                                echo number_format(
                                                    (float) $booking['total_amount'],
                                                    2
                                                );
                                                ?>
                                                ETB
                                            </td>

                                            <td>

                                                <span class="status-badge status-<?php echo e($statusClass); ?>">
                                                    <?php echo e(ucfirst($status)); ?>
                                                </span>

                                            </td>

                                            <td>

                                                <a
                                                    href="view-booking.php?booking_id=<?php echo (int) $booking['booking_id']; ?>"
                                                    class="booking-action-link"
                                                >

                                                    <?php
                                                    echo $status === 'pending'
                                                        ? 'Review'
                                                        : 'View';
                                                    ?>

                                                </a>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>

                                        <td colspan="8" class="empty-table-message">

                                            <i class="fa-regular fa-calendar-xmark"></i>

                                            <p>No bookings have been recorded yet.</p>

                                        </td>

                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>

            </main>


            <!-- Dashboard Footer -->
            <footer class="dashboard-footer">

                <p>
                    &copy; 2026 TanaCarRental Admin Portal.
                    All rights reserved.
                </p>

                <p>
                    Bahir Dar Fleet Operations
                </p>

            </footer>

        </div>

    </div>
    <script src="../js/admin/dashboard.js"></script>

</body>

</html>

<?php
$conn->close();
?>
