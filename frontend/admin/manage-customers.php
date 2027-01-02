
<?php
session_start();
require_once __DIR__ . "/../../config/database.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../public/login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$adminQuery = $conn->prepare("SELECT user_id, full_name FROM users WHERE user_id = ? AND role = 'admin' AND status = 'active' LIMIT 1");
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

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function bindDynamicParams($statement, $types, &$params) {
    if ($types === "") {
        return;
    }
    $arguments = [$types];
    foreach ($params as $key => &$value) {
        $arguments[] = &$value;
    }
    call_user_func_array([$statement, "bind_param"], $arguments);
}

function customerPaginationUrl($page) {
    $params = $_GET;
    $params["page"] = $page;
    return "manage-customers.php?" . http_build_query($params);
}

if (empty($_SESSION["customer_csrf_token"])) {
    $_SESSION["customer_csrf_token"] = bin2hex(random_bytes(32));
}

$successMessage = $_SESSION["customer_success"] ?? "";
$errorMessage = $_SESSION["customer_error"] ?? "";
unset($_SESSION["customer_success"], $_SESSION["customer_error"]);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["customer_action"])) {
    $token = $_POST["csrf_token"] ?? "";
    $targetId = filter_input(INPUT_POST, "customer_id", FILTER_VALIDATE_INT);
    $action = $_POST["customer_action"];

    if (!is_string($token) || !hash_equals($_SESSION["customer_csrf_token"], $token)) {
        $_SESSION["customer_error"] = "Your request could not be verified. Please try again.";
    } elseif (!$targetId || $targetId < 1) {
        $_SESSION["customer_error"] = "Invalid customer account.";
    } elseif (!in_array($action, ["activate", "deactivate"], true)) {
        $_SESSION["customer_error"] = "Invalid account action.";
    } elseif ($targetId === $userId) {
        $_SESSION["customer_error"] = "You cannot change your own administrator account.";
    } else {
        $newStatus = $action === "activate" ? "active" : "blocked";
        $oldStatus = $action === "activate" ? "blocked" : "active";
        $statusQuery = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ? AND role = 'customer' AND status = ?");
        if (!$statusQuery) {
            error_log($conn->error);
            $_SESSION["customer_error"] = "Unable to update the customer account.";
        } else {
            $statusQuery->bind_param("sis", $newStatus, $targetId, $oldStatus);
            $statusQuery->execute();
            if ($statusQuery->affected_rows === 1) {
                $_SESSION["customer_success"] = $action === "activate" ? "Customer account activated successfully." : "Customer account deactivated successfully.";
            } else {
                $_SESSION["customer_error"] = "The customer account was not updated. It may already have this status.";
            }
            $statusQuery->close();
        }
    }

    $redirectParams = $_GET;
    header("Location: manage-customers.php" . (!empty($redirectParams) ? "?" . http_build_query($redirectParams) : ""));
    exit;
}

$search = trim($_GET["search"] ?? "");
$statusFilter = $_GET["status"] ?? "";
$registrationDate = $_GET["registration_date"] ?? "";
$page = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$perPage = 7;

if (!in_array($statusFilter, ["active", "blocked"], true)) {
    $statusFilter = "";
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $registrationDate) || !DateTime::createFromFormat("Y-m-d", $registrationDate)) {
    $registrationDate = "";
}

$where = ["u.role = 'customer'"];
$types = "";
$params = [];

if ($search !== "") {
    $where[] = "(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $types .= "sss";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($statusFilter !== "") {
    $where[] = "u.status = ?";
    $types .= "s";
    $params[] = $statusFilter;
}

if ($registrationDate !== "") {
    $where[] = "DATE(u.created_at) = ?";
    $types .= "s";
    $params[] = $registrationDate;
}

$whereSql = implode(" AND ", $where);

