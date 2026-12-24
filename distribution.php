<?php
require "db.php"; require "helpers.php"; require_admin();
$page_title="Relief distributions | ReliefPlus";
if ($_SERVER["REQUEST_METHOD"]==="POST") {
    verify_csrf();
    $request_id=filter_input(INPUT_POST,"request_id",FILTER_VALIDATE_INT);
    $resource_id=filter_input(INPUT_POST,"resource_id",FILTER_VALIDATE_INT);
    $quantity=filter_input(INPUT_POST,"quantity",FILTER_VALIDATE_INT);
    $beneficiary_raw=$_POST["beneficiary_name"]??null;
    $details_raw=$_POST["beneficiary_details"]??"";
    $location_raw=$_POST["distribution_location"]??null;
    $remarks_raw=$_POST["remarks"]??"";
    $date_raw=$_POST["distributed_at"]??null;
    $valid_types=is_string($beneficiary_raw) && is_string($details_raw) && is_string($location_raw) &&
        is_string($remarks_raw) && is_string($date_raw);
    $beneficiary=is_string($beneficiary_raw)?trim($beneficiary_raw):"";
    $details=is_string($details_raw)?trim($details_raw):"";
    $location=is_string($location_raw)?trim($location_raw):"";
    $remarks=is_string($remarks_raw)?trim($remarks_raw):"";
    $raw_date=is_string($date_raw)?trim($date_raw):"";
    $submission_token=is_string($_POST["submission_token"]??null)?$_POST["submission_token"]:"";
    $date=null; $date_errors=null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',$raw_date)) {
        $date=DateTime::createFromFormat("Y-m-d\TH:i",$raw_date);
        $date_errors=DateTime::getLastErrors();
    }
    $valid_date=$date instanceof DateTime &&
        ($date_errors===false || ($date_errors["warning_count"]===0 && $date_errors["error_count"]===0));
    if (!$valid_types || !$request_id || !$resource_id || !$quantity || $quantity<1 || $quantity>2147483647 ||
        !preg_match('/^[a-f0-9]{64}$/',$submission_token) || !validate_text($beneficiary,100) ||
        strlen($details)>500 || !validate_text($location,200) || strlen($remarks)>2000 || !$valid_date) {
        flash("Enter a valid approved request, item, quantity, beneficiary, location, and distribution date.","error");
        header("Location: distribution.php"); exit;
    }

    $transaction_started=false;
    try {
        $conn->begin_transaction(); $transaction_started=true;
        $stmt=$conn->prepare("SELECT status FROM relief_requests WHERE request_id=? FOR UPDATE");
        $stmt->bind_param("i",$request_id); $stmt->execute(); $request=$stmt->get_result()->fetch_assoc();
        if (!$request || !in_array($request["status"],["Approved","In Progress"],true)) {
            throw new RuntimeException("Distributions are allowed only for approved or in-progress requests.");
        }
        $stmt=$conn->prepare("SELECT resource_name,quantity FROM resources WHERE resource_id=? FOR UPDATE");
        $stmt->bind_param("i",$resource_id); $stmt->execute(); $resource=$stmt->get_result()->fetch_assoc();
        if (!$resource || (int)$resource["quantity"]<$quantity) {
            throw new RuntimeException("Insufficient stock for this distribution.");
        }
        $stmt=$conn->prepare("UPDATE resources SET quantity=quantity-? WHERE resource_id=? AND quantity>=?");
        $stmt->bind_param("iii",$quantity,$resource_id,$quantity); $stmt->execute();
        if ($stmt->affected_rows!==1) throw new RuntimeException("Stock changed before the distribution could be saved.");
        $admin_id=(int)$_SESSION["user_id"];
        $distributed_at=$date->format("Y-m-d H:i:s");
        $stmt=$conn->prepare("INSERT INTO distributions(submission_token,request_id,resource_id,admin_id,quantity,distributed_at,beneficiary_name,beneficiary_details,distribution_location,remarks)
            VALUES(?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("siiiisssss",$submission_token,$request_id,$resource_id,$admin_id,$quantity,$distributed_at,$beneficiary,$details,$location,$remarks);
        $stmt->execute();
        $stmt=$conn->prepare("UPDATE relief_requests SET status='In Progress',tracking_status='Relief Distributed' WHERE request_id=?");
        $stmt->bind_param("i",$request_id); $stmt->execute();
        log_admin_activity($conn,$admin_id,"Distributed ".$quantity." ".$resource["resource_name"]." to request #".$request_id);
        $conn->commit(); $transaction_started=false;
        flash("Distribution saved and stock deducted.");
    } catch (Throwable $e) {
        if ($transaction_started) $conn->rollback();
        if ($e instanceof RuntimeException) flash($e->getMessage(),"error");
        elseif ($e instanceof mysqli_sql_exception && $e->getCode()===1062) {
            flash("This distribution was already submitted. No additional stock was deducted.","error");
        } else {
            error_log("ReliefPlus distribution failed: ".$e->getMessage());
            flash("Distribution could not be saved. No stock was deducted.","error");
        }
    }
    header("Location: distribution.php"); exit;
}
$requests=$conn->query("SELECT rr.request_id,COALESCE(u.name,rr.requester_name,'Legacy requester') AS beneficiary,
    u.email,u.phone,rr.disaster_type,rr.location,rr.status,rr.tracking_status
    FROM relief_requests rr LEFT JOIN users u ON u.user_id=rr.user_id
    WHERE rr.status IN ('Approved','In Progress') ORDER BY rr.request_date");
$resources=$conn->query("SELECT resource_id,resource_name,category,quantity,unit FROM resources WHERE quantity>0 ORDER BY category,resource_name");
$history=$conn->query("SELECT d.distribution_id,d.request_id,d.quantity,d.distributed_at,d.beneficiary_name,d.beneficiary_details,
    d.distribution_location,d.remarks,d.distribution_status,COALESCE(d.beneficiary_name,u.name,rr.requester_name,'Legacy requester') AS beneficiary,
    r.resource_name,r.unit,a.name AS administrator
    FROM distributions d JOIN relief_requests rr ON rr.request_id=d.request_id
    LEFT JOIN users u ON u.user_id=rr.user_id JOIN resources r ON r.resource_id=d.resource_id
    JOIN users a ON a.user_id=d.admin_id ORDER BY d.distributed_at DESC");
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">RELIEF OPERATIONS</span><h1>Distribution tracking</h1><p>Record beneficiary details and allocate inventory to approved relief requests in one stock-safe transaction.</p></div>
<section class="form-card wide"><h2>Record relief distribution</h2>
<?php if($requests->num_rows && $resources->num_rows): $submission_token=bin2hex(random_bytes(32)); ?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="submission_token" value="<?=h($submission_token)?>">
<label>Approved request<select name="request_id" id="request-select" required><option value="">Select request</option><?php while($r=$requests->fetch_assoc()): ?><option value="<?=h($r["request_id"])?>" data-beneficiary="<?=h($r["beneficiary"])?>" data-location="<?=h($r["location"])?>">#<?=h($r["request_id"])?> · <?=h($r["beneficiary"])?> · <?=h($r["disaster_type"])?> · <?=h($r["status"])?></option><?php endwhile; ?></select></label>
<label>Relief item<select name="resource_id" required><option value="">Select available stock</option><?php while($item=$resources->fetch_assoc()): ?><option value="<?=h($item["resource_id"])?>"><?=h($item["resource_name"])?> · <?=h($item["category"])?> · <?=h($item["quantity"])?> <?=h($item["unit"])?></option><?php endwhile; ?></select></label>
<div class="form-grid"><label>Quantity<input type="number" name="quantity" min="1" required></label><label>Distribution date and time<input type="datetime-local" name="distributed_at" value="<?=h(date("Y-m-d\TH:i"))?>" required></label></div>
<label>Beneficiary name<input name="beneficiary_name" id="beneficiary-name" maxlength="100" required></label>
<label>Beneficiary details (optional)<input name="beneficiary_details" maxlength="500" placeholder="Contact or additional identification details"></label>
<label>Distribution location<input name="distribution_location" id="distribution-location" maxlength="200" required></label>
<label>Remarks<textarea name="remarks" rows="3" maxlength="2000"></textarea></label>
<button class="button">Save distribution</button></form>
<?php else: ?><p class="muted">Add available stock and approve a request before recording a distribution.</p><?php endif; ?></section>
<section class="panel"><h2>Distribution history</h2><?php if($history->num_rows): ?><div class="table-wrap"><table><thead><tr><th>Beneficiary</th><th>Request</th><th>Item / quantity</th><th>Date</th><th>Location / remarks</th><th>Status</th><th>Administrator</th></tr></thead><tbody>
<?php while($d=$history->fetch_assoc()): ?><tr><td><?=h($d["beneficiary"])?><small><?=h($d["beneficiary_details"])?></small></td><td>#<?=h($d["request_id"])?></td><td><?=h($d["resource_name"])?><small><?=h($d["quantity"])?> <?=h($d["unit"])?></small></td><td><?=h($d["distributed_at"])?></td><td><?=h($d["distribution_location"])?><small><?=h($d["remarks"])?></small></td><td><span class="tracking-status"><?=h($d["distribution_status"])?></span></td><td><?=h($d["administrator"])?></td></tr><?php endwhile; ?>
</tbody></table></div><?php else: ?><p class="muted">No distributions have been recorded.</p><?php endif; ?></section>
<script>
const requestSelect=document.getElementById("request-select");
if(requestSelect){requestSelect.addEventListener("change",function(){const option=this.options[this.selectedIndex];document.getElementById("beneficiary-name").value=option.dataset.beneficiary||"";document.getElementById("distribution-location").value=option.dataset.location||"";});}
</script>
<?php require "footer.php"; ?>
