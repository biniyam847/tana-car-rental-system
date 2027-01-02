
<?php
session_start();
require_once __DIR__ . "/../../config/database.php";

// Check whether the user is logged in.
if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit;
}

// Check whether the logged in user is an admin.
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../public/login.php");
    exit;
}

// Get the logged in admin from the database.
$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, phone, password, status
     FROM users
     WHERE user_id = ?
     AND role = 'admin'
     AND status = 'active'
     LIMIT 1"
);

if (!$stmt) {
    die("Unable to verify administrator account.");
}

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();
$admin = $result->fetch_assoc();

$stmt->close();

// Reject inactive or invalid admin accounts.
if (!$admin) {
    $_SESSION = [];
    session_destroy();
    header("Location: ../public/login.php");
    exit;
}

// Helper function for safe HTML output.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Initialize CSRF token.
if (empty($_SESSION['profile_csrf_token'])) {
    $_SESSION['profile_csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve feedback message.
$feedback = $_SESSION['profile_feedback'] ?? null;
unset($_SESSION['profile_feedback']);

// Process password update.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['profile_csrf_token'], $csrfToken)) {
        $_SESSION['profile_feedback'] = [
            'type' => 'error',
            'message' => 'Invalid request. Please try again.'
        ];
        header("Location: profile.php");
        exit;
    }

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $_SESSION['profile_feedback'] = [
            'type' => 'error',
            'message' => 'Please complete all password fields.'
        ];
    } elseif (!password_verify($currentPassword, $admin['password'])) {
        $_SESSION['profile_feedback'] = [
            'type' => 'error',
            'message' => 'Your current password is incorrect.'
        ];
    } elseif (strlen($newPassword) < 8 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
        $_SESSION['profile_feedback'] = [
            'type' => 'error',
            'message' => 'Your new password must contain at least 8 characters, including letters and numbers.'
        ];
    } elseif ($newPassword !== $confirmPassword) {
        $_SESSION['profile_feedback'] = [
            'type' => 'error',
            'message' => 'The new password and confirmation do not match.'
        ];
    } elseif (password_verify($newPassword, $admin['password'])) {
        $_SESSION['profile_feedback'] = [
            'type' => 'error',
            'message' => 'Your new password must be different from your current password.'
        ];
    } else {
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $updateStmt = $conn->prepare(
            "UPDATE users
             SET password = ?
             WHERE user_id = ?
             AND role = 'admin'
             AND status = 'active'"
        );

        if (!$updateStmt) {
            error_log("Password update preparation failed: " . $conn->error);
            $_SESSION['profile_feedback'] = [
                'type' => 'error',
                'message' => 'Unable to update your password. Please try again.'
            ];
        } else {
            $updateStmt->bind_param("si", $passwordHash, $userId);

            if ($updateStmt->execute() && $updateStmt->affected_rows === 1) {
                $_SESSION['profile_feedback'] = [
                    'type' => 'success',
                    'message' => 'Your password has been updated successfully.'
                ];
            } else {
                error_log("Password update failed: " . $updateStmt->error);
                $_SESSION['profile_feedback'] = [
                    'type' => 'error',
                    'message' => 'Unable to update your password. Please try again.'
                ];
            }

            $updateStmt->close();
        }
    }

    header("Location: profile.php");
    exit;
}

