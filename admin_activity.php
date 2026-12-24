<?php
require "db.php"; require "helpers.php"; require_admin();
$page_title="Admin activity history | ReliefPlus"; $bootstrap_page=true; $error="";
function activity_date_valid($value) {
    if ($value==="") return true;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)) return false;
    $date=DateTime::createFromFormat("!Y-m-d",$value); $errors=DateTime::getLastErrors();
    return $date && $date->format("Y-m-d")===$value &&
        ($errors===false || ($errors["warning_count"]===0 && $errors["error_count"]===0));
}
$from=is_string($_GET["from"]??null)?trim($_GET["from"]):"";
$to=is_string($_GET["to"]??null)?trim($_GET["to"]):"";
$search=is_string($_GET["q"]??null)?trim($_GET["q"]):"";
if (strlen($search)>100 || !activity_date_valid($from) || !activity_date_valid($to) ||
    ($from!=="" && $to!=="" && $from>$to)) {
    $error="Enter a search of 100 characters or fewer and a valid date range.";
    $from=""; $to=""; $search="";
}
$from_filter=$from!==""?$from:"1000-01-01"; $to_filter=$to!==""?$to:"9999-12-31"; $pattern="%".$search."%";
$stmt=$conn->prepare("SELECT l.activity_id,l.description,l.activity_at,l.admin_id,u.name,u.email
    FROM admin_activity_logs l JOIN users u ON u.user_id=l.admin_id
    WHERE DATE(l.activity_at) BETWEEN ? AND ? AND (l.description LIKE ? OR u.name LIKE ? OR u.email LIKE ?)
    ORDER BY l.activity_at DESC LIMIT 500");
$stmt->bind_param("sssss",$from_filter,$to_filter,$pattern,$pattern,$pattern); $stmt->execute(); $activities=$stmt->get_result();
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">ADMINISTRATOR / AUDIT</span><h1>Admin activity history</h1><p>View administrator actions. Activity records are read-only in this interface.</p></div>
<?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<form class="activity-filters row g-3 align-items-end" method="get">
<div class="col-md-3"><label for="activity-from">From date<input class="form-control" type="date" name="from" id="activity-from" value="<?=h($from)?>"></label></div>
<div class="col-md-3"><label for="activity-to">To date<input class="form-control" type="date" name="to" id="activity-to" value="<?=h($to)?>"></label></div>
<div class="col-md-4"><label for="activity-search">Search<input class="form-control" type="search" name="q" id="activity-search" maxlength="100" value="<?=h($search)?>" placeholder="Admin, action, or email"></label></div>
<div class="col-md-2"><button class="button full">Filter activity</button></div>
</form>
<section class="panel"><h2>Recorded actions <span class="count">Maximum 500 rows</span></h2>
<?php if($activities->num_rows): ?><div class="table-wrap"><table><thead><tr><th>Activity ID</th><th>Administrator</th><th>Activity</th><th>Date and time</th></tr></thead><tbody>
<?php while($activity=$activities->fetch_assoc()): ?><tr><td>#<?=h($activity["activity_id"])?></td><td><?=h($activity["name"])?><small><?=h($activity["email"])?></small></td><td><?=h($activity["description"])?></td><td><?=h($activity["activity_at"])?></td></tr><?php endwhile; ?>
</tbody></table></div><?php else: ?><p class="muted">No activity records match these filters.</p><?php endif; ?></section>
<?php require "footer.php"; ?>
