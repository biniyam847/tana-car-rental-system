
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';

// Check customer login.
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

$userId = (int) $_SESSION['user_id'];

// Get customer information.
$userSql = "SELECT *
            FROM users
            WHERE user_id = ?
            AND role = 'customer'
            AND status = 'active'
            LIMIT 1";

$userStmt = $conn->prepare($userSql);
$userStmt->bind_param("i", $userId);
$userStmt->execute();

$userResult = $userStmt->get_result();

if ($userResult->num_rows === 0) {
    $userStmt->close();
    session_destroy();

    header("Location: ../public/login.php");
    exit();
}

$customer = $userResult->fetch_assoc();
$userStmt->close();

// Escape output safely.
function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Create CSRF token.
if (empty($_SESSION['profile_token'])) {
    $_SESSION['profile_token'] = bin2hex(random_bytes(32));
}

// Message variables.
$profileError = '';
$profileSuccess = '';
$passwordError = '';
$passwordSuccess = '';

// Retrieve messages after successful redirects.
if (isset($_SESSION['profile_message'])) {
    $profileSuccess = $_SESSION['profile_message'];
    unset($_SESSION['profile_message']);
}

if (isset($_SESSION['password_message'])) {
    $passwordSuccess = $_SESSION['password_message'];
    unset($_SESSION['password_message']);
}

// Form values.
$fullName = $customer['full_name'];
$email = $customer['email'];
$phone = $customer['phone'];

