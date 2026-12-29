<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TanaCarRental</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/about.css">
</head>
<body id="top">

<header class="site-header">
    <div class="container header-inner">
      <a href="index.html">
        <img src="../images/logo/logo (2).png" alt="logo" class="brand-logo">
      </a>

      <nav class="main-nav">
        <a href="index.php" class="nav-link">Home</a>
        <a href="cars.php" class="nav-link">Our Cars</a>
        <a href="about.php" class="nav-link active">About Us</a>
        <a href="contact.php " class="nav-link">Contact</a>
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
        <a href="index.php" class="nav-link">Home</a>
        <a href="cars.php" class="nav-link">Our Cars</a>
        <a href="about.php" class="nav-link active">About Us</a>
        <a href="contact.php" class="nav-link">Contact</a>
      </nav>
      <div class="mobile-nav-actions">
        <a href="login.php" class="btn btn-ghost">Login</a>
        <a href="signup.php" class="btn btn-primary">Sign Up</a>
      </div>
    </div>
  </header>
  <main>

    <section class="section">
      <div class="container">
        <div class="story-grid">
          <div class="story-image-box">
            <img
              src="../images/cars/about-image.jpg"
              alt="PolyCarRental fleet of well-maintained sedans and SUVs parked outside the rental office"
              class="story-image"
            >
          </div>

          <div class="story-content">
            <h1>Our Story</h1>
            <p class="story-lead">
              TanaCarRental was founded in Bahir Dar to make renting a dependable vehicle
               straightforward, honest, and stress-free for both local residents and visiting travelers.
            </p>
            <p class="story-text">
              From our central office at Poly road to convenient pickups at Bahir Dar Airport, we maintain a diverse fleet of inspected sedans and SUVs backed by clear daily rates in ETB. Our digital booking system removes paperwork delays so you can choose the right vehicle, confirm your schedule, and get on the road with confidence.
            </p>
          </div>
        </div>
      </div>
    </section>
    <section class="section section-alt">
      <div class="container">
        <div class="section-header">
          <h2>Our Mission &amp; Vision</h2>
        </div>

        <div class="mission-grid">
          <article class="mission-card">
            <div class="mission-icon">
              <i class="fa-solid fa-flag"></i>
            </div>
            <h3>Our Mission</h3>
            <p>To provide reliable, affordable, and convenient vehicle rental services.</p>
          </article>

          <article class="mission-card">
            <div class="mission-icon">
              <i class="fa-solid fa-eye"></i>
            </div>
            <h3>Our Vision</h3>
            <p>To become a trusted and recognized car rental service provider.</p>
          </article>
        </div>
      </div>
    </section>
    <section class="section">
      <div class="container">
        <div class="section-header">
          <h2>Our Services</h2>
        </div>

        <div class="services-grid">
          <article class="service-card">
            <div class="service-icon">
              <i class="fa-solid fa-calendar-day"></i>
            </div>
            <h3>Daily Car Rentals</h3>
            <p>Flexible day-by-day rentals for city errands, appointments, and short stays in Bahir Dar.</p>
          </article>

          <article class="service-card">
            <div class="service-icon">
              <i class="fa-solid fa-briefcase"></i>
            </div>
            <h3>Business and Corporate Rentals</h3>
            <p>Dependable executive sedans and SUVs for corporate teams, meetings, and official travel.</p>
          </article>

          <article class="service-card">
            <div class="service-icon">
              <i class="fa-solid fa-users"></i>
            </div>
            <h3>Family and Personal Travel</h3>
            <p>Spacious, comfortable vehicles with ample luggage room for family trips and weekend getaways.</p>
          </article>

          <article class="service-card">
            <div class="service-icon">
              <i class="fa-solid fa-plane-arrival"></i>
            </div>
            <h3>Airport Pickup and Drop-off</h3>
            <p>Convenient vehicle handover at Bahir Dar Airport or free pickup at our Poly headquarters.</p>
          </article>
        </div>
      </div>
    </section>
    <section class="section about-cta-section">
      <div class="container">
        <div class="about-cta-box">
          <div class="about-cta-text">
            <h2>Ready to Find Your Perfect Ride?</h2>
            <p>Explore our vehicles and discover a better way to travel.</p>
          </div>
          <a href="cars.php" class="btn btn-primary btn-lg">
            <span>Explore Our Cars</span>
            <i class="fa-solid fa-arrow-right"></i>
          </a>
        </div>
      </div>
    </section>

  </main>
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
            Reliable commercial car rentals with transparent daily pricing, well-maintained vehicles, and dedicated customer care.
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
              <span>Bahir Dar,Ethiopia</span>
            </li>
          </ul>
        </div>

      </div>

      <div class="footer-bottom">
        <p>&copy; 2026 PolyCarRental. All rights reserved.</p>
        <p>Commercial Car Rental Management System</p>
      </div>
    </div>
  </footer>
<script src="../js/script.js"></script>
</body>
</html>