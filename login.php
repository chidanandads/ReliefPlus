<?php
require "db.php"; require "helpers.php";
$page_title="Login | ReliefPlus"; $error="";
if($_SERVER["REQUEST_METHOD"]==="POST"){
 verify_csrf(); $email=strtolower(trim($_POST["email"]??"")); $pw=$_POST["password"]??"";
 $stmt=$conn->prepare("SELECT user_id,name,email,password,role FROM users WHERE email=?"); $stmt->bind_param("s",$email); $stmt->execute(); $user=$stmt->get_result()->fetch_assoc();
 if($user && $user["role"] === "user" && password_verify($pw,$user["password"])){
   session_regenerate_id(true); $_SESSION["user_id"]=$user["user_id"]; $_SESSION["name"]=$user["name"]; $_SESSION["role"]=$user["role"];
   header("Location: dashboard.php"); exit;
 } else $error="Incorrect email or password.";
}
require "header.php";
?>
<div class="auth-wrap"><section class="form-card"><span class="eyebrow">WELCOME BACK</span><h1>Login</h1><p class="muted">Access your ReliefPlus account.</p>
<?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
<label>Email address<input type="email" name="email" required></label><label>Password<input type="password" name="password" required></label>
<button class="button full">Login</button></form><p class="form-bottom">Administrator? <a href="admin_login.php">Use administrator login</a><br>New here? <a href="register.php">Create account</a></p></section></div>
<?php require "footer.php"; ?>