$statisticsQuery = $conn->query("
    SELECT
        COUNT(*) AS total_customers,
        SUM(status = 'active') AS active_customers,
        SUM(status = 'blocked') AS inactive_customers,
        SUM(created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS new_customers
    FROM users
    WHERE role = 'customer'
");

if (!$statisticsQuery) {
    error_log($conn->error);
    exit("Unable to retrieve customer statistics.");
}

$statistics = $statisticsQuery->fetch_assoc();
$statisticsQuery->free();

$countSql = "SELECT COUNT(*) AS total FROM users u WHERE $whereSql";
$countQuery = $conn->prepare($countSql);
if (!$countQuery) {
    error_log($conn->error);
    exit("Unable to count customer records.");
}
$countParams = $params;
bindDynamicParams($countQuery, $types, $countParams);
$countQuery->execute();
$totalCustomers = (int) $countQuery->get_result()->fetch_assoc()["total"];
$countQuery->close();

$totalPages = max(1, (int) ceil($totalCustomers / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$customerSql = "
    SELECT
        u.user_id,
        u.full_name,
        u.email,
        u.phone,
        u.status,
        u.created_at,
        COUNT(b.booking_id) AS booking_count
    FROM users u
    LEFT JOIN bookings b ON b.user_id = u.user_id
    WHERE $whereSql
    GROUP BY u.user_id, u.full_name, u.email, u.phone, u.status, u.created_at
    ORDER BY u.created_at DESC, u.user_id DESC
    LIMIT ? OFFSET ?
";

$customerQuery = $conn->prepare($customerSql);
if (!$customerQuery) {
    error_log($conn->error);
    exit("Unable to retrieve customer records.");
}

$customerTypes = $types . "ii";
$customerParams = $params;
$customerParams[] = $perPage;
$customerParams[] = $offset;
bindDynamicParams($customerQuery, $customerTypes, $customerParams);
$customerQuery->execute();
$customers = $customerQuery->get_result()->fetch_all(MYSQLI_ASSOC);
$customerQuery->close();

$firstRecord = $totalCustomers > 0 ? $offset + 1 : 0;
$lastRecord = min($offset + $perPage, $totalCustomers);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers | TanaCarRental</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/admin/dashboard.css">
    <link rel="stylesheet" href="../css/admin/manage-customers.css">
</head>
<body>
<div class="dashboard-layout">
    <aside class="dashboard-sidebar" id="dashboard-sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-brand">
                <img src="../images/logo/logo (2).png" alt="TanaCarRental Logo">
            </a>
            <button type="button" id="sidebar-close" class="sidebar-close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="sidebar-portal"><span>Admin Portal</span></div>
        <nav class="sidebar-navigation">
            <a href="dashboard.php" class="sidebar-link"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
            <a href="manage-cars.php" class="sidebar-link"><i class="fa-solid fa-car"></i><span>Manage Cars</span></a>
            <a href="manage-bookings.php" class="sidebar-link"><i class="fa-solid fa-calendar-check"></i><span>Manage Bookings</span></a>
            <a href="manage-customers.php" class="sidebar-link active"><i class="fa-solid fa-users"></i><span>Manage Customers</span></a>
            <a href="messages.php" class="sidebar-link">
                <i class="fa-solid fa-envelope"></i>
                <span>Messages</span>
                </a>
            <a href="profile.php" class="sidebar-link"><i class="fa-regular fa-user"></i><span>My Profile</span></a>
        </nav>
        <div class="sidebar-bottom">
            <a href="../public/logout.php" class="sidebar-link logout-link"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </div>
    </aside>
    <div class="sidebar-overlay" id="sidebar-overlay" hidden></div>
    <div class="dashboard-content">
        <header class="dashboard-header">
            <div class="header-left">
                <button type="button" id="sidebar-toggle" class="sidebar-toggle"><i class="fa-solid fa-bars"></i></button>
                <h2 class="header-page-title">Manage Customers</h2>
            </div>
            <div class="header-right">
                <div class="admin-header-info"><span class="admin-header-role">Administrator</span></div>
                <div class="profile-dropdown">
                    <button type="button" class="profile-button" id="profile-button">
                        <span class="profile-avatar"><i class="fa-solid fa-user"></i></span>
                        <span class="profile-name"><?= e($adminName) ?></span>
                        <i class="fa-solid fa-chevron-down profile-chevron"></i>
                    </button>
                    <div class="profile-menu" id="profile-menu" hidden>
                        <a href="profile.php"><i class="fa-regular fa-user"></i>My Profile</a>
                        <a href="../public/logout.php" class="profile-logout"><i class="fa-solid fa-right-from-bracket"></i>Logout</a>
                    </div>
                </div>
            </div>
        </header>
        <main class="dashboard-main manage-customers-main">
            <section class="customers-page-heading">
                <h1>Manage Customers</h1>
                <p>View and manage registered customer accounts.</p>
            </section>

            <?php if ($successMessage !== ""): ?>
                <div class="customer-alert customer-success-alert" role="status"><i class="fa-solid fa-circle-check"></i><?= e($successMessage) ?></div>
            <?php endif; ?>
            <?php if ($errorMessage !== ""): ?>
                <div class="customer-alert customer-error-alert" role="alert"><i class="fa-solid fa-circle-exclamation"></i><?= e($errorMessage) ?></div>
            <?php endif; ?>

            <section class="customer-statistics">
                <article class="customer-stat-card">
                    <div class="customer-stat-top"><span>Total Customers</span><span class="customer-stat-icon total-customers-icon"><i class="fa-solid fa-users"></i></span></div>
                    <strong><?= number_format((int) $statistics["total_customers"]) ?></strong>
                    <small>All registered customer accounts</small>
                </article>
                <article class="customer-stat-card">
                    <div class="customer-stat-top"><span>Active Customers</span><span class="customer-stat-icon active-customers-icon"><i class="fa-solid fa-user-check"></i></span></div>
                    <strong><?= number_format((int) $statistics["active_customers"]) ?></strong>
                    <small>Accounts eligible to book</small>
                </article>
                <article class="customer-stat-card">
                    <div class="customer-stat-top"><span>Inactive Customers</span><span class="customer-stat-icon inactive-customers-icon"><i class="fa-solid fa-user-slash"></i></span></div>
                    <strong><?= number_format((int) $statistics["inactive_customers"]) ?></strong>
                    <small>Blocked customer accounts</small>
                </article>
                <article class="customer-stat-card">
                    <div class="customer-stat-top"><span>New Customers This Month</span><span class="customer-stat-icon new-customers-icon"><i class="fa-solid fa-user-plus"></i></span></div>
                    <strong><?= number_format((int) $statistics["new_customers"]) ?></strong>
                    <small>Registered during <?= e(date("F Y")) ?></small>
                </article>
            </section>

            <section class="customer-filter-card">
                <form method="GET" action="manage-customers.php" class="customer-filter-form" id="customer-filter-form">
                    <div class="customer-search-field">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search" name="search" id="customer-search-input" value="<?= e($search) ?>" placeholder="Search by customer name, email, or phone number">
                    </div>
                    <select name="status" id="filter-status" aria-label="Filter by account status">
                        <option value="">All Status</option>
                        <option value="active" <?= $statusFilter === "active" ? "selected" : "" ?>>Active</option>
                        <option value="blocked" <?= $statusFilter === "blocked" ? "selected" : "" ?>>Inactive</option>
                    </select>
                    <input type="date" name="registration_date" id="filter-date" value="<?= e($registrationDate) ?>" aria-label="Filter by registration date">
                    <button type="submit" class="clear-customer-filters"><i class="fa-solid fa-magnifying-glass"></i>Search</button>
                    <a href="manage-customers.php" class="clear-customer-filters"><i class="fa-solid fa-rotate-left"></i>Clear Filters</a>
                </form>
            </section>

            <section class="customer-directory-card">
                <div class="customer-directory-heading">
                    <h2>Customer Directory</h2>
                    <p>Showing <strong><?= number_format($totalCustomers) ?></strong> matching registered customers.</p>
                </div>
                <?php if (!empty($customers)): ?>
                    <div class="customer-table-wrapper">
                        <table class="customer-table">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Registered</th>
                                    <th class="text-center">Bookings</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customers as $customer): ?>
                                    <tr>
                                        <td class="customer-name-cell"><strong><?= e($customer["full_name"]) ?></strong></td>
                                        <td><?= e($customer["email"]) ?></td>
                                        <td class="customer-phone-cell"><?= e($customer["phone"]) ?></td>
                                        <td><?= e(date("M d, Y", strtotime($customer["created_at"]))) ?></td>
                                        <td class="customer-booking-count text-center"><?= (int) $customer["booking_count"] ?></td>
                                        <td><span class="customer-status-badge <?= $customer["status"] === "active" ? "status-active" : "status-inactive" ?>"><?= $customer["status"] === "active" ? "Active" : "Inactive" ?></span></td>
                                        <td class="customer-actions-cell">
                                            <div class="customer-actions-wrapper">
                                                <button type="button" class="customer-actions-toggle" aria-expanded="false" aria-label="Customer actions"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                                <div class="customer-actions-menu" hidden>
                                                    <a href="customer-details.php?id=<?= (int) $customer["user_id"] ?>" class="customer-menu-link"><i class="fa-regular fa-eye"></i>View Details</a>
                                                    <form method="POST" class="customer-status-form" data-action="<?= $customer["status"] === "active" ? "deactivate" : "activate" ?>" data-customer="<?= e($customer["full_name"]) ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["customer_csrf_token"]) ?>">
                                                        <input type="hidden" name="customer_id" value="<?= (int) $customer["user_id"] ?>">
                                                        <?php if ($customer["status"] === "active"): ?>
                                                            <input type="hidden" name="customer_action" value="deactivate">
                                                            <button type="submit" class="customer-menu-link deactivate-customer-action"><i class="fa-solid fa-user-slash"></i>Deactivate Account</button>
                                                        <?php else: ?>
                                                            <input type="hidden" name="customer_action" value="activate">
                                                            <button type="submit" class="customer-menu-link activate-customer-action"><i class="fa-solid fa-user-check"></i>Activate Account</button>
                                                        <?php endif; ?>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="customer-empty-state">
                        <div class="customer-empty-icon"><i class="fa-solid fa-users"></i></div>
                        <h3>No customers found</h3>
                        <p>No customers match your search or filters. Try changing the search term or clearing the filters.</p>
                        <a href="manage-customers.php" class="customer-empty-clear"><i class="fa-solid fa-rotate-left"></i>Clear Filters</a>
                    </div>
                <?php endif; ?>

                <div class="customer-pagination">
                    <p>Showing <?= $firstRecord ?>–<?= $lastRecord ?> of <?= number_format($totalCustomers) ?> customers</p>
                    <nav aria-label="Customer pagination">
                        <a href="<?= e(customerPaginationUrl(max(1, $page - 1))) ?>" class="pagination-button <?= $page <= 1 ? "disabled" : "" ?>" <?= $page <= 1 ? 'aria-disabled="true"' : "" ?>><i class="fa-solid fa-chevron-left"></i>Previous</a>
                        <div class="pagination-pages">
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++):
                            ?>
                                <a href="<?= e(customerPaginationUrl($pageNumber)) ?>" class="pagination-page <?= $pageNumber === $page ? "current" : "" ?>" <?= $pageNumber === $page ? 'aria-current="page"' : "" ?>><?= $pageNumber ?></a>
                            <?php endfor; ?>
                        </div>
                        <a href="<?= e(customerPaginationUrl(min($totalPages, $page + 1))) ?>" class="pagination-button <?= $page >= $totalPages ? "disabled" : "" ?>" <?= $page >= $totalPages ? 'aria-disabled="true"' : "" ?>>Next<i class="fa-solid fa-chevron-right"></i></a>
                    </nav>
                </div>
            </section>
            <!-- Customer Status Confirmation Modal -->
<div class="customer-modal-overlay" id="customerConfirmModal" hidden>
    <div class="customer-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="customerModalTitle">
        <div class="customer-modal-icon" id="customerModalIcon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>

        <h2 id="customerModalTitle">Confirm Account Action</h2>

        <p id="customerModalMessage">
            Are you sure you want to change this customer's account status?
        </p>

        <div class="customer-modal-actions">
            <button type="button" class="customer-modal-cancel" id="customerModalCancel">
                Cancel
            </button>

            <button type="button" class="customer-modal-confirm" id="customerModalConfirm">
                Confirm
            </button>
        </div>
    </div>
</div>

        </main>
        <footer class="dashboard-footer">
            <p>&copy; 2026 TanaCarRental Admin Portal. All rights reserved.</p>
            <p>Bahir Dar Fleet Operations</p>
        </footer>
    </div>
</div>
<script src="../js/admin/dashboard.js"></script>
<script src="../js/admin/manage-customers.js"></script>
</body>
</html>
<?php $conn->close(); ?>
