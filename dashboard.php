<?php
require "db.php"; require "helpers.php"; require_login();
$page_title="Dashboard | ReliefPlus";
$stmt=$conn->prepare("SELECT request_id,disaster_type,location,relief_type,description,status,tracking_status,request_date FROM relief_requests WHERE user_id=? ORDER BY request_date DESC");
$stmt->bind_param("i",$_SESSION["user_id"]); $stmt->execute(); $requests=$stmt->get_result();
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">YOUR ACCOUNT</span><h1>Hello, <?=h($_SESSION["name"])?> 👋</h1><p>View your relief requests and their current status.</p></div>
<div class="dashboard-actions"><a class="button" href="request_relief.php">＋ New relief request</a><a class="button secondary" href="volunteer.php">Volunteer registration</a><a class="button secondary" href="profile.php">Edit profile</a></div>
<section class="panel"><h2>Your requests</h2>
<?php if($requests->num_rows===0): ?><div class="empty"><p>You have not submitted a request yet.</p><a href="request_relief.php">Submit your first request</a></div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>ID</th><th>Disaster</th><th>Location</th><th>Need</th><th>Status</th><th>Tracking</th><th>Date</th></tr></thead><tbody>
<?php while($r=$requests->fetch_assoc()): ?><tr><td>#<?=h($r["request_id"])?></td><td><?=h($r["disaster_type"])?></td><td><?=h($r["location"])?></td><td><?=h($r["relief_type"])?></td><td><span class="status"><?=h($r["status"])?></span></td><td><span class="tracking-status"><?=h($r["tracking_status"])?></span></td><td><?=h(date("d M Y",strtotime($r["request_date"])))?></td></tr><?php endwhile; ?>
</tbody></table></div><?php endif; ?></section>
<?php require "footer.php"; ?>