$adminName = $admin['full_name'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | TanaCarRental</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Admin CSS -->
    <link rel="stylesheet" href="../css/admin/dashboard.css">
    <link rel="stylesheet" href="../css/admin/profile.css">
</head>
<body>
    <div class="dashboard-layout">

        <!-- Sidebar -->
        <aside class="dashboard-sidebar" id="dashboard-sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="sidebar-brand">
                    <img src="../images/logo/logo (2).png" alt="TanaCarRental Logo">
                </a>
                <button type="button" id="sidebar-close" class="sidebar-close" aria-label="Close sidebar">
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
        <div class="sidebar-overlay" id="sidebar-overlay" hidden></div>

        <!-- Main Content -->
        <div class="dashboard-content">

            <!-- Header -->
            <header class="dashboard-header">
                <div class="header-left">
                    <button type="button" id="sidebar-toggle" class="sidebar-toggle" aria-label="Open sidebar">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h2 class="header-page-title">My Profile</h2>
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
                            <span class="profile-name"><?= e($adminName) ?></span>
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

            <!-- Profile Main -->
            <main class="dashboard-main profile-main">

                <!-- Profile Heading -->
                <section class="profile-page-heading">
                    <div>
                        <h1>My Profile</h1>
                        <p>View your administrator account information and manage your password security.</p>
                    </div>
                </section>

                <!-- Feedback Message -->
                <?php if ($feedback): ?>
                    <div class="profile-feedback <?= e($feedback['type']) ?>">
                        <div class="feedback-content">
                            <i class="fa-solid <?= $feedback['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                            <span><?= e($feedback['message']) ?></span>
                        </div>
                        <button type="button" class="feedback-close" aria-label="Close notification">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Profile Overview -->
                <section class="profile-overview-card">
                    <div class="profile-overview-avatar">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>

                    <div class="profile-overview-info">
                        <span class="profile-role-label">Administrator Account</span>
                        <h2>Administrator</h2>

                    </div>
                </section>

                <!-- Account Information -->
                <section class="profile-information-section">
                    <div class="profile-section-heading">
                        <div class="profile-heading-icon">
                            <i class="fa-solid fa-id-card"></i>
                        </div>
                        <div>
                            <h2>Account Information</h2>
                            <p>Your registered administrator account information.</p>
                        </div>
                    </div>

                    <div class="profile-information-grid">
                        <div class="profile-information-item">
                            <label>Full Name</label>
                            <p><?= e($admin['full_name']) ?></p>
                        </div>
                        <div class="profile-information-item">
                            <label>Email Address</label>
                            <p><?= e($admin['email']) ?></p>
                        </div>
                        <div class="profile-information-item">
                            <label>Phone Number</label>
                            <p><?= e($admin['phone']) ?></p>
                        </div>
                        <div class="profile-information-item">
                            <label>Account Status</label>
                            <p class="account-status-text">Active</p>
                        </div>
                    </div>
                </section>

                <!-- Change Password -->
                <section class="password-section">
                    <div class="profile-section-heading">
                        <div class="profile-heading-icon">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <div>
                            <h2>Change Password</h2>
                            <p>Keep your administrator account secure by updating your password.</p>
                        </div>
                    </div>

                    <form action="profile.php" method="POST" id="change-password-form">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['profile_csrf_token']) ?>">

                        <div class="password-form-group">
                            <label for="current-password">Current Password</label>
                            <div class="password-input-wrapper">
                                <input type="password" id="current-password" name="current_password" placeholder="Enter your current password" autocomplete="current-password" required>
                                <button type="button" class="password-toggle" data-target="current-password" aria-label="Show password">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="password-form-group">
                            <label for="new-password">New Password</label>
                            <div class="password-input-wrapper">
                                <input type="password" id="new-password" name="new_password" placeholder="Enter your new password" autocomplete="new-password" required>
                                <button type="button" class="password-toggle" data-target="new-password" aria-label="Show password">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="password-form-group">
                            <label for="confirm-password">Confirm New Password</label>
                            <div class="password-input-wrapper">
                                <input type="password" id="confirm-password" name="confirm_password" placeholder="Confirm your new password" autocomplete="new-password" required>
                                <button type="button" class="password-toggle" data-target="confirm-password" aria-label="Show password">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <p class="password-hint">
                            <i class="fa-solid fa-circle-info"></i>
                            Use at least 8 characters, including letters and numbers.
                        </p>

                        <button type="submit" class="update-password-button">
                            <i class="fa-solid fa-lock"></i>
                            Update Password
                        </button>
                    </form>
                </section>

            </main>

            <!-- Footer -->
            <footer class="dashboard-footer">
                <p>&copy; 2026 TanaCarRental Admin Portal. All rights reserved.</p>
                <p>Bahir Dar Fleet Operations</p>
            </footer>

        </div>
    </div>

    <script src="../js/admin/dashboard.js"></script>
    <script src="../js/admin/profile.js"></script>
</body>
</html>

<?php
$conn->close();
?>
