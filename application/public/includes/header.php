<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($conn)) {
    require_once __DIR__ . "/../../../config/database.php";
}

if (!isset($isCustomerLoggedIn)) {
    $isCustomerLoggedIn = false;

    if (isset($_SESSION['user_id'])) {
        $userId = (int) $_SESSION['user_id'];

        $userSql = "SELECT user_id FROM users
                    WHERE user_id = ?
                    AND role = 'customer'
                    AND status = 'active'";

        $userStmt = $conn->prepare($userSql);
        $userStmt->bind_param("i", $userId);
        $userStmt->execute();

        $userResult = $userStmt->get_result();

        if ($userResult->num_rows > 0) {
            $isCustomerLoggedIn = true;
        }

        $userStmt->close();
    }
}

$activePage = $activePage ?? '';
?>

<header class="site-header">
    <div class="container header-inner">

        <a href="index.php">
            <img src="../images/logo/logo (2).png"
                 alt="TanaCarRental logo"
                 class="brand-logo">
        </a>

        <nav class="main-nav">
            <a href="index.php" class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>">Home</a>
            <a href="cars.php" class="nav-link <?= $activePage === 'cars' ? 'active' : '' ?>">Our Cars</a>
            <a href="about.php" class="nav-link <?= $activePage === 'about' ? 'active' : '' ?>">About Us</a>
            <a href="contact.php" class="nav-link <?= $activePage === 'contact' ? 'active' : '' ?>">Contact</a>
        </nav>

        <div class="header-actions">
            <?php if ($isCustomerLoggedIn): ?>

                <a href="../customer/dashboard.php" class="btn btn-primary">
                    <i class="fa-solid fa-gauge-high"></i>
                    Dashboard
                </a>

            <?php else: ?>

                <a href="login.php" class="btn btn-ghost">Login</a>
                <a href="signup.php" class="btn btn-primary">Sign Up</a>

            <?php endif; ?>
        </div>

        <button type="button"
                id="mobile-menu-toggle"
                class="mobile-menu-toggle">
            <i class="fa-solid fa-bars"></i>
        </button>

    </div>

    <div id="mobile-nav" class="mobile-nav">

        <nav class="mobile-nav-links">
            <a href="index.php" class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>">Home</a>
            <a href="cars.php" class="nav-link <?= $activePage === 'cars' ? 'active' : '' ?>">Our Cars</a>
            <a href="about.php" class="nav-link <?= $activePage === 'about' ? 'active' : '' ?>">About Us</a>
            <a href="contact.php" class="nav-link <?= $activePage === 'contact' ? 'active' : '' ?>">Contact</a>
        </nav>

        <div class="mobile-nav-actions">
            <?php if ($isCustomerLoggedIn): ?>

                <a href="../customer/dashboard.php" class="btn btn-primary">
                    <i class="fa-solid fa-table-columns"></i>
                    Dashboard
                </a>

            <?php else: ?>

                <a href="login.php" class="btn btn-ghost">Login</a>
                <a href="signup.php" class="btn btn-primary">Sign Up</a>

            <?php endif; ?>
        </div>

    </div>
</header>