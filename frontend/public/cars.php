
<?php
session_start();

require_once __DIR__ . "/../../config/database.php";

/* HELPER FUNCTIONS */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function selectedOption($current, $value) {
    return $current === $value ? 'selected' : '';
}

function redirectBack($url) {
    header("Location: " . $url);
    exit();
}


function wishlistResponse($isAjax, $success, $message, $saved, $returnUrl, $status = 200, $loginUrl = null) {

    if ($isAjax) {

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => $success,
            'saved' => $saved,
            'message' => $message,
            'login_url' => $loginUrl
        ]);

        exit();
    }

    $_SESSION['wishlist_message'] = $message;

    if ($loginUrl !== null) {
        redirectBack($loginUrl);
    }

    redirectBack($returnUrl);
}


/* CUSTOMER AUTHENTICATION AND WISHLIST SETUP */

$isCustomerLoggedIn = false;
$userId = 0;
$savedCarIds = [];

if (empty($_SESSION['wishlist_token'])) {
    $_SESSION['wishlist_token'] = bin2hex(random_bytes(32));
}

$wishlistToken = $_SESSION['wishlist_token'];

/* PRESERVE CURRENT FILTERS WHEN REDIRECTING */

$returnUrl = 'cars.php';

if (!empty($_GET)) {
    $returnUrl .= '?' . http_build_query($_GET);
}

/* CHECK CUSTOMER SESSION */

if (isset($_SESSION['user_id'])) {

    $userId = (int) $_SESSION['user_id'];

    $userSql = "SELECT user_id FROM users
                WHERE user_id = ?
                AND role = 'customer'
                AND status = 'active'";

    $userStmt = $conn->prepare($userSql);
    $userStmt->bind_param("i", $userId);
    $userStmt->execute();

    $userResult = $userStmt->get_result();

    if ($userResult->num_rows > 0) {
        $isCustomerLoggedIn = true;
    }

    $userStmt->close();
}

/* HANDLE WISHLIST REQUEST */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_wishlist'])) {

    $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

    /* CHECK LOGIN */

    if (!$isCustomerLoggedIn) {

        wishlistResponse(
            $isAjax,
            false,
            "Please log in to manage your wishlist.",
            null,
            $returnUrl,
            401,
            'login.php'
        );
    }

    /* VERIFY CSRF TOKEN */

    $token = $_POST['wishlist_token'] ?? '';

    if (!hash_equals($wishlistToken, $token)) {

        wishlistResponse(
            $isAjax,
            false,
            "Invalid request. Please refresh the page and try again.",
            null,
            $returnUrl,
            403
        );
    }

    /* VALIDATE CAR ID */

    $carId = filter_var(
        $_POST['car_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if (!$carId || $carId <= 0) {

        wishlistResponse(
            $isAjax,
            false,
            "Invalid car selection.",
            null,
            $returnUrl,
            400
        );
    }

    /* CHECK WHETHER CAR EXISTS */

    $carCheckSql = "SELECT car_id FROM cars WHERE car_id = ?";

    $carCheckStmt = $conn->prepare($carCheckSql);
    $carCheckStmt->bind_param("i", $carId);
    $carCheckStmt->execute();

    $carCheckResult = $carCheckStmt->get_result();

    if ($carCheckResult->num_rows === 0) {

        $carCheckStmt->close();

        wishlistResponse(
            $isAjax,
            false,
            "The selected car was not found.",
            null,
            $returnUrl,
            404
        );
    }

    $carCheckStmt->close();

    /* CHECK WHETHER CAR IS ALREADY SAVED */

    $checkSql = "SELECT wishlist_id FROM wishlists
                 WHERE user_id = ? AND car_id = ?";

    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ii", $userId, $carId);
    $checkStmt->execute();

    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {

        $checkStmt->close();

        /* REMOVE CAR FROM WISHLIST */

        $deleteSql = "DELETE FROM wishlists
                      WHERE user_id = ? AND car_id = ?";

        $deleteStmt = $conn->prepare($deleteSql);
        $deleteStmt->bind_param("ii", $userId, $carId);

        $success = $deleteStmt->execute();

        $deleteStmt->close();

        if ($success) {

            wishlistResponse(
                $isAjax,
                true,
                "Car removed from your wishlist.",
                false,
                $returnUrl
            );
        }

        wishlistResponse(
            $isAjax,
            false,
            "Could not remove the car. Please try again.",
            null,
            $returnUrl,
            500
        );

    } else {

        $checkStmt->close();

        /* ADD CAR TO WISHLIST */

        $insertSql = "INSERT IGNORE INTO wishlists (user_id, car_id)
                      VALUES (?, ?)";

        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("ii", $userId, $carId);

        $success = $insertStmt->execute();

        $insertStmt->close();

        if ($success) {

            wishlistResponse(
                $isAjax,
                true,
                "Car added to your wishlist.",
                true,
                $returnUrl
            );
        }

        wishlistResponse(
            $isAjax,
            false,
            "Could not add the car. Please try again.",
            null,
            $returnUrl,
            500
        );
    }
}

