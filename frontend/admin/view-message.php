
<?php
session_start();

require_once __DIR__ . "/../../config/database.php";

// -----------------------------------------
// 1. Verify administrator session
// -----------------------------------------

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../public/login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT user_id, full_name, email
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

$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin) {
    $_SESSION = [];
    session_destroy();

    header("Location: ../public/login.php");
    exit;
}

// -----------------------------------------
// 2. Helper functions
// -----------------------------------------

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function messageStatusClass($status)
{
    $allowed = ["new", "read", "replied"];

    return in_array($status, $allowed, true)
        ? $status
        : "new";
}

function formatMessageDate($date)
{
    if (empty($date)) {
        return "Not available";
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date("M d, Y", $timestamp)
        : "Not available";
}

function formatMessageTime($date)
{
    if (empty($date)) {
        return "Not available";
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date("h:i A", $timestamp)
        : "Not available";
}

// -----------------------------------------
// 3. Validate message ID
// -----------------------------------------

$messageId = filter_input(
    INPUT_GET,
    "message_id",
    FILTER_VALIDATE_INT
);

if (!$messageId || $messageId < 1) {
    header("Location: messages.php");
    exit;
}

// -----------------------------------------
// 4. Automatically mark new message as read
// -----------------------------------------

$updateStmt = $conn->prepare(
    "UPDATE contact_messages
     SET status = 'read'
     WHERE message_id = ?
     AND status = 'new'"
);

if (!$updateStmt) {
    die("Unable to update message status.");
}

$updateStmt->bind_param("i", $messageId);
$updateStmt->execute();
$updateStmt->close();

// -----------------------------------------
// 5. Retrieve selected message
// -----------------------------------------

$messageStmt = $conn->prepare(
    "SELECT
        message_id,
        user_id,
        full_name,
        email,
        subject,
        message,
        status,
        created_at
     FROM contact_messages
     WHERE message_id = ?
     LIMIT 1"
);

if (!$messageStmt) {
    die("Unable to prepare message query.");
}

$messageStmt->bind_param("i", $messageId);
$messageStmt->execute();

$message = $messageStmt->get_result()->fetch_assoc();

$messageStmt->close();

// Redirect if message does not exist.
if (!$message) {
    header("Location: messages.php");
    exit;
}

// -----------------------------------------
// 6. Prepare message information
// -----------------------------------------

$status = messageStatusClass($message['status']);

$adminName = $admin['full_name'];

$messageDate = formatMessageDate($message['created_at']);
$messageTime = formatMessageTime($message['created_at']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>View Message | TanaCarRental</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >

    <link rel="stylesheet" href="../css/admin/dashboard.css">

    <link rel="stylesheet" href="../css/admin/view-message.css">

</head>

<body>

<div class="dashboard-layout">

    <!-- Sidebar -->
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

            <a href="manage-bookings.php" class="sidebar-link">

                <i class="fa-solid fa-calendar-check"></i>

                <span>Manage Bookings</span>

            </a>

            <a href="manage-customers.php" class="sidebar-link">

                <i class="fa-solid fa-users"></i>

                <span>Manage Customers</span>

            </a>

            <!-- Customer Messages -->
            <a href="messages.php" class="sidebar-link active">

                <i class="fa-solid fa-envelope"></i>

                <span>Customer Messages</span>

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


    <!-- Sidebar Overlay -->
    <div
        class="sidebar-overlay"
        id="sidebar-overlay"
        hidden
    ></div>


    <!-- Dashboard Content -->
    <div class="dashboard-content">

        <!-- Header -->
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
                    View Message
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
                        aria-expanded="false"
                    >

                        <span class="profile-avatar">

                            <i class="fa-solid fa-user"></i>

                        </span>

                        <span class="profile-name">
                            <?php echo e($adminName); ?>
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


        <!-- Main Content -->
        <main class="dashboard-main view-message-main">

            <!-- Page Heading -->
            <section class="view-message-heading">

                <div>

                    <h1>Message Details</h1>

                    <p>
                        Read the complete message submitted by the customer.
                    </p>

                </div>

                <a
                    href="messages.php"
                    class="back-to-messages-button"
                >

                    <i class="fa-solid fa-arrow-left"></i>

                    Back to Messages

                </a>

            </section>


            <!-- Message Details -->
            <section class="message-details-card">

                <!-- Message Header -->
                <div class="message-details-header">

                    <div class="message-details-title">

                        <span class="message-details-icon">

                            <i class="fa-solid fa-envelope-open-text"></i>

                        </span>

                        <div>

                            <span class="message-details-label">
                                MESSAGE SUBJECT
                            </span>

                            <h2>
                                <?php echo e($message['subject']); ?>
                            </h2>

                        </div>

                    </div>

                    <span class="message-status status-<?php echo e($status); ?>">

                        <?php echo e(ucfirst($status)); ?>

                    </span>

                </div>


                <!-- Message Metadata -->
                <div class="message-metadata">

                    <div class="message-metadata-item">

                        <i class="fa-regular fa-calendar"></i>

                        <div>

                            <span>Date Received</span>

                            <strong>
                                <?php echo e($messageDate); ?>
                            </strong>

                        </div>

                    </div>


                    <div class="message-metadata-item">

                        <i class="fa-regular fa-clock"></i>

                        <div>

                            <span>Time Received</span>

                            <strong>
                                <?php echo e($messageTime); ?>
                            </strong>

                        </div>

                    </div>


                    <div class="message-metadata-item">

                        <i class="fa-solid fa-hashtag"></i>

                        <div>

                            <span>Message ID</span>

                            <strong>
                                #<?php echo (int) $message['message_id']; ?>
                            </strong>

                        </div>

                    </div>

                </div>


                <!-- Sender Information -->
                <div class="message-sender-section">

                    <h3 class="message-details-section-title">

                        <i class="fa-regular fa-user"></i>

                        Sender Information

                    </h3>

                    <div class="message-sender-information">

                        <div class="message-sender-profile">

                            <span class="message-sender-large-avatar">

                                <i class="fa-solid fa-user"></i>

                            </span>

                            <div>

                                <strong>
                                    <?php echo e($message['full_name']); ?>
                                </strong>

                                <span>
                                    Customer / Website Visitor
                                </span>

                            </div>

                        </div>


                        <div class="message-sender-email">

                            <span>Email Address</span>

                            <a href="mailto:<?php echo e($message['email']); ?>">

                                <i class="fa-regular fa-envelope"></i>

                                <?php echo e($message['email']); ?>

                            </a>

                        </div>

                    </div>

                </div>


                <!-- Full Message -->
                <div class="message-content-section">

                    <h3 class="message-details-section-title">

                        <i class="fa-regular fa-message"></i>

                        Customer Message

                    </h3>

                    <div class="message-content">

                        <?php echo nl2br(e($message['message'])); ?>

                    </div>

                </div>


                <!-- Message Actions -->
                <div class="message-details-actions">

                    <a
                        href="messages.php"
                        class="message-back-button"
                    >

                        <i class="fa-solid fa-arrow-left"></i>

                        Back to Messages

                    </a>

                    <a
                        href="mailto:<?php echo e($message['email']); ?>?subject=<?php echo rawurlencode('Re: ' . $message['subject']); ?>"
                        class="message-reply-button"
                    >

                        <i class="fa-solid fa-reply"></i>

                        Reply by Email

                    </a>

                </div>

            </section>

        </main>


        <!-- Footer -->
        <footer class="dashboard-footer">

            <p>
                &copy; 2026 TanaCarRental Admin Portal.
                All rights reserved.
            </p>

            <p>
                Bahir Dar Fleet Operations
            </p>

        </footer>

    </div>

</div>


<script src="../js/admin/dashboard.js"></script>

</body>

</html>

<?php
$conn->close();
?>
