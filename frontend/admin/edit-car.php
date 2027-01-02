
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
   GET CAR ID
========================================= */

$carId = filter_var(
    $_GET["id"] ?? $_POST["car_id"] ?? "",
    FILTER_VALIDATE_INT
);

if ($carId === false || $carId === null || $carId < 1) {
    header("Location: manage-cars.php");
    exit;
}

/* =========================================
   LOAD SELECTED CAR
========================================= */

$carQuery = $conn->prepare("
    SELECT
        car_id,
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
        availability_status
    FROM cars
    WHERE car_id = ?
    LIMIT 1
");

if (!$carQuery) {
    error_log($conn->error);
    exit("Unable to prepare vehicle information.");
}

$carQuery->bind_param("i", $carId);
$carQuery->execute();

$car = $carQuery->get_result()->fetch_assoc();
$carQuery->close();

if (!$car) {
    header("Location: manage-cars.php");
    exit;
}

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
    exit("Unable to retrieve vehicle categories.");
}

$categories = $categoryQuery->fetch_all(MYSQLI_ASSOC);

/* =========================================
   FORM DATA
========================================= */

$errors = [];

$formData = [
    "brand" => $car["brand"],
    "model" => $car["model"],
    "plate_number" => $car["plate_number"],
    "year" => $car["year"],
    "category_id" => $car["category_id"],
    "transmission" => $car["transmission"],
    "fuel_type" => $car["fuel_type"],
    "seating_capacity" => $car["seating_capacity"],
    "price_per_day" => $car["price_per_day"],
    "description" => $car["description"] ?? "",
    "availability_status" => $car["availability_status"]
];

$currentImage = $car["image"];

