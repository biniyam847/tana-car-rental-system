
<?php
session_start();

require_once __DIR__ . "/../../config/database.php";

// Check admin session
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../login.php");
    exit();
}

// Verify that the admin account is active
$admin_id = $_SESSION["user_id"];

$admin_sql = "SELECT user_id FROM users
              WHERE user_id = ?
              AND role = 'admin'
              AND status = 'active'
              LIMIT 1";

$admin_stmt = $conn->prepare($admin_sql);
$admin_stmt->bind_param("i", $admin_id);
$admin_stmt->execute();

$admin_result = $admin_stmt->get_result();

if ($admin_result->num_rows === 0) {
    session_destroy();
    header("Location: ../login.php");
    exit();
}

$admin_stmt->close();

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage-cars.php");
    exit();
}

// Get and validate car ID
$car_id = filter_input(INPUT_POST, "car_id", FILTER_VALIDATE_INT);

if (!$car_id || $car_id <= 0) {
    header("Location: manage-cars.php?error=invalid_car");
    exit();
}

try {
    // Check whether the car exists
    $check_sql = "SELECT car_id FROM cars WHERE car_id = ? LIMIT 1";

    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $car_id);
    $check_stmt->execute();

    $result = $check_stmt->get_result();

    if ($result->num_rows === 0) {
        $check_stmt->close();
        header("Location: manage-cars.php?error=car_not_found");
        exit();
    }

    $check_stmt->close();

    // Delete the selected car
    $delete_sql = "DELETE FROM cars WHERE car_id = ?";

    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $car_id);
    $delete_stmt->execute();

    $delete_stmt->close();

    header("Location: manage-cars.php?success=car_deleted");
    exit();

} catch (mysqli_sql_exception $e) {

    // The car may be referenced by existing bookings.
    header("Location: manage-cars.php?error=delete_failed");
    exit();
}
