<?php
session_start();

require_once __DIR__ . "/../../config/database.php";

// Get the selected car ID from the URL.
$car_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($car_id <= 0) {
    die("Invalid car selection.");
}

// Escape output safely.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Retrieve the selected car and its category from MySQL.
$sql = "SELECT cars.*, categories.category_name
        FROM cars
        INNER JOIN categories
            ON cars.category_id = categories.category_id
        WHERE cars.car_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $car_id);
$stmt->execute();
$result = $stmt->get_result();
$car = $result->fetch_assoc();
$stmt->close();

if (!$car) {
    die("The selected car was not found.");
}

// Retrieve active rental locations from MySQL.
$locations_sql = "SELECT location_id, location_name, additional_fee
                  FROM locations
                  WHERE status = 'active'
                  ORDER BY location_id ASC";

$locations_result = $conn->query($locations_sql);

if (!$locations_result) {
    die("Unable to retrieve rental locations.");
}

$locations = [];

while ($location = $locations_result->fetch_assoc()) {
    $locations[] = $location;
}

// Prepare car information.
$car_name = $car['brand'] . " " . $car['model'];
$daily_rate = (float) $car['price_per_day'];
$car_image = "../" . $car['image'];
$car_available = strtolower($car['availability_status']) === 'available';

// Default form values.
$today = date("Y-m-d");
$default_return = date("Y-m-d", strtotime("+3 days"));

$pickup_location_id = isset($_POST['pickup_location_id'])
    ? (int) $_POST['pickup_location_id']
    : (int) ($locations[0]['location_id'] ?? 0);

$return_location_id = isset($_POST['return_location_id'])
    ? (int) $_POST['return_location_id']
    : (int) ($locations[0]['location_id'] ?? 0);

$pickup_date = $_POST['pickup_date'] ?? $today;
$return_date = $_POST['return_date'] ?? $default_return;
$pickup_time = $_POST['pickup_time'] ?? '09:00';
$return_time = $_POST['return_time'] ?? '09:00';

// Price summary values. They are populated only after PHP calculates the price.
$price_calculated = false;
$errors = [];
$rental_days = 0;
$base_rental_cost = 0;
$pickup_fee = 0;
$return_fee = 0;
$location_fee = 0;
$final_total = 0;
$pickup_location_name = '';
$return_location_name = '';

