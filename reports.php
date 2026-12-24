<?php
require "db.php"; require "helpers.php"; require_admin();
$page_title="Reports & analytics | ReliefPlus"; $bootstrap_page=true; $error="";

function run_report_query($conn,$sql,$from_date,$to_date,$search) {
    $stmt=$conn->prepare($sql);
    $pattern="%".$search."%";
    $stmt->bind_param("sss",$from_date,$to_date,$pattern);
    $stmt->execute();
    return $stmt->get_result();
}
function valid_report_date($value) {
    if ($value==="") return true;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)) return false;
    $date=DateTime::createFromFormat("!Y-m-d",$value);
    $errors=DateTime::getLastErrors();
    return $date && $date->format("Y-m-d")===$value &&
        ($errors===false || ($errors["warning_count"]===0 && $errors["error_count"]===0));
}

$from_input=is_string($_GET["from"]??null)?trim($_GET["from"]):"";
$to_input=is_string($_GET["to"]??null)?trim($_GET["to"]):"";
$search=is_string($_GET["q"]??null)?trim($_GET["q"]):"";
if (strlen($search)>100 || !valid_report_date($from_input) || !valid_report_date($to_input) ||
    ($from_input!=="" && $to_input!=="" && $from_input>$to_input)) {
    $error="Enter valid dates and ensure the start date is not after the end date.";
    $from_input=""; $to_input=""; $search="";
}
$from_date=$from_input!==""?$from_input:"1000-01-01";
$to_date=$to_input!==""?$to_input:"9999-12-31";
$request_filter="DATE(rr.request_date) BETWEEN ? AND ? AND CONCAT_WS(' ',rr.disaster_type,rr.location,COALESCE(u.name,rr.requester_name,''),rr.relief_type,rr.description) LIKE ?";
$distribution_filter="DATE(d.distributed_at) BETWEEN ? AND ? AND CONCAT_WS(' ',COALESCE(d.beneficiary_name,u.name,rr.requester_name,''),r.resource_name,rr.disaster_type,rr.location,d.distribution_location) LIKE ?";

