<?php
require "db.php"; require "helpers.php";
$page_title="Register | ReliefPlus"; $error="";
if ($_SERVER["REQUEST_METHOD"]==="POST") {
    verify_csrf();
    $name=trim($_POST["name"]??""); $email=strtolower(trim($_POST["email"]??""));
    $phone=trim($_POST["phone"]??""); $pw=$_POST["password"]??"";
    if ($name==="" || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pw)<8) $error="Enter your name, a valid email, and password of at least 8 characters.";
    else {
      try {
        $hash=password_hash($pw,PASSWORD_DEFAULT);
        $role="user";
        $stmt = $conn->prepare(
         
    "INSERT INTO users(name,email,password,phone,role)
     VALUES(?,?,?,?,?)"
);

$stmt->bind_param(
    "sssss",
    $name,
    $email,
    $hash,
    $phone,
    $role
);

$stmt->execute();

flash("Account created. Please log in.");
header("Location: login.php");
exit;
      } catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) $error = "That email address is already registered.";
    else throw $e;
}
    }
}
require "header.php";
?>
<div class="auth-wrap"><section class="form-card"><span class="eyebrow">JOIN RELIEFPLUS</span><h1>Create account</h1><p class="muted">Register to submit and track relief requests.</p>
<?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
<label>Full name<input name="name" required maxlength="100" value="<?=h($_POST["name"]??"")?>"></label>
<label>Email address<input type="email" name="email" required maxlength="100" value="<?=h($_POST["email"]??"")?>"></label>
<label>Phone number<input name="phone" maxlength="15" value="<?=h($_POST["phone"]??"")?>"></label>
<label>Password<input type="password" name="password" minlength="8" required></label>
<button class="button full">Create account</button></form><p class="form-bottom">Already registered? <a href="login.php">Login</a></p></section></div>
<?php require "footer.php"; ?>