// PHP handles the Calculate Price form submission.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!$car_available) {
        $errors[] = "This vehicle is currently unavailable.";
    }

    // Validate the submitted location IDs against active database locations.
    $location_sql = "SELECT location_id, location_name, additional_fee
                     FROM locations
                     WHERE status = 'active'
                       AND location_id IN (?, ?)";

    $location_stmt = $conn->prepare($location_sql);
    $location_stmt->bind_param(
        "ii",
        $pickup_location_id,
        $return_location_id
    );
    $location_stmt->execute();
    $location_result = $location_stmt->get_result();

    $selected_locations = [];

    while ($row = $location_result->fetch_assoc()) {
        $selected_locations[(int) $row['location_id']] = $row;
    }

    $location_stmt->close();

    if (!isset($selected_locations[$pickup_location_id])) {
        $errors[] = "Please select a valid active pickup location.";
    }

    if (!isset($selected_locations[$return_location_id])) {
        $errors[] = "Please select a valid active return location.";
    }

    // Validate date format and date order.
    $pickup_date_object = DateTime::createFromFormat('!Y-m-d', $pickup_date);
    $return_date_object = DateTime::createFromFormat('!Y-m-d', $return_date);

    $valid_pickup_date = $pickup_date_object
        && $pickup_date_object->format('Y-m-d') === $pickup_date;

    $valid_return_date = $return_date_object
        && $return_date_object->format('Y-m-d') === $return_date;

    if (!$valid_pickup_date) {
        $errors[] = "Please enter a valid pickup date.";
    } elseif ($pickup_date < $today) {
        $errors[] = "Pickup date cannot be earlier than today.";
    }

    if (!$valid_return_date) {
        $errors[] = "Please enter a valid return date.";
    }

    if ($valid_pickup_date && $valid_return_date) {
        if ($return_date_object <= $pickup_date_object) {
            $errors[] = "Return date must be after pickup date.";
        } else {
            $rental_days = (int) $pickup_date_object
                ->diff($return_date_object)
                ->days;
        }
    }

    // Validate the time fields.
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $pickup_time)) {
        $errors[] = "Please enter a valid pickup time.";
    }

    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $return_time)) {
        $errors[] = "Please enter a valid return time.";
    }

    // Calculate only when all submitted information is valid.
    if (empty($errors)) {
        $pickup_location = $selected_locations[$pickup_location_id];
        $return_location = $selected_locations[$return_location_id];

        // Prices and fees come from MySQL, not from submitted browser values.
        $pickup_fee = (float) $pickup_location['additional_fee'];
        $return_fee = (float) $return_location['additional_fee'];

        $pickup_location_name = $pickup_location['location_name'];
        $return_location_name = $return_location['location_name'];

        $base_rental_cost = $daily_rate * $rental_days;
        $location_fee = $pickup_fee + $return_fee;
        $final_total = $base_rental_cost + $location_fee;

        $price_calculated = true;

        // Save the validated details temporarily for the future PHP login flow.
        // Login and signup are currently HTML pages, so no booking is saved yet.
        if (isset($_POST['confirm_booking'])) {
            $_SESSION['pending_booking'] = [
                'car_id' => $car_id,
                'pickup_location_id' => $pickup_location_id,
                'return_location_id' => $return_location_id,
                'pickup_date' => $pickup_date,
                'return_date' => $return_date,
                'pickup_time' => $pickup_time,
                'return_time' => $return_time,
                'rental_days' => $rental_days,
                'daily_rate' => $daily_rate,
                'pickup_fee' => $pickup_fee,
                'return_fee' => $return_fee,
                'location_fee' => $location_fee,
                'total_amount' => $final_total
            ];

            header('Location: login.html?redirect=booking');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        Complete Your Booking — TanaCarRental
    </title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/booking.css">
</head>

<body id="top">

    <!-- Header -->
    <header class="site-header">
        <div class="container header-inner">
            <a href="index.php">
                <img
                    src="../images/logo/logo (2).png"
                    alt="TanaCarRental logo"
                    class="brand-logo">
            </a>
            <nav class="main-nav">
                <a href="index.php" class="nav-link">
                    Home
                </a>
                <a href="cars.php" class="nav-link active">
                    Our Cars
                </a>
                <a href="about.html" class="nav-link">
                    About Us
                </a>
                <a href="contact.html" class="nav-link">
                    Contact
                </a>
            </nav>
            <div class="header-actions">
                <a href="login.html" class="btn btn-ghost">
                    Login
                </a>
                <a href="signup.html" class="btn btn-primary">
                    Sign Up
                </a>
            </div>
            <button
                type="button"
                id="mobile-menu-toggle"
                class="mobile-menu-toggle">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
        <div id="mobile-nav" class="mobile-nav">
            <nav class="mobile-nav-links">
                <a href="index.php" class="nav-link">
                    Home
                </a>
                <a href="cars.php" class="nav-link active">
                    Our Cars
                </a>
                <a href="about.html" class="nav-link">
                    About Us
                </a>
                <a href="contact.html" class="nav-link">
                    Contact
                </a>
            </nav>
            <div class="mobile-nav-actions">
                <a href="login.html" class="btn btn-ghost">
                    Login
                </a>
                <a href="signup.html" class="btn btn-primary">
                    Sign Up
                </a>
            </div>
        </div>
    </header>

    <main class="booking-main">

        <!-- Breadcrumb -->
        <div class="breadcrumb-bar booking-breadcrumb">
            <div class="container">
                <ul class="breadcrumb-list">
                    <li>
                        <a href="index.php">Home</a>
                    </li>
                    <li class="breadcrumb-sep">/</li>
                    <li>
                        <a href="cars.php">Our Cars</a>
                    </li>
                    <li class="breadcrumb-sep">/</li>
                    <li>
                        <a
                            id="breadcrumb-details-link"
                            href="car-details.php?id=<?php echo $car_id; ?>">
                            Car Details
                        </a>
                    </li>
                    <li class="breadcrumb-sep">/</li>
                    <li class="breadcrumb-current">
                        Booking
                    </li>
                </ul>
            </div>
        </div>

        <!-- Booking Introduction -->
        <section class="booking-intro">
            <div class="container">
                <div class="booking-intro-text">
                    <h1>Complete Your Booking</h1>
                    <p>
                        You're one step away from booking your next journey.
                    </p>
                </div>
            </div>
        </section>

        <!-- Booking Workspace -->
        <section class="booking-workspace">
            <div class="container">
                <div class="booking-grid">

                    <!-- Booking Form -->
                    <div class="booking-form-col">
                        <form
                            id="booking-form"
                            class="booking-card booking-form"
                            action="booking.php?id=<?php echo $car_id; ?>#rental-price-summary"
                            method="POST">

                            <input
                                type="hidden"
                                name="car_id"
                                value="<?php echo $car_id; ?>">

                            <div class="booking-card-head">
                                <h2>Rental Schedule &amp; Locations</h2>
                                <p>
                                    Choose your pickup and return locations,
                                    dates, and times.
                                </p>
                            </div>

                            <!-- Pickup Location -->
                            <div class="form-group">
                                <label
                                    for="booking-pickup-location"
                                    class="field-label">
                                    Pickup Location
                                </label>
                                <div class="input-with-icon">
                                    <i class="fa-solid fa-location-dot input-icon"></i>
                                    <select
                                        id="booking-pickup-location"
                                        name="pickup_location_id"
                                        class="form-control"
                                        required>
                                        <?php foreach ($locations as $location): ?>
                                            <option
                                                value="<?php echo (int) $location['location_id']; ?>"
                                                <?php echo $pickup_location_id === (int) $location['location_id'] ? 'selected' : ''; ?>>
                                                <?php echo e($location['location_name']); ?>
                                                —
                                                <?php echo number_format((float) $location['additional_fee']); ?>
                                                ETB Fee
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <p class="field-help">
                                    Select where you want to collect the vehicle.
                                </p>
                            </div>

                            <!-- Pickup Date and Time -->
                            <div class="booking-two-col">
                                <div class="form-group">
                                    <label
                                        for="booking-pickup-date"
                                        class="field-label">
                                        Pickup Date
                                    </label>
                                    <input
                                        id="booking-pickup-date"
                                        name="pickup_date"
                                        type="date"
                                        min="<?php echo e($today); ?>"
                                        value="<?php echo e($pickup_date); ?>"
                                        class="form-control form-control-plain"
                                        required>
                                </div>
                                <div class="form-group">
                                    <label
                                        for="booking-pickup-time"
                                        class="field-label">
                                        Pickup Time
                                    </label>
                                    <input
                                        id="booking-pickup-time"
                                        name="pickup_time"
                                        type="time"
                                        value="<?php echo e($pickup_time); ?>"
                                        class="form-control form-control-plain"
                                        required>
                                </div>
                            </div>

                            <!-- Return Location -->
                            <div class="form-group">
                                <label
                                    for="booking-return-location"
                                    class="field-label">
                                    Return Location
                                </label>
                                <div class="input-with-icon">
                                    <i class="fa-solid fa-location-dot input-icon"></i>
                                    <select
                                        id="booking-return-location"
                                        name="return_location_id"
                                        class="form-control"
                                        required>
                                        <?php foreach ($locations as $location): ?>
                                            <option
                                                value="<?php echo (int) $location['location_id']; ?>"
                                                <?php echo $return_location_id === (int) $location['location_id'] ? 'selected' : ''; ?>>
                                                <?php echo e($location['location_name']); ?>
                                                —
                                                <?php echo number_format((float) $location['additional_fee']); ?>
                                                ETB Fee
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <p class="field-help">
                                    Select where you want to return the vehicle.
                                </p>
                            </div>

                            <!-- Return Date and Time -->
                            <div class="booking-two-col">
                                <div class="form-group">
                                    <label
                                        for="booking-return-date"
                                        class="field-label">
                                        Return Date
                                    </label>
                                    <input
                                        id="booking-return-date"
                                        name="return_date"
                                        type="date"
                                        min="<?php echo e($today); ?>"
                                        value="<?php echo e($return_date); ?>"
                                        class="form-control form-control-plain"
                                        required>
                                </div>
                                <div class="form-group">
                                    <label
                                        for="booking-return-time"
                                        class="field-label">
                                        Return Time
                                    </label>
                                    <input
                                        id="booking-return-time"
                                        name="return_time"
                                        type="time"
                                        value="<?php echo e($return_time); ?>"
                                        class="form-control form-control-plain"
                                        required>
                                </div>
                            </div>

                            <!-- Availability Warning -->
                            <?php if (!$car_available): ?>
                                <div class="booking-alert booking-alert-warning">
                                    <i class="fa-solid fa-circle-info"></i>
                                    <p>
                                        This vehicle is currently marked
                                        unavailable. You cannot complete
                                        a booking for it at this time.
                                    </p>
                                </div>
                            <?php endif; ?>

                            <!-- PHP Validation Errors -->
                            <?php if (!empty($errors)): ?>
                                <div class="booking-alert booking-alert-error">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <div>
                                        <?php foreach ($errors as $error): ?>
                                            <p><?php echo e($error); ?></p>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                        </form>
                    </div>

                    <!-- Selected Car Information -->
                    <aside class="booking-car-col">
                        <div 
                        id="booking-summary"
                        class="booking-card booking-car-card">
                            <div class="booking-car-image-box">
                                <img
                                    id="booking-car-image"
                                    src="<?php echo e($car_image); ?>"
                                    alt="<?php echo e($car_name); ?>"
                                    class="booking-car-image">
                            </div>
                            <div class="booking-car-body">
                                <div class="booking-car-top">
                                    <div>
                                        <span class="detail-category">
                                            <?php echo e($car['category_name']); ?>
                                        </span>
                                        <h2
                                            id="booking-car-name"
                                            class="booking-car-name">
                                            <?php echo e($car_name); ?>
                                        </h2>
                                    </div>
                                    <div class="booking-car-rate-box">
                                        <strong id="booking-car-price">
                                            <?php echo number_format($daily_rate, 2); ?>
                                            ETB
                                        </strong>
                                        <span>per day</span>
                                    </div>
                                </div>

                                <!-- Car Specifications -->
                                <div class="booking-car-specs">
                                    <div class="booking-spec-item">
                                        <i class="fa-solid fa-gear"></i>
                                        <span id="booking-car-transmission">
                                            <?php echo e($car['transmission']); ?>
                                        </span>
                                    </div>
                                    <div class="booking-spec-item">
                                        <i class="fa-solid fa-user"></i>
                                        <span id="booking-car-seats">
                                            <?php echo (int) $car['seating_capacity']; ?>
                                            Seats
                                        </span>
                                    </div>
                                    <div class="booking-spec-item">
                                        <i class="fa-solid fa-gas-pump"></i>
                                        <span id="booking-car-fuel">
                                            <?php echo e($car['fuel_type']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </aside>

                    <!-- Booking Price Summary -->
                    <div class="booking-card booking-summary-card" id="rental-price-summary">
                        <h2 class="booking-summary-title">
                            Rental Price Summary
                        </h2>
                        <div class="booking-summary-grid">

                            <!-- Rental Price Summary -->
                            <dl class="booking-summary-list">
                                <div class="summary-row">
                                    <dt>Price per day</dt>
                                    <dd id="summary-daily-rate">
                                        <?php echo number_format($daily_rate, 2); ?> ETB
                                    </dd>
                                </div>
                                <div class="summary-row">
                                    <dt>Number of rental days</dt>
                                    <dd id="summary-duration">
                                        <?php echo $price_calculated
                                            ? e($rental_days . ($rental_days === 1 ? " Day" : " Days"))
                                            : "Not calculated"; ?>
                                    </dd>
                                </div>
                                <div class="summary-row">
                                    <dt>Base rental cost</dt>
                                    <dd id="summary-rental-total">
                                        <?php echo $price_calculated
                                            ? number_format($base_rental_cost, 2) . " ETB"
                                            : "—"; ?>
                                    </dd>
                                </div>
                                <div class="summary-row">
                                    <dt>Pickup location</dt>
                                    <dd id="summary-pickup-location">
                                        <?php echo $price_calculated
                                            ? e($pickup_location_name)
                                            : "—"; ?>
                                    </dd>
                                </div>
                                <div class="summary-row">
                                    <dt>Pickup fee</dt>
                                    <dd id="summary-pickup-fee">
                                        <?php echo $price_calculated
                                            ? number_format($pickup_fee, 2) . " ETB"
                                            : "—"; ?>
                                    </dd>
                                </div>
                                <div class="summary-row">
                                    <dt>Return location</dt>
                                    <dd id="summary-return-location">
                                        <?php echo $price_calculated
                                            ? e($return_location_name)
                                            : "—"; ?>
                                    </dd>
                                </div>
                                <div class="summary-row">
                                    <dt>Return fee</dt>
                                    <dd id="summary-return-fee">
                                        <?php echo $price_calculated
                                            ? number_format($return_fee, 2) . " ETB"
                                            : "—"; ?>
                                    </dd>
                                </div>
                                <div class="summary-row summary-row-total">
                                    <dt>Final total</dt>
                                    <dd id="summary-final-total">
                                        <?php echo $price_calculated
                                            ? number_format($final_total, 2) . " ETB"
                                            : "—"; ?>
                                    </dd>
                                </div>
                            </dl>

                            <!-- Booking Actions and Information -->
                            <div class="booking-summary-note-col">

                                <!-- Booking Buttons -->
                                <div class="booking-summary-action">
                                    <button
                                        type="submit"
                                        name="calculate_price"
                                        value="1"
                                        form="booking-form"
                                        class="btn btn-primary btn-lg btn-full"
                                        <?php echo !$car_available ? 'disabled' : ''; ?>>
                                        <i class="fa-solid fa-calculator"></i>
                                        Calculate Price
                                    </button>
                                    <?php if ($price_calculated): ?>
                                        <button
                                            type="submit"
                                            name="confirm_booking"
                                            value="1"
                                            form="booking-form"
                                            class="btn btn-primary btn-lg btn-full">
                                            <i class="fa-solid fa-check-circle"></i>
                                            Confirm Booking
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <!-- Booking Information -->
                                <p class="booking-summary-note">
                                    Choose your rental details and click Calculate
                                    Price to view your estimated rental cost, including
                                    any applicable location fees.
                                </p>
                            </div>
                        </div>
                    </div>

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
                        <span class="footer-logo">
                            <i class="fa-solid fa-car-side"></i>
                        </span>
                        <span>TanaCarRental</span>
                    </a>
                    <p class="footer-desc">
                        Reliable commercial car rentals with transparent
                        daily pricing, well-maintained vehicles, and
                        dedicated customer care.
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
                        <li>
                            <a href="index.php">Home</a>
                        </li>
                        <li>
                            <a href="cars.php">Our Cars</a>
                        </li>
                        <li>
                            <a href="about.html">About Us</a>
                        </li>
                        <li>
                            <a href="contact.html">Contact Us</a>
                        </li>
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
                            <span>TanaCarRental@gmail.com</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-location-dot"></i>
                            <span>Bahir Dar, Ethiopia</span>
                        </li>
                    </ul>
                </div>

            </div>

            <div class="footer-bottom">
                <p>
                    &copy; 2026 TanaCarRental. All rights reserved.
                </p>
                <p>
                    Commercial Car Rental Management System
                </p>
            </div>
        </div>
    </footer>

    <!-- Shared JavaScript -->
    <script src="../js/script.js"></script>

</body>
</html>