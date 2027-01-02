
<?php
session_start();
require_once __DIR__ . "/../../config/database.php";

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

if (!$adminQuery) {
    error_log($conn->error);
    exit("Unable to verify administrator account.");
}

$adminQuery->bind_param("i", $userId);
$adminQuery->execute();
$admin = $adminQuery->get_result()->fetch_assoc();
$adminQuery->close();

if (!$admin) {
    $_SESSION = [];
    session_destroy();
    header("Location: ../public/login.php");
    exit;
}

$adminName = $admin["full_name"];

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

    call_user_func_array([$statement, "bind_param"], $bindValues);
}

// Vehicle statistics
$statsQuery = "
    SELECT
        COUNT(*) AS total_cars,
        COALESCE(SUM(availability_status = 'available'), 0) AS available_cars,
        COALESCE(SUM(availability_status = 'rented'), 0) AS rented_cars,
        COALESCE(SUM(availability_status = 'maintenance'), 0) AS maintenance_cars
    FROM cars
";

$statsResult = $conn->query($statsQuery);

if (!$statsResult) {
    error_log($conn->error);
    exit("Unable to retrieve vehicle statistics.");
}

$carStats = $statsResult->fetch_assoc();

// Categories
$categoryQuery = "
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name ASC
";

$categoryResult = $conn->query($categoryQuery);

if (!$categoryResult) {
    error_log($conn->error);
    exit("Unable to retrieve car categories.");
}

$categories = $categoryResult->fetch_all(MYSQLI_ASSOC);

// Filters
$search = trim($_GET["search"] ?? "");

$categoryId = filter_var(
    $_GET["category"] ?? "",
    FILTER_VALIDATE_INT
);

$categoryId = $categoryId !== false ? $categoryId : 0;

$transmission = $_GET["transmission"] ?? "";
$status = $_GET["status"] ?? "";

$allowedTransmissions = ["Automatic", "Manual"];
$allowedStatuses = ["available", "rented", "maintenance"];

if (!in_array($transmission, $allowedTransmissions, true)) {
    $transmission = "";
}

if (!in_array($status, $allowedStatuses, true)) {
    $status = "";
}

// Build dynamic SQL conditions
$conditions = [];
$params = [];
$types = "";

if ($search !== "") {
    $conditions[] = "
        (
            c.brand LIKE ?
            OR c.model LIKE ?
            OR c.plate_number LIKE ?
        )
    ";

    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;

    $types .= "sss";
}

if ($categoryId > 0) {
    $conditions[] = "c.category_id = ?";
    $params[] = $categoryId;
    $types .= "i";
}

if ($transmission !== "") {
    $conditions[] = "c.transmission = ?";
    $params[] = $transmission;
    $types .= "s";
}

if ($status !== "") {
    $conditions[] = "c.availability_status = ?";
    $params[] = $status;
    $types .= "s";
}

$whereClause = $conditions
    ? "WHERE " . implode(" AND ", $conditions)
    : "";

// Count matching vehicles
$countQuery = "
    SELECT COUNT(*) AS total
    FROM cars c
    $whereClause
";

$countStatement = $conn->prepare($countQuery);

if (!$countStatement) {
    error_log($conn->error);
    exit("Unable to prepare vehicle count.");
}

bindDynamicParams($countStatement, $types, $params);
$countStatement->execute();

$totalMatchingCars = (int) $countStatement
    ->get_result()
    ->fetch_assoc()["total"];

$countStatement->close();

// Pagination
$carsPerPage = 7;
$currentPage = max(1, (int) ($_GET["page"] ?? 1));

$totalPages = max(
    1,
    (int) ceil($totalMatchingCars / $carsPerPage)
);

$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $carsPerPage;

// Retrieve vehicles
$carsQuery = "
    SELECT
        c.car_id,
        c.brand,
        c.model,
        c.year,
        c.plate_number,
        c.transmission,
        c.price_per_day,
        c.image,
        c.availability_status,
        cat.category_name
    FROM cars c
    LEFT JOIN categories cat
        ON c.category_id = cat.category_id
    $whereClause
    ORDER BY c.car_id DESC
    LIMIT ? OFFSET ?
