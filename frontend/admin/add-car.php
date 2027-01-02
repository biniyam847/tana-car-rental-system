<?php
session_start();

require_once __DIR__ . "/../../config/database.php";

/* =========================================
   ADMIN AUTHENTICATION
========================================= */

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

/* =========================================
   HELPER FUNCTION
========================================= */

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

/* =========================================
   CSRF TOKEN
========================================= */

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* =========================================
   FORM DATA AND MESSAGES
========================================= */

$errors = [];

$formData = [
    "brand" => "",
    "model" => "",
    "plate_number" => "",
    "year" => "",
    "category_id" => "",
    "transmission" => "",
    "fuel_type" => "",
    "seating_capacity" => "",
    "price_per_day" => "",
    "description" => "",
    "availability_status" => "available"
];

/* =========================================
   LOAD CATEGORIES
========================================= */

$categoryQuery = $conn->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name ASC
");

if (!$categoryQuery) {
    error_log($conn->error);
    exit("Unable to retrieve car categories.");
}

$categories = $categoryQuery->fetch_all(MYSQLI_ASSOC);

/* =========================================
   FORM SUBMISSION
========================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    foreach ($formData as $field => $defaultValue) {
        $formData[$field] = trim($_POST[$field] ?? $defaultValue);
    }

    /* CSRF validation */

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $errors[] = "Invalid form submission. Please refresh the page and try again.";
    }

    /* Basic vehicle information */

    if ($formData["brand"] === "") {
        $errors[] = "Brand is required.";
    }

    if ($formData["model"] === "") {
        $errors[] = "Model is required.";
    }

    if ($formData["plate_number"] === "") {
        $errors[] = "Registration plate number is required.";
    }

    if ($formData["year"] === "") {
        $errors[] = "Manufacturing year is required.";
    } elseif (
        !filter_var($formData["year"], FILTER_VALIDATE_INT) ||
        (int) $formData["year"] < 1900 ||
        (int) $formData["year"] > ((int) date("Y") + 1)
    ) {
        $errors[] = "Enter a valid manufacturing year.";
    }

    /* Category validation */

    $categoryId = filter_var(
        $formData["category_id"],
        FILTER_VALIDATE_INT
    );

    $validCategoryIds = array_column($categories, "category_id");

    if (
        $categoryId === false ||
        !in_array($categoryId, array_map("intval", $validCategoryIds), true)
    ) {
        $errors[] = "Please select a valid vehicle category.";
    }

    /* Vehicle specifications */

    $allowedTransmissions = ["Automatic", "Manual"];

    if (!in_array($formData["transmission"], $allowedTransmissions, true)) {
        $errors[] = "Please select a valid transmission type.";
    }

    $allowedFuelTypes = ["Petrol", "Diesel", "Hybrid", "Electric"];

    if (!in_array($formData["fuel_type"], $allowedFuelTypes, true)) {
        $errors[] = "Please select a valid fuel type.";
    }

    $seatingCapacity = filter_var(
        $formData["seating_capacity"],
        FILTER_VALIDATE_INT
    );

    if (
        $seatingCapacity === false ||
        $seatingCapacity < 1 ||
        $seatingCapacity > 20
    ) {
        $errors[] = "Seating capacity must be between 1 and 20.";
    }

    /* Rental information */

    if (
        $formData["price_per_day"] === "" ||
        !is_numeric($formData["price_per_day"]) ||
        (float) $formData["price_per_day"] <= 0
    ) {
        $errors[] = "Enter a valid daily rental price.";
    }

    $allowedStatuses = ["available", "maintenance"];

    if (!in_array($formData["availability_status"], $allowedStatuses, true)) {
        $errors[] = "Please select a valid vehicle status.";
    }

    /* Plate number validation */

    if ($formData["plate_number"] !== "") {

        $plateQuery = $conn->prepare("
            SELECT car_id
            FROM cars
            WHERE plate_number = ?
            LIMIT 1
        ");

        if (!$plateQuery) {
            error_log($conn->error);
            $errors[] = "Unable to validate the registration number.";
        } else {
            $plateQuery->bind_param("s", $formData["plate_number"]);
            $plateQuery->execute();

            $existingPlate = $plateQuery->get_result()->fetch_assoc();

            $plateQuery->close();

            if ($existingPlate) {
                $errors[] = "This registration number is already assigned to another vehicle.";
            }
        }
    }

    /* Image upload validation */

    $imagePath = null;
    $uploadedImagePath = null;

    if (
        isset($_FILES["car_image"]) &&
        $_FILES["car_image"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        $image = $_FILES["car_image"];

        if ($image["error"] !== UPLOAD_ERR_OK) {
            $errors[] = "There was a problem uploading the vehicle image.";
        } elseif ($image["size"] > 5 * 1024 * 1024) {
            $errors[] = "Vehicle image must not exceed 5 MB.";
        } else {

            $allowedMimeTypes = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($fileInfo, $image["tmp_name"]);
            finfo_close($fileInfo);

            if (!isset($allowedMimeTypes[$mimeType])) {
                $errors[] = "Only JPG, PNG, and WebP images are allowed.";
            } elseif (getimagesize($image["tmp_name"]) === false) {
                $errors[] = "The uploaded file is not a valid image.";
            } else {

                $uploadDirectory = __DIR__ . "/../images/cars/";

                if (
                    !is_dir($uploadDirectory) &&
                    !mkdir($uploadDirectory, 0755, true)
                ) {
                    $errors[] = "Unable to prepare the vehicle image directory.";
                } else {

                    $extension = $allowedMimeTypes[$mimeType];

                    $fileName = bin2hex(random_bytes(16)) . "." . $extension;

                    $destination = $uploadDirectory . $fileName;

                    if (move_uploaded_file($image["tmp_name"], $destination)) {
                        $imagePath = "images/cars/" . $fileName;
                        $uploadedImagePath = $destination;
                    } else {
                        $errors[] = "Unable to save the uploaded vehicle image.";
                    }
                }
            }
        }
    }

    /* =========================================
       INSERT VEHICLE
    ========================================= */

    if (empty($errors)) {

        $brand = $formData["brand"];
        $model = $formData["model"];
        $plateNumber = $formData["plate_number"];
        $year = (int) $formData["year"];
        $transmission = $formData["transmission"];
        $fuelType = $formData["fuel_type"];
        $pricePerDay = (float) $formData["price_per_day"];
        $description = $formData["description"];
        $availabilityStatus = $formData["availability_status"];

        $featured = 0;

        $insertQuery = $conn->prepare("
            INSERT INTO cars (
                brand,
                model,
                plate_number,
                year,
                category_id,
                transmission,
                fuel_type,
                seating_capacity,
                price_per_day,
                description,
                image,
                availability_status,
                featured
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$insertQuery) {

            error_log($conn->error);
            $errors[] = "Unable to prepare vehicle registration.";

        } else {

            $insertQuery->bind_param(
                "sssiissidsssi",
                $brand,
                $model,
                $plateNumber,
                $year,
                $categoryId,
                $transmission,
                $fuelType,
                $seatingCapacity,
                $pricePerDay,
                $description,
                $imagePath,
                $availabilityStatus,
                $featured
            );

            if ($insertQuery->execute()) {

                $insertQuery->close();

                $_SESSION["success_message"] =
                    "Vehicle successfully added to your fleet.";

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: manage-cars.php");
                exit;

            } else {

                error_log($insertQuery->error);

                $errors[] = "Unable to save the vehicle. Please try again.";

                $insertQuery->close();

                // Remove the uploaded image if database insertion failed.
                if ($uploadedImagePath && file_exists($uploadedImagePath)) {
                    unlink($uploadedImagePath);
                }
            }
        }

        if (!empty($errors) && $uploadedImagePath && file_exists($uploadedImagePath)) {
            unlink($uploadedImagePath);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add New Car | TanaCarRental</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../css/admin/dashboard.css">
    <link rel="stylesheet" href="../css/admin/add-car.css">
</head>

<body>

<div class="dashboard-layout">

    <!-- ADMIN SIDEBAR -->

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

    <!-- MAIN CONTENT -->

    <div class="dashboard-content">

        <!-- HEADER -->

        <header class="dashboard-header">

            <div class="header-left">

                <button type="button" id="sidebar-toggle" class="sidebar-toggle">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <h2 class="header-page-title">Add New Car</h2>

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

        <!-- PAGE CONTENT -->

        <main class="dashboard-main add-car-main">

            <!-- BREADCRUMB -->

            <div class="add-car-breadcrumb">

                <a href="dashboard.php">Dashboard</a>

                <i class="fa-solid fa-chevron-right"></i>

                <a href="manage-cars.php">Manage Cars</a>

                <i class="fa-solid fa-chevron-right"></i>

                <span>Add New Car</span>

            </div>

            <!-- PAGE HEADING -->

            <section class="add-car-heading">

                <div>
                    <h1>Add New Car</h1>

                    <p>
                        Register a new vehicle and add it to your rental fleet.
                    </p>
                </div>

            </section>

            <!-- VALIDATION ERRORS -->

            <?php if (!empty($errors)): ?>

                <div class="add-car-error-message">

                    <i class="fa-solid fa-circle-exclamation"></i>

                    <div>
                        <strong>Please correct the following errors:</strong>

                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                </div>

            <?php endif; ?>

            <!-- ADD CAR FORM -->

            <form
                action="add-car.php"
                method="POST"
                enctype="multipart/form-data"
                id="add-car-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION["csrf_token"]) ?>"
                >

                <!-- BASIC INFORMATION -->

                <section class="add-car-section">

                    <div class="add-car-section-heading">

                        <div class="add-car-section-icon">
                            <i class="fa-solid fa-car"></i>
                        </div>

                        <div>
                            <h2>Basic Vehicle Information</h2>
                            <p>Enter the vehicle's identification information.</p>
                        </div>

                    </div>

                    <div class="add-car-form-grid">

                        <div class="add-car-field">

                            <label for="brand">Brand *</label>

                            <input
                                type="text"
                                id="brand"
                                name="brand"
                                placeholder="e.g. Toyota"
                                value="<?= e($formData["brand"]) ?>"
                                maxlength="100"
                                required
                            >

                        </div>

                        <div class="add-car-field">

                            <label for="model">Model *</label>

                            <input
                                type="text"
                                id="model"
                                name="model"
                                placeholder="e.g. Corolla"
                                value="<?= e($formData["model"]) ?>"
                                maxlength="100"
                                required
                            >

                        </div>

                        <div class="add-car-field">

                            <label for="year">Manufacturing Year *</label>

                            <input
                                type="number"
                                id="year"
                                name="year"
                                placeholder="e.g. 2022"
                                value="<?= e($formData["year"]) ?>"
                                min="1900"
                                max="<?= (int) date("Y") + 1 ?>"
                                required
                            >

                        </div>

                        <div class="add-car-field">

                            <label for="plate_number">Registration / Plate Number *</label>

                            <input
                                type="text"
                                id="plate_number"
                                name="plate_number"
                                placeholder="e.g. AA-45678"
                                value="<?= e($formData["plate_number"]) ?>"
                                maxlength="50"
                                required
                            >

                        </div>

                        <div class="add-car-field">

                            <label for="category_id">Vehicle Category *</label>

                            <select id="category_id" name="category_id" required>

                                <option value="">Select category</option>

                                <?php foreach ($categories as $category): ?>

                                    <option
                                        value="<?= (int) $category["category_id"] ?>"
                                        <?= (string) $formData["category_id"] === (string) $category["category_id"] ? "selected" : "" ?>
                                    >
                                        <?= e($category["category_name"]) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                </section>

                <!-- VEHICLE SPECIFICATIONS -->

                <section class="add-car-section">

                    <div class="add-car-section-heading">

                        <div class="add-car-section-icon">
                            <i class="fa-solid fa-gears"></i>
                        </div>

                        <div>
                            <h2>Vehicle Specifications</h2>
                            <p>Provide the main technical details of the vehicle.</p>
                        </div>

                    </div>

                    <div class="add-car-form-grid">

                        <div class="add-car-field">

                            <label for="transmission">Transmission *</label>

                            <select id="transmission" name="transmission" required>

                                <option value="">Select transmission</option>

                                <option value="Automatic" <?= $formData["transmission"] === "Automatic" ? "selected" : "" ?>>
                                    Automatic
                                </option>

                                <option value="Manual" <?= $formData["transmission"] === "Manual" ? "selected" : "" ?>>
                                    Manual
                                </option>

                            </select>

                        </div>

                        <div class="add-car-field">

                            <label for="fuel_type">Fuel Type *</label>

                            <select id="fuel_type" name="fuel_type" required>

                                <option value="">Select fuel type</option>

                                <?php foreach (["Petrol", "Diesel", "Hybrid", "Electric"] as $fuel): ?>

                                    <option
                                        value="<?= e($fuel) ?>"
                                        <?= $formData["fuel_type"] === $fuel ? "selected" : "" ?>
                                    >
                                        <?= e($fuel) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="add-car-field">

                            <label for="seating_capacity">Number of Seats *</label>

                            <input
                                type="number"
                                id="seating_capacity"
                                name="seating_capacity"
                                placeholder="e.g. 5"
                                value="<?= e($formData["seating_capacity"]) ?>"
                                min="1"
                                max="20"
                                required
                            >

                        </div>

                    </div>

                </section>

                <!-- RENTAL INFORMATION -->

                <section class="add-car-section">

                    <div class="add-car-section-heading">

                        <div class="add-car-section-icon">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </div>

                        <div>
                            <h2>Rental Information</h2>
                            <p>Set the daily rental price and initial availability.</p>
                        </div>

                    </div>

                    <div class="add-car-form-grid">

                        <div class="add-car-field">

                            <label for="price_per_day">Daily Rental Price (ETB) *</label>

                            <input
                                type="number"
                                id="price_per_day"
                                name="price_per_day"
                                placeholder="e.g. 2500"
                                value="<?= e($formData["price_per_day"]) ?>"
                                min="0.01"
                                step="0.01"
                                required
                            >

                        </div>

                        <div class="add-car-field">

                            <label for="availability_status">Initial Vehicle Status *</label>

                            <select
                                id="availability_status"
                                name="availability_status"
                                required
                            >

                                <option
                                    value="available"
                                    <?= $formData["availability_status"] === "available" ? "selected" : "" ?>
                                >
                                    Available
                                </option>

                                <option
                                    value="maintenance"
                                    <?= $formData["availability_status"] === "maintenance" ? "selected" : "" ?>
                                >
                                    Maintenance
                                </option>

                            </select>

                        </div>

                        <div class="add-car-field full-width">

                            <label for="description">Vehicle Description</label>

                            <textarea
                                id="description"
                                name="description"
                                rows="4"
                                placeholder="Enter additional information about this vehicle..."
                            ><?= e($formData["description"]) ?></textarea>

                        </div>

                    </div>

                </section>

                <!-- VEHICLE IMAGE -->

                <section class="add-car-section">

                    <div class="add-car-section-heading">

                        <div class="add-car-section-icon">
                            <i class="fa-solid fa-image"></i>
                        </div>

                        <div>
                            <h2>Vehicle Image</h2>
                            <p>Upload a clear image of the vehicle.</p>
                        </div>

                    </div>

                    <div class="car-image-upload-area" id="car-image-upload-area">

                        <input
                            type="file"
                            id="car_image"
                            name="car_image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            hidden
                        >

                        <div class="car-image-upload-content" id="car-image-upload-content">

                            <div class="car-image-upload-icon">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </div>

                            <h3>Drag and drop your vehicle image here</h3>

                            <p>or</p>

                            <button
                                type="button"
                                class="browse-image-button"
                                id="browse-image-button"
                            >
                                Browse Image
                            </button>

                            <span>JPG, PNG or WebP · Maximum size 5 MB</span>

                        </div>

                        <div class="car-image-preview" id="car-image-preview" hidden>

                            <img
                                src=""
                                alt="Vehicle image preview"
                                id="car-image-preview-img"
                            >

                            <button
                                type="button"
                                id="remove-car-image"
                                class="remove-car-image"
                            >
                                <i class="fa-solid fa-trash"></i>
                                Remove Image
                            </button>

                        </div>

                    </div>

                </section>

                <!-- FORM ACTIONS -->

                <div class="add-car-form-actions">

                    <a href="manage-cars.php" class="cancel-add-car-button">
                        Cancel
                    </a>

                    <button type="submit" class="save-add-car-button">

                        <i class="fa-solid fa-plus"></i>

                        Add Vehicle

                    </button>

                </div>

            </form>

        </main>

        <!-- FOOTER -->

        <footer class="dashboard-footer">

            <p>&copy; 2026 TanaCarRental Admin Portal. All rights reserved.</p>

            <p>Bahir Dar Fleet Operations</p>

        </footer>

    </div>

</div>

<script src="../js/admin/dashboard.js"></script>
<script src="../js/admin/add-car.js"></script>

</body>
</html>

<?php
$conn->close();
?>