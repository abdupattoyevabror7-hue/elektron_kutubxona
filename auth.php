
<?php

if (session_status() === PHP_SESSION_NONE) {
    ini_set("session.use_strict_mode", "1");
    ini_set("session.cookie_httponly", "1");

    if (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") {
        ini_set("session.cookie_secure", "1");
    }

    ini_set("session.cookie_samesite", "Strict");

    session_start();
}

if (
    empty($_SESSION["admin_logged_in"]) ||
    empty($_SESSION["admin_id"])
) {
    header("Location: login.php");
    exit;
}

?>
