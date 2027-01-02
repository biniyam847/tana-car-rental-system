
<?php
session_start();
require_once __DIR__ . "/../../config/database.php";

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

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$carId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$carId || $carId < 1) {
    header("Location: manage-cars.php");
    exit;
}

$carQuery = $conn->prepare("
    SELECT
        c.car_id,
        c.brand,
        c.model,
         c.plate_number,
        c.year,
        c.transmission,
        c.fuel_type,
        c.seating_capacity,
        c.price_per_day,
        c.description,
        c.image,
        c.availability_status,
        c.created_at,
        cat.category_name
    FROM cars c
    LEFT JOIN categories cat
        ON c.category_id = cat.category_id
    WHERE c.car_id = ?
    LIMIT 1
");

if (!$carQuery) {
    error_log($conn->error);
    exit("Unable to retrieve vehicle details.");
}

$carQuery->bind_param("i", $carId);
$carQuery->execute();

$carResult = $carQuery->get_result();
$car = $carResult->fetch_assoc();

$carQuery->close();

if (!$car) {
    header("Location: manage-cars.php");
    exit;
}

$carImage = !empty($car["image"])
    ? "../" . ltrim($car["image"], "/")
    : "../images/car-placeholder.png";

$carStatus = strtolower($car["availability_status"]);

$allowedStatuses = ["available", "rented", "maintenance"];

$statusClass = in_array($carStatus, $allowedStatuses, true)
    ? "status-" . $carStatus
    : "status-default";

$statusLabel = ucfirst($carStatus);

$registrationDate = !empty($car["created_at"])
    ? date("F j, Y", strtotime($car["created_at"]))
    : "Not available";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Details | TanaCarRental</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../css/admin/dashboard.css">
    <link rel="stylesheet" href="../css/admin/view-car.css">
</head>

<body>
<div class="dashboard-layout">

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

    <div class="dashboard-content">

        <header class="dashboard-header">
            <div class="header-left">
                <button type="button" id="sidebar-toggle" class="sidebar-toggle">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <h2 class="header-page-title">Vehicle Details</h2>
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

        <main class="dashboard-main vehicle-details-main">

            <div class="vehicle-breadcrumb">
                <a href="dashboard.php">Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <a href="manage-cars.php">Manage Cars</a>
                <i class="fa-solid fa-chevron-right"></i>
                <span>Vehicle Details</span>
            </div>

            <section class="vehicle-page-heading">
                <div>
                    <h1>Vehicle Details</h1>
                    <p>View complete information about this vehicle.</p>
                </div>
            </section>

            <section class="vehicle-overview-card">

                <div class="vehicle-image-wrapper">
                    <img
                        src="<?= e($carImage) ?>"
                        alt="<?= e($car["brand"] . " " . $car["model"]) ?>"
                        class="vehicle-main-image"
                        onerror="this.onerror=null;this.src='../images/car-placeholder.png';"
                    >
                </div>

                <div class="vehicle-overview-information">
                    <div class="vehicle-overview-top">
                        <span class="vehicle-label">Vehicle Information</span>

                        <span class="status-badge <?= e($statusClass) ?>">
                            <?= e($statusLabel) ?>
                        </span>
                    </div>

                    <h2><?= e($car["brand"] . " " . $car["model"]) ?></h2>

                    <p class="vehicle-model-year">
                        <i class="fa-regular fa-calendar"></i>
                        <?= e($car["year"]) ?> Model Year
                    </p>

                    <div class="vehicle-overview-divider"></div>

                    <div class="vehicle-overview-meta">
                        <div>
                            <span>Vehicle Category</span>
                            <strong><?= e($car["category_name"] ?? "Uncategorized") ?></strong>
                        </div>

                        <div>
                            <span>Daily Rental Price</span>
                            <strong class="overview-price">
                                <?= number_format((float) $car["price_per_day"], 2) ?> ETB
                                <small>/ day</small>
                            </strong>
                        </div>
                    </div>
                </div>
            </section>

            <section class="vehicle-details-grid">

                <article class="vehicle-detail-card">
                    <div class="vehicle-card-heading">
                        <div class="vehicle-card-icon">
                            <i class="fa-solid fa-car"></i>
                        </div>

                        <div>
                            <h2>Basic Vehicle Information</h2>
                            <p>General information about this vehicle.</p>
                        </div>
                    </div>

                    <div class="vehicle-information-list">
                        <div class="vehicle-information-item">
                            <span>Brand</span>
                            <strong><?= e($car["brand"]) ?></strong>
                        </div>

                        <diguv class="vehicle-information-item">
                            <span>Model</span>
                            <strong><?= e($car["model"]) ?></strong>
                        </diguv>
                        <div class="vehicle-information-item">
    <span>Registration / Plate Number</span>
    <strong>
        <?= e($car["plate_number"] ?: "Not available") ?>
    </strong>
</div>

                        <div class="vehicle-information-item">
                            <span>Manufacturing Year</span>
                            <strong><?= e($car["year"]) ?></strong>
                        </div>

                        <div class="vehicle-information-item">
                            <span>Vehicle Category</span>
                            <strong><?= e($car["category_name"] ?? "Uncategorized") ?></strong>
                        </div>
                    </div>
                </article>

                <article class="vehicle-detail-card">
                    <div class="vehicle-card-heading">
                        <div class="vehicle-card-icon">
                            <i class="fa-solid fa-gears"></i>
                        </div>

                        <div>
                            <h2>Vehicle Specifications</h2>
                            <p>Technical configuration and passenger features.</p>
                        </div>
                    </div>

                    <div class="vehicle-information-list">
                        <div class="vehicle-information-item">
                            <span>Transmission</span>
                            <strong><?= e($car["transmission"]) ?></strong>
                        </div>

                        <div class="vehicle-information-item">
                            <span>Fuel Type</span>
                            <strong><?= e($car["fuel_type"]) ?></strong>
                        </div>

                        <div class="vehicle-information-item">
                            <span>Number of Seats</span>
                            <strong><?= (int) $car["seating_capacity"] ?> Seats</strong>
                        </div>
                    </div>
                </article>

                <article class="vehicle-detail-card rental-information-card">
                    <div class="vehicle-card-heading">
                        <div class="vehicle-card-icon">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </div>

                        <div>
                            <h2>Rental Information</h2>
                            <p>Pricing, fleet availability, and registration record.</p>
                        </div>
                    </div>

                    <div class="vehicle-information-list">
                        <div class="vehicle-information-item">
                            <span>Daily Rental Price</span>
                            <strong class="rental-price">
                                <?= number_format((float) $car["price_per_day"], 2) ?> ETB / day
                            </strong>
                        </div>

                        <div class="vehicle-information-item">
                            <span>Current Vehicle Status</span>
                            <strong>
                                <span class="status-badge <?= e($statusClass) ?>">
                                    <?= e($statusLabel) ?>
                                </span>
                            </strong>
                        </div>

                        <div class="vehicle-information-item">
                            <span>Vehicle Registration Date</span>
                            <strong><?= e($registrationDate) ?></strong>
                        </div>
                    </div>
                </article>

                <?php if (!empty($car["description"])): ?>
                    <article class="vehicle-detail-card description-card">
                        <div class="vehicle-card-heading">
                            <div class="vehicle-card-icon">
                                <i class="fa-regular fa-file-lines"></i>
                            </div>

                            <div>
                                <h2>Vehicle Description</h2>
                                <p>Additional information about this vehicle.</p>
                            </div>
                        </div>

                        <p class="vehicle-description">
                            <?= nl2br(e($car["description"])) ?>
                        </p>
                    </article>
                <?php endif; ?>

            </section>

            <div class="vehicle-page-actions">
                <a href="manage-cars.php" class="back-to-fleet-button">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back to Manage Cars
                </a>

                <a
                    href="edit-car.php?id=<?= (int) $car["car_id"] ?>"
                    class="edit-vehicle-button"
                >
                    <i class="fa-regular fa-pen-to-square"></i>
                    Edit Car
                </a>
            </div>

        </main>

        <footer class="dashboard-footer">
            <p>&copy; 2026 TanaCarRental Admin Portal. All rights reserved.</p>
            <p>Bahir Dar Fleet Operations</p>
        </footer>

    </div>
</div>

<script src="../js/admin/dashboard.js"></script>
</body>
</html>

<?php
$conn->close();
?>