// Process submitted forms.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    $token = $_POST['profile_token'] ?? '';

    if (
        !hash_equals(
            $_SESSION['profile_token'],
            $token
        )
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    // ========================================
    // UPDATE PERSONAL INFORMATION
    // ========================================

    if (isset($_POST['update_profile'])) {

        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (
            empty($fullName) ||
            empty($email) ||
            empty($phone)
        ) {
            $profileError = "Please complete all required fields.";

        } elseif (strlen($fullName) < 2) {
            $profileError = "Please enter a valid full name.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profileError = "Please enter a valid email address.";

        } elseif (!preg_match('/^\+?[\d\s\-()]{9,18}$/', $phone)) {
            $profileError = "Please enter a valid phone number.";

        } else {

            // Check whether another user already uses this email.
            $checkSql = "SELECT user_id
                         FROM users
                         WHERE email = ?
                         AND user_id != ?
                         LIMIT 1";

            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("si", $email, $userId);
            $checkStmt->execute();

            $checkResult = $checkStmt->get_result();
            $existingUser = $checkResult->fetch_assoc();

            $checkStmt->close();

            if ($existingUser) {

                $profileError = "This email address is already registered.";

            } else {

                // Update customer information.
                $updateSql = "UPDATE users
                              SET full_name = ?,
                                  email = ?,
                                  phone = ?
                              WHERE user_id = ?
                              AND role = 'customer'
                              AND status = 'active'";

                $updateStmt = $conn->prepare($updateSql);

                $updateStmt->bind_param(
                    "sssi",
                    $fullName,
                    $email,
                    $phone,
                    $userId
                );

                if ($updateStmt->execute()) {

                    // Update session information.
                    $_SESSION['full_name'] = $fullName;
                    $_SESSION['email'] = $email;

                    $_SESSION['profile_message'] =
                        "Personal information updated successfully.";

                    $updateStmt->close();

                    header("Location: profile.php");
                    exit();

                } else {

                    $profileError =
                        "Unable to update your information. Please try again.";

                    $updateStmt->close();
                }
            }
        }
    }

    // ========================================
    // CHANGE PASSWORD
    // ========================================

    elseif (isset($_POST['change_password'])) {

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (
            empty($currentPassword) ||
            empty($newPassword) ||
            empty($confirmPassword)
        ) {
            $passwordError = "Please complete all password fields.";

        } elseif (strlen($newPassword) < 8) {
            $passwordError =
                "Your new password must be at least 8 characters long.";

        } elseif ($newPassword !== $confirmPassword) {
            $passwordError = "New passwords do not match.";

        } elseif ($currentPassword === $newPassword) {
            $passwordError =
                "Your new password must be different from your current password.";

        } else {

            // Get the customer's current password hash.
            $passwordSql = "SELECT password
                            FROM users
                            WHERE user_id = ?
                            AND role = 'customer'
                            AND status = 'active'
                            LIMIT 1";

            $passwordStmt = $conn->prepare($passwordSql);
            $passwordStmt->bind_param("i", $userId);
            $passwordStmt->execute();

            $passwordResult = $passwordStmt->get_result();
            $passwordData = $passwordResult->fetch_assoc();

            $passwordStmt->close();

            if (
                !$passwordData ||
                !password_verify(
                    $currentPassword,
                    $passwordData['password']
                )
            ) {

                $passwordError = "Your current password is incorrect.";

            } else {

                // Securely hash the new password.
                $hashedPassword = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                // Update the password.
                $updatePasswordSql = "UPDATE users
                                      SET password = ?
                                      WHERE user_id = ?
                                      AND role = 'customer'
                                      AND status = 'active'";

                $updatePasswordStmt = $conn->prepare(
                    $updatePasswordSql
                );

                $updatePasswordStmt->bind_param(
                    "si",
                    $hashedPassword,
                    $userId
                );

                if ($updatePasswordStmt->execute()) {

                    $_SESSION['password_message'] =
                        "Your password has been changed successfully.";

                    $updatePasswordStmt->close();

                    header("Location: profile.php");
                    exit();

                } else {

                    $passwordError =
                        "Unable to change your password. Please try again.";

                    $updatePasswordStmt->close();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | TanaCarRental</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="../css/customer/customer-layout.css">
    <link rel="stylesheet" href="../css/customer/profile.css">

</head>

<body>

<div class="dashboard-layout">

    <!-- Sidebar -->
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

            <a href="wishlist.php" class="sidebar-link">
                <i class="fa-regular fa-heart"></i>
                <span>My Wishlist</span>
            </a>

            <a href="bookings.php" class="sidebar-link">
                <i class="fa-solid fa-calendar-check"></i>
                <span>My Bookings</span>
            </a>

            <a href="profile.php" class="sidebar-link active">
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


    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>


    <!-- Main Dashboard Content -->
    <div class="dashboard-content">

        <!-- Header -->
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


        <!-- Profile Main -->
        <main class="profile-main">

            <!-- Page Heading -->
            <section class="profile-heading">

                <div>
                    <h1>My Profile</h1>

                    <p>
                        Manage your personal information and account settings.
                    </p>
                </div>

            </section>


            <!-- Profile Overview -->
            <section class="profile-overview">

                <div class="profile-overview-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>

                <div class="profile-overview-info">

                    <h2><?= e($customer['full_name']) ?></h2>

                    <p>
                        <i class="fa-solid fa-envelope"></i>
                        <?= e($customer['email']) ?>
                    </p>

                    <p>
                        <i class="fa-solid fa-phone"></i>
                        <?= e($customer['phone']) ?>
                    </p>

                </div>

                <button
                    type="button"
                    class="edit-profile-btn"
                    id="edit-profile-btn"
                >
                    <i class="fa-solid fa-pen"></i>
                    Edit Profile
                </button>

            </section>


            <!-- Personal Information -->
            <section class="profile-section">

                <div class="profile-section-heading">

                    <div>
                        <h2>Personal Information</h2>

                        <p>
                            Update your name, email address, and phone number.
                        </p>
                    </div>

                </div>


                <?php if (!empty($profileError)): ?>

                    <div class="profile-alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <p><?= e($profileError) ?></p>
                    </div>

                <?php endif; ?>


                <?php if (!empty($profileSuccess)): ?>

                    <div class="profile-alert alert-success">
                        <i class="fa-solid fa-circle-check"></i>
                        <p><?= e($profileSuccess) ?></p>
                    </div>

                <?php endif; ?>


                <form
                    action="profile.php"
                    method="POST"
                    id="profile-form"
                    class="profile-form"
                >

                    <input
                        type="hidden"
                        name="profile_token"
                        value="<?= e($_SESSION['profile_token']) ?>"
                    >

                    <div class="profile-form-grid">

                        <div class="profile-form-group">

                            <label for="full-name">Full Name</label>

                            <input
                                type="text"
                                id="full-name"
                                name="full_name"
                                value="<?= e($fullName) ?>"
                                placeholder="Enter your full name"
                                autocomplete="name"
                                required
                                disabled
                            >

                        </div>


                        <div class="profile-form-group">

                            <label for="email">Email Address</label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="<?= e($email) ?>"
                                placeholder="Enter your email address"
                                autocomplete="email"
                                required
                                disabled
                            >

                        </div>


                        <div class="profile-form-group">

                            <label for="phone">Phone Number</label>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="<?= e($phone) ?>"
                                placeholder="Enter your phone number"
                                autocomplete="tel"
                                required
                                disabled
                            >

                        </div>

                    </div>


                    <div class="profile-form-actions" id="profile-form-actions" hidden>

                        <button
                            type="button"
                            class="cancel-profile-btn"
                            id="cancel-profile-btn"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            name="update_profile"
                            class="save-profile-btn"
                        >
                            <i class="fa-solid fa-check"></i>
                            Save Changes
                        </button>

                    </div>

                </form>

            </section>


            <!-- Password and Security -->
            <section class="profile-section password-section">

                <div class="profile-section-heading">

                    <div>
                        <h2>Password &amp; Security</h2>

                        <p>
                            Keep your account secure by updating your password.
                        </p>
                    </div>

                </div>


                <?php if (!empty($passwordError)): ?>

                    <div class="profile-alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <p><?= e($passwordError) ?></p>
                    </div>

                <?php endif; ?>


                <?php if (!empty($passwordSuccess)): ?>

                    <div class="profile-alert alert-success">
                        <i class="fa-solid fa-circle-check"></i>
                        <p><?= e($passwordSuccess) ?></p>
                    </div>

                <?php endif; ?>


                <form
                    action="profile.php"
                    method="POST"
                    id="password-form"
                    class="profile-form"
                >

                    <input
                        type="hidden"
                        name="profile_token"
                        value="<?= e($_SESSION['profile_token']) ?>"
                    >

                    <div class="password-form-fields">

                        <div class="profile-form-group">

                            <label for="current-password">
                                Current Password
                            </label>

                            <div class="password-input-wrapper">

                                <input
                                    type="password"
                                    id="current-password"
                                    name="current_password"
                                    placeholder="Enter your current password"
                                    autocomplete="current-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="toggle-password-btn"
                                    data-target="current-password"
                                >
                                    <i class="fa-regular fa-eye"></i>
                                </button>

                            </div>

                        </div>


                        <div class="profile-form-group">

                            <label for="new-password">
                                New Password
                            </label>

                            <div class="password-input-wrapper">

                                <input
                                    type="password"
                                    id="new-password"
                                    name="new_password"
                                    placeholder="Enter your new password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    required
                                >

                                <button
                                    type="button"
                                    class="toggle-password-btn"
                                    data-target="new-password"
                                >
                                    <i class="fa-regular fa-eye"></i>
                                </button>

                            </div>

                        </div>


                        <div class="profile-form-group">

                            <label for="confirm-password">
                                Confirm New Password
                            </label>

                            <div class="password-input-wrapper">

                                <input
                                    type="password"
                                    id="confirm-password"
                                    name="confirm_password"
                                    placeholder="Confirm your new password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    required
                                >

                                <button
                                    type="button"
                                    class="toggle-password-btn"
                                    data-target="confirm-password"
                                >
                                    <i class="fa-regular fa-eye"></i>
                                </button>

                            </div>

                        </div>

                    </div>


                    <div class="password-form-actions">

                        <button
                            type="submit"
                            name="change_password"
                            class="change-password-btn"
                        >
                            <i class="fa-solid fa-lock"></i>
                            Change Password
                        </button>

                    </div>

                </form>

            </section>

        </main>


        <!-- Footer -->
        <footer class="dashboard-footer">

            <p>
                &copy; 2026 TanaCarRental. All rights reserved.
            </p>

        </footer>

    </div>

</div>


<script src="../js/customer/profile.js"></script>

</body>
</html>