/* GET SAVED CAR IDS */

if ($isCustomerLoggedIn) {

    $wishlistSql = "SELECT car_id FROM wishlists WHERE user_id = ?";

    $wishlistStmt = $conn->prepare($wishlistSql);
    $wishlistStmt->bind_param("i", $userId);
    $wishlistStmt->execute();

    $wishlistResult = $wishlistStmt->get_result();

    while ($wishlistRow = $wishlistResult->fetch_assoc()) {
        $savedCarIds[] = (int) $wishlistRow['car_id'];
    }

    $wishlistStmt->close();
}

/* GET FILTER VALUES */

$search = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? 'all';
$transmission = $_GET['transmission'] ?? 'all';
$fuel = $_GET['fuel'] ?? 'all';
$availability = strtolower(trim($_GET['availability'] ?? 'all'));
$minPrice = $_GET['min_price'] ?? '';
$maxPrice = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'default';

$currentPage = max(1, (int)($_GET['page'] ?? 1));
$carsPerPage = 6;

/* GET CATEGORIES FROM DATABASE */

$categories = [];

$categoryQuery = "SELECT category_name
                  FROM categories
                  ORDER BY category_name ASC";

$categoryResult = $conn->query($categoryQuery);

if ($categoryResult) {

    while ($row = $categoryResult->fetch_assoc()) {
        $categories[] = $row['category_name'];
    }
}

/* BUILD FILTER CONDITIONS */

$conditions = [];
$params = [];
$types = '';

if ($search !== '') {

    $conditions[] = "(c.brand LIKE ? OR c.model LIKE ? OR CONCAT(c.brand, ' ', c.model) LIKE ?)";

    $searchValue = "%$search%";

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;

    $types .= 'sss';
}

if ($category !== 'all') {

    $conditions[] = "cat.category_name = ?";

    $params[] = $category;

    $types .= 's';
}

if ($transmission !== 'all') {

    $conditions[] = "LOWER(c.transmission) = LOWER(?)";

    $params[] = $transmission;

    $types .= 's';
}

if ($fuel !== 'all') {

    $conditions[] = "LOWER(c.fuel_type) = LOWER(?)";

    $params[] = $fuel;

    $types .= 's';
}

if ($availability !== 'all') {

    $conditions[] = "LOWER(c.availability_status) = LOWER(?)";

    $params[] = $availability;

    $types .= 's';
}

if ($minPrice !== '' && is_numeric($minPrice) && (float)$minPrice >= 0) {

    $conditions[] = "c.price_per_day >= ?";

    $params[] = (float)$minPrice;

    $types .= 'd';
}

if ($maxPrice !== '' && is_numeric($maxPrice) && (float)$maxPrice >= 0) {

    $conditions[] = "c.price_per_day <= ?";

    $params[] = (float)$maxPrice;

    $types .= 'd';
}

/* CREATE WHERE CLAUSE */

$whereSQL = '';

if (!empty($conditions)) {
    $whereSQL = " WHERE " . implode(" AND ", $conditions);
}

/* COUNT MATCHING CARS */

$countSQL = "SELECT COUNT(*) AS total
             FROM cars c
             LEFT JOIN categories cat
             ON c.category_id = cat.category_id
             $whereSQL";

$countStmt = $conn->prepare($countSQL);

if (!$countStmt) {
    die("Count query error: " . $conn->error);
}

if (!empty($params)) {

    $countBind = [$types];

    foreach ($params as $key => $value) {
        $countBind[] = &$params[$key];
    }

    call_user_func_array(
        [$countStmt, 'bind_param'],
        $countBind
    );
}

