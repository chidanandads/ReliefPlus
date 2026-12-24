<?php
require "db.php"; require "helpers.php";
$page_title="Administrator login | ReliefPlus"; $error="";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $stmt = $conn->prepare("SELECT user_id,name,email,password,role FROM users WHERE email=? AND role='admin'");
    $stmt->bind_param("s", $email); $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    if ($admin && password_verify($password, $admin["password"])) {
        try {
            log_admin_activity($conn,(int)$admin["user_id"],"Administrator logged in");
            session_regenerate_id(true);
            $_SESSION["user_id"] = (int)$admin["user_id"];
            $_SESSION["name"] = $admin["name"];
            $_SESSION["role"] = "admin";
            header("Location: admin.php"); exit;
        } catch (mysqli_sql_exception $e) {
            error_log("ReliefPlus admin login activity logging failed: ".$e->getMessage());
            $error="Login could not be completed because the activity record could not be saved.";
        }
    }
    if ($error==="") $error = "Incorrect administrator email or password.";
}
require "header.php";
?>
<div class="auth-wrap"><section class="form-card"><span class="eyebrow">RESTRICTED ACCESS</span><h1>Administrator login</h1><p class="muted">Sign in to manage relief requests and resources.</p>
<?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
<label>Administrator email<input type="email" name="email" required autocomplete="username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<button class="button full">Login as administrator</button></form>
<p class="form-bottom"><a href="login.php">Return to user login</a></p></section></div>
<?php require "footer.php"; ?>