";

$carsStatement = $conn->prepare($carsQuery);

if (!$carsStatement) {
    error_log($conn->error);
    exit("Unable to prepare vehicle records.");
}

$carParams = $params;
$carTypes = $types . "ii";

$carParams[] = $carsPerPage;
$carParams[] = $offset;

bindDynamicParams($carsStatement, $carTypes, $carParams);
$carsStatement->execute();

$cars = $carsStatement
    ->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$carsStatement->close();

$firstItem = $totalMatchingCars > 0 ? $offset + 1 : 0;
$lastItem = min($offset + $carsPerPage, $totalMatchingCars);

$paginationParams = [];

if ($search !== "") {
    $paginationParams["search"] = $search;
}

if ($categoryId > 0) {
    $paginationParams["category"] = $categoryId;
}

if ($transmission !== "") {
    $paginationParams["transmission"] = $transmission;
}

if ($status !== "") {
    $paginationParams["status"] = $status;
}

function paginationUrl($page, $params)
{
    $params["page"] = $page;
    return "?" . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Cars | TanaCarRental</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../css/admin/dashboard.css">
    <link rel="stylesheet" href="../css/admin/manage-cars.css">
</head>

<body>

<div class="dashboard-layout">

    <!-- Sidebar -->
    <aside class="dashboard-sidebar" id="dashboard-sidebar">

        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-brand">
                <img src="../images/logo/logo (2).png" alt="TanaCarRental Logo">
            </a>

            <button type="button" id="sidebar-close" class="sidebar-close">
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

            <a href="manage-cars.php" class="sidebar-link active">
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
            <a href="../public/logout.php" class="sidebar-link logout-link">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>

    </aside>

    <div class="sidebar-overlay" id="sidebar-overlay" hidden></div>

    <!-- Dashboard Content -->
    <div class="dashboard-content">

        <!-- Header -->
        <header class="dashboard-header">

            <div class="header-left">

                <button type="button" id="sidebar-toggle" class="sidebar-toggle">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <h2 class="header-page-title">Manage Cars</h2>

            </div>

            <div class="header-right">

                <div class="admin-header-info">
                    <span class="admin-header-role">Administrator</span>
                </div>

                <div class="profile-dropdown">

                    <button type="button" class="profile-button" id="profile-button">

                        <span class="profile-avatar">
                            <i class="fa-solid fa-user"></i>
                        </span>

                        <span class="profile-name">
                            <?= e($adminName) ?>
                        </span>

                        <i class="fa-solid fa-chevron-down profile-chevron"></i>

                    </button>

                    <div class="profile-menu" id="profile-menu" hidden>

                        <a href="profile.php">
                            <i class="fa-regular fa-user"></i>
                            My Profile
                        </a>

                        <a href="../public/logout.php" class="profile-logout">
                            <i class="fa-solid fa-right-from-bracket"></i>
                            Logout
                        </a>

                    </div>

                </div>

            </div>

        </header>

        <!-- Main -->
        <main class="dashboard-main manage-cars-main">

            <!-- Welcome -->
            <section class="welcome-section">

                <div class="welcome-content">
                    <h1>Manage Cars</h1>

                    <p>
                        Manage your vehicle fleet, update car information,
                        and monitor availability.
                    </p>
                </div>

                <a href="add-car.php" class="add-car-button">
                    <i class="fa-solid fa-plus"></i>
                    Add New Car
                </a>

            </section>

            <!-- Statistics -->
            <section class="statistics-grid">

                <article class="stat-card">

                    <div class="stat-icon cars-icon">
                        <i class="fa-solid fa-car"></i>
                    </div>

                    <div class="stat-information">
                        <h3>Total Cars</h3>
                        <p><?= number_format((int) $carStats["total_cars"]) ?></p>
                        <span>Vehicles in your fleet</span>
                    </div>

                </article>

                <article class="stat-card">

                    <div class="stat-icon customers-icon">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>

                    <div class="stat-information">
                        <h3>Available Cars</h3>
                        <p><?= number_format((int) $carStats["available_cars"]) ?></p>
                        <span>Ready for booking</span>
                    </div>

                </article>

                <article class="stat-card">

                    <div class="stat-icon bookings-icon">
                        <i class="fa-solid fa-key"></i>
                    </div>

                    <div class="stat-information">
                        <h3>Rented Cars</h3>
                        <p><?= number_format((int) $carStats["rented_cars"]) ?></p>
                        <span>Currently on active trips</span>
                    </div>

                </article>

                <article class="stat-card">

                    <div class="stat-icon pending-icon">
                        <i class="fa-solid fa-screwdriver-wrench"></i>
                    </div>

                    <div class="stat-information">
                        <h3>Maintenance Cars</h3>
                        <p><?= number_format((int) $carStats["maintenance_cars"]) ?></p>
                        <span>Scheduled service and inspection</span>
                    </div>

                </article>

            </section>

            <!-- Filters -->
            <section class="car-filters-section">

                <form method="GET" action="manage-cars.php" class="car-filters-form">

                    <div class="filter-search">

                        <label for="car-search">
                            Search by car name, model or plate number
                        </label>

                        <div class="search-input-wrapper">

                            <i class="fa-solid fa-magnifying-glass"></i>

                            <input
                                type="search"
                                id="car-search"
                                name="search"
                                value="<?= e($search) ?>"
                                placeholder="Search cars or registration plate..."
                            >

                        </div>

                    </div>

                    <div class="filter-field">

                        <label for="category-filter">Filter by category</label>

                        <select name="category" id="category-filter">

                            <option value="">All Categories</option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int) $category["category_id"] ?>"
                                    <?= $categoryId === (int) $category["category_id"] ? "selected" : "" ?>
                                >
                                    <?= e($category["category_name"]) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="filter-field">

                        <label for="transmission-filter">Filter by transmission</label>

                        <select name="transmission" id="transmission-filter">

                            <option value="">All Transmissions</option>

                            <option value="Automatic" <?= $transmission === "Automatic" ? "selected" : "" ?>>
                                Automatic
                            </option>

                            <option value="Manual" <?= $transmission === "Manual" ? "selected" : "" ?>>
                                Manual
                            </option>

                        </select>

                    </div>

                    <div class="filter-field">

                        <label for="status-filter">Filter by status</label>

                        <select name="status" id="status-filter">

                            <option value="">All Statuses</option>

                            <option value="available" <?= $status === "available" ? "selected" : "" ?>>
                                Available
                            </option>

                            <option value="rented" <?= $status === "rented" ? "selected" : "" ?>>
                                Rented
                            </option>

                            <option value="maintenance" <?= $status === "maintenance" ? "selected" : "" ?>>
                                Maintenance
                            </option>

                        </select>

                    </div>

                    <div class="filter-actions">

                        <button type="submit" class="apply-filter-button">
                            <i class="fa-solid fa-filter"></i>
                            Apply Filters
                        </button>

                        <a href="manage-cars.php" class="clear-filter-button">
                            Clear Filters
                        </a>

                    </div>

                </form>

            </section>

            <!-- Vehicle Fleet -->
            <section class="dashboard-section fleet-section">

                <div class="section-heading">

                    <div>
                        <h2>Vehicle Fleet Directory</h2>

                        <p>
                            Manage and monitor all vehicles in the TanaCarRental fleet.
                        </p>
                    </div>

                    <span class="fleet-total">
                        <strong><?= number_format($totalMatchingCars) ?></strong>
                        vehicles found
                    </span>

                </div>

                <div class="fleet-table-card">

                    <div class="table-container">

                        <table class="bookings-table cars-table">

                            <thead>
                                <tr>
                                    <th>Car Image</th>
                                    <th>Car Name and Year</th>
                                    <th>Plate Number</th>
                                    <th>Category</th>
                                    <th>Transmission</th>
                                    <th>Daily Price</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($cars)): ?>

                                    <?php foreach ($cars as $car): ?>

                                        <?php

                                        $carImage = !empty($car["image"])
                                            ? "../" . ltrim($car["image"], "/")
                                            : "../images/car-placeholder.png";

                                        $carStatus = strtolower($car["availability_status"]);

                                        $statusClass = in_array(
                                            $carStatus,
                                            ["available", "rented", "maintenance"],
                                            true
                                        ) ? "status-" . $carStatus : "";

                                        ?>

                                        <tr>

                                            <td>

                                                <img
                                                    src="<?= e($carImage) ?>"
                                                    alt="<?= e($car["brand"] . " " . $car["model"]) ?>"
                                                    class="fleet-car-image"
                                                    onerror="this.onerror=null;this.src='../images/car-placeholder.png';"
                                                >

                                            </td>

                                            <td>

                                                <div class="fleet-car-name">

                                                    <strong>
                                                        <?= e($car["brand"] . " " . $car["model"]) ?>
                                                    </strong>

                                                    <span><?= e($car["year"]) ?></span>

                                                </div>

                                            </td>

                                            <td>
                                                <strong>
                                                    <?= e($car["plate_number"] ?? "Not assigned") ?>
                                                </strong>
                                            </td>

                                            <td>
                                                <?= e($car["category_name"] ?? "Uncategorized") ?>
                                            </td>

                                            <td>
                                                <?= e($car["transmission"]) ?>
                                            </td>

                                            <td>

                                                <strong class="car-daily-price">
                                                    <?= number_format((float) $car["price_per_day"], 2) ?> ETB
                                                </strong>

                                                <span class="price-period">/day</span>

                                            </td>

                                            <td>

                                                <span class="status-badge <?= e($statusClass) ?>">
                                                    <?= e(ucfirst($carStatus)) ?>
                                                </span>

                                            </td>

                                            <td>

                                                <details class="car-actions-dropdown">

                                                    <summary
                                                        class="car-actions-toggle"
                                                        title="Car actions"
                                                    >
                                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                                    </summary>

                                                    <div class="car-actions-menu">

                                                        <a
                                                            href="view-car.php?id=<?= (int) $car["car_id"] ?>"
                                                            class="car-menu-item"
                                                        >
                                                            <i class="fa-regular fa-eye"></i>
                                                            <span>View Details</span>
                                                        </a>

                                                        <a
                                                            href="edit-car.php?id=<?= (int) $car["car_id"] ?>"
                                                            class="car-menu-item"
                                                        >
                                                            <i class="fa-regular fa-pen-to-square"></i>
                                                            <span>Edit</span>
                                                        </a>

                                                        <div class="car-menu-divider"></div>

                                                        <!-- Open custom delete confirmation -->
                                                        <button
                                                            type="button"
                                                            class="car-menu-item delete-car-action"
                                                            data-delete-car
                                                            data-car-id="<?= (int) $car["car_id"] ?>"
                                                            data-car-name="<?= e($car["brand"] . " " . $car["model"]) ?>"
                                                        >
                                                            <i class="fa-regular fa-trash-can"></i>
                                                            <span>Delete</span>
                                                        </button>

                                                    </div>

                                                </details>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>

                                        <td colspan="8">

                                            <div class="empty-cars-message">

                                                <i class="fa-solid fa-car-side"></i>

                                                <h3>No vehicles found</h3>

                                                <p>
                                                    No vehicles match your search or filters.
                                                    Try changing your search criteria.
                                                </p>

                                                <a href="manage-cars.php" class="clear-filter-button">
                                                    Clear Filters
                                                </a>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- Pagination -->
                    <?php if ($totalMatchingCars > 0): ?>

                        <div class="cars-pagination">

                            <p>
                                Showing <?= $firstItem ?>–<?= $lastItem ?>
                                of <?= number_format($totalMatchingCars) ?> vehicles
                            </p>

                            <div class="pagination-controls">

                                <?php if ($currentPage > 1): ?>

                                    <a
                                        href="<?= e(paginationUrl($currentPage - 1, $paginationParams)) ?>"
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

                                <?php for ($page = 1; $page <= $totalPages; $page++): ?>

                                    <a
                                        href="<?= e(paginationUrl($page, $paginationParams)) ?>"
                                        class="pagination-number <?= $page === $currentPage ? "active" : "" ?>"
                                    >
                                        <?= $page ?>
                                    </a>

                                <?php endfor; ?>

                                <?php if ($currentPage < $totalPages): ?>

                                    <a
                                        href="<?= e(paginationUrl($currentPage + 1, $paginationParams)) ?>"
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

        <!-- Delete Confirmation Modal -->
        <div
            class="delete-modal-overlay"
            id="delete-modal-overlay"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-modal-title"
            aria-describedby="delete-modal-description"
        >

            <div class="delete-modal">

                <button
                    type="button"
                    class="delete-modal-close"
                    id="delete-modal-close"
                    aria-label="Close confirmation"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>

                <div class="delete-modal-icon">
                    <i class="fa-solid fa-trash-can"></i>
                </div>

                <h2 id="delete-modal-title">Delete Vehicle?</h2>

                <p id="delete-modal-description">
                    Are you sure you want to delete
                    <strong id="delete-car-name">this vehicle</strong>?
                    This action cannot be undone.
                </p>

                <div class="delete-modal-actions">

                    <button
                        type="button"
                        class="delete-cancel-button"
                        id="delete-cancel-button"
                    >
                        Cancel
                    </button>

                    <form
                        action="delete-car.php"
                        method="POST"
                        id="delete-car-form"
                    >

                        <input
                            type="hidden"
                            name="car_id"
                            id="delete-car-id"
                            value=""
                        >

                        <button
                            type="submit"
                            class="delete-confirm-button"
                        >
                            <i class="fa-solid fa-trash-can"></i>
                            Delete Car
                        </button>

                    </form>

                </div>

            </div>

        </div>

        <!-- Footer -->
        <footer class="dashboard-footer">

            <p>
                &copy; 2026 TanaCarRental Admin Portal. All rights reserved.
            </p>

            <p>Bahir Dar Fleet Operations</p>

        </footer>

    </div>

