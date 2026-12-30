
<?php

session_start();

// Connect to the database
require_once __DIR__ . '/../../config/database.php';

/* WISHLIST SETUP */

$isCustomerLoggedIn = false;
$userId = 0;
$savedCarIds = [];

// Create CSRF token
if (empty($_SESSION['wishlist_token'])) {
    $_SESSION['wishlist_token'] = bin2hex(random_bytes(32));
}

$wishlistToken = $_SESSION['wishlist_token'];

// Check whether the customer is logged in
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

// Get customer's saved cars
if ($isCustomerLoggedIn) {

    $wishlistSql = "SELECT car_id
                    FROM wishlists
                    WHERE user_id = ?";

    $wishlistStmt = $conn->prepare($wishlistSql);
    $wishlistStmt->bind_param("i", $userId);
    $wishlistStmt->execute();

    $wishlistResult = $wishlistStmt->get_result();

    while ($wishlistRow = $wishlistResult->fetch_assoc()) {
        $savedCarIds[] = (int) $wishlistRow['car_id'];
    }

    $wishlistStmt->close();
}

/* GET FEATURED CARS */

$sql = "SELECT cars.*, categories.category_name
        FROM cars
        INNER JOIN categories ON cars.category_id = categories.category_id
        WHERE cars.featured = 1
        ORDER BY cars.car_id ASC";

$result = $conn->query($sql);

// Store featured cars
$featuredCars = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $featuredCars[] = $row;
    }
}

