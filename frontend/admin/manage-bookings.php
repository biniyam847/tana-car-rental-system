
<?php
session_start();
require_once __DIR__ . "/../../config/database.php";

/* =====================================
   ADMIN AUTHENTICATION
===================================== */

if (!isset($_SESSION["user_id"])) {
    header("Location: ../public/login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "admin") {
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

if (!$adminQuery) {
    error_log($conn->error);
    exit("Unable to verify administrator account.");
}

$adminQuery->bind_param("i", $userId);
$adminQuery->execute();

$adminResult = $adminQuery->get_result();
$admin = $adminResult->fetch_assoc();

$adminQuery->close();

if (!$admin) {
    $_SESSION = [];
    session_destroy();

    header("Location: ../public/login.php");
    exit;
}

$adminName = $admin["full_name"];

/* =====================================
   HELPER FUNCTIONS
===================================== */

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function bindDynamicParams($statement, $types, &$params)
{
    if ($types === "") {
        return;
    }

    $bindValues = [$types];

    foreach ($params as &$value) {
        $bindValues[] = &$value;
    }

    call_user_func_array(
        [$statement, "bind_param"],
        $bindValues
    );
}

function paginationUrl($page, $params)
{
    $params["page"] = $page;

    return "?" . http_build_query($params);
}

/* =====================================
   BOOKING STATISTICS
===================================== */

$statsQuery = "
    SELECT
        COUNT(*) AS total_bookings,

        COALESCE(SUM(
            booking_status = 'pending'
        ), 0) AS pending_bookings,

        COALESCE(SUM(
            booking_status = 'confirmed'
        ), 0) AS confirmed_bookings,

        COALESCE(SUM(
            booking_status = 'completed'
        ), 0) AS completed_bookings,

        COALESCE(SUM(
            booking_status = 'cancelled'
        ), 0) AS cancelled_bookings

    FROM bookings
";

$statsResult = $conn->query($statsQuery);

if (!$statsResult) {
    error_log($conn->error);
    exit("Unable to retrieve booking statistics.");
}

$bookingStats = $statsResult->fetch_assoc();

/* =====================================
   GET CARS FOR FILTER DROPDOWN
===================================== */

$carsQuery = "
    SELECT car_id, brand, model
    FROM cars
    ORDER BY brand ASC, model ASC
";

$carsResult = $conn->query($carsQuery);

if (!$carsResult) {
    error_log($conn->error);
    exit("Unable to retrieve vehicles.");
}

$availableCars = $carsResult->fetch_all(MYSQLI_ASSOC);

/* =====================================
   SEARCH AND FILTER INPUTS
===================================== */

$search = trim($_GET["search"] ?? "");

$carId = filter_var(
    $_GET["car"] ?? "",
    FILTER_VALIDATE_INT
);

$carId = ($carId !== false && $carId > 0)
    ? $carId
    : 0;

$status = $_GET["status"] ?? "";

$allowedStatuses = [
    "pending",
    "confirmed",
    "completed",
    "cancelled",
    "rejected"
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = "";
}

/* Validate pickup date */

$pickupDate = trim($_GET["pickup_date"] ?? "");

if ($pickupDate !== "") {
    $dateObject = DateTime::createFromFormat(
        "!Y-m-d",
        $pickupDate
    );

    if (
        !$dateObject ||
        $dateObject->format("Y-m-d") !== $pickupDate
    ) {
        $pickupDate = "";
    }
}

/* =====================================
   BUILD DYNAMIC SQL CONDITIONS
===================================== */

$conditions = [];
$params = [];
$types = "";

if ($search !== "") {
    $conditions[] = "
        (
            CAST(b.booking_id AS CHAR) LIKE ?
            OR u.full_name LIKE ?
        )
    ";

    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;

    $types .= "ss";
}

if ($carId > 0) {
    $conditions[] = "b.car_id = ?";

    $params[] = $carId;
    $types .= "i";
}

if ($status !== "") {
    $conditions[] = "b.booking_status = ?";

    $params[] = $status;
    $types .= "s";
}

if ($pickupDate !== "") {
    $conditions[] = "b.pickup_date = ?";

    $params[] = $pickupDate;
    $types .= "s";
}

$whereClause = $conditions
    ? "WHERE " . implode(" AND ", $conditions)
    : "";

/* =====================================
   COUNT MATCHING BOOKINGS
===================================== */

$countQuery = "
    SELECT COUNT(*) AS total

    FROM bookings b

    INNER JOIN users u
        ON b.user_id = u.user_id

    INNER JOIN cars c
        ON b.car_id = c.car_id

    $whereClause
";

$countStatement = $conn->prepare($countQuery);

if (!$countStatement) {
    error_log($conn->error);
    exit("Unable to prepare booking count.");
}

bindDynamicParams(
    $countStatement,
    $types,
    $params
);

$countStatement->execute();

$countResult = $countStatement->get_result();

$totalMatchingBookings = (int) $countResult->fetch_assoc()["total"];

$countStatement->close();

/* =====================================
   PAGINATION
===================================== */

$bookingsPerPage = 7;

$currentPage = max(
    1,
    (int) ($_GET["page"] ?? 1)
);

$totalPages = max(
    1,
    (int) ceil($totalMatchingBookings / $bookingsPerPage)
);

$currentPage = min($currentPage, $totalPages);

$offset = ($currentPage - 1) * $bookingsPerPage;

/* =====================================
   RETRIEVE BOOKING RECORDS
===================================== */

$bookingsQuery = "
    SELECT
        b.booking_id,
        b.user_id,
        b.car_id,
        b.pickup_date,
        b.return_date,
        b.rental_days,
        b.daily_rate,
        b.location_fee,
        b.total_amount,
        b.booking_status,
        b.created_at,

        u.full_name AS customer_name,

        c.brand,
        c.model,
        c.year

    FROM bookings b

    INNER JOIN users u
        ON b.user_id = u.user_id

    INNER JOIN cars c
        ON b.car_id = c.car_id

    $whereClause

    ORDER BY b.booking_id DESC

    LIMIT ? OFFSET ?
";

$bookingsStatement = $conn->prepare($bookingsQuery);

if (!$bookingsStatement) {
    error_log($conn->error);
    exit("Unable to prepare booking records.");
}

$bookingParams = $params;
$bookingTypes = $types . "ii";

$bookingParams[] = $bookingsPerPage;
$bookingParams[] = $offset;

bindDynamicParams(
    $bookingsStatement,
    $bookingTypes,
    $bookingParams
);

$bookingsStatement->execute();

$bookingsResult = $bookingsStatement->get_result();

$bookings = $bookingsResult->fetch_all(MYSQLI_ASSOC);

$bookingsStatement->close();

/* =====================================
   PAGINATION INFORMATION
===================================== */

$firstItem = $totalMatchingBookings > 0
    ? $offset + 1
    : 0;

$lastItem = min(
    $offset + $bookingsPerPage,
    $totalMatchingBookings
);

/* Preserve filters when changing pages */

$paginationParams = [];

if ($search !== "") {
    $paginationParams["search"] = $search;
}

if ($carId > 0) {
    $paginationParams["car"] = $carId;
}

if ($status !== "") {
    $paginationParams["status"] = $status;
}

if ($pickupDate !== "") {
    $paginationParams["pickup_date"] = $pickupDate;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Manage Bookings | TanaCarRental</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >

    <link
        rel="stylesheet"
        href="../css/admin/dashboard.css"
    >

    <link
        rel="stylesheet"
        href="../css/admin/manage-bookings.css"
    >
</head>

<body>

<div class="dashboard-layout">

    <!-- SIDEBAR -->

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

            <a href="dashboard.php" class="sidebar-link">
                <i class="fa-solid fa-house"></i>
                <span>Dashboard</span>
            </a>

            <a href="manage-cars.php" class="sidebar-link">
                <i class="fa-solid fa-car"></i>
                <span>Manage Cars</span>
            </a>

            <a
                href="manage-bookings.php"
                class="sidebar-link active"
            >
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

    <div
        class="sidebar-overlay"
        id="sidebar-overlay"
        hidden
    ></div>

    <!-- DASHBOARD CONTENT -->

    <div class="dashboard-content">

        <!-- HEADER -->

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
                    Manage Bookings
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
                            <?= e($adminName) ?>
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

        <!-- MAIN CONTENT -->

        <main class="dashboard-main manage-bookings-main">

            <!-- PAGE INTRODUCTION -->

            <section class="welcome-section">

                <div class="welcome-content">

                    <h1>Manage Bookings</h1>

                    <p>
                        View, review, and manage all customer reservations.
                    </p>

                </div>

            </section>

            <!-- BOOKING STATISTICS -->

            <section class="statistics-grid">

                <article class="stat-card">

                    <div class="stat-icon cars-icon">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>

                    <div class="stat-information">

                        <h3>Total Bookings</h3>

                        <p>
                            <?= number_format((int) $bookingStats["total_bookings"]) ?>
                        </p>

                        <span>All reservations recorded</span>

                    </div>

                </article>

                <article class="stat-card">

                    <div class="stat-icon pending-icon">
                        <i class="fa-solid fa-clock"></i>
                    </div>

                    <div class="stat-information">

                        <h3>Pending Bookings</h3>

                        <p>
                            <?= number_format((int) $bookingStats["pending_bookings"]) ?>
                        </p>

                        <span>Awaiting admin review</span>

                    </div>

                </article>

                <article class="stat-card">

                    <div class="stat-icon customers-icon">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>

                    <div class="stat-information">

                        <h3>Confirmed Bookings</h3>

                        <p>
                            <?= number_format((int) $bookingStats["confirmed_bookings"]) ?>
                        </p>

                        <span>Approved and upcoming trips</span>

                    </div>

                </article>

                <article class="stat-card">

                    <div class="stat-icon bookings-icon">
                        <i class="fa-solid fa-flag-checkered"></i>
                    </div>

                    <div class="stat-information">

                        <h3>Completed Bookings</h3>

                        <p>
                            <?= number_format((int) $bookingStats["completed_bookings"]) ?>
                        </p>

                        <span>Successfully returned</span>

                    </div>

                </article>

                <article class="stat-card">

                    <div class="stat-icon cancelled-icon">
                        <i class="fa-solid fa-ban"></i>
                    </div>

                    <div class="stat-information">

                        <h3>Cancelled Bookings</h3>

                        <p>
                            <?= number_format((int) $bookingStats["cancelled_bookings"]) ?>
                        </p>

                        <span>Cancelled reservations</span>

                    </div>

                </article>

            </section>

            <!-- SEARCH AND FILTERS -->

            <section class="booking-filters-section">

                <form
                    method="GET"
                    action="manage-bookings.php"
                    class="booking-filters-form"
                >

                    <!-- SEARCH -->

                    <div class="filter-search">

                        <label for="booking-search">
                            Search by Booking ID or Customer Name
                        </label>

                        <div class="search-input-wrapper">

                            <i class="fa-solid fa-magnifying-glass"></i>

                            <input
                                type="search"
                                id="booking-search"
                                name="search"
                                value="<?= e($search) ?>"
                                placeholder="Enter booking ID or customer name..."
                            >

                        </div>

                    </div>

                    <!-- CAR FILTER -->

                    <div class="filter-field">

                        <label for="car-filter">
                            Filter by car
                        </label>

                        <select
                            name="car"
                            id="car-filter"
                        >

                            <option value="">
                                All Cars
                            </option>

                            <?php foreach ($availableCars as $car): ?>

                                <option
                                    value="<?= (int) $car["car_id"] ?>"
                                    <?= $carId === (int) $car["car_id"] ? "selected" : "" ?>
                                >
                                    <?= e($car["brand"] . " " . $car["model"]) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- STATUS FILTER -->

                    <div class="filter-field">

                        <label for="status-filter">
                            Filter by booking status
                        </label>

                        <select
                            name="status"
                            id="status-filter"
                        >

                            <option value="">
                                All Status
                            </option>

                            <option
                                value="pending"
                                <?= $status === "pending" ? "selected" : "" ?>
                            >
                                Pending
                            </option>

                            <option
                                value="confirmed"
                                <?= $status === "confirmed" ? "selected" : "" ?>
                            >
                                Confirmed
                            </option>

                            <option
                                value="completed"
                                <?= $status === "completed" ? "selected" : "" ?>
                            >
                                Completed
                            </option>

                            <option
                                value="cancelled"
                                <?= $status === "cancelled" ? "selected" : "" ?>
                            >
                                Cancelled
                            </option>

                            <option
                                value="rejected"
                                <?= $status === "rejected" ? "selected" : "" ?>
                            >
                                Rejected
                            </option>

                        </select>

                    </div>

                    <!-- PICKUP DATE FILTER -->

                    <div class="filter-field">

                        <label for="pickup-date-filter">
                            Filter by pickup date
                        </label>

                        <input
                            type="date"
                            name="pickup_date"
                            id="pickup-date-filter"
                            value="<?= e($pickupDate) ?>"
                        >

                    </div>

                    <!-- FILTER ACTIONS -->

                    <div class="filter-actions">

                        <button
                            type="submit"
                            class="apply-filter-button"
                        >

                            <i class="fa-solid fa-filter"></i>
                            Apply Filters

                        </button>

                        <a
                            href="manage-bookings.php"
                            class="clear-filter-button"
                        >
                            Clear Filters
                        </a>

                    </div>

                </form>

            </section>

            <!-- RESERVATION DIRECTORY -->

            <section class="dashboard-section bookings-section">

                <div class="section-heading">

                    <div>

                        <h2>Reservation Directory</h2>

                        <p>
                            View and manage all customer reservations in the TanaCarRental system.
                        </p>

                    </div>

                    <span class="booking-total">

                        <strong>
                            <?= number_format($totalMatchingBookings) ?>
                        </strong>

                        bookings found

                    </span>

                </div>

                <div class="bookings-table-card">

                    <div class="table-container">

                        <table class="bookings-table">

                            <thead>

                                <tr>

                                    <th>Booking ID</th>
                                    <th>Customer Name</th>
                                    <th>Car</th>
                                    <th>Pickup Date</th>
                                    <th>Return Date</th>
                                    <th>Total (ETB)</th>
                                    <th>Status</th>
                                    <th>Actions</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php if (!empty($bookings)): ?>

                                    <?php foreach ($bookings as $booking): ?>

                                        <?php
                                        $bookingStatus = strtolower(
                                            $booking["booking_status"]
                                        );

                                        $statusClass = in_array(
                                            $bookingStatus,
                                            [
                                                "pending",
                                                "confirmed",
                                                "completed",
                                                "cancelled",
                                                "rejected"
                                            ],
                                            true
                                        )
                                            ? "status-" . $bookingStatus
                                            : "";
                                        ?>

                                        <tr>

                                            <!-- BOOKING ID -->

                                            <td>

                                                <strong class="booking-id">
                                                    #<?= (int) $booking["booking_id"] ?>
                                                </strong>

                                            </td>

                                            <!-- CUSTOMER -->

                                            <td>

                                                <strong class="booking-customer-name">
                                                    <?= e($booking["customer_name"]) ?>
                                                </strong>

                                            </td>

                                            <!-- CAR -->

                                            <td>

                                                <div class="booking-car-name">

                                                    <strong>
                                                        <?= e($booking["brand"] . " " . $booking["model"]) ?>
                                                    </strong>

                                                    <span>
                                                        <?= e($booking["year"]) ?>
                                                    </span>

                                                </div>

                                            </td>

                                            <!-- PICKUP DATE -->

                                            <td>
                                                <?= e(date(
                                                    "M d, Y",
                                                    strtotime($booking["pickup_date"])
                                                )) ?>
                                            </td>

                                            <!-- RETURN DATE -->

                                            <td>
                                                <?= e(date(
                                                    "M d, Y",
                                                    strtotime($booking["return_date"])
                                                )) ?>
                                            </td>

                                            <!-- TOTAL AMOUNT -->

                                            <td>

                                                <strong class="booking-total-amount">
                                                    <?= number_format(
                                                        (float) $booking["total_amount"],
                                                        2
                                                    ) ?>
                                                </strong>

                                            </td>

                                            <!-- STATUS -->

                                            <td>

                                                <span class="status-badge <?= e($statusClass) ?>">

                                                    <?= e(ucfirst($bookingStatus)) ?>

                                                </span>

                                            </td>

                                            <!-- ACTIONS -->

                                            <td>

                                                <details class="booking-actions-dropdown">

                                                    <summary
                                                        class="booking-actions-toggle"
                                                        title="Booking actions"
                                                    >

                                                        <i class="fa-solid fa-ellipsis-vertical"></i>

                                                    </summary>

                                                    <div class="booking-actions-menu">

                                                        <a
                                                            href="view-booking.php?id=<?= (int) $booking["booking_id"] ?>"
                                                            class="booking-menu-item"
                                                        >

                                                            <i class="fa-regular fa-eye"></i>

                                                            <span>
                                                                View Details
                                                            </span>

                                                        </a>

                                                    </div>

                                                </details>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>

                                        <td colspan="8">

                                            <div class="empty-bookings-message">

                                                <i class="fa-solid fa-calendar-xmark"></i>

                                                <h3>
                                                    No bookings match your filters
                                                </h3>

                                                <p>
                                                    Try adjusting your search query, vehicle selection, booking status, or pickup date to view more reservations.
                                                </p>

                                                <a
                                                    href="manage-bookings.php"
                                                    class="clear-filter-button"
                                                >
                                                    Clear Filters
                                                </a>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- PAGINATION -->

                    <?php if ($totalMatchingBookings > 0): ?>

                        <div class="bookings-pagination">

                            <p>

                                Showing <?= $firstItem ?>–<?= $lastItem ?>

                                of <?= number_format($totalMatchingBookings) ?>

                                bookings

                            </p>

                            <div class="pagination-controls">

                                <?php if ($currentPage > 1): ?>

                                    <a
                                        href="<?= e(paginationUrl(
                                            $currentPage - 1,
                                            $paginationParams
                                        )) ?>"
                                        class="pagination-link"
                                    >

                                        <i class="fa-solid fa-chevron-left"></i>
                                        Previous

                                    </a>

                                <?php else: ?>

                                    <span class="pagination-link disabled">

                                        <i class="fa-solid fa-chevron-left"></i>
                                        Previous

                                    </span>

                                <?php endif; ?>

                                <?php for (
                                    $page = 1;
                                    $page <= $totalPages;
                                    $page++
                                ): ?>

                                    <a
                                        href="<?= e(paginationUrl(
                                            $page,
                                            $paginationParams
                                        )) ?>"
                                        class="pagination-number <?= $page === $currentPage ? "active" : "" ?>"
                                    >

                                        <?= $page ?>

                                    </a>

                                <?php endfor; ?>

                                <?php if ($currentPage < $totalPages): ?>

                                    <a
                                        href="<?= e(paginationUrl(
                                            $currentPage + 1,
                                            $paginationParams
                                        )) ?>"
                                        class="pagination-link"
                                    >

                                        Next
                                        <i class="fa-solid fa-chevron-right"></i>

                                    </a>

                                <?php else: ?>

                                    <span class="pagination-link disabled">

                                        Next
                                        <i class="fa-solid fa-chevron-right"></i>

                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endif; ?>

                </div>

            </section>

        </main>

        <!-- FOOTER -->

        <footer class="dashboard-footer">

            <p>
                &copy; 2026 TanaCarRental Admin Portal. All rights reserved.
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
