<?php
session_start();
require_once __DIR__ . "/../../config/database.php";
/* ADMIN AUTHENTICATION */
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../public/login.php");
    exit;
}
$userId = (int) $_SESSION["user_id"];
$adminQuery = $conn->prepare("
    SELECT user_id, full_name, email
    FROM users
    WHERE user_id = ?
    AND role = 'admin'
    AND status = 'active'
    LIMIT 1
");
$adminQuery->bind_param("i", $userId);
$adminQuery->execute();
$adminResult = $adminQuery->get_result();
$admin = $adminResult->fetch_assoc();
$adminQuery->close();
if (!$admin) {
    session_destroy();
    header("Location: ../public/login.php");
    exit;
}
/* HELPER FUNCTIONS */
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
function formatDate($date) {
    if (empty($date)) {
        return "N/A";
    }
    return date("M d, Y", strtotime($date));
}
function customerDetailsUrl($customerId, $page = 1) {
    return "customer-details.php?id=" . (int) $customerId . "&page=" . (int) $page;
}
/* CUSTOMER ID VALIDATION */
$customerId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$customerId || $customerId < 1) {
    header("Location: manage-customers.php");
    exit;
}
/* CSRF TOKEN */
if (empty($_SESSION["customer_details_csrf_token"])) {
    $_SESSION["customer_details_csrf_token"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["customer_details_csrf_token"];
/* ACCOUNT STATUS UPDATE */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["account_action"])) {
    $postedToken = $_POST["csrf_token"] ?? "";
    $accountAction = $_POST["account_action"];
    if (!hash_equals($csrfToken, $postedToken)) {
        $_SESSION["customer_details_message"] = [
            "type" => "error",
            "text" => "Invalid request. Please try again."
        ];
    } elseif (!in_array($accountAction, ["activate", "deactivate"], true)) {
        $_SESSION["customer_details_message"] = [
            "type" => "error",
            "text" => "Invalid account action."
        ];
    } else {
        $newStatus = $accountAction === "activate" ? "active" : "blocked";
        $currentStatus = $accountAction === "activate" ? "blocked" : "active";
        $updateQuery = $conn->prepare("
            UPDATE users
            SET status = ?
            WHERE user_id = ?
            AND role = 'customer'
            AND status = ?
        ");
        $updateQuery->bind_param("sis", $newStatus, $customerId, $currentStatus);
        if ($updateQuery->execute() && $updateQuery->affected_rows === 1) {
            $_SESSION["customer_details_message"] = [
                "type" => "success",
                "text" => $accountAction === "activate"
                    ? "Customer account activated successfully."
                    : "Customer account deactivated successfully."
            ];
        } else {
            $_SESSION["customer_details_message"] = [
                "type" => "error",
                "text" => "The customer account could not be updated. Please refresh and try again."
            ];
        }
        $updateQuery->close();
    }
    header("Location: " . customerDetailsUrl($customerId));
    exit;
}
/* FLASH MESSAGE */
$flashMessage = $_SESSION["customer_details_message"] ?? null;
unset($_SESSION["customer_details_message"]);
/* GET CUSTOMER INFORMATION */
$customerQuery = $conn->prepare("
    SELECT
        user_id,
        full_name,
        email,
        phone,
        status,
        created_at
    FROM users
    WHERE user_id = ?
    AND role = 'customer'
    LIMIT 1
");
$customerQuery->bind_param("i", $customerId);
$customerQuery->execute();
$customerResult = $customerQuery->get_result();
$customer = $customerResult->fetch_assoc();
$customerQuery->close();
if (!$customer) {
    header("Location: manage-customers.php");
    exit;
}
$isActive = $customer["status"] === "active";
/* BOOKING STATISTICS */
$statsQuery = $conn->prepare("
    SELECT
        COUNT(*) AS total_bookings,
        COALESCE(SUM(booking_status = 'completed'), 0) AS completed_bookings,
        COALESCE(SUM(booking_status = 'confirmed'), 0) AS confirmed_bookings,
        COALESCE(SUM(booking_status = 'cancelled'), 0) AS cancelled_bookings
    FROM bookings
    WHERE user_id = ?
");
$statsQuery->bind_param("i", $customerId);
$statsQuery->execute();
$statsResult = $statsQuery->get_result();
$stats = $statsResult->fetch_assoc();
$statsQuery->close();
/* BOOKING PAGINATION */
$bookingsPerPage = 7;
$currentPage = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT);
if (!$currentPage || $currentPage < 1) {
    $currentPage = 1;
}
$countQuery = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM bookings
    WHERE user_id = ?
");
$countQuery->bind_param("i", $customerId);
$countQuery->execute();
$countResult = $countQuery->get_result();
$totalBookings = (int) $countResult->fetch_assoc()["total"];
$countQuery->close();
$totalPages = max(1, (int) ceil($totalBookings / $bookingsPerPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $bookingsPerPage;
/* GET CUSTOMER BOOKING HISTORY */
$bookingsQuery = $conn->prepare("
    SELECT
        b.booking_id,
        b.pickup_date,
        b.return_date,
        b.total_amount,
        b.booking_status,
        b.created_at,
        c.brand,
        c.model,
        c.year
    FROM bookings b
    LEFT JOIN cars c ON b.car_id = c.car_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC, b.booking_id DESC
    LIMIT ? OFFSET ?
");
$bookingsQuery->bind_param("iii", $customerId, $bookingsPerPage, $offset);
$bookingsQuery->execute();
$bookingsResult = $bookingsQuery->get_result();
$bookings = [];
while ($booking = $bookingsResult->fetch_assoc()) {
    $bookings[] = $booking;
}
$bookingsQuery->close();
/* PAGINATION DISPLAY VALUES */
$showingFrom = $totalBookings > 0 ? $offset + 1 : 0;
$showingTo = min($offset + $bookingsPerPage, $totalBookings);
$pageTitle = "Customer Details";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details | TanaCarRental Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/admin/dashboard.css">
    <link rel="stylesheet" href="../css/admin/customer-details.css">
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="dashboard-sidebar" id="dashboard-sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="sidebar-brand">
                    <img src="../images/logo/logo (2).png" alt="TanaCarRental Logo">
                </a>
                <button type="button" id="sidebar-close" class="sidebar-close" aria-label="Close sidebar">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="sidebar-portal">
                <span>Admin Portal</span>
            </div>
            <nav class="sidebar-navigation">
                <a href="dashboard.php" class="sidebar-link">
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
                <a href="manage-customers.php" class="sidebar-link active">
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
            <!-- Header -->
            <header class="dashboard-header">
                <button type="button" id="sidebar-toggle" class="sidebar-toggle" aria-label="Open sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="header-page-title">
                    <h2>Customer Details</h2>
                </div>
                <div class="header-right">
                    <div class="profile-dropdown">
                        <button type="button" class="profile-button" id="profile-button">
                            <div class="profile-avatar">
                                <i class="fa-solid fa-user"></i>
                            </div>
                            <span>Administrator</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                        <div class="profile-menu" id="profile-menu" hidden>
                            <div class="profile-menu-info">
                                <strong>Administrator</strong>
                                <span>Fleet Administrator</span>
                            </div>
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
            <!-- Customer Details Main -->
            <main class="dashboard-main customer-details-main">
                <!-- Breadcrumb -->
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="dashboard.php">Dashboard</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="manage-customers.php">Manage Customers</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Customer Details</span>
                </nav>
                <!-- Page Heading -->
                <section class="customer-details-heading">
                    <div class="customer-details-heading-text">
                        <h1>Customer Details</h1>
                        <p>
                            Inspect customer account information, booking history, and account status.
                        </p>
                    </div>
                    <a href="manage-customers.php" class="back-button">
                        <i class="fa-solid fa-arrow-left"></i>
                        Back to Manage Customers
                    </a>
                </section>
                <!-- Feedback Message -->
                <?php if ($flashMessage): ?>
                    <div class="customer-feedback <?= e($flashMessage["type"]) ?>" role="alert">
                        <i class="<?= $flashMessage["type"] === "success"
                            ? "fa-solid fa-circle-check"
                            : "fa-solid fa-circle-exclamation" ?>"></i>
                        <span><?= e($flashMessage["text"]) ?></span>
                        <button type="button" class="feedback-close" aria-label="Close message">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                <?php endif; ?>
                <!-- Customer Profile Card -->
                <section class="customer-profile-card">
                    <div class="customer-profile-main">
                        <div class="customer-avatar">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div class="customer-profile-info">
                            <div class="customer-name-status">
                                <h2><?= e($customer["full_name"]) ?></h2>
                                <span class="customer-status-badge <?= $isActive ? "active" : "inactive" ?>">
                                    <span class="status-dot"></span>
                                    <?= $isActive ? "Active" : "Inactive" ?>
                                </span>
                            </div>
                            <p>
                                Customer ID:
                                <strong>#<?= (int) $customer["user_id"] ?></strong>
                            </p>
                        </div>
                    </div>
                    <div class="customer-profile-action">
                        <?php if ($isActive): ?>
                            <button
                                type="button"
                                class="account-action-button deactivate-button"
                                data-account-action="deactivate"
                                data-customer-name="<?= e($customer["full_name"]) ?>"
                            >
                                <i class="fa-solid fa-user-slash"></i>
                                Deactivate Account
                            </button>
                        <?php else: ?>
                            <button
                                type="button"
                                class="account-action-button activate-button"
                                data-account-action="activate"
                                data-customer-name="<?= e($customer["full_name"]) ?>"
                            >
                                <i class="fa-solid fa-user-check"></i>
                                Activate Account
                            </button>
                        <?php endif; ?>
                    </div>
                </section>
                <!-- Customer Information -->
                <section class="customer-information-card">
                    <div class="details-section-heading">
                        <div>
                            <h2>Personal Information</h2>
                            <p>Customer account information and registration details.</p>
                        </div>
                    </div>
                    <div class="customer-information-grid">
                        <div class="information-item">
                            <span class="information-label">
                                <i class="fa-regular fa-envelope"></i>
                                Email Address
                            </span>
                            <strong><?= e($customer["email"]) ?></strong>
                        </div>
                        <div class="information-item">
                            <span class="information-label">
                                <i class="fa-solid fa-phone"></i>
                                Phone Number
                            </span>
                            <strong><?= e($customer["phone"]) ?></strong>
                        </div>
                        <div class="information-item">
                            <span class="information-label">
                                <i class="fa-regular fa-calendar"></i>
                                Registration Date
                            </span>
                            <strong><?= e(formatDate($customer["created_at"])) ?></strong>
                        </div>
                    </div>
                </section>
                <!-- Booking Statistics -->
                <section class="customer-booking-stats">
                    <article class="customer-stat-card">
                        <div class="customer-stat-icon total-bookings-icon">
                            <i class="fa-solid fa-calendar-days"></i>
                        </div>
                        <div class="customer-stat-info">
                            <p>Total Bookings</p>
                            <h3><?= (int) $stats["total_bookings"] ?></h3>
                            <span>All reservations made</span>
                        </div>
                    </article>
                    <article class="customer-stat-card">
                        <div class="customer-stat-icon completed-bookings-icon">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                        <div class="customer-stat-info">
                            <p>Completed Bookings</p>
                            <h3><?= (int) $stats["completed_bookings"] ?></h3>
                            <span>Successfully completed rentals</span>
                        </div>
                    </article>
                    <article class="customer-stat-card">
                        <div class="customer-stat-icon confirmed-bookings-icon">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <div class="customer-stat-info">
                            <p>Confirmed Bookings</p>
                            <h3><?= (int) $stats["confirmed_bookings"] ?></h3>
                            <span>Approved upcoming trips</span>
                        </div>
                    </article>
                    <article class="customer-stat-card">
                        <div class="customer-stat-icon cancelled-bookings-icon">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </div>
                        <div class="customer-stat-info">
                            <p>Cancelled Bookings</p>
                            <h3><?= (int) $stats["cancelled_bookings"] ?></h3>
                            <span>Cancelled reservations</span>
                        </div>
                    </article>
                </section>
                <!-- Booking History -->
                <section class="customer-booking-history">
                    <div class="details-section-heading">
                        <div>
                            <h2>Booking History</h2>
                            <p>
                                Previous and current reservations placed by
                                <?= e($customer["full_name"]) ?>.
                            </p>
                        </div>
                    </div>
                    <div class="customer-bookings-table-container">
                        <table class="customer-bookings-table">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Vehicle</th>
                                    <th>Pickup Date</th>
                                    <th>Return Date</th>
                                    <th>Total Price (ETB)</th>
                                    <th>Booking Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($bookings)): ?>
                                    <?php foreach ($bookings as $booking): ?>
                                        <?php
                                        $vehicleName = trim(
                                            ($booking["brand"] ?? "") . " " .
                                            ($booking["model"] ?? "")
                                        );
                                        if ($vehicleName === "") {
                                            $vehicleName = "Vehicle unavailable";
                                        }
                                        $bookingStatus = strtolower($booking["booking_status"]);
                                        ?>
                                        <tr>
                                            <td>
                                                <strong class="booking-reference">
                                                    TCR-<?= str_pad((int) $booking["booking_id"], 5, "0", STR_PAD_LEFT) ?>
                                                </strong>
                                            </td>
                                            <td>
                                                <div class="booking-vehicle">
                                                    <strong><?= e($vehicleName) ?></strong>
                                                    <?php if (!empty($booking["year"])): ?>
                                                        <span><?= e($booking["year"]) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?= e(formatDate($booking["pickup_date"])) ?>
                                            </td>
                                            <td>
                                                <?= e(formatDate($booking["return_date"])) ?>
                                            </td>
                                            <td>
                                                <strong>
                                                    <?= number_format((float) $booking["total_amount"], 2) ?>
                                                </strong>
                                            </td>
                                            <td>
                                                <span class="booking-status-badge <?= e($bookingStatus) ?>">
                                                    <?= e(ucfirst($bookingStatus)) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a
                                                    href="view-booking.php?id=<?= (int) $booking["booking_id"] ?>"
                                                    class="booking-view-action"
                                                    aria-label="View booking details"
                                                >
                                                    <i class="fa-regular fa-eye"></i>
                                                    View Details
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="customer-bookings-empty">
                                                <div class="empty-icon">
                                                    <i class="fa-regular fa-calendar-xmark"></i>
                                                </div>
                                                <h3>No Booking History</h3>
                                                <p>
                                                    This customer has not made any bookings yet.
                                                </p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <!-- Table Footer -->
                    <div class="customer-bookings-table-footer">
                        <p class="booking-results-count">
                            Showing
                            <strong><?= $showingFrom ?></strong>
                            –
                            <strong><?= $showingTo ?></strong>
                            of
                            <strong><?= $totalBookings ?></strong>
                            bookings
                        </p>
                        <?php if ($totalPages > 1): ?>
                            <nav class="booking-pagination" aria-label="Booking pagination">
                                <?php if ($currentPage > 1): ?>
                                    <a
                                        href="<?= e(customerDetailsUrl($customerId, $currentPage - 1)) ?>"
                                        class="pagination-button previous-button"
                                    >
                                        <i class="fa-solid fa-chevron-left"></i>
                                        Previous
                                    </a>
                                <?php else: ?>
                                    <span class="pagination-button previous-button disabled">
                                        <i class="fa-solid fa-chevron-left"></i>
                                        Previous
                                    </span>
                                <?php endif; ?>
                                <span class="pagination-page-number">
                                    Page <?= $currentPage ?> of <?= $totalPages ?>
                                </span>
                                <?php if ($currentPage < $totalPages): ?>
                                    <a
                                        href="<?= e(customerDetailsUrl($customerId, $currentPage + 1)) ?>"
                                        class="pagination-button next-button"
                                    >
                                        Next
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="pagination-button next-button disabled">
                                        Next
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </span>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    </div>
                </section>
            </main>
            <!-- Footer -->
            <footer class="dashboard-footer">
                <p>
                    &copy; 2026 TanaCarRental Admin Portal. All rights reserved.
                </p>
                <span>Bahir Dar Fleet Operations</span>
            </footer>
        </div>
    </div>
    <!-- Account Status Confirmation Modal -->
    <div class="account-confirmation-overlay" id="account-confirmation-modal" hidden>
        <div
            class="account-confirmation-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirmation-title"
            aria-describedby="confirmation-message"
        >
            <button
                type="button"
                class="confirmation-close"
                id="confirmation-close"
                aria-label="Close confirmation"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="confirmation-icon" id="confirmation-icon">
                <i class="fa-solid fa-user-slash"></i>
            </div>
            <h2 id="confirmation-title">Deactivate Customer Account</h2>
            <p id="confirmation-message">
                Are you sure you want to deactivate this customer's account?
                They will not be able to place new bookings until reactivated.
            </p>
            <div class="confirmation-actions">
                <button
                    type="button"
                    class="confirmation-cancel-button"
                    id="confirmation-cancel"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    form="account-status-form"
                    class="confirmation-submit-button deactivate-confirm-button"
                    id="confirmation-submit"
                >
                    Deactivate
                </button>
            </div>
        </div>
    </div>
    <!-- Account Status Form -->
    <form
        method="POST"
        action="<?= e(customerDetailsUrl($customerId)) ?>"
        id="account-status-form"
        hidden
    >
        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($csrfToken) ?>"
        >
        <input
            type="hidden"
            name="account_action"
            id="account-action-input"
            value=""
        >
    </form>
    <script src="../js/admin/dashboard.js"></script>
    <script src="../js/admin/customer-details.js"></script>
</body>
</html>
