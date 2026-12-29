
<?php

// Start the session if it has not already started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Check whether the user is logged in.
function require_login()
{
    if (!isset($_SESSION['user_id'])) {

        header("Location: login.php");
        exit;
    }
}
// Check whether the user has the required role.
function require_role($required_role)
{
    require_login();

    if (!isset($_SESSION['role']) ||
        $_SESSION['role'] !== $required_role) {

        http_response_code(403);

        exit("Access denied. You do not have permission to access this page.");
    }
}

?>
