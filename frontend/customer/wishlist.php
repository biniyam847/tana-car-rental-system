
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

// Check customer login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

$userId = (int) $_SESSION['user_id'];

// Get customer information
$userSql = "SELECT * FROM users WHERE user_id = $userId AND role = 'customer' AND status = 'active'";
$userResult = $conn->query($userSql);

if (!$userResult || $userResult->num_rows === 0) {
    session_destroy();
    header("Location: ../public/login.php");
    exit();
}

$customer = $userResult->fetch_assoc();

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Create CSRF token
if (empty($_SESSION['wishlist_token'])) {
    $_SESSION['wishlist_token'] = bin2hex(random_bytes(32));
}

// Remove saved car
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_wishlist'])) {
    $token = $_POST['wishlist_token'] ?? '';

    if (!hash_equals($_SESSION['wishlist_token'], $token)) {
        die("Invalid request. Please try again.");
    }

    $wishlistId = filter_input(INPUT_POST, 'wishlist_id', FILTER_VALIDATE_INT);

    if ($wishlistId) {
        $deleteSql = "DELETE FROM wishlists WHERE wishlist_id = ? AND user_id = ?";
        $deleteStmt = $conn->prepare($deleteSql);
        $deleteStmt->bind_param("ii", $wishlistId, $userId);
        $deleteStmt->execute();
        $deleteStmt->close();
    }

    header("Location: wishlist.php");
    exit();
}

// Get customer's saved cars
$wishlistSql = "SELECT
                    w.wishlist_id,
                    c.car_id,
                    c.brand,
                    c.model,
                    c.year,
                    c.transmission,
                    c.fuel_type,
                    c.seating_capacity,
                    c.price_per_day,
                    c.description,
                    c.image,
                    c.availability_status,
                    cat.category_name
                FROM wishlists w
                INNER JOIN cars c ON w.car_id = c.car_id
                INNER JOIN categories cat ON c.category_id = cat.category_id
                WHERE w.user_id = ?
                ORDER BY w.created_at DESC";

$wishlistStmt = $conn->prepare($wishlistSql);
$wishlistStmt->bind_param("i", $userId);
$wishlistStmt->execute();
$wishlistResult = $wishlistStmt->get_result();

$savedCars = [];

while ($row = $wishlistResult->fetch_assoc()) {
    $savedCars[] = $row;
}

$wishlistStmt->close();
$wishlistCount = count($savedCars);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist | TanaCarRental</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/customer/customer-layout.css">
    <link rel="stylesheet" href="../css/customer/wishlist.css">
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
            <a href="wishlist.php" class="sidebar-link active">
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
        <main class="wishlist-main">
            <section class="wishlist-heading">
                <div>
                    <h1>My Wishlist</h1>
                    <p>Keep your favorite cars in one place and find them whenever you are ready to rent.</p>
                </div>
                <span class="wishlist-count"><?= $wishlistCount ?> Saved Vehicles</span>
            </section>
            <?php if ($wishlistCount > 0): ?>
                <section class="wishlist-grid">
                    <?php foreach ($savedCars as $car): ?>
                        <?php
                        $carName = $car['brand'] . ' ' . $car['model'];
                        $imagePath = '../' . ltrim($car['image'], '/');
                        $status = strtolower($car['availability_status']);
                        ?>
                        <article class="wishlist-card">
                            <div class="wishlist-image">
                                <img src="<?= e($imagePath) ?>" alt="<?= e($carName) ?>">
                                <span class="wishlist-status <?= e($status) ?>">
                                    <?= e(ucfirst($status)) ?>
                                </span>
                            </div>
                            <div class="wishlist-card-content">
                                <div class="wishlist-car-heading">
                                    <span class="wishlist-category"><?= e($car['category_name']) ?></span>
                                    <h2><?= e($carName) ?></h2>
                                    <p><?= e($car['description'] ?: 'No description available.') ?></p>
                                </div>
                                <div class="wishlist-specifications">
                                    <span><i class="fa-solid fa-user"></i> <?= (int)$car['seating_capacity'] ?> Seats</span>
                                    <span><i class="fa-solid fa-gear"></i> <?= e($car['transmission']) ?></span>
                                    <span><i class="fa-solid fa-gas-pump"></i> <?= e($car['fuel_type']) ?></span>
                                </div>
                                <div class="wishlist-card-footer">
                                    <div class="wishlist-price">
                                        <span>Daily Rate</span>
                                        <strong><?= number_format((float)$car['price_per_day']) ?> ETB <small>/day</small></strong>
                                    </div>
                                    <form method="POST" action="wishlist.php" class="remove-wishlist-form">
                                        <input type="hidden" name="wishlist_id" value="<?= (int)$car['wishlist_id'] ?>">
                                        <input type="hidden" name="wishlist_token" value="<?= e($_SESSION['wishlist_token']) ?>">
                                        <button type="submit" name="remove_wishlist" class="remove-wishlist-btn">
                                            <i class="fa-solid fa-trash-can"></i>
                                            Remove
                                        </button>
                                    </form>
                                </div>
                                <a href="../public/car-details.php?id=<?= (int)$car['car_id'] ?>" class="wishlist-view-link">View Details</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php else: ?>
                <section class="wishlist-empty">
                    <div class="wishlist-empty-icon">
                        <i class="fa-regular fa-heart"></i>
                    </div>
                    <h2>Your Wishlist Is Empty.</h2>
                    <p>You haven't saved any cars yet. Explore our available vehicles and add your favorites.</p>
                    <a href="../public/cars.php" class="wishlist-browse-btn">
                        <i class="fa-solid fa-car"></i>
                        Browse Cars
                    </a>
                </section>
            <?php endif; ?>
        </main>
        <footer class="dashboard-footer">
            <p>&copy; 2026 TanaCarRental. All rights reserved.</p>
        </footer>
    </div>
</div>
<script src="../js/customer/wishlist.js"></script>
</body>
</html>