// Escape output safely
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Get appropriate fuel icon
function getFuelIcon($fuel) {
    return 'fa-solid fa-gas-pump';
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TanaCarRental</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
</head>
<body id="top">
  <header class="site-header">
    <div class="container header-inner">
      <a href="#hero">
        <img src="../images/logo/logo (2).png" alt="TanaCarRental logo" class="brand-logo">
      </a>
      <nav class="main-nav">
        <a href="#top" class="nav-link active">Home</a>
        <a href="cars.php" class="nav-link">Our Cars</a>
        <a href="about.php" class="nav-link">About Us</a>
        <a href="contact.php" class="nav-link">Contact</a>
      </nav>
      <div class="header-actions">
        <a href="login.php" class="btn btn-ghost">Login</a>
        <a href="signup.php" class="btn btn-primary">Sign Up</a>
      </div>
      <button type="button" id="mobile-menu-toggle" class="mobile-menu-toggle">
        <i class="fa-solid fa-bars"></i>
      </button>
    </div>
    <div id="mobile-nav" class="mobile-nav">
      <nav class="mobile-nav-links">
        <a href="#top" class="nav-link active">Home</a>
        <a href="cars.php" class="nav-link">Our Cars</a>
        <a href="about.php" class="nav-link">About Us</a>
        <a href="contact.php" class="nav-link">Contact</a>
      </nav>
      <div class="mobile-nav-actions">
        <a href="login.php" class="btn btn-ghost">Login</a>
        <a href="signup.php" class="btn btn-primary">Sign Up</a>
      </div>
    </div>
  </header>

  <main>
    <!-- Hero Section -->
    <section id="hero" class="hero">
      <img src="../images/hero/hero-image.png" alt="TanaCarRental vehicles" class="hero-bg">
      <div class="hero-overlay"></div>
      <div class="container hero-content">
        <div class="hero-text">
          <h1>Find Your Perfect Ride</h1>
          <p>Discover reliable, comfortable, and affordable vehicles for every journey. Choose your car and book your next adventure with ease.</p>
          <div class="hero-buttons">
            <a href="cars.php" class="btn btn-primary btn-lg">Explore Our Cars</a>
            <a href="#how-it-works" class="btn btn-white btn-lg">Learn More</a>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Cars Section -->
    <section id="featured-cars" class="section">
      <div class="container">
        <div class="section-header">
          <h2>Our Featured Cars</h2>
          <p>Explore our selection of popular vehicles, carefully chosen to make every journey comfortable.</p>
        </div>
        <div id="featured-cars-grid" class="cars-grid">
          <?php if (count($featuredCars) > 0): ?>
            <?php foreach ($featuredCars as $car): ?>
              <?php
                $carName = $car['brand'] . ' ' . $car['model'];

$imagePath = '../' . ltrim($car['image'], '/');

$isAvailable = strtolower($car['availability_status']) === 'available';

$categoryClass = strtolower(
    preg_replace('/[^a-zA-Z0-9]+/', '-', $car['category_name'])
);

// Check whether this car is already in the wishlist
$isSaved = in_array(
    (int)$car['car_id'],
    $savedCarIds,
    true
);
              ?>
              <article class="car-card <?= e($categoryClass) ?>">
                <div class="car-image-box">
                  <img src="<?= e($imagePath) ?>" alt="<?= e($carName) ?>" class="car-image">
                  <span class="badge <?= $isAvailable ? 'badge-available' : 'badge-rented' ?>">
                    <?= $isAvailable ? 'Available' : 'Rented' ?>
                  </span>
                  <form
    method="POST"
    action="cars.php"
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
                <div class="car-body">
                  <div class="car-info">
                    <h3><?= e($carName) ?></h3>
                    <p class="car-desc"><?= e($car['description']) ?></p>
                    <div class="car-specs">
                      <div class="spec-item">
                        <i class="fa-solid fa-user"></i>
                        <span><?= e($car['seating_capacity']) ?> Seats</span>
                      </div>
                      <div class="spec-item">
                        <i class="fa-solid fa-gear"></i>
                        <span><?= e($car['transmission']) ?></span>
                      </div>
                      <div class="spec-item">
                        <i class="<?= getFuelIcon($car['fuel_type']) ?>"></i>
                        <span><?= e($car['fuel_type']) ?></span>
                      </div>
                      <div class="spec-item">
                        <i class="fa-solid fa-calendar"></i>
                        <span><?= e($car['year']) ?></span>
                      </div>
                    </div>
                  </div>
                  <footer class="car-footer">
                    <div class="car-price">
                      <span class="price-label">Daily Rate</span>
                      <div class="price-value">
                        <strong><?= number_format((float)$car['price_per_day']) ?> ETB</strong>
                        <span>/day</span>
                      </div>
                    </div>
                    <div class="car-actions">
                      <a href="car-details.php?id=<?= (int)$car['car_id'] ?>" class="btn btn-outline btn-sm">Details</a>
                      <a href="booking.php?id=<?= (int)$car['car_id'] ?>" class="btn btn-primary btn-sm">Rent Now</a>
                    </div>
                  </footer>
                </div>
              </article>
            <?php endforeach; ?>
          <?php else: ?>
            <p>No featured cars are available at the moment.</p>
          <?php endif; ?>
        </div>
        <div class="center-button-wrap">
          <a href="cars.php" class="btn btn-outline btn-lg">
            <span>View All Cars</span>
            <i class="fa-solid fa-arrow-right"></i>
          </a>
        </div>
      </div>
    </section>

    <!-- Why Choose Us -->
    <section id="why-choose-us" class="section section-alt">
      <div class="container">
        <div class="section-header">
          <h2>Why Choose Us?</h2>
          <p>Built for business travelers and families who expect dependable vehicles, clear rates, and responsive service at every pickup.</p>
        </div>
        <div class="features-grid">
          <div class="feature-item">
            <div class="feature-icon"><i class="fa-solid fa-money-bill-wave"></i></div>
            <h3>Affordable Pricing</h3>
            <p>Transparent and competitive rental prices.</p>
          </div>
          <div class="feature-item">
            <div class="feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <h3>Well-Maintained Vehicles</h3>
            <p>Reliable and comfortable vehicles.</p>
          </div>
          <div class="feature-item">
            <div class="feature-icon"><i class="fa-solid fa-calendar-check"></i></div>
            <h3>Easy Online Booking</h3>
            <p>Book your preferred car with a simple process.</p>
          </div>
          <div class="feature-item">
            <div class="feature-icon"><i class="fa-solid fa-headset"></i></div>
            <h3>Customer Support</h3>
            <p>Friendly assistance whenever you need it.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="section">
      <div class="container">
        <div class="section-header">
          <h2>Rent a Car in Three Simple Steps</h2>
        </div>
        <div class="steps-grid">
          <div class="step-item step-active">
            <div class="step-label">
              <i class="fa-solid fa-car step-icon-blue"></i>
              <span class="step-number step-number-blue">Step 1</span>
            </div>
            <h3>Choose Your Car</h3>
            <p>Browse our vehicles and select the one that suits your needs.</p>
          </div>
          <div class="step-item">
            <div class="step-label">
              <i class="fa-solid fa-pen-to-square"></i>
              <span class="step-number">Step 2</span>
            </div>
            <h3>Make Your Booking</h3>
            <p>Select your rental dates and submit your booking.</p>
          </div>
          <div class="step-item">
            <div class="step-label">
              <i class="fa-solid fa-key"></i>
              <span class="step-number">Step 3</span>
            </div>
            <h3>Enjoy Your Journey</h3>
            <p>Pick up your vehicle and enjoy your trip.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Call To Action -->
    <section class="cta-section">
      <div class="container cta-inner">
        <div class="cta-text">
          <h2>Ready for Your Next Journey?</h2>
          <p>Find the right vehicle for your next trip and enjoy a simple, comfortable rental experience.</p>
        </div>
        <div class="cta-action">
          <a href="cars.php" class="btn btn-primary btn-lg">
            <span>Browse Our Cars</span>
            <i class="fa-solid fa-arrow-right"></i>
          </a>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer id="contact" class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-company">
          <a href="#top" class="footer-brand">
            <span class="footer-logo"><i class="fa-solid fa-car-side"></i></span>
            <span>TanaCarRental</span>
          </a>
          <p class="footer-desc">Reliable commercial car rentals with transparent daily pricing, well-maintained vehicles, and dedicated customer care.</p>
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
            <li><a href="#top">Home</a></li>
            <li><a href="cars.php">Our Cars</a></li>
            <li><a href="about.php">About Us</a></li>
            <li><a href="contact.php">Contact Us</a></li>
          </ul>
        </div>
        <div class="footer-contact">
          <h3>Contact Information</h3>
          <ul>
            <li><i class="fa-solid fa-phone"></i><span>+251972058707</span></li>
            <li><i class="fa-solid fa-envelope"></i><span>TanaCarRental@gmail.com</span></li>
            <li><i class="fa-solid fa-location-dot"></i><span>Bahir Dar, Ethiopia</span></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <p>&copy; 2026 TanaCarRental. All rights reserved.</p>
        <p>Commercial Car Rental Management System</p>
      </div>
    </div>
  </footer>

  <script src="../js/script.js?v=2"></script>
  <script src="../js/cars-wishlist.js"></script>
</body>
</html>