$countStmt->execute();

$countResult = $countStmt->get_result();

$totalCars = (int)$countResult->fetch_assoc()['total'];

$countStmt->close();

/* PAGINATION */

$totalPages = max(1, (int)ceil($totalCars / $carsPerPage));

if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}

$offset = ($currentPage - 1) * $carsPerPage;

/* SORTING */

$orderSQL = " ORDER BY c.car_id DESC";

if ($sort === 'price-asc') {

    $orderSQL = " ORDER BY c.price_per_day ASC";

} elseif ($sort === 'price-desc') {

    $orderSQL = " ORDER BY c.price_per_day DESC";

} elseif ($sort === 'newest') {

    $orderSQL = " ORDER BY c.year DESC";
}

/* RETRIEVE CARS FROM DATABASE */

$sql = "SELECT c.*, cat.category_name
        FROM cars c
        LEFT JOIN categories cat
        ON c.category_id = cat.category_id
        $whereSQL
        $orderSQL
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Car query error: " . $conn->error);
}

$finalParams = $params;

$finalTypes = $types . 'ii';

$finalParams[] = $carsPerPage;
$finalParams[] = $offset;

$bindParams = [$finalTypes];

foreach ($finalParams as $key => $value) {
    $bindParams[] = &$finalParams[$key];
}

call_user_func_array(
    [$stmt, 'bind_param'],
    $bindParams
);

$stmt->execute();

$result = $stmt->get_result();

/* PAGINATION URL */

