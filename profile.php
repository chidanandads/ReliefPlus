<?php
require "db.php"; require "helpers.php"; require_login();
$page_title="Your profile | ReliefPlus"; $error="";
$uid = (int)$_SESSION["user_id"];
$stmt = $conn->prepare("SELECT name,email,phone,address,profile_photo,password FROM users WHERE user_id=?");
$stmt->bind_param("i", $uid); $stmt->execute(); $profile=$stmt->get_result()->fetch_assoc();
if (!$profile) { http_response_code(404); exit("Profile not found."); }

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $name=trim($_POST["name"]??""); $email=strtolower(trim($_POST["email"]??""));
    $phone=trim($_POST["phone"]??""); $address=trim($_POST["address"]??"");
    $new_password=$_POST["new_password"]??""; $confirm=$_POST["confirm_password"]??"";
    $password_change=$new_password!=="" || $confirm!=="";
    $photo_name=$profile["profile_photo"];
    $upload_path=null;
    if (!validate_text($name,100) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>100 ||
        strlen($phone)>30 || strlen($address)>500) {
        $error="Enter a valid name and email. Phone and address must fit within their length limits.";
    } elseif ($password_change && (!password_verify($_POST["current_password"]??"", $profile["password"]) ||
        strlen($new_password)<8 || $new_password!==$confirm)) {
        $error="To change your password, enter your current password and matching new passwords of at least 8 characters.";
    } elseif (isset($_FILES["profile_photo"]) && $_FILES["profile_photo"]["error"] !== UPLOAD_ERR_NO_FILE) {
        $file=$_FILES["profile_photo"];
        if ($file["error"] !== UPLOAD_ERR_OK || $file["size"] > 3*1024*1024 || !is_uploaded_file($file["tmp_name"])) {
            $error="Profile photos must be valid uploads no larger than 3 MB.";
        } else {
            $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($file["tmp_name"]);
            $extensions=["image/jpeg"=>"jpg","image/png"=>"png","image/webp"=>"webp"];
            if (!isset($extensions[$mime]) || @getimagesize($file["tmp_name"])===false) {
                $error="Upload a valid JPEG, PNG, or WebP image.";
            } else {
                $directory=__DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "profiles";
                if (!is_dir($directory) && !mkdir($directory,0755,true)) {
                    $error="The profile photo directory could not be created.";
                } else {
                    $photo_name=bin2hex(random_bytes(20)).".".$extensions[$mime];
                    $upload_path=$directory . DIRECTORY_SEPARATOR . $photo_name;
                    if (!move_uploaded_file($file["tmp_name"],$upload_path)) {
                        $error="The profile photo could not be saved.";
                    }
                }
            }
        }
    }
    if ($error==="") {
        try {
            $conn->begin_transaction();
            if ($password_change) {
                $hash=password_hash($new_password,PASSWORD_DEFAULT);
                $stmt=$conn->prepare("UPDATE users SET name=?,email=?,phone=?,address=?,profile_photo=?,password=? WHERE user_id=?");
                $stmt->bind_param("ssssssi",$name,$email,$phone,$address,$photo_name,$hash,$uid);
            } else {
                $stmt=$conn->prepare("UPDATE users SET name=?,email=?,phone=?,address=?,profile_photo=? WHERE user_id=?");
                $stmt->bind_param("sssssi",$name,$email,$phone,$address,$photo_name,$uid);
            }
            $stmt->execute();
            if (($_SESSION["role"] ?? "")==="admin") {
                log_admin_activity($conn,$uid,"Administrator updated their profile");
            }
            $conn->commit();
            if ($profile["profile_photo"] && $photo_name!==$profile["profile_photo"]) {
                $old=__DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "profiles" . DIRECTORY_SEPARATOR . basename($profile["profile_photo"]);
                if (is_file($old)) unlink($old);
            }
            $_SESSION["name"]=$name;
            flash("Profile updated successfully.");
            header("Location: profile.php"); exit;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            if ($upload_path && is_file($upload_path)) unlink($upload_path);
            if ($e->getCode()===1062) $error="That email address is already in use.";
            else throw $e;
        }
    }
    $profile["name"]=$name; $profile["email"]=$email; $profile["phone"]=$phone; $profile["address"]=$address;
}
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">YOUR ACCOUNT</span><h1>Profile settings</h1><p>Update your own contact details and account password.</p></div>
<section class="form-card wide"><?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<?php if($profile["profile_photo"]): ?><img class="profile-photo" src="<?=h("uploads/profiles/".basename($profile["profile_photo"]))?>" alt="Profile photo"><?php endif; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
<label>Full name<input name="name" maxlength="100" required value="<?=h($profile["name"])?>"></label>
<label>Email address<input type="email" name="email" maxlength="100" required value="<?=h($profile["email"])?>"></label>
<label>Mobile number<input type="tel" name="phone" maxlength="30" value="<?=h($profile["phone"])?>"></label>
<label>Address<textarea name="address" maxlength="500" rows="3"><?=h($profile["address"])?></textarea></label>
<label>Profile photo (JPEG, PNG, WebP; maximum 3 MB)<input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"></label>
<hr><h2>Change password</h2>
<label>Current password<input type="password" name="current_password" autocomplete="current-password"></label>
<div class="form-grid"><label>New password<input type="password" name="new_password" minlength="8" autocomplete="new-password"></label>
<label>Confirm new password<input type="password" name="confirm_password" minlength="8" autocomplete="new-password"></label></div>
<button class="button">Save profile</button></form></section>
<?php require "footer.php"; ?>
