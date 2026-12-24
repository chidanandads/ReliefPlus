<?php
require "db.php";

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit("Not found.");
}
$count=(int)$conn->query("SELECT COUNT(*) AS total FROM users WHERE role='admin'")->fetch_assoc()["total"];
if ($count > 0) {
    fwrite(STDERR,"An administrator already exists. Only one administrator is allowed.\n");
    exit(1);
}
fwrite(STDOUT,"Administrator full name: ");
$name=trim(fgets(STDIN));
fwrite(STDOUT,"Administrator email: ");
$email=strtolower(trim(fgets(STDIN)));
fwrite(STDOUT,"Password (minimum 12 characters): ");
$password=rtrim(fgets(STDIN),"\r\n");
if ($name==="" || strlen($name)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>100 || strlen($password)<12) {
    fwrite(STDERR,"Invalid name/email or password is shorter than 12 characters.\n");
    exit(1);
}
$hash=password_hash($password,PASSWORD_DEFAULT);
$role="admin";
$stmt=$conn->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)");
$stmt->bind_param("ssss",$name,$email,$hash,$role);
try {
    $stmt->execute();
    fwrite(STDOUT,"Administrator account created. Sign in at admin_login.php.\n");
} catch (mysqli_sql_exception $e) {
    fwrite(STDERR,"Administrator was not created: ".$e->getMessage()."\n");
    exit(1);
}