function buildPageUrl($page) {

    $filters = $_GET;

    $filters['page'] = $page;

    return 'cars.php?' . http_build_query($filters);
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Our Cars | TanaCarRental</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/cars.css">

</head>

<body id="top">

<!-- HEADER -->

<header class="site-header">

    <div class="container header-inner">

        <a href="index.php">
            <img src="../images/logo/logo (2).png"
                 alt="TanaCarRental logo"
                 class="brand-logo">
        </a>

        <nav class="main-nav">

            <a href="index.php" class="nav-link">Home</a>

            <a href="cars.php" class="nav-link active">Our Cars</a>

            <a href="about.php" class="nav-link">About Us</a>

            <a href="contact.php" class="nav-link">Contact</a>

        </nav>

<div class="header-actions">

    <?php if ($isCustomerLoggedIn): ?>

        <a href="../customer/dashboard.php" class="btn btn-primary">
            <i class="fa-solid fa-gauge-high"></i>
            Dashboard
        </a>

    <?php else: ?>

        <a href="login.php" class="btn btn-ghost">
            Login
        </a>

        <a href="signup.php" class="btn btn-primary">
            Sign Up
        </a>

    <?php endif; ?>

</div>

        <button type="button"
                id="mobile-menu-toggle"
                class="mobile-menu-toggle">

            <i class="fa-solid fa-bars"></i>

        </button>

    </div>

    <div id="mobile-nav" class="mobile-nav">

        <nav class="mobile-nav-links">

            <a href="index.php" class="nav-link">Home</a>

            <a href="cars.php" class="nav-link active">Our Cars</a>

            <a href="about.php" class="nav-link">About Us</a>

            <a href="contact.php" class="nav-link">Contact</a>

        </nav>

       <div class="mobile-nav-actions">

    <a href="login.php" class="btn btn-ghost">
        Login
    </a>

    <a href="signup.php" class="btn btn-primary">
        Sign Up
    </a>

</div>

    </div>

</header>

<main>

    <!-- PAGE INTRODUCTION -->

    <section class="page-intro">

        <div class="container">

            <div class="page-intro-text">

                <h1>Explore Our Cars</h1>

                <p>
                    Find the perfect vehicle for your next journey.
                    Choose from our collection of reliable and comfortable cars.
                </p>

            </div>

        </div>

    </section>

    <!-- SEARCH AND FILTER SECTION -->

    <section class="filter-section">

        <div class="container">

            <form id="fleet-filter-form"
                  class="filter-form"
                  method="GET"
                  action="cars.php">

                <!-- SEARCH -->

                <div class="search-row">

                    <div class="search-input-wrap">

                        <i class="fa-solid fa-magnifying-glass search-icon"></i>

                        <input
                            id="filter-search"
                            name="search"
                            type="search"
                            placeholder="Search by car name or brand..."
                            class="search-input"
                            value="<?php echo e($search); ?>"
                        >

                    </div>

                    <button type="submit" class="btn btn-primary btn-search">

                        <i class="fa-solid fa-magnifying-glass"></i>

                        <span>Search Cars</span>

                    </button>

                </div>

                <!-- FILTER BOX -->

                <div class="filter-box">

                    <div class="filter-grid">

                        <!-- CATEGORY -->

                        <div class="filter-group">

                            <label for="filter-category">Category</label>

                            <select id="filter-category"
                                    name="category"
                                    class="filter-select">

                                <option value="all">All Categories</option>

                                <?php foreach ($categories as $categoryName): ?>

                                    <option
                                        value="<?php echo e($categoryName); ?>"
                                        <?php echo selectedOption($category, $categoryName); ?>
                                    >
                                        <?php echo e($categoryName); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- TRANSMISSION -->

                        <div class="filter-group">

                            <label for="filter-transmission">Transmission</label>

                            <select id="filter-transmission"
                                    name="transmission"
                                    class="filter-select">

                                <option value="all">All</option>

                                <option value="Automatic"
                                    <?php echo selectedOption($transmission, 'Automatic'); ?>>
                                    Automatic
                                </option>

                                <option value="Manual"
                                    <?php echo selectedOption($transmission, 'Manual'); ?>>
                                    Manual
                                </option>

                            </select>

                        </div>

                        <!-- FUEL TYPE -->

                        <div class="filter-group">

                            <label for="filter-fuel">Fuel Type</label>

                            <select id="filter-fuel"
                                    name="fuel"
                                    class="filter-select">

                                <option value="all">All</option>

                                <option value="Petrol"
                                    <?php echo selectedOption($fuel, 'Petrol'); ?>>
                                    Petrol
                                </option>

                                <option value="Diesel"
                                    <?php echo selectedOption($fuel, 'Diesel'); ?>>
                                    Diesel
                                </option>

                                <option value="Hybrid"
                                    <?php echo selectedOption($fuel, 'Hybrid'); ?>>
                                    Hybrid
                                </option>

                                <option value="Electric"
                                    <?php echo selectedOption($fuel, 'Electric'); ?>>
                                    Electric
                                </option>

                            </select>

                        </div>

                        <!-- PRICE RANGE -->

                        <div class="filter-group">

                            <label for="filter-min-price">
                                Price Range (ETB/day)
                            </label>

                            <div class="price-inputs">

                                <input
                                    id="filter-min-price"
                                    name="min_price"
                                    type="number"
                                    min="0"
                                    placeholder="Min"
                                    class="filter-input"
                                    value="<?php echo e($minPrice); ?>"
                                >

                                <input
                                    id="filter-max-price"
                                    name="max_price"
                                    type="number"
                                    min="0"
                                    placeholder="Max"
                                    class="filter-input"
                                    value="<?php echo e($maxPrice); ?>"
                                >

                            </div>

                        </div>

                        <!-- AVAILABILITY -->

                        <div class="filter-group">

                            <label for="filter-availability">Availability</label>

                            <select id="filter-availability"
                                    name="availability"
                                    class="filter-select">

                                <option value="all"
                            <?php echo selectedOption($availability, 'all'); ?>>
                            All
                                </option>

                        <option value="available"
                            <?php echo selectedOption($availability, 'available'); ?>>
                            Available
                        </option>

                        <option value="rented"
                            <?php echo selectedOption($availability, 'rented'); ?>>
                            Rented
                        </option>

                        <option value="maintenance"
                            <?php echo selectedOption($availability, 'maintenance'); ?>>
                            Maintenance
                        </option>

                            </select>

                        </div>

                        <!-- FILTER ACTIONS -->

                        <div class="filter-actions">

                            <a href="cars.php" class="btn btn-reset">
                                Reset
                            </a>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </section>

    <!-- AVAILABLE CARS SECTION -->

    <section class="section cars-section">

        <div class="container">

            <!-- WISHLIST MESSAGE -->

            <?php if (!empty($_SESSION['wishlist_message'])): ?>

                <p class="wishlist-message">

                    <?php
                    echo e($_SESSION['wishlist_message']);
                    unset($_SESSION['wishlist_message']);
                    ?>

                </p>

            <?php endif; ?>

            <!-- LISTING HEADER -->

            <div class="listings-header">

                <div>

                    <h2>Available Cars</h2>

                    <p class="results-count">
                        Showing <?php echo $totalCars; ?> vehicles
                    </p>

                </div>

                <!-- SORTING -->

                <div class="sort-wrap">

                    <label for="sort-select">Sort by:</label>

                    <form method="GET" action="cars.php">

                        <?php foreach ($_GET as $key => $value): ?>

                            <?php if ($key !== 'sort' && $key !== 'page'): ?>

                                <input
                                    type="hidden"
                                    name="<?php echo e($key); ?>"
                                    value="<?php echo e($value); ?>"
                                >

                            <?php endif; ?>

                        <?php endforeach; ?>

                        <select
                            id="sort-select"
                            name="sort"
                            class="sort-select"
                            onchange="this.form.submit()"
                        >

                            <option value="default"
                                <?php echo selectedOption($sort, 'default'); ?>>
                                Default
                            </option>

                            <option value="price-asc"
                                <?php echo selectedOption($sort, 'price-asc'); ?>>
                                Price: Low to High
                            </option>

                            <option value="price-desc"
                                <?php echo selectedOption($sort, 'price-desc'); ?>>
                                Price: High to Low
                            </option>

                            <option value="newest"
                                <?php echo selectedOption($sort, 'newest'); ?>>
                                Newest First
                            </option>

                        </select>

                    </form>

                </div>

            </div>

            <!-- DYNAMIC CAR CARDS -->

            <div id="cars-grid" class="cars-grid">

                <?php if ($totalCars > 0): ?>

                    <?php while ($car = $result->fetch_assoc()): ?>

                        <?php

                        $carName = $car['brand'] . ' ' . $car['model'];

                        $imagePath = '../' . ltrim($car['image'], '/');

                       $carStatus = strtolower(trim($car['availability_status']));

                        if ($carStatus === 'available') {
                            $badgeClass = 'badge-available';
                            $badgeText = 'Available';
                        } elseif ($carStatus === 'rented') {
                            $badgeClass = 'badge-unavailable';
                            $badgeText = 'Rented';
                        } elseif ($carStatus === 'maintenance') {
                            $badgeClass = 'badge-unavailable';
                            $badgeText = 'Maintenance';
                        } else {
                            $badgeClass = 'badge-unavailable';
                            $badgeText = 'Unavailable';
                        }

                        $isSaved = in_array(
                            (int)$car['car_id'],
                            $savedCarIds,
                            true
                        );

                        ?>

                        <article class="car-card">

                            <div class="car-image-box">

                                <img
                                    src="<?php echo e($imagePath); ?>"
                                    alt="<?php echo e($carName); ?>"
                                    class="car-image"
                                >

                                <span class="badge <?php echo $badgeClass; ?>">
                                    <?php echo $badgeText; ?>
                                </span>

                                <!-- WISHLIST FORM -->

                                <form
                                    method="POST"
                                    action="<?php echo e($returnUrl); ?>"
                                    class="wishlist-form"
                                >

                                    <input
                                        type="hidden"
                                        name="car_id"
                                        value="<?php echo (int)$car['car_id']; ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="wishlist_token"
                                        value="<?php echo e($wishlistToken); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="toggle_wishlist"
                                        value="1"
                                    >

                                    <button
                                        type="submit"
                                        class="wishlist-btn <?php echo $isSaved ? 'saved' : ''; ?>"
                                    >

                                        <i class="<?php echo $isSaved ? 'fa-solid' : 'fa-regular'; ?> fa-heart"></i>

                                    </button>

                                </form>

                            </div>

                            <!-- CAR BODY -->

                            <div class="car-body">

                                <div class="car-info">

                                    <span class="car-category">
                                        <?php echo e($car['category_name'] ?? 'Uncategorized'); ?>
                                    </span>

                                    <h3><?php echo e($carName); ?></h3>

                                    <p class="car-desc">
                                        <?php echo e($car['description']); ?>
                                    </p>

                                    <div class="car-specs">

                                        <div class="spec-item">

                                            <i class="fa-solid fa-user"></i>

                                            <span>
                                                <?php echo e($car['seating_capacity']); ?> Seats
                                            </span>

                                        </div>

                                        <div class="spec-item">

                                            <i class="fa-solid fa-gear"></i>

                                            <span class="spec-transmission">
                                                <?php echo e($car['transmission']); ?>
                                            </span>

                                        </div>

                                        <div class="spec-item">

                                            <i class="fa-solid fa-gas-pump"></i>

                                            <span class="spec-fuel">
                                                <?php echo e($car['fuel_type']); ?>
                                            </span>

                                        </div>

                                        <div class="spec-item">

                                            <i class="fa-solid fa-calendar"></i>

                                            <span>
                                                <?php echo e($car['year']); ?>
                                            </span>

                                        </div>

                                    </div>

                                </div>

                                <!-- CAR FOOTER -->

                                <footer class="car-footer">

                                    <div class="car-price">

                                        <span class="price-label">
                                            Daily Rate
                                        </span>

                                        <div class="price-value">

                                            <strong>
                                                <?php echo number_format((float)$car['price_per_day']); ?> ETB
                                            </strong>

                                            <span>/day</span>

                                        </div>

                                    </div>

                                    <!-- CAR ACTIONS -->

                                    <div class="car-actions">

                                        <a
                                            href="car-details.php?id=<?php echo (int)$car['car_id']; ?>"
                                            class="btn btn-outline btn-sm"
                                        >
                                            View Details
                                        </a>

                                        <a
                                            href="booking.php?id=<?php echo (int)$car['car_id']; ?>"
                                            class="btn btn-primary btn-sm"
                                        >
                                            Rent Now
                                        </a>

                                    </div>

                                </footer>

                            </div>

                        </article>

                    <?php endwhile; ?>

                <?php else: ?>

                    <!-- EMPTY STATE -->

                    <div class="empty-state">

                        <i class="fa-solid fa-car empty-icon"></i>

                        <h3>No vehicles match your filters</h3>

                        <p>
                            Try adjusting your price range, transmission,
                            or fuel type to see more cars.
                        </p>

                        <a href="cars.php" class="btn btn-primary">
                            Reset All Filters
                        </a>

                    </div>

                <?php endif; ?>

            </div>

            <!-- PHP PAGINATION -->

            <?php if ($totalPages > 1): ?>

                <nav class="pagination-wrap">

                    <div class="pagination-buttons">

                        <!-- PREVIOUS BUTTON -->

                        <?php if ($currentPage > 1): ?>

                            <a
                                href="<?php echo e(buildPageUrl($currentPage - 1)); ?>"
                                class="page-btn"
                            >

                                <i class="fa-solid fa-chevron-left"></i>

                                <span>Previous</span>

                            </a>

                        <?php else: ?>

                            <button
                                type="button"
                                class="page-btn page-disabled"
                                disabled
                            >

                                <i class="fa-solid fa-chevron-left"></i>

                                <span>Previous</span>

                            </button>

                        <?php endif; ?>

                        <!-- PAGE NUMBERS -->

                        <div class="page-numbers">

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                                <a
                                    href="<?php echo e(buildPageUrl($i)); ?>"
                                    class="page-num <?php echo ($i === $currentPage) ? 'active' : ''; ?>"
                                >
                                    <?php echo $i; ?>
                                </a>

                            <?php endfor; ?>

                        </div>

                        <!-- NEXT BUTTON -->

                        <?php if ($currentPage < $totalPages): ?>

                            <a
                                href="<?php echo e(buildPageUrl($currentPage + 1)); ?>"
                                class="page-btn"
                            >

                                <span>Next</span>

                                <i class="fa-solid fa-chevron-right"></i>

                            </a>

                        <?php else: ?>

                            <button
                                type="button"
                                class="page-btn page-disabled"
                                disabled
                            >

                                <span>Next</span>

                                <i class="fa-solid fa-chevron-right"></i>

                            </button>

                        <?php endif; ?>

                    </div>

                    <p class="page-info">
                        Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?>
                    </p>

                </nav>

            <?php endif; ?>

        </div>

    </section>

</main>

<!-- FOOTER -->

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
                    Reliable commercial car rentals with transparent
                    daily pricing, well-maintained vehicles,
                    and dedicated customer care.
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
                        <span>polycarrental@gmail.com</span>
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

<!-- JAVASCRIPT FILES -->

<script src="../js/script.js"></script>

<script src="../js/cars-wishlist.js"></script>

</body>

</html>

<?php

$stmt->close();
$conn->close();

?>