/* =========================================
   FORM SUBMISSION
========================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    foreach ($formData as $field => $defaultValue) {
        $formData[$field] = trim($_POST[$field] ?? $defaultValue);
    }

    /* CSRF VALIDATION */

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $errors[] = "Invalid form submission. Please refresh the page and try again.";
    }

    /* BASIC VEHICLE INFORMATION */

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

    /* CATEGORY VALIDATION */

    $categoryId = filter_var(
        $formData["category_id"],
        FILTER_VALIDATE_INT
    );

    $validCategoryIds = array_map(
        "intval",
        array_column($categories, "category_id")
    );

    if (
        $categoryId === false ||
        !in_array($categoryId, $validCategoryIds, true)
    ) {
        $errors[] = "Please select a valid vehicle category.";
    }

    /* VEHICLE SPECIFICATIONS */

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

    /* RENTAL INFORMATION */

    if (
        $formData["price_per_day"] === "" ||
        !is_numeric($formData["price_per_day"]) ||
        (float) $formData["price_per_day"] <= 0
    ) {
        $errors[] = "Enter a valid daily rental price.";
    }

    $allowedStatuses = ["available", "rented", "maintenance"];

    if (!in_array($formData["availability_status"], $allowedStatuses, true)) {
        $errors[] = "Please select a valid vehicle status.";
    }

    /* =========================================
       CHECK DUPLICATE PLATE NUMBER
       EXCLUDE CURRENT CAR
    ========================================= */

    if ($formData["plate_number"] !== "") {

        $plateQuery = $conn->prepare("
            SELECT car_id
            FROM cars
            WHERE plate_number = ?
            AND car_id != ?
            LIMIT 1
        ");

        if (!$plateQuery) {
            error_log($conn->error);
            $errors[] = "Unable to validate the registration number.";
        } else {

            $plateQuery->bind_param(
                "si",
                $formData["plate_number"],
                $carId
            );

            $plateQuery->execute();

            $existingPlate = $plateQuery->get_result()->fetch_assoc();

            $plateQuery->close();

            if ($existingPlate) {
                $errors[] = "This registration number is already assigned to another vehicle.";
            }
        }
    }

    /* =========================================
       IMAGE UPLOAD
    ========================================= */

    $imagePath = $currentImage;
    $uploadedImagePath = null;
    $oldImagePath = null;

    $removeCurrentImage = isset($_POST["remove_current_image"])
        && $_POST["remove_current_image"] === "1";

    $hasNewImage = isset($_FILES["car_image"])
        && $_FILES["car_image"]["error"] !== UPLOAD_ERR_NO_FILE;

    if ($removeCurrentImage && $hasNewImage) {
        $errors[] = "Choose either to remove the current image or upload a replacement, not both.";
    }

    if ($hasNewImage) {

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

                        if (!empty($currentImage)) {
                            $oldImagePath = $currentImage;
                        }

                    } else {

                        $errors[] = "Unable to save the uploaded vehicle image.";

                    }
                }
            }
        }

    } elseif ($removeCurrentImage) {

        $imagePath = null;

        if (!empty($currentImage)) {
            $oldImagePath = $currentImage;
        }
    }

    /* =========================================
       UPDATE VEHICLE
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

        $updateQuery = $conn->prepare("
            UPDATE cars
            SET
                brand = ?,
                model = ?,
                plate_number = ?,
                year = ?,
                category_id = ?,
                transmission = ?,
                fuel_type = ?,
                seating_capacity = ?,
                price_per_day = ?,
                description = ?,
                image = ?,
                availability_status = ?
            WHERE car_id = ?
        ");

        if (!$updateQuery) {

            error_log($conn->error);

            $errors[] = "Unable to prepare vehicle update.";

        } else {

            $updateQuery->bind_param(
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
                $carId
            );

            if ($updateQuery->execute()) {

                $updateQuery->close();

                /*
                 * Delete the previous image only after
                 * the database update succeeds.
                 */

                if (!empty($oldImagePath)) {

                    $oldImageFile = __DIR__ . "/../" . ltrim($oldImagePath, "/");

                    $carsDirectory = realpath(__DIR__ . "/../images/cars/");
                    $resolvedOldImage = realpath($oldImageFile);

                    if (
                        $carsDirectory !== false &&
                        $resolvedOldImage !== false &&
                        strpos(
                            $resolvedOldImage,
                            $carsDirectory . DIRECTORY_SEPARATOR
                        ) === 0 &&
                        is_file($resolvedOldImage)
                    ) {
                        unlink($resolvedOldImage);
                    }
                }

                $_SESSION["success_message"] =
                    "Vehicle information successfully updated.";

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: view-car.php?id=" . $carId);
                exit;

            } else {

                error_log($updateQuery->error);

                $errors[] = "Unable to update the vehicle. Please try again.";

                $updateQuery->close();

            }
        }

        /*
         * Remove a newly uploaded image if the
         * database update failed.
         */

        if (
            !empty($errors) &&
            $uploadedImagePath &&
            file_exists($uploadedImagePath)
        ) {
            unlink($uploadedImagePath);
        }
    }

    /*
     * Keep the existing image in the form when
     * validation or database updating fails.
     */

    $currentImage = $car["image"];

    if (
        !empty($errors) &&
        !empty($uploadedImagePath)
    ) {
        $currentImage = $car["image"];
    }
}

/* =========================================
   IMAGE DISPLAY PATH
========================================= */

