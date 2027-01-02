<?php
session_start();
require_once __DIR__ . "/../../config/database.php";
/* ADMIN AUTHENTICATION */
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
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
/* HELPER FUNCTIONS */
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}
function formatDate($date)
{
    if (empty($date)) {
        return "Not available";
    }
    return date("M d, Y", strtotime($date));
}
function formatTime($time)
{
    if (empty($time)) {
        return "Not available";
    }
    return date("h:i A", strtotime($time));
}
function formatDateTime($date, $time)
{
    if (empty($date)) {
        return "Not available";
    }
    $dateTime = $date;
    if (!empty($time)) {
        $dateTime .= " " . $time;
    }
    return date("M d, Y", strtotime($dateTime))
        . (!empty($time) ? " · " . formatTime($time) : "");
}
/* BOOKING ID VALIDATION */
$bookingId = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);
if (!$bookingId || $bookingId < 1) {
    header("Location: manage-bookings.php");
    exit;
}
/* CSRF TOKEN */
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
/* FLASH MESSAGES */
$successMessage = $_SESSION["booking_success"] ?? "";
$errorMessage = $_SESSION["booking_error"] ?? "";
unset(
    $_SESSION["booking_success"],
    $_SESSION["booking_error"]
);
/* PROCESS ADMINISTRATIVE ACTIONS */
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["booking_action"])
) {
    $submittedToken = $_POST["csrf_token"] ?? "";
    $action = $_POST["booking_action"];
    $reason = trim($_POST["reason"] ?? "");
    $vehicleCondition = trim(
        $_POST["vehicle_condition"] ?? ""
    );
    $allowedActions = [
        "approve",
        "reject",
        "cancel",
        "complete"
    ];
    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {
        $_SESSION["booking_error"] =
            "Your request could not be verified. Please try again.";
    } elseif (!in_array($action, $allowedActions, true)) {
        $_SESSION["booking_error"] =
            "Invalid booking action.";
    } else {
        /* Retrieve current booking status */
        $statusQuery = $conn->prepare("
            SELECT booking_status
            FROM bookings
            WHERE booking_id = ?
            LIMIT 1
        ");
        if (!$statusQuery) {
            error_log($conn->error);
            $_SESSION["booking_error"] =
                "Unable to process the booking action.";
        } else {
            $statusQuery->bind_param("i", $bookingId);
            $statusQuery->execute();
            $currentBooking = $statusQuery
                ->get_result()
                ->fetch_assoc();
            $statusQuery->close();
            if (!$currentBooking) {
                $_SESSION["booking_error"] =
                    "The selected booking could not be found.";
            } else {
                $currentStatus = $currentBooking["booking_status"];
                $newStatus = "";
                $sql = "";
                $types = "";
                $params = [];
                /* APPROVE BOOKING */
                if ($action === "approve") {
                    if ($currentStatus !== "pending") {
                        $_SESSION["booking_error"] =
                            "Only pending bookings can be approved.";
                    } else {
                        $newStatus = "confirmed";
                        $sql = "
                            UPDATE bookings
                            SET booking_status = ?
                            WHERE booking_id = ?
                            AND booking_status = 'pending'
                        ";
                        $types = "si";
                        $params = [
                            $newStatus,
                            $bookingId
                        ];
                    }
                }
                /* REJECT BOOKING */
                elseif ($action === "reject") {
                    if ($currentStatus !== "pending") {
                        $_SESSION["booking_error"] =
                            "Only pending bookings can be rejected.";
                    } elseif ($reason === "") {
                        $_SESSION["booking_error"] =
                            "Please provide a reason for rejecting this booking.";
                    } elseif (strlen($reason) > 2000) {
                        $_SESSION["booking_error"] =
                            "The rejection reason cannot exceed 2000 characters.";
                    } else {
                        $newStatus = "rejected";
                        $sql = "
                            UPDATE bookings
                            SET
                                booking_status = ?,
                                rejection_reason = ?
                            WHERE booking_id = ?
                            AND booking_status = 'pending'
                        ";
                        $types = "ssi";
                        $params = [
                            $newStatus,
                            $reason,
                            $bookingId
                        ];
                    }
                }
                /* CANCEL BOOKING */
                elseif ($action === "cancel") {
                    if (
                        !in_array(
                            $currentStatus,
                            ["pending", "confirmed"],
                            true
                        )
                    ) {
                        $_SESSION["booking_error"] =
                            "This booking cannot be cancelled.";
                    } elseif ($reason === "") {
                        $_SESSION["booking_error"] =
                            "Please provide a reason for cancelling this booking.";
                    } elseif (strlen($reason) > 2000) {
                        $_SESSION["booking_error"] =
                            "The cancellation reason cannot exceed 2000 characters.";
                    } else {
                        $newStatus = "cancelled";
                        $sql = "
                            UPDATE bookings
                            SET
                                booking_status = ?,
                                cancellation_reason = ?
                            WHERE booking_id = ?
                            AND booking_status = ?
                        ";
                        $types = "ssis";
                        $params = [
                            $newStatus,
                            $reason,
                            $bookingId,
                            $currentStatus
                        ];
                    }
                }
                /* COMPLETE BOOKING */
                elseif ($action === "complete") {
                    if ($currentStatus !== "confirmed") {
                        $_SESSION["booking_error"] =
                            "Only confirmed bookings can be marked as completed.";
                    } elseif ($vehicleCondition === "") {
                        $_SESSION["booking_error"] =
                            "Please enter the vehicle condition.";
                    } elseif (strlen($vehicleCondition) > 100) {
                        $_SESSION["booking_error"] =
                            "Vehicle condition cannot exceed 100 characters.";
                    } else {
                        $newStatus = "completed";
                        $sql = "
                            UPDATE bookings
                            SET
                                booking_status = ?,
                                vehicle_condition = ?
                            WHERE booking_id = ?
                            AND booking_status = 'confirmed'
                        ";
                        $types = "ssi";
                        $params = [
                            $newStatus,
                            $vehicleCondition,
                            $bookingId
                        ];
                    }
                }
                /* EXECUTE STATUS UPDATE */
                if ($sql !== "") {
                    try {
                        $conn->begin_transaction();
                        $updateQuery = $conn->prepare($sql);
                        if (!$updateQuery) {
                            throw new Exception(
                                "Unable to prepare booking update."
                            );
                        }
                        $updateQuery->bind_param(
                            $types,
                            ...$params
                        );
                        $updateQuery->execute();
                        $updated = $updateQuery->affected_rows;
                        $updateQuery->close();
                        if ($updated !== 1) {
                            throw new Exception(
                                "The booking status has changed. Please refresh the page and try again."
                            );
                        }
                        $conn->commit();
                        $_SESSION["booking_success"] =
                            "Booking status updated successfully.";
                    } catch (Throwable $error) {
                        $conn->rollback();
                        error_log($error->getMessage());
                        $_SESSION["booking_error"] =
                            $error->getMessage() ===
                            "The booking status has changed. Please refresh the page and try again."
                                ? $error->getMessage()
                                : "Unable to update the booking. Please try again.";
                    }
                }
            }
        }
    }
    header(
        "Location: view-booking.php?id=" . $bookingId
    );
    exit;
}
/* RETRIEVE BOOKING DETAILS */
$bookingQuery = $conn->prepare("
    SELECT
        b.booking_id,
        b.user_id,
        b.car_id,
        b.pickup_date,
        b.return_date,
        b.pickup_time,
        b.return_time,
        b.rental_days,
        b.daily_rate,
        b.location_fee,
        b.total_amount,
        b.booking_status,
        b.created_at,
        b.rejection_reason,
        b.cancellation_reason,
        b.vehicle_condition,
        u.full_name AS customer_name,
        u.email AS customer_email,
        u.phone AS customer_phone,
        c.brand,
        c.model,
        c.year,
        c.plate_number,
        c.transmission,
        c.image,
        cat.category_name,
        pickup.location_name AS pickup_location,
        pickup.address AS pickup_address,
        return_loc.location_name AS return_location,
        return_loc.address AS return_address
    FROM bookings b
    INNER JOIN users u
        ON b.user_id = u.user_id
    INNER JOIN cars c
        ON b.car_id = c.car_id
    LEFT JOIN categories cat
        ON c.category_id = cat.category_id
    LEFT JOIN locations pickup
        ON b.pickup_location_id = pickup.location_id
    LEFT JOIN locations return_loc
        ON b.return_location_id = return_loc.location_id
    WHERE b.booking_id = ?
    LIMIT 1
");
if (!$bookingQuery) {
    error_log($conn->error);
    exit("Unable to retrieve booking details.");
}
$bookingQuery->bind_param("i", $bookingId);
$bookingQuery->execute();
$booking = $bookingQuery->get_result()->fetch_assoc();
$bookingQuery->close();
if (!$booking) {
    header("Location: manage-bookings.php");
    exit;
}
/* BOOKING DISPLAY INFORMATION */
$bookingStatus = $booking["booking_status"];
$carName = $booking["brand"] . " " . $booking["model"];
$carImage = !empty($booking["image"])
    ? "../" . ltrim($booking["image"], "/")
    : "../images/car-placeholder.png";
$baseRentalCost =
    (float) $booking["daily_rate"] *
    (int) $booking["rental_days"];
$locationFee = (float) $booking["location_fee"];
$totalAmount = (float) $booking["total_amount"];
/* AVAILABLE ADMINISTRATIVE ACTIONS */
$canApprove = $bookingStatus === "pending";
$canReject = $bookingStatus === "pending";
$canCancel = in_array(
    $bookingStatus,
    ["pending", "confirmed"],
    true
);
$canComplete = $bookingStatus === "confirmed";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>Booking Details | TanaCarRental</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap"
        rel="stylesheet"
    >
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >
    <link
        rel="stylesheet"
        href="../css/admin/dashboard.css"
    >
    <link
        rel="stylesheet"
        href="../css/admin/view-booking.css"
    >
</head>
<body>
<div class="dashboard-layout">
    <!-- SIDEBAR -->
    <aside class="dashboard-sidebar" id="dashboard-sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-brand">
                <img
                    src="../images/logo/logo (2).png"
                    alt="TanaCarRental Logo"
                >
            </a>
            <button
                type="button"
                id="sidebar-close"
                class="sidebar-close"
            >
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
            <a href="manage-cars.php" class="sidebar-link">
                <i class="fa-solid fa-car"></i>
                <span>Manage Cars</span>
            </a>
            <a
                href="manage-bookings.php"
                class="sidebar-link active"
            >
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
            <a
                href="../public/logout.php"
                class="sidebar-link logout-link"
            >
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>
    <div
        class="sidebar-overlay"
        id="sidebar-overlay"
        hidden
    ></div>
    <!-- DASHBOARD CONTENT -->
    <div class="dashboard-content">
        <!-- HEADER -->
        <header class="dashboard-header">
            <div class="header-left">
                <button
                    type="button"
                    id="sidebar-toggle"
                    class="sidebar-toggle"
                >
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h2 class="header-page-title">
                    Booking Details
                </h2>
            </div>
            <div class="header-right">
                <div class="admin-header-info">
                    <span class="admin-header-role">
                        Administrator
                    </span>
                </div>
                <div class="profile-dropdown">
                    <button
                        type="button"
                        class="profile-button"
                        id="profile-button"
                    >
                        <span class="profile-avatar">
                            <i class="fa-solid fa-user"></i>
                        </span>
                        <span class="profile-name">
                            <?= e($adminName) ?>
                        </span>
                        <i class="fa-solid fa-chevron-down profile-chevron"></i>
                    </button>
                    <div
                        class="profile-menu"
                        id="profile-menu"
                        hidden
                    >
                        <a href="profile.php">
                            <i class="fa-regular fa-user"></i>
                            My Profile
                        </a>
                        <a
                            href="../public/logout.php"
                            class="profile-logout"
                        >
                            <i class="fa-solid fa-right-from-bracket"></i>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </header>
        <!-- MAIN CONTENT -->
        <main class="dashboard-main view-booking-main">
            <!-- BREADCRUMB -->
            <nav class="booking-breadcrumb">
                <a href="dashboard.php">Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <a href="manage-bookings.php">
                    Manage Bookings
                </a>
                <i class="fa-solid fa-chevron-right"></i>
                <span>Booking Details</span>
            </nav>
            <!-- PAGE INTRODUCTION -->
            <section class="booking-page-heading">
                <div>
                    <h1>Booking Details</h1>
                    <div class="booking-heading-meta">
                        <strong>
                            Booking #<?= (int) $booking["booking_id"] ?>
                        </strong>
                        <span class="status-badge status-<?= e($bookingStatus) ?>">
                            <?= e(ucfirst($bookingStatus)) ?>
                        </span>
                    </div>
                    <p>
                        Review complete reservation information.
                    </p>
                </div>
                <a
                    href="manage-bookings.php"
                    class="back-bookings-button"
                >
                    <i class="fa-solid fa-arrow-left"></i>
                    Back to Manage Bookings
                </a>
            </section>
            <!-- ALERT MESSAGES -->
            <?php if ($successMessage !== ""): ?>
                <div class="booking-alert success-alert" role="status">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= e($successMessage) ?>
                </div>
            <?php endif; ?>
            <?php if ($errorMessage !== ""): ?>
                <div class="booking-alert error-alert" role="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= e($errorMessage) ?>
                </div>
            <?php endif; ?>
            <!-- ADMINISTRATIVE ACTIONS -->
            <section class="booking-details-card administrative-actions-card">
                <div class="booking-card-heading">
                    <div>
                        <h2>Administrative Actions</h2>
                        <p>
                            Manage the current reservation status.
                        </p>
                    </div>
                </div>
                <div class="administrative-actions-content">
                    <?php if ($bookingStatus === "pending"): ?>
                        <p>
                            This reservation is awaiting administrator review before vehicle dispatch.
                        </p>
                    <?php elseif ($bookingStatus === "confirmed"): ?>
                        <p>
                            This reservation has been approved. Complete the booking after the vehicle has been returned and inspected.
                        </p>
                    <?php elseif ($bookingStatus === "completed"): ?>
                        <p>
                            Reservation completed and vehicle returned.
                        </p>
                    <?php elseif ($bookingStatus === "cancelled"): ?>
                        <p>
                            Reservation cancelled. No further actions are available.
                        </p>
                    <?php elseif ($bookingStatus === "rejected"): ?>
                        <p>
                            This reservation was rejected. No further actions are available.
                        </p>
                    <?php endif; ?>
                    <div class="administrative-action-buttons">
                        <?php if ($canReject): ?>
                            <button
                                type="button"
                                class="booking-action-button reject-booking-button"
                                data-action="reject"
                            >
                                <i class="fa-solid fa-xmark"></i>
                                Reject Booking
                            </button>
                        <?php endif; ?>
                        <?php if ($canApprove): ?>
                            <button
                                type="button"
                                class="booking-action-button approve-booking-button"
                                data-action="approve"
                            >
                                <i class="fa-solid fa-check"></i>
                                Approve Booking
                            </button>
                        <?php endif; ?>
                        <?php if ($canCancel): ?>
                            <button
                                type="button"
                                class="booking-action-button cancel-booking-button"
                                data-action="cancel"
                            >
                                <i class="fa-solid fa-ban"></i>
                                Cancel Booking
                            </button>
                        <?php endif; ?>
                        <?php if ($canComplete): ?>
                            <button
                                type="button"
                                class="booking-action-button complete-booking-button"
                                data-action="complete"
                            >
                                <i class="fa-solid fa-flag-checkered"></i>
                                Mark as Completed
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
            <!-- VEHICLE RETURN COMPLETION -->
            <?php if ($bookingStatus === "completed"): ?>
                <section class="booking-details-card vehicle-return-card">
                    <div class="booking-card-heading">
                        <div>
                            <h2>Vehicle Return Completion</h2>
                            <p>
                                Reservation completed and vehicle returned.
                            </p>
                        </div>
                    </div>
                    <div class="booking-information-grid">
                        <div class="booking-information-item">
                            <span>Vehicle Condition</span>
                            <strong>
                                <?= e(
                                    $booking["vehicle_condition"]
                                    ?: "Not recorded"
                                ) ?>
                            </strong>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
            <!-- REJECTION INFORMATION -->
            <?php if ($bookingStatus === "rejected"): ?>
                <section class="booking-details-card cancellation-information-card">
                    <div class="booking-card-heading">
                        <h2>Rejection Information</h2>
                    </div>
                    <div class="booking-information-item">
                        <span>Rejection Reason</span>
                        <p>
                            <?= nl2br(e(
                                $booking["rejection_reason"]
                                ?: "No reason recorded."
                            )) ?>
                        </p>
                    </div>
                </section>
            <?php endif; ?>
            <!-- CANCELLATION INFORMATION -->
            <?php if ($bookingStatus === "cancelled"): ?>
                <section class="booking-details-card cancellation-information-card">
                    <div class="booking-card-heading">
                        <h2>Cancellation Information</h2>
                    </div>
                    <div class="booking-information-item">
                        <span>Cancellation Reason</span>
                        <p>
                            <?= nl2br(e(
                                $booking["cancellation_reason"]
                                ?: "No reason recorded."
                            )) ?>
                        </p>
                    </div>
                </section>
            <?php endif; ?>
            <!-- VEHICLE INFORMATION -->
            <section class="booking-details-card vehicle-information-card">
                <div class="booking-card-heading">
                    <div>
                        <h2>Vehicle Information</h2>
                        <p>
                            Assigned fleet vehicle and daily rate.
                        </p>
                    </div>
                    <a
                        href="view-car.php?id=<?= (int) $booking["car_id"] ?>"
                        class="view-vehicle-link"
                    >
                        View Vehicle Details
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                </div>
                <div class="booking-vehicle-content">
                    <div class="booking-vehicle-image">
                        <img
                            src="<?= e($carImage) ?>"
                            alt="<?= e($carName) ?>"
                        >
                    </div>
                    <div class="booking-vehicle-information">
                        <h3>
                            <?= e($carName) ?>
                        </h3>
                        <p>
                            <?= e($booking["brand"]) ?>
                            ·
                            <?= e($booking["model"]) ?>
                            ·
                            <?= e($booking["year"]) ?>
                        </p>
                        <div class="booking-information-grid">
                            <div class="booking-information-item">
                                <span>Plate Number</span>
                                <strong>
                                    <?= e($booking["plate_number"]) ?>
                                </strong>
                            </div>
                            <div class="booking-information-item">
                                <span>Category</span>
                                <strong>
                                    <?= e($booking["category_name"] ?? "Not available") ?>
                                </strong>
                            </div>
                            <div class="booking-information-item">
                                <span>Transmission</span>
                                <strong>
                                    <?= e($booking["transmission"] ?? "Not available") ?>
                                </strong>
                            </div>
                            <div class="booking-information-item">
                                <span>Daily Price</span>
                                <strong>
                                    <?= number_format(
                                        (float) $booking["daily_rate"],
                                        2
                                    ) ?> ETB / day
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- BOOKING INFORMATION -->
            <section class="booking-details-card booking-information-card">
                <div class="booking-card-heading">
                    <div>
                        <h2>Booking Information</h2>
                        <p>
                            Scheduled pickup, return, and handoff locations.
                        </p>
                    </div>
                </div>
                <div class="booking-information-grid">
                    <div class="booking-information-item">
                        <span>Rental Duration</span>
                        <strong>
                            <?= (int) $booking["rental_days"] ?> Days
                        </strong>
                    </div>
                    <div class="booking-information-item">
                        <span>Booking Date</span>
                        <strong>
                            <?= e(formatDate($booking["created_at"])) ?>
                        </strong>
                    </div>
                    <div class="booking-information-item">
                        <span>Pickup Date & Time</span>
                        <strong>
                            <?= e(formatDateTime(
                                $booking["pickup_date"],
                                $booking["pickup_time"]
                            )) ?>
                        </strong>
                    </div>
                    <div class="booking-information-item">
                        <span>Return Date & Time</span>
                        <strong>
                            <?= e(formatDateTime(
                                $booking["return_date"],
                                $booking["return_time"]
                            )) ?>
                        </strong>
                    </div>
                    <div class="booking-information-item">
                        <span>Pickup Location</span>
                        <strong>
                            <?= e($booking["pickup_location"] ?? "Not available") ?>
                        </strong>
                        <?php if (!empty($booking["pickup_address"])): ?>
                            <small>
                                <?= e($booking["pickup_address"]) ?>
                            </small>
                        <?php endif; ?>
                    </div>
                    <div class="booking-information-item">
                        <span>Return Location</span>
                        <strong>
                            <?= e($booking["return_location"] ?? "Not available") ?>
                        </strong>
                        <?php if (!empty($booking["return_address"])): ?>
                            <small>
                                <?= e($booking["return_address"]) ?>
                            </small>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
            <!-- CUSTOMER INFORMATION -->
            <section class="booking-details-card customer-information-card">
                <div class="booking-card-heading">
                    <div>
                        <h2>Customer Information</h2>
                        <p>
                            Renter identity and contact details.
                        </p>
                    </div>
                </div>
                <div class="booking-customer-content">
                    <div class="customer-avatar">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div class="booking-customer-information">
                        <h3>
                            <?= e($booking["customer_name"]) ?>
                        </h3>
                        <span class="customer-account-label">
                            Registered Customer
                        </span>
                        <div class="booking-information-grid">
                            <div class="booking-information-item">
                                <span>Email Address</span>
                                <strong>
                                    <?= e($booking["customer_email"]) ?>
                                </strong>
                            </div>
                            <div class="booking-information-item">
                                <span>Phone Number</span>
                                <strong>
                                    <?= e($booking["customer_phone"] ?: "Not available") ?>
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- PRICE BREAKDOWN -->
            <section class="booking-details-card price-breakdown-card">
                <div class="booking-card-heading">
                    <div>
                        <h2>Price Breakdown</h2>
                        <p>
                            Itemized rental charges and location fees in ETB.
                        </p>
                    </div>
                </div>
                <div class="price-breakdown-content">
                    <div class="price-breakdown-row">
                        <span>Daily Rental Price</span>
                        <strong>
                            <?= number_format(
                                (float) $booking["daily_rate"],
                                2
                            ) ?> ETB
                        </strong>
                    </div>
                    <div class="price-breakdown-row">
                        <span>Number of Rental Days</span>
                        <strong>
                            <?= (int) $booking["rental_days"] ?> Days
                        </strong>
                    </div>
                    <div class="price-breakdown-row">
                        <span>Base Rental Cost</span>
                        <strong>
                            <?= number_format($baseRentalCost, 2) ?> ETB
                        </strong>
                    </div>
                    <div class="price-breakdown-row">
                        <span>Total Location Fees</span>
                        <strong>
                            <?= number_format($locationFee, 2) ?> ETB
                        </strong>
                    </div>
                    <div class="price-breakdown-row price-total-row">
                        <span>Total Price</span>
                        <strong>
                            <?= number_format($totalAmount, 2) ?> ETB
                        </strong>
                    </div>
                </div>
            </section>
        </main>
        <!-- FOOTER -->
        <footer class="dashboard-footer">
            <p>
                &copy; 2026 TanaCarRental Admin Portal. All rights reserved.
            </p>
            <p>
                Bahir Dar Fleet Operations
            </p>
        </footer>
    </div>
</div>
<!-- ADMIN ACTION CONFIRMATION MODAL -->
<div
    class="booking-action-modal"
    id="booking-action-modal"
    hidden
>
    <div class="booking-modal-overlay"></div>
    <div
        class="booking-modal-content"
        role="dialog"
        aria-modal="true"
        aria-labelledby="booking-modal-title"
    >
        <button
            type="button"
            class="booking-modal-close"
            id="booking-modal-close"
            aria-label="Close"
        >
            <i class="fa-solid fa-xmark"></i>
        </button>
        <div class="booking-modal-icon" id="booking-modal-icon">
            <i class="fa-solid fa-circle-question"></i>
        </div>
        <h2 id="booking-modal-title">
            Confirm Action
        </h2>
        <p id="booking-modal-message">
            Are you sure you want to proceed with this booking action?
        </p>
        <form
            method="POST"
            action="view-booking.php?id=<?= (int) $bookingId ?>"
            id="booking-action-form"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION["csrf_token"]) ?>"
            >
            <input
                type="hidden"
                name="booking_action"
                id="booking-action-input"
                value=""
            >
            <div
                class="booking-modal-field"
                id="booking-reason-field"
                hidden
            >
                <label for="booking-reason">
                    Reason
                </label>
                <textarea
                    name="reason"
                    id="booking-reason"
                    rows="4"
                    maxlength="2000"
                    placeholder="Enter the reason..."
                ></textarea>
            </div>
            <div
                class="booking-modal-field"
                id="booking-condition-field"
                hidden
            >
                <label for="vehicle-condition">
                    Vehicle Condition
                </label>
                <input
                    type="text"
                    name="vehicle_condition"
                    id="vehicle-condition"
                    maxlength="100"
                    placeholder="Example: Good condition"
                >
            </div>
            <div class="booking-modal-actions">
                <button
                    type="button"
                    class="booking-modal-cancel"
                    id="booking-modal-cancel"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="booking-modal-confirm"
                    id="booking-modal-confirm"
                >
                    Confirm
                </button>
            </div>
        </form>
    </div>
</div>
<script src="../js/admin/dashboard.js"></script>
<script src="../js/admin/view-booking.js"></script>
</body>
</html>
<?php
$conn->close();
?>
