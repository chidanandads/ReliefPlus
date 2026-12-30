<?php
require "db.php"; require "helpers.php"; require_admin();
$page_title="Donations | ReliefPlus"; $error="";

if ($_SERVER["REQUEST_METHOD"]==="POST") {
    verify_csrf();
    $donor_id=filter_input(INPUT_POST,"donor_id",FILTER_VALIDATE_INT);
    $date_raw=$_POST["donation_date"]??null;
    $amount_raw=$_POST["amount"]??null;
    $date=is_string($date_raw)?trim($date_raw):"";
    $amount_text=is_string($amount_raw)?trim($amount_raw):"";
    $amount=filter_var($amount_text,FILTER_VALIDATE_FLOAT);

    $date_valid=false;
    $date_parts=explode("-",$date);
    if (count($date_parts)===3) {
        $date_valid=checkdate((int)$date_parts[1],(int)$date_parts[2],(int)$date_parts[0]);
    }

    if ($donor_id===false || $donor_id===null || $donor_id<=0 ||
        !$date_valid || $amount===false || $amount<=0 || $amount>99999999.99) {
        $error="Select a valid donor, enter a valid donation date, and enter a positive amount.";
    } else {
        $check=$conn->prepare("SELECT donor_id FROM donors WHERE donor_id=?");
        $check->bind_param("i",$donor_id); $check->execute();
        if (!$check->get_result()->fetch_assoc()) {
            $error="The selected donor was not found.";
        } else {
            $conn->begin_transaction();
            $stmt=$conn->prepare("INSERT INTO donations(donor_id,donation_date,amount) VALUES(?,?,?)");
            $stmt->bind_param("isd",$donor_id,$date,$amount);
            $stmt->execute();
            log_admin_activity($conn,(int)$_SESSION["user_id"],"Added donation from donor #".$donor_id." for ".$amount_text);
            $conn->commit();

            flash("Donation added."); header("Location: donations.php"); exit;
        }
    }
}

$donors=$conn->query("SELECT donor_id,donor_name,donation_type FROM donors ORDER BY donor_name,donor_id");
$donations=$conn->query("SELECT d.donation_id,d.donor_id,d.donation_date,d.amount,donor.donor_name,donor.donation_type
    FROM donations d
    JOIN donors donor ON donor.donor_id=d.donor_id
    ORDER BY d.donation_date DESC,d.donation_id DESC");
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">DONATION MANAGEMENT</span><h1>Donations</h1><p>Record donations and view the complete donation history.</p></div>
<section class="form-card wide">
<?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
<label>Donor
<select name="donor_id" required>
<option value="">Select a donor</option>
<?php while($donor=$donors->fetch_assoc()):
$selected=((string)($_POST["donor_id"]??"")==(string)$donor["donor_id"])?"selected":"";
?>
<option value="<?=h($donor["donor_id"])?>" data-donation-type="<?=h($donor["donation_type"]??"")?>" <?=$selected?>><?=h($donor["donor_name"])?></option>
<?php endwhile; ?>
</select>
</label>
<label>Donation type<input type="text" id="donation-type" readonly value=""></label>
<div class="form-grid">
<label>Donation date<input type="date" name="donation_date" required value="<?=h($_POST["donation_date"]??date("Y-m-d"))?>"></label>
<label>Amount<input type="number" name="amount" min="0.01" max="99999999.99" step="0.01" required value="<?=h($_POST["amount"]??"")?>"></label>
</div>
<button class="button">Add donation</button>
</form>
</section>

<section class="panel">
<h2>Donation history <span class="count"><?=h($donations->num_rows)?></span></h2>
<div class="table-wrap">
<table>
<thead><tr><th>Donation ID</th><th>Donor</th><th>Donation type</th><th>Date</th><th>Amount</th></tr></thead>
<tbody>
<?php if($donations->num_rows===0): ?>
<tr><td colspan="5" class="empty">No donations recorded yet.</td></tr>
<?php else: ?>
<?php while($donation=$donations->fetch_assoc()):
$amount=$donation["amount"]!==null ? number_format((float)$donation["amount"],2) : "-";
?>
<tr><td><?=h($donation["donation_id"])?></td><td><?=h($donation["donor_name"])?></td><td><?=h($donation["donation_type"]??"-")?></td><td><?=h($donation["donation_date"]??"-")?></td><td><?=h($amount)?></td></tr>
<?php endwhile; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</section>
<script>
(function () {
    const donorSelect = document.querySelector("select[name='donor_id']");
    const donationType = document.getElementById("donation-type");

    function updateDonationType() {
        const selected = donorSelect.options[donorSelect.selectedIndex];
        donationType.value = selected ? (selected.dataset.donationType || "-") : "";
    }

    if (donorSelect && donationType) {
        donorSelect.addEventListener("change", updateDonationType);
        updateDonationType();
    }
})();
</script>
<?php require "footer.php"; ?>
