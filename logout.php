<?php
require_once "helpers.php";
if (($_SESSION["role"] ?? "")==="admin" && !empty($_SESSION["user_id"])) {
    try {
        require_once "db.php";
        log_admin_activity($conn,(int)$_SESSION["user_id"],"Administrator logged out");
    } catch (Throwable $e) {
        error_log("ReliefPlus admin logout activity logging failed: ".$e->getMessage());
    }
}
$_SESSION=[]; session_destroy();
header("Location: index.php"); exit;
?>