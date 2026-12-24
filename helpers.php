<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "httponly" => true,
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "samesite" => "Lax"
    ]);
    session_start();
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
function require_login() {
    if (empty($_SESSION["user_id"])) {
        header("Location: login.php"); exit;
    }
}
function require_admin() {
    require_login();
    $role = $_SESSION["role"] ?? "";
    if (isset($GLOBALS["conn"]) && $role === "admin") {
        $stmt = $GLOBALS["conn"]->prepare("SELECT role FROM users WHERE user_id=?");
        $stmt->bind_param("i", $_SESSION["user_id"]);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $role = $account["role"] ?? "";
        $_SESSION["role"] = $role;
    }
    if ($role !== "admin") {
        http_response_code(403);
        exit("Access denied.");
    }
}
function validate_text($value, $max_length) {
    if (!is_string($value) || trim($value) === "") return false;
    $length=function_exists("mb_strlen") ? mb_strlen(trim($value),"UTF-8") : strlen(trim($value));
    return $length <= $max_length;
}
function stock_status($quantity, $minimum_quantity) {
    if ($quantity <= 0) return "out";
    if ($quantity <= $minimum_quantity) return "low";
    return "available";
}
function stock_status_label($status) {
    $labels=["available"=>"Available","low"=>"Low Stock","out"=>"Out of Stock"];
    return $labels[$status] ?? "Unknown";
}
function log_admin_activity($conn, $admin_id, $description) {
    $stmt=$conn->prepare("INSERT INTO admin_activity_logs(admin_id,description) VALUES(?,?)");
    $stmt->bind_param("is",$admin_id,$description);
    $stmt->execute();
}
function flash($message, $type="success") {
    $_SESSION["flash"] = ["message"=>$message, "type"=>$type];
}
function show_flash() {
    if (!empty($_SESSION["flash"])) {
        $f=$_SESSION["flash"]; unset($_SESSION["flash"]);
        echo '<div class="alert '.h($f["type"]).'">'.h($f["message"]).'</div>';
    }
}
function csrf_token() {
    if (empty($_SESSION["csrf"])) $_SESSION["csrf"] = bin2hex(random_bytes(32));
    return $_SESSION["csrf"];
}
function verify_csrf() {
    $session_token=$_SESSION["csrf"] ?? "";
    $posted_token=$_POST["csrf"] ?? "";
    if (!is_string($session_token) || !is_string($posted_token) || !hash_equals($session_token,$posted_token)) {
        http_response_code(400); exit("Invalid form token. Reload and try again.");
    }
}
?>