</div>

<!-- Existing JavaScript -->
<script src="../js/admin/dashboard.js"></script>
<script src="../js/admin/manage-cars.js"></script>

<!-- Delete Confirmation Modal JavaScript -->
<script>

document.addEventListener("DOMContentLoaded", function () {

    const modal = document.getElementById("delete-modal-overlay");

    const closeButton = document.getElementById("delete-modal-close");

    const cancelButton = document.getElementById("delete-cancel-button");

    const carIdInput = document.getElementById("delete-car-id");

    const carNameText = document.getElementById("delete-car-name");

    const deleteButtons = document.querySelectorAll("[data-delete-car]");

    function openDeleteModal(carId, carName) {

        carIdInput.value = carId;

        carNameText.textContent = carName;

        modal.classList.add("active");

        document.body.style.overflow = "hidden";

        closeButton.focus();

    }

    function closeDeleteModal() {

        modal.classList.remove("active");

        document.body.style.overflow = "";

        carIdInput.value = "";

        carNameText.textContent = "this vehicle";

    }

    deleteButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const carId = this.dataset.carId;

            const carName = this.dataset.carName;

            openDeleteModal(carId, carName);

            const dropdown = this.closest(".car-actions-dropdown");

            if (dropdown) {
                dropdown.removeAttribute("open");
            }

        });

    });

    closeButton.addEventListener("click", closeDeleteModal);

    cancelButton.addEventListener("click", closeDeleteModal);

    modal.addEventListener("click", function (event) {

        if (event.target === modal) {
            closeDeleteModal();
        }

    });

    document.addEventListener("keydown", function (event) {

        if (
            event.key === "Escape" &&
            modal.classList.contains("active")
        ) {
            closeDeleteModal();
        }

    });

});

</script>

</body>
</html>

<?php
$conn->close();
?>