$currentImageUrl = !empty($currentImage)
    ? "../" . ltrim($currentImage, "/")
    : "../images/car-placeholder.png";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Car | TanaCarRental</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../css/admin/dashboard.css">
    <link rel="stylesheet" href="../css/admin/edit-car.css">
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

                <h2 class="header-page-title">Edit Car</h2>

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

        <main class="dashboard-main edit-car-main">

            <!-- BREADCRUMB -->

            <div class="edit-car-breadcrumb">

                <a href="dashboard.php">Dashboard</a>

                <i class="fa-solid fa-chevron-right"></i>

                <a href="manage-cars.php">Manage Cars</a>

                <i class="fa-solid fa-chevron-right"></i>

                <span>Edit Car</span>

            </div>

            <!-- PAGE HEADING -->

            <section class="edit-car-heading">

                <div>
                    <h1>Edit Car</h1>

                    <p>
                        Update vehicle information and rental details.
                    </p>
                </div>

                <a href="manage-cars.php" class="back-to-fleet-button">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back to Fleet
                </a>

            </section>

            <!-- VALIDATION ERRORS -->

            <?php if (!empty($errors)): ?>

                <div class="edit-car-error-message">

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

            <!-- EDIT CAR FORM -->

            <form
                action="edit-car.php?id=<?= (int) $carId ?>"
                method="POST"
                enctype="multipart/form-data"
                id="edit-car-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION["csrf_token"]) ?>"
                >

                <input
                    type="hidden"
                    name="car_id"
                    value="<?= (int) $carId ?>"
                >

                <!-- BASIC VEHICLE INFORMATION -->

                <section class="edit-car-section">

                    <div class="edit-car-section-heading">

                        <div class="edit-car-section-icon">
                            <i class="fa-solid fa-car"></i>
                        </div>

                        <div>

                            <h2>Basic Vehicle Information</h2>

                            <p>
                                Update the primary identification and classification details for the vehicle.
                            </p>

                        </div>

                    </div>

                    <div class="edit-car-form-grid">

                        <div class="edit-car-field">

                            <label for="brand">Brand *</label>

                            <input
                                type="text"
                                id="brand"
                                name="brand"
                                value="<?= e($formData["brand"]) ?>"
                                maxlength="100"
                                required
                            >

                        </div>

                        <div class="edit-car-field">

                            <label for="model">Model *</label>

                            <input
                                type="text"
                                id="model"
                                name="model"
                                value="<?= e($formData["model"]) ?>"
                                maxlength="100"
                                required
                            >

                        </div>

                        <div class="edit-car-field">

                            <label for="year">Manufacturing Year *</label>

                            <input
                                type="number"
                                id="year"
                                name="year"
                                value="<?= e($formData["year"]) ?>"
                                min="1900"
                                max="<?= (int) date("Y") + 1 ?>"
                                required
                            >

                        </div>

                        <div class="edit-car-field">

                            <label for="plate_number">Registration / Plate Number *</label>

                            <input
                                type="text"
                                id="plate_number"
                                name="plate_number"
                                value="<?= e($formData["plate_number"]) ?>"
                                maxlength="50"
                                required
                            >

                        </div>

                        <div class="edit-car-field">

                            <label for="category_id">Category *</label>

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

                <section class="edit-car-section">

                    <div class="edit-car-section-heading">

                        <div class="edit-car-section-icon">
                            <i class="fa-solid fa-gears"></i>
                        </div>

                        <div>

                            <h2>Vehicle Specifications</h2>

                            <p>
                                Technical configuration and passenger comfort details.
                            </p>

                        </div>

                    </div>

                    <div class="edit-car-form-grid">

                        <div class="edit-car-field">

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

                        <div class="edit-car-field">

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

                        <div class="edit-car-field">

                            <label for="seating_capacity">Number of Seats *</label>

                            <input
                                type="number"
                                id="seating_capacity"
                                name="seating_capacity"
                                value="<?= e($formData["seating_capacity"]) ?>"
                                min="1"
                                max="20"
                                required
                            >

                        </div>

                    </div>

                </section>

                <!-- RENTAL INFORMATION -->

                <section class="edit-car-section">

                    <div class="edit-car-section-heading">

                        <div class="edit-car-section-icon">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </div>

                        <div>

                            <h2>Rental Information</h2>

                            <p>
                                Update daily rental pricing and current fleet availability status.
                            </p>

                        </div>

                    </div>

                    <div class="edit-car-form-grid">

                        <div class="edit-car-field">

                            <label for="price_per_day">Daily Rental Price (ETB) *</label>

                            <input
                                type="number"
                                id="price_per_day"
                                name="price_per_day"
                                value="<?= e($formData["price_per_day"]) ?>"
                                min="0.01"
                                step="0.01"
                                required
                            >

                        </div>

                        <div class="edit-car-field">

                            <label for="availability_status">Vehicle Status *</label>

                            <select
                                id="availability_status"
                                name="availability_status"
                                required
                            >

                                <option value="available" <?= $formData["availability_status"] === "available" ? "selected" : "" ?>>
                                    Available
                                </option>

                                <option value="rented" <?= $formData["availability_status"] === "rented" ? "selected" : "" ?>>
                                    Rented
                                </option>

                                <option value="maintenance" <?= $formData["availability_status"] === "maintenance" ? "selected" : "" ?>>
                                    Maintenance
                                </option>

                            </select>

                        </div>

                        <div class="edit-car-field full-width">

                            <label for="description">Vehicle Description</label>

                            <textarea
                                id="description"
                                name="description"
                                rows="4"
                            ><?= e($formData["description"]) ?></textarea>

                        </div>

                    </div>

                </section>

                <!-- VEHICLE IMAGE -->

                <section class="edit-car-section">

                    <div class="edit-car-section-heading">

                        <div class="edit-car-section-icon">
                            <i class="fa-solid fa-image"></i>
                        </div>

                        <div>

                            <h2>Vehicle Image</h2>

                            <p>
                                Current exterior photo of the vehicle. Replace or remove the image if needed.
                            </p>

                        </div>

                    </div>

                    <!-- CURRENT IMAGE -->

                    <div
                        class="current-car-image"
                        id="current-car-image"
                        <?= empty($currentImage) ? "hidden" : "" ?>
                    >

                        <img
                            src="<?= e($currentImageUrl) ?>"
                            alt="<?= e($formData["brand"] . " " . $formData["model"]) ?>"
                            id="current-car-image-preview"
                            onerror="this.onerror=null;this.src='../images/car-placeholder.png';"
                        >

                        <div class="current-image-information">

                            <div>

                                <strong>
                                    <?= e(!empty($currentImage) ? basename($currentImage) : "No image available") ?>
                                </strong>

                                <span>Current vehicle photo • Active</span>

                            </div>

                            <button
                                type="button"
                                id="remove-current-image"
                                class="remove-current-image-button"
                            >
                                <i class="fa-regular fa-trash-can"></i>
                                Remove Image
                            </button>

                        </div>

                    </div>

                    <!-- IMAGE UPLOAD AREA -->

                    <div
                        class="edit-car-image-upload-area"
                        id="edit-car-image-upload-area"
                    >

                        <input
                            type="file"
                            id="car_image"
                            name="car_image"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            hidden
                        >

                        <div
                            class="edit-car-upload-content"
                            id="edit-car-upload-content"
                        >

                            <div class="edit-car-upload-icon">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </div>

                            <h3>
                                Drag and drop replacement vehicle photo here
                            </h3>

                            <p>
                                Recommended resolution: 1200 × 800 px • Clear front-three-quarter angle
                            </p>

                            <button
                                type="button"
                                id="browse-edit-car-image"
                                class="browse-edit-car-image-button"
                            >
                                Browse Files
                            </button>

                            <span>JPG, PNG or WebP • Maximum size 5 MB</span>

                        </div>

                        <!-- NEW IMAGE PREVIEW -->

                        <div
                            class="edit-car-new-image-preview"
                            id="edit-car-new-image-preview"
                            hidden
                        >

                            <img
                                src=""
                                alt="Replacement vehicle preview"
                                id="edit-car-new-image"
                            >

                            <div class="new-image-information">

                                <strong>New vehicle image selected</strong>

                                <button
                                    type="button"
                                    id="remove-new-car-image"
                                    class="remove-new-car-image-button"
                                >
                                    <i class="fa-regular fa-trash-can"></i>
                                    Remove New Image
                                </button>

                            </div>

                        </div>

                    </div>

                    <input
                        type="hidden"
                        name="remove_current_image"
                        id="remove-current-image-input"
                        value="0"
                    >

                </section>

                <!-- FORM ACTIONS -->

                <div class="edit-car-form-actions">

                    <a href="manage-cars.php" class="cancel-edit-car-button">
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="update-car-button"
                    >

                        <i class="fa-solid fa-floppy-disk"></i>

                        Update Car

                    </button>

                </div>

            </form>

        </main>

        <!-- FOOTER -->

        <footer class="dashboard-footer">

            <p>
                &copy; 2026 TanaCarRental Admin Portal. All rights reserved.
            </p>

            <p>Bahir Dar Fleet Operations</p>

        </footer>

    </div>

</div>

<script src="../js/admin/dashboard.js"></script>
<script src="../js/admin/edit-car.js"></script>

</body>
</html>

<?php
$conn->close();
?>