$request_summary=run_report_query($conn,"SELECT COUNT(*) AS total,
    COALESCE(SUM(rr.status='Approved'),0) AS approved,
    COALESCE(SUM(rr.status='Pending'),0) AS pending,
    COALESCE(SUM(rr.status='Rejected'),0) AS rejected
    FROM relief_requests rr LEFT JOIN users u ON u.user_id=rr.user_id WHERE ".$request_filter,$from_date,$to_date,$search)->fetch_assoc();
$distribution_summary=run_report_query($conn,"SELECT COUNT(*) AS total,COALESCE(SUM(d.quantity),0) AS items
    FROM distributions d JOIN relief_requests rr ON rr.request_id=d.request_id
    LEFT JOIN users u ON u.user_id=rr.user_id JOIN resources r ON r.resource_id=d.resource_id
    WHERE ".$distribution_filter,$from_date,$to_date,$search)->fetch_assoc();
$stock_total=(int)$conn->query("SELECT COALESCE(SUM(quantity),0) AS total FROM resources")->fetch_assoc()["total"];

$monthly=run_report_query($conn,"SELECT DATE_FORMAT(d.distributed_at,'%Y-%m') AS period,COUNT(*) AS total
    FROM distributions d JOIN relief_requests rr ON rr.request_id=d.request_id
    LEFT JOIN users u ON u.user_id=rr.user_id JOIN resources r ON r.resource_id=d.resource_id
    WHERE ".$distribution_filter." GROUP BY DATE_FORMAT(d.distributed_at,'%Y-%m') ORDER BY period",$from_date,$to_date,$search)->fetch_all(MYSQLI_ASSOC);
$disaster_stats=run_report_query($conn,"SELECT COALESCE(rr.disaster_type,'Not specified') AS label,COUNT(*) AS total
    FROM relief_requests rr LEFT JOIN users u ON u.user_id=rr.user_id WHERE ".$request_filter."
    GROUP BY rr.disaster_type ORDER BY total DESC",$from_date,$to_date,$search)->fetch_all(MYSQLI_ASSOC);
$daily_requests=run_report_query($conn,"SELECT DATE(rr.request_date) AS period,COUNT(*) AS total,
    COALESCE(SUM(rr.status='Approved'),0) AS approved,COALESCE(SUM(rr.status='Rejected'),0) AS rejected
    FROM relief_requests rr LEFT JOIN users u ON u.user_id=rr.user_id WHERE ".$request_filter."
    GROUP BY DATE(rr.request_date) ORDER BY period DESC",$from_date,$to_date,$search)->fetch_all(MYSQLI_ASSOC);
$item_stats=run_report_query($conn,"SELECT r.resource_id,r.resource_name,r.unit,SUM(d.quantity) AS total
    FROM distributions d JOIN relief_requests rr ON rr.request_id=d.request_id
    LEFT JOIN users u ON u.user_id=rr.user_id JOIN resources r ON r.resource_id=d.resource_id
    WHERE ".$distribution_filter." GROUP BY r.resource_id,r.resource_name,r.unit ORDER BY total DESC",$from_date,$to_date,$search)->fetch_all(MYSQLI_ASSOC);
$daily_stats=run_report_query($conn,"SELECT DATE(d.distributed_at) AS period,COUNT(*) AS distributions,SUM(d.quantity) AS items
    FROM distributions d JOIN relief_requests rr ON rr.request_id=d.request_id
    LEFT JOIN users u ON u.user_id=rr.user_id JOIN resources r ON r.resource_id=d.resource_id
    WHERE ".$distribution_filter." GROUP BY DATE(d.distributed_at) ORDER BY period DESC",$from_date,$to_date,$search)->fetch_all(MYSQLI_ASSOC);
$history=run_report_query($conn,"SELECT d.distribution_id,d.request_id,d.distributed_at,d.quantity,d.distribution_location,
    COALESCE(d.beneficiary_name,u.name,rr.requester_name,'Legacy requester') AS beneficiary,
    r.resource_name,r.unit,rr.disaster_type
    FROM distributions d JOIN relief_requests rr ON rr.request_id=d.request_id
    LEFT JOIN users u ON u.user_id=rr.user_id JOIN resources r ON r.resource_id=d.resource_id
    WHERE ".$distribution_filter." ORDER BY d.distributed_at DESC LIMIT 300",$from_date,$to_date,$search);
$json_flags=JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT;
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">ADMINISTRATOR / ANALYTICS</span><h1>Reports &amp; analytics</h1><p>Filter request and distribution records by date and search term. Use Print / Save as PDF for a downloadable report.</p></div>
<?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<form class="report-filters row g-3 align-items-end" method="get">
<div class="col-md-3"><label for="from">From date<input class="form-control" type="date" name="from" id="from" value="<?=h($from_input)?>"></label></div>
<div class="col-md-3"><label for="to">To date<input class="form-control" type="date" name="to" id="to" value="<?=h($to_input)?>"></label></div>
<div class="col-md-4"><label for="q">Search<input class="form-control" type="search" name="q" id="q" maxlength="100" value="<?=h($search)?>" placeholder="Disaster, location, beneficiary, item"></label></div>
<div class="col-md-2"><button class="button full">Apply filters</button></div>
</form>
<div class="report-actions"><button class="button secondary" type="button" onclick="window.print()">Print / Save as PDF</button></div>
<section class="stats-grid report-stats">
<?php foreach(["Total requests"=>"total","Approved requests"=>"approved","Pending requests"=>"pending","Rejected requests"=>"rejected"] as $label=>$key): ?><article class="stat-card"><span><?=h($label)?></span><strong><?=h($request_summary[$key])?></strong></article><?php endforeach; ?>
<article class="stat-card"><span>Total distributions</span><strong><?=h($distribution_summary["total"])?></strong></article>
<article class="stat-card"><span>Distributed item quantity</span><strong><?=h($distribution_summary["items"])?></strong></article>
<article class="stat-card"><span>Available stock quantity</span><strong><?=h($stock_total)?></strong></article>
</section>
<div class="chart-grid">
<section class="panel chart-panel"><h2>Monthly distribution activity</h2><canvas id="monthlyChart" aria-label="Monthly distribution count chart"></canvas></section>
<section class="panel chart-panel"><h2>Requests by disaster type</h2><canvas id="disasterChart" aria-label="Disaster request chart"></canvas></section>
<section class="panel chart-panel"><h2>Distributed quantity by relief item</h2><canvas id="itemChart" aria-label="Distribution items chart"></canvas></section>
</div>
<section class="panel"><h2>Date-wise distributions</h2><?php if($daily_stats): ?><div class="table-wrap"><table><thead><tr><th>Date</th><th>Distribution records</th><th>Quantity distributed</th></tr></thead><tbody><?php foreach($daily_stats as $day): ?><tr><td><?=h($day["period"])?></td><td><?=h($day["distributions"])?></td><td><?=h($day["items"])?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="muted">No distributions match these filters.</p><?php endif; ?></section>
<section class="panel"><h2>Date-wise requests</h2><?php if($daily_requests): ?><div class="table-wrap"><table><thead><tr><th>Date</th><th>Total requests</th><th>Approved</th><th>Rejected</th></tr></thead><tbody><?php foreach($daily_requests as $day): ?><tr><td><?=h($day["period"])?></td><td><?=h($day["total"])?></td><td><?=h($day["approved"])?></td><td><?=h($day["rejected"])?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="muted">No requests match these filters.</p><?php endif; ?></section>
<section class="panel"><h2>Distribution detail report <span class="count">Up to 300 records</span></h2><?php if($history->num_rows): ?><div class="table-wrap"><table><thead><tr><th>Date</th><th>Request</th><th>Beneficiary</th><th>Disaster</th><th>Relief item</th><th>Quantity</th><th>Location</th></tr></thead><tbody><?php while($row=$history->fetch_assoc()): ?><tr><td><?=h($row["distributed_at"])?></td><td>#<?=h($row["request_id"])?></td><td><?=h($row["beneficiary"])?></td><td><?=h($row["disaster_type"])?></td><td><?=h($row["resource_name"])?></td><td><?=h($row["quantity"])?> <?=h($row["unit"])?></td><td><?=h($row["distribution_location"])?></td></tr><?php endwhile; ?></tbody></table></div><?php else: ?><p class="muted">No distribution records match these filters.</p><?php endif; ?></section>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
const monthlyData=<?=json_encode($monthly,$json_flags)?>;
const disasterData=<?=json_encode($disaster_stats,$json_flags)?>;
const itemData=<?=json_encode($item_stats,$json_flags)?>;
if(typeof Chart!=="undefined"){
 new Chart(document.getElementById("monthlyChart"),{type:"bar",data:{labels:monthlyData.map(x=>x.period),datasets:[{label:"Distributions",data:monthlyData.map(x=>Number(x.total)),backgroundColor:"#2867d7"}]},options:{responsive:true,maintainAspectRatio:false}});
 new Chart(document.getElementById("disasterChart"),{type:"doughnut",data:{labels:disasterData.map(x=>x.label),datasets:[{data:disasterData.map(x=>Number(x.total)),backgroundColor:["#2867d7","#16845b","#f1a33c","#d9534f","#7b61a8","#39a6a3"]}]},options:{responsive:true,maintainAspectRatio:false}});
 new Chart(document.getElementById("itemChart"),{type:"bar",data:{labels:itemData.map(x=>x.resource_name+" ("+x.unit+")"),datasets:[{label:"Quantity",data:itemData.map(x=>Number(x.total)),backgroundColor:"#16845b"}]},options:{indexAxis:"y",responsive:true,maintainAspectRatio:false}});
}
</script>
<?php require "footer.php"; ?>
