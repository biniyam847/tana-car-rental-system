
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

function getMessageCount($conn, $sql)
{
    $result = $conn->query($sql);

    if (!$result) {
        error_log("Message count query failed: " . $conn->error);
        die("Unable to load message information.");
    }

    $row = $result->fetch_assoc();

    return (int) ($row['total'] ?? 0);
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

    return date("M d, Y", strtotime($date));
}

// -----------------------------------------
// 3. Message statistics
// -----------------------------------------

$totalMessages = getMessageCount(
    $conn,
    "SELECT COUNT(*) AS total FROM contact_messages"
);

$newMessages = getMessageCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM contact_messages
     WHERE status = 'new'"
);

$readMessages = getMessageCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM contact_messages
     WHERE status = 'read'"
);

$repliedMessages = getMessageCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM contact_messages
     WHERE status = 'replied'"
);

// -----------------------------------------
// 4. Search and status filters
// -----------------------------------------

$search = trim($_GET['search'] ?? "");
$statusFilter = trim($_GET['status'] ?? "");

$allowedStatuses = ["new", "read", "replied"];

if (
    $statusFilter !== "" &&
    !in_array($statusFilter, $allowedStatuses, true)
) {
    $statusFilter = "";
}

// -----------------------------------------
// 5. Build query conditions
// -----------------------------------------

$whereConditions = [];
$params = [];
$types = "";

if ($search !== "") {
    $whereConditions[] = "(
        full_name LIKE ?
        OR email LIKE ?
        OR subject LIKE ?
        OR message LIKE ?
    )";

    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;

    $types .= "ssss";
}

if ($statusFilter !== "") {
    $whereConditions[] = "status = ?";

    $params[] = $statusFilter;
    $types .= "s";
}

$whereSql = "";

if (!empty($whereConditions)) {
    $whereSql = "WHERE " . implode(" AND ", $whereConditions);
}

// -----------------------------------------
// 6. Pagination
// -----------------------------------------

$perPage = 10;

