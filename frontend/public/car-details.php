<?php
require_once __DIR__ . "/../../config/database.php";

// Validate car ID
if (!isset($_GET['id']) || !ctype_digit($_GET['id']) || (int)$_GET['id'] <= 0) {
    die("Invalid car ID.");
}
$car_id = (int)$_GET['id'];

// Retrieve selected car
$sql = "SELECT cars.*, categories.category_name
        FROM cars
        INNER JOIN categories ON cars.category_id = categories.category_id
        WHERE cars.car_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $car_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Sorry, this vehicle does not exist.");
}
$car = $result->fetch_assoc();
$stmt->close();

// Retrieve similar cars
$similar_sql = "SELECT cars.car_id, cars.brand, cars.model, cars.year, cars.price_per_day, cars.image, cars.availability_status
                FROM cars
                WHERE cars.category_id = ?
                AND cars.car_id != ?
                AND cars.availability_status = 'available'
                ORDER BY cars.featured DESC, cars.car_id DESC
                LIMIT 3";
$similar_stmt = $conn->prepare($similar_sql);
$similar_stmt->bind_param("ii", $car['category_id'], $car_id);
$similar_stmt->execute();
$similar_result = $similar_stmt->get_result();
$similar_cars = [];
while ($similar_car = $similar_result->fetch_assoc()) {
    $similar_cars[] = $similar_car;
}
$similar_stmt->close();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$car_name = $car['brand'] . ' ' . $car['model'];
$car_image = "../" . $car['image'];
$car_price = number_format((float)$car['price_per_day']);
$is_available = strtolower($car['availability_status']) === 'available';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($car_name) ?> — Car Details | TanaCarRental</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/car-details.css">
</head>
<body id="top">
  <!-- Header -->
  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php">
        <img src="../images/logo/logo (2).png" alt="TanaCarRental logo" class="brand-logo">
      </a>
      <nav class="main-nav">
        <a href="index.php" class="nav-link">Home</a>
        <a href="cars.php" class="nav-link active">Our Cars</a>
        <a href="about.html" class="nav-link">About Us</a>
        <a href="contact.html" class="nav-link">Contact</a>
      </nav>
      <div class="header-actions">
        <a href="login.html" class="btn btn-ghost">Login</a>
        <a href="signup.html" class="btn btn-primary">Sign Up</a>
      </div>
      <button type="button" id="mobile-menu-toggle" class="mobile-menu-toggle">
        <i class="fa-solid fa-bars"></i>
      </button>
    </div>
    <div id="mobile-nav" class="mobile-nav">
      <nav class="mobile-nav-links">
        <a href="index.php" class="nav-link">Home</a>
        <a href="cars.php" class="nav-link active">Our Cars</a>
        <a href="about.html" class="nav-link">About Us</a>
        <a href="contact.html" class="nav-link">Contact</a>
      </nav>
      <div class="mobile-nav-actions">
        <a href="login.html" class="btn btn-ghost">Login</a>
        <a href="signup.html" class="btn btn-primary">Sign Up</a>
      </div>
    </div>
  </header>

  <main>
    <!-- Breadcrumb -->
    <div class="breadcrumb-bar">
      <div class="container">
        <ul class="breadcrumb-list">
          <li><a href="index.php">Home</a></li>
          <li class="breadcrumb-sep">/</li>
          <li><a href="cars.php">Our Cars</a></li>
          <li class="breadcrumb-sep">/</li>
          <li class="breadcrumb-current"><?= e($car_name) ?></li>
        </ul>
      </div>
    </div>

    <!-- Car Details -->
    <section class="section">
      <div class="container">
        <div class="detail-grid">
          <div class="detail-image-box">
            <img src="<?= e($car_image) ?>" alt="<?= e($car_name) ?>" class="detail-image">
          </div>
          <div class="detail-summary">
            <div class="detail-meta-row">
              <span class="detail-category"><?= e($car['category_name']) ?></span>
              <span class="detail-badge <?= $is_available ? 'badge-available' : 'badge-unavailable' ?>">
                <?= e(ucfirst($car['availability_status'])) ?>
              </span>
            </div>
            <div>
              <h1 class="detail-title"><?= e($car_name) ?></h1>
              <div class="detail-price-row">
                <strong><?= e($car_price) ?> ETB</strong>
                <span>/day</span>
              </div>
            </div>
            <p class="detail-desc"><?= e($car['description'] ?? 'No description available.') ?></p>
            <div class="detail-location-row">
              <i class="fa-solid fa-location-dot"></i>
              <span>Pickup and return at Company Office (Poly Road) or Bahir Dar Airport. Additional location fees may apply.</span>
            </div>
            <div class="detail-cta-wrap">
              <?php if ($is_available): ?>
                <a href="booking.php?id=<?= (int)$car['car_id'] ?>" class="btn btn-primary btn-lg">
                  <span>Rent Now</span>
                  <i class="fa-solid fa-arrow-right"></i>
                </a>
              <?php else: ?>
                <button class="btn btn-primary btn-lg" type="button" disabled>Currently Unavailable</button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Vehicle Specifications -->
    <section class="section section-alt">
      <div class="container detail-stack">
        <div>
          <h2 class="detail-section-title">Vehicle Specifications</h2>
          <div class="detail-specs-grid">
            <div class="detail-spec-card">
              <i class="fa-solid fa-gear"></i>
              <span class="detail-spec-label">Transmission</span>
              <strong class="detail-spec-value"><?= e($car['transmission']) ?></strong>
            </div>
            <div class="detail-spec-card">
              <i class="fa-solid fa-gas-pump"></i>
              <span class="detail-spec-label">Fuel Type</span>
              <strong class="detail-spec-value"><?= e($car['fuel_type']) ?></strong>
            </div>
            <div class="detail-spec-card">
              <i class="fa-solid fa-user"></i>
              <span class="detail-spec-label">Seats</span>
              <strong class="detail-spec-value"><?= (int)$car['seating_capacity'] ?> Seats</strong>
            </div>
            <div class="detail-spec-card">
              <i class="fa-solid fa-calendar"></i>
              <span class="detail-spec-label">Model Year</span>
              <strong class="detail-spec-value"><?= e($car['year']) ?></strong>
            </div>
            <div class="detail-spec-card">
              <i class="fa-solid fa-tag"></i>
              <span class="detail-spec-label">Category</span>
              <strong class="detail-spec-value"><?= e($car['category_name']) ?></strong>
            </div>
            <div class="detail-spec-card">
              <i class="fa-solid fa-money-bill"></i>
              <span class="detail-spec-label">Daily Rate</span>
              <strong class="detail-spec-value"><?= e($car_price) ?> ETB</strong>
            </div>
          </div>
        </div>
        <div>
          <h2 class="detail-section-title">Vehicle Description</h2>
          <p class="detail-desc"><?= e($car['description'] ?? 'No description available.') ?></p>
        </div>
      </div>
    </section>

    <!-- Similar Cars -->
    <section class="section section-alt">
      <div class="container">
        <h2 class="detail-section-title">Similar Cars</h2>
        <div class="similar-grid">
          <?php if (count($similar_cars) > 0): ?>
            <?php foreach ($similar_cars as $similar): ?>
              <article class="car-card">
                <div class="car-image-box">
                  <img src="<?= e('../' . $similar['image']) ?>" alt="<?= e($similar['brand'] . ' ' . $similar['model']) ?>" class="car-image">
                </div>
                <div class="similar-card-body">
                  <h3><?= e($similar['brand'] . ' ' . $similar['model']) ?></h3>
                  <footer class="similar-card-footer">
                    <div class="price-value">
                      <strong><?= number_format((float)$similar['price_per_day']) ?> ETB</strong>
                      <span>/day</span>
                    </div>
                    <a href="car-details.php?id=<?= (int)$similar['car_id'] ?>" class="btn btn-primary btn-sm">View Details</a>
                  </footer>
                </div>
              </article>
            <?php endforeach; ?>
          <?php else: ?>
            <p>No similar vehicles available.</p>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer id="contact" class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-company">
          <a href="index.php" class="footer-brand">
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
            <li><a href="index.php">Home</a></li>
            <li><a href="cars.php">Our Cars</a></li>
            <li><a href="about.html">About Us</a></li>
            <li><a href="contact.html">Contact Us</a></li>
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

  <script src="../js/script.js"></script>
</body>
</html>
