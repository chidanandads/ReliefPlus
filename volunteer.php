<?php
require "db.php"; require "helpers.php"; $page_title="Volunteer | ReliefPlus"; $error="";
if($_SERVER["REQUEST_METHOD"]==="POST"){
 verify_csrf(); $name=trim($_POST["name"]??""); $phone=trim($_POST["phone"]??""); $skills=trim($_POST["skills"]??""); $location=trim($_POST["location"]??"");
 if($name===""||$phone===""||$skills===""||$location==="") $error="Please complete all fields.";
 else { $stmt=$conn->prepare("INSERT INTO volunteers(name,phone,skills,location) VALUES(?,?,?,?)"); $stmt->bind_param("ssss",$name,$phone,$skills,$location); $stmt->execute(); flash("Thank you for registering as a volunteer."); header("Location: volunteer.php"); exit; }
}
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">MAKE A DIFFERENCE</span><h1>Become a volunteer</h1><p>Share your skills to help your community respond and recover.</p></div>
<section class="form-card wide"><?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif;?>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
<label>Full name<input name="name" required maxlength="100"></label><label>Phone number<input name="phone" required maxlength="15"></label>
<label>Skills (e.g. first aid, logistics)<input name="skills" required maxlength="200"></label><label>Location<input name="location" required maxlength="200"></label><button class="button">Register volunteer</button></form></section>
<?php require "footer.php"; ?>