$page = isset($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;

// Count matching messages.
$countSql = "
    SELECT COUNT(*) AS total
    FROM contact_messages
    $whereSql
";

$countStmt = $conn->prepare($countSql);

if (!$countStmt) {
    die("Unable to prepare message count.");
}

if ($types !== "") {
    $countStmt->bind_param($types, ...$params);
}

$countStmt->execute();

$totalFilteredMessages = (int) (
    $countStmt->get_result()->fetch_assoc()['total'] ?? 0
);

$countStmt->close();

$totalPages = max(
    1,
    (int) ceil($totalFilteredMessages / $perPage)
);

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// -----------------------------------------
// 7. Retrieve messages
// -----------------------------------------

$messageSql = "
    SELECT
        message_id,
        user_id,
        full_name,
        email,
        subject,
        message,
        status,
        created_at

    FROM contact_messages

    $whereSql

    ORDER BY
        CASE
            WHEN status = 'new' THEN 1
            WHEN status = 'read' THEN 2
            ELSE 3
        END,
        created_at DESC

    LIMIT ? OFFSET ?
";

$messageStmt = $conn->prepare($messageSql);

if (!$messageStmt) {
    die("Unable to prepare message query.");
}

$queryParams = $params;
$queryParams[] = $perPage;
$queryParams[] = $offset;

$queryTypes = $types . "ii";

$messageStmt->bind_param($queryTypes, ...$queryParams);

$messageStmt->execute();

$result = $messageStmt->get_result();

$messages = [];

while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

$messageStmt->close();

$adminName = $admin['full_name'];

// Preserve filters in pagination links.
$paginationQuery = http_build_query([
    "search" => $search,
    "status" => $statusFilter
]);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Customer Messages | TanaCarRental</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    >

    <link rel="stylesheet" href="../css/admin/dashboard.css">

    <link rel="stylesheet" href="../css/admin/messages.css">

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
                    Customer Messages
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
        <main class="dashboard-main messages-main">

            <!-- Page Heading -->
            <section class="messages-heading">

                <div>

                    <h1>Customer Messages</h1>

                    <p>
                        View and manage inquiries submitted through
                        your website contact form.
                    </p>

                </div>

            </section>


            <!-- Message Statistics -->
            <section class="message-statistics-grid">

                <div class="message-stat-card">

                    <div class="message-stat-icon total-message-icon">

                        <i class="fa-solid fa-envelope"></i>

                    </div>

                    <div>

                        <p>Total Messages</p>

                        <h2>
                            <?php echo number_format($totalMessages); ?>
                        </h2>

                    </div>

                </div>


                <div class="message-stat-card">

                    <div class="message-stat-icon new-message-icon">

                        <i class="fa-solid fa-envelope-open-text"></i>

                    </div>

                    <div>

                        <p>New Messages</p>

                        <h2>
                            <?php echo number_format($newMessages); ?>
                        </h2>

                    </div>

                </div>


                <div class="message-stat-card">

                    <div class="message-stat-icon read-message-icon">

                        <i class="fa-solid fa-envelope-circle-check"></i>

                    </div>

                    <div>

                        <p>Read Messages</p>

                        <h2>
                            <?php echo number_format($readMessages); ?>
                        </h2>

                    </div>

                </div>


                <div class="message-stat-card">

                    <div class="message-stat-icon replied-message-icon">

                        <i class="fa-solid fa-reply"></i>

                    </div>

                    <div>

                        <p>Replied Messages</p>

                        <h2>
                            <?php echo number_format($repliedMessages); ?>
                        </h2>

                    </div>

                </div>

            </section>


            <!-- Messages Table Section -->
            <section class="messages-table-section">

                <div class="messages-section-heading">

                    <div>

                        <h2>All Messages</h2>

                        <p>
                            Messages received from customers and website visitors.
                        </p>

                    </div>

                    <span class="messages-total-label">

                        <?php echo number_format($totalFilteredMessages); ?>

                        Messages

                    </span>

                </div>


                <!-- Search and Filter -->
                <form
                    action="messages.php"
                    method="GET"
                    class="messages-filter-form"
                >

                    <div class="messages-search-box">

                        <i class="fa-solid fa-magnifying-glass"></i>

                        <input
                            type="search"
                            name="search"
                            value="<?php echo e($search); ?>"
                            placeholder="Search name, email, subject..."
                        >

                    </div>


                    <div class="messages-status-filter">

                        <select name="status">

                            <option value="">
                                All Messages
                            </option>

                            <option
                                value="new"
                                <?php echo $statusFilter === "new" ? "selected" : ""; ?>
                            >
                                New
                            </option>

                            <option
                                value="read"
                                <?php echo $statusFilter === "read" ? "selected" : ""; ?>
                            >
                                Read
                            </option>

                            <option
                                value="replied"
                                <?php echo $statusFilter === "replied" ? "selected" : ""; ?>
                            >
                                Replied
                            </option>

                        </select>

                    </div>


                    <button
                        type="submit"
                        class="messages-filter-button"
                    >

                        <i class="fa-solid fa-filter"></i>

                        Filter

                    </button>


                    <a
                        href="messages.php"
                        class="messages-reset-button"
                    >

                        <i class="fa-solid fa-rotate-left"></i>

                        Reset

                    </a>

                </form>


                <!-- Messages Table -->
                <div class="messages-table-container">

                    <table class="messages-table">

                        <thead>

                            <tr>

                                <th>Sender</th>

                                <th>Subject</th>

                                <th>Message</th>

                                <th>Date Received</th>

                                <th>Status</th>

                                <th>Action</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!empty($messages)): ?>

                                <?php foreach ($messages as $message): ?>

                                    <?php
                                    $status = messageStatusClass(
                                        $message['status']
                                    );
                                    ?>

                                    <tr class="<?php echo $status === 'new' ? 'unread-message-row' : ''; ?>">

                                        <td>

                                            <div class="message-sender">

                                                <span class="message-sender-avatar">

                                                    <i class="fa-solid fa-user"></i>

                                                </span>

                                                <div>

                                                    <strong>
                                                        <?php echo e($message['full_name']); ?>
                                                    </strong>

                                                    <span>
                                                        <?php echo e($message['email']); ?>
                                                    </span>

                                                </div>

                                            </div>

                                        </td>


                                        <td>

                                            <span class="message-subject">

                                                <?php echo e($message['subject']); ?>

                                            </span>

                                        </td>


                                        <td>

                                            <span class="message-preview">

                                                <?php
                                                $preview = trim(
                                                    preg_replace(
                                                        '/\s+/',
                                                        ' ',
                                                        $message['message']
                                                    )
                                                );

                                                echo e(
                                                    mb_strlen($preview) > 65
                                                        ? mb_substr($preview, 0, 65) . "..."
                                                        : $preview
                                                );
                                                ?>

                                            </span>

                                        </td>


                                        <td>

                                            <span class="message-date">

                                                <?php
                                                echo e(
                                                    formatMessageDate(
                                                        $message['created_at']
                                                    )
                                                );
                                                ?>

                                            </span>

                                        </td>


                                        <td>

                                            <span class="message-status status-<?php echo e($status); ?>">

                                                <?php echo e(ucfirst($status)); ?>

                                            </span>

                                        </td>


                                        <td>

                                            <a
                                                href="view-message.php?message_id=<?php echo (int) $message['message_id']; ?>"
                                                class="view-message-button"
                                                title="View Message"
                                            >

                                                <i class="fa-regular fa-eye"></i>

                                                View

                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="6" class="messages-empty-state">

                                        <i class="fa-regular fa-envelope-open"></i>

                                        <h3>No Messages Found</h3>

                                        <p>
                                            There are no messages matching your search.
                                        </p>

                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <!-- Pagination -->
                <?php if ($totalFilteredMessages > 0 && $totalPages > 1): ?>

                    <div class="messages-pagination">

                        <span class="pagination-information">

                            Page <?php echo $page; ?>

                            of <?php echo $totalPages; ?>

                        </span>


                        <div class="pagination-buttons">

                            <?php if ($page > 1): ?>

                                <a
                                    href="?<?php echo e($paginationQuery); ?>&page=<?php echo $page - 1; ?>"
                                    class="pagination-button"
                                >

                                    <i class="fa-solid fa-chevron-left"></i>

                                    Previous

                                </a>

                            <?php endif; ?>


                            <?php if ($page < $totalPages): ?>

                                <a
                                    href="?<?php echo e($paginationQuery); ?>&page=<?php echo $page + 1; ?>"
                                    class="pagination-button"
                                >

                                    Next

                                    <i class="fa-solid fa-chevron-right"></i>

                                </a>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endif; ?>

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
