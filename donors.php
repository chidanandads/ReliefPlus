<?php
require "db.php"; require "helpers.php"; require_admin();
$page_title="Donors | ReliefPlus"; $error="";

if ($_SERVER["REQUEST_METHOD"]==="POST") {
    verify_csrf();
    $name_raw=$_POST["donor_name"]??null;
    $phone_raw=$_POST["phone"]??null;
    $type_raw=$_POST["donation_type"]??null;

    $name=is_string($name_raw)?trim($name_raw):"";
    $phone=is_string($phone_raw)?trim($phone_raw):"";
    $donation_type=is_string($type_raw)?trim($type_raw):"";

    if (!validate_text($name,100) ||
        ($phone!=="" && (!validate_text($phone,15) || !preg_match("/^[0-9+() .-]{7,15}$/",$phone))) ||
        ($donation_type!=="" && !validate_text($donation_type,50))) {
        $error="Enter a valid donor name, optional phone, and optional donation type.";
    } else {
        $phone_db=$phone=== "" ? null : $phone;
        $type_db=$donation_type=== "" ? null : $donation_type;
        $amount_db=0.0;

        $conn->begin_transaction();
        $stmt=$conn->prepare("INSERT INTO donors(donor_name,phone,donation_type,amount) VALUES(?,?,?,?)");
        $stmt->bind_param("sssd",$name,$phone_db,$type_db,$amount_db);
        $stmt->execute();
        log_admin_activity($conn,(int)$_SESSION["user_id"],"Added donor ".$name);
        $conn->commit();

        flash("Donor added."); header("Location: donors.php"); exit;
    }
}

$donors=$conn->query("SELECT donor_id,donor_name,phone,donation_type FROM donors ORDER BY donor_id DESC");
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">DONATION MANAGEMENT</span><h1>Donors</h1><p>Add donor information and view the donor directory.</p></div>
<section class="form-card wide">
<?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
<label>Donor name<input type="text" name="donor_name" maxlength="100" required value="<?=h($_POST["donor_name"]??"")?>"></label>
<div class="form-grid">
<label>Phone<input type="text" name="phone" maxlength="15" value="<?=h($_POST["phone"]??"")?>" placeholder="+91 98765 43210"></label>
<label>Donation type<input type="text" name="donation_type" maxlength="50" value="<?=h($_POST["donation_type"]??"")?>" placeholder="Cash, food, clothes, water"></label>
</div>
<button class="button">Add donor</button>
</form>
</section>

<section class="panel">
<h2>Donor directory <span class="count"><?=h($donors->num_rows)?></span></h2>
<div class="table-wrap">
<table>
<thead><tr><th>Donor ID</th><th>Name</th><th>Phone</th><th>Donation type</th></tr></thead>
<tbody>
<?php if($donors->num_rows===0): ?>
<tr><td colspan="4" class="empty">No donors added yet.</td></tr>
<?php else: ?>
<?php while($donor=$donors->fetch_assoc()):
?>
<tr><td><?=h($donor["donor_id"])?></td><td><?=h($donor["donor_name"])?></td><td><?=h($donor["phone"]??"-")?></td><td><?=h($donor["donation_type"]??"-")?></td></tr>
<?php endwhile; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</section>
<?php require "footer.php"; ?>
