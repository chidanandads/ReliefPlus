<?php
require "db.php"; require "helpers.php"; require_admin();
$page_title="Admin | ReliefPlus"; $error="";

if ($_SERVER["REQUEST_METHOD"]==="POST") {
    verify_csrf();
    $action=$_POST["action"]??"";
    $request_id=filter_input(INPUT_POST,"request_id",FILTER_VALIDATE_INT);
    if (!$request_id || !in_array($action,["request_status","coordinates"],true)) {
        $error="Choose a valid request action.";
    } elseif ($action==="request_status") {
        $status=$_POST["status"]??"";
        $allowed=["Pending","Approved","In Progress","Rejected","Completed"];
        if (!in_array($status,$allowed,true)) {
            $error="Choose a valid request status.";
        } else {
            $stmt=$conn->prepare("SELECT status,tracking_status FROM relief_requests WHERE request_id=?");
            $stmt->bind_param("i",$request_id); $stmt->execute(); $current=$stmt->get_result()->fetch_assoc();
            if (!$current) {
                $error="The selected relief request was not found.";
            } else {
                $tracking=$current["tracking_status"];
                if ($tracking!=="Relief Distributed" && $status==="Pending") $tracking="Request Received";
                elseif ($tracking!=="Relief Distributed" && $status==="Approved") $tracking="Request Approved";
                elseif ($tracking!=="Relief Distributed" && $status==="In Progress") $tracking="Relief Prepared";
                elseif ($status==="Completed" && $tracking!=="Relief Distributed") {
                    $check=$conn->prepare("SELECT COUNT(*) AS total FROM distributions WHERE request_id=?");
                    $check->bind_param("i",$request_id); $check->execute();
                    if ((int)$check->get_result()->fetch_assoc()["total"]>0) $tracking="Relief Distributed";
                }
                $conn->begin_transaction();
                $stmt=$conn->prepare("UPDATE relief_requests SET status=?,tracking_status=? WHERE request_id=?");
                $stmt->bind_param("ssi",$status,$tracking,$request_id); $stmt->execute();
                log_admin_activity($conn,(int)$_SESSION["user_id"],"Updated request #".$request_id." status from ".$current["status"]." to ".$status);
                $conn->commit();
                flash("Request status updated.");
                header("Location: admin.php"); exit;
            }
        }
    } else {
        $lat_value=$_POST["latitude"]??""; $lng_value=$_POST["longitude"]??"";
        $lat_raw=is_string($lat_value)?trim($lat_value):"invalid";
        $lng_raw=is_string($lng_value)?trim($lng_value):"invalid";
        $check=$conn->prepare("SELECT request_id FROM relief_requests WHERE request_id=?");
        $check->bind_param("i",$request_id); $check->execute();
        if (!$check->get_result()->fetch_assoc()) {
            $error="The selected relief request was not found.";
        } elseif (($lat_raw==="")!==($lng_raw==="")) {
            $error="Enter both latitude and longitude, or leave both blank to clear the map point.";
        } elseif ($lat_raw==="" && $lng_raw==="") {
            $conn->begin_transaction();
            $stmt=$conn->prepare("UPDATE relief_requests SET latitude=NULL,longitude=NULL WHERE request_id=?");
            $stmt->bind_param("i",$request_id); $stmt->execute();
            log_admin_activity($conn,(int)$_SESSION["user_id"],"Cleared map coordinates for request #".$request_id);
            $conn->commit();
            flash("Map coordinates cleared."); header("Location: admin.php"); exit;
        } else {
            $lat=filter_var($lat_raw,FILTER_VALIDATE_FLOAT); $lng=filter_var($lng_raw,FILTER_VALIDATE_FLOAT);
            if ($lat===false || $lng===false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                $error="Latitude must be from -90 to 90 and longitude from -180 to 180.";
            } else {
                $conn->begin_transaction();
                $stmt=$conn->prepare("UPDATE relief_requests SET latitude=?,longitude=? WHERE request_id=?");
                $stmt->bind_param("ddi",$lat,$lng,$request_id); $stmt->execute();
                log_admin_activity($conn,(int)$_SESSION["user_id"],"Updated disaster map coordinates for request #".$request_id);
                $conn->commit();
                flash("Map coordinates saved."); header("Location: admin.php"); exit;
            }
        }
    }
}

$stats=$conn->query("SELECT
    (SELECT COUNT(*) FROM users WHERE role='user') AS users_total,
    (SELECT COUNT(*) FROM relief_requests) AS requests_total,
    (SELECT COUNT(*) FROM relief_requests WHERE status='Pending') AS pending_total,
    (SELECT COUNT(*) FROM relief_requests WHERE status='Approved') AS approved_total,
    (SELECT COUNT(*) FROM relief_requests WHERE status='Rejected') AS rejected_total,
    (SELECT COUNT(*) FROM relief_requests WHERE status='Completed') AS completed_total,
    (SELECT COALESCE(SUM(quantity),0) FROM resources) AS stock_total,
    (SELECT COUNT(*) FROM distributions) AS distributions_total")->fetch_assoc();
$requests=$conn->query("SELECT rr.request_id,COALESCE(rr.requester_name,u.name,'Legacy requester') AS name,u.email,u.phone,
    COALESCE(rr.beneficiary_phone,u.phone,'') AS contact_number,rr.disaster_type,rr.location,
    rr.city,rr.district,rr.state,rr.pin_code,rr.relief_type,rr.description,rr.status,rr.tracking_status,
    rr.request_date,rr.latitude,rr.longitude
    FROM relief_requests rr LEFT JOIN users u ON u.user_id=rr.user_id ORDER BY rr.request_date DESC");
$volunteers=$conn->query("SELECT * FROM volunteers ORDER BY volunteer_id DESC");
$resources=$conn->query("SELECT * FROM resources ORDER BY category,resource_name");
$alerts=$conn->query("SELECT resource_id,resource_name,quantity,minimum_quantity,unit,location FROM resources
    WHERE quantity=0 OR quantity<=minimum_quantity ORDER BY quantity,resource_name");
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">ADMINISTRATOR</span><h1>Management dashboard</h1><p>Review requests, manage inventory, and coordinate relief distributions.</p></div>
<?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<section class="stats-grid">
<?php foreach (["Registered users"=>"users_total","Relief requests"=>"requests_total","Pending"=>"pending_total","Approved"=>"approved_total","Rejected"=>"rejected_total","Completed"=>"completed_total","Available stock"=>"stock_total","Distributions"=>"distributions_total"] as $label=>$key): ?>
<article class="stat-card"><span><?=h($label)?></span><strong><?=h($stats[$key])?></strong></article>
<?php endforeach; ?>
</section>
<div class="dashboard-actions">
<a class="button" href="distribution.php">Manage distributions</a>
<a class="button secondary" href="reports.php">Reports &amp; analytics</a>
<a class="button secondary" href="map.php">Disaster map</a>
<a class="button secondary" href="admin_activity.php">Admin activity</a>
</div>
<section class="panel stock-alert-panel"><h2>Stock alerts <span class="count"><?=$alerts->num_rows?></span></h2>
<?php if($alerts->num_rows): ?><div class="table-wrap"><table><thead><tr><th>Item</th><th>Available</th><th>Minimum</th><th>Storage</th><th>Status</th></tr></thead><tbody>
<?php while($alert=$alerts->fetch_assoc()): $stock_state=stock_status((int)$alert["quantity"],(int)$alert["minimum_quantity"]); ?>
<tr><td><?=h($alert["resource_name"])?></td><td><?=h($alert["quantity"])?> <?=h($alert["unit"])?></td><td><?=h($alert["minimum_quantity"])?></td><td><?=h($alert["location"])?></td><td><span class="stock-badge <?=h($stock_state)?>"><?=h(stock_status_label($stock_state))?></span></td></tr>
<?php endwhile; ?></tbody></table></div><?php else: ?><p class="muted">No low-stock or out-of-stock items.</p><?php endif; ?></section>
<section class="panel"><h2>Relief requests <span class="count"><?=$requests->num_rows?></span></h2>
<?php if($requests->num_rows): ?><div class="table-wrap"><table><thead><tr><th>Beneficiary</th><th>Disaster / detected location</th><th>Materials / Details</th><th>Request / Tracking status</th><th>Update status</th><th>Map coordinates</th></tr></thead><tbody>
<?php while($r=$requests->fetch_assoc()): ?><tr>
<td><?=h($r["name"])?><small><?=h($r["email"])?></small><small><?=h($r["contact_number"])?></small></td>
<td><?=h($r["disaster_type"])?><small><?=h($r["location"])?></small>
<small><?=h(implode(", ",array_filter([$r["city"],$r["district"],$r["state"],$r["pin_code"]])))?></small></td>
<td><?=h($r["relief_type"])?><small><?=h($r["description"])?></small></td>
<td><span class="status"><?=h($r["status"])?></span><small><?=h($r["tracking_status"])?></small></td>
<td><form class="inline-form" method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="request_status"><input type="hidden" name="request_id" value="<?=h($r["request_id"])?>">
<select name="status"><?php foreach(["Pending","Approved","In Progress","Rejected","Completed"] as $status): ?><option value="<?=h($status)?>" <?=$r["status"]===$status?"selected":""?>><?=h($status)?></option><?php endforeach; ?></select><button class="button small">Save</button></form></td>
<td><form method="post" class="coordinate-form"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="coordinates"><input type="hidden" name="request_id" value="<?=h($r["request_id"])?>">
<input type="number" step="any" min="-90" max="90" name="latitude" aria-label="Latitude" placeholder="Latitude" value="<?=h($r["latitude"])?>">
<input type="number" step="any" min="-180" max="180" name="longitude" aria-label="Longitude" placeholder="Longitude" value="<?=h($r["longitude"])?>">
<button class="button small">Save map point</button>
<?php if($r["latitude"]!==null && $r["longitude"]!==null): ?><a href="map.php?request=<?=h($r["request_id"])?>">View on map</a><small><?=h($r["latitude"])?>, <?=h($r["longitude"])?></small><?php endif; ?></form></td>
</tr><?php endwhile; ?></tbody></table></div><?php else: ?><p class="muted">No relief requests have been submitted.</p><?php endif; ?></section>
<section class="panel"><h2>Inventory <a class="button small" href="resources.php">Add inventory item</a></h2>
<?php if($resources->num_rows): ?><div class="table-wrap"><table><thead><tr><th>Item</th><th>Category</th><th>Available</th><th>Minimum</th><th>Status</th><th>Unit</th><th>Storage location</th><th>Last updated</th><th>Manage</th></tr></thead><tbody>
<?php while($res=$resources->fetch_assoc()): $stock_state=stock_status((int)$res["quantity"],(int)$res["minimum_quantity"]); ?><tr><td><?=h($res["resource_name"])?></td><td><?=h($res["category"])?></td><td><?=h($res["quantity"])?></td><td><?=h($res["minimum_quantity"])?></td><td><span class="stock-badge <?=h($stock_state)?>"><?=h(stock_status_label($stock_state))?></span></td><td><?=h($res["unit"])?></td><td><?=h($res["location"])?></td><td><?=h($res["updated_at"])?></td><td><a href="resources.php?edit=<?=h($res["resource_id"])?>">Edit</a></td></tr><?php endwhile; ?>
</tbody></table></div><?php else: ?><p class="muted">No stock items have been added.</p><?php endif; ?></section>
<section class="panel"><h2>Volunteers <span class="count"><?=$volunteers->num_rows?></span></h2>
<?php if($volunteers->num_rows): ?><div class="table-wrap"><table><thead><tr><th>Name</th><th>Phone</th><th>Skills</th><th>Location</th></tr></thead><tbody><?php while($v=$volunteers->fetch_assoc()): ?><tr><td><?=h($v["name"])?></td><td><?=h($v["phone"])?></td><td><?=h($v["skills"])?></td><td><?=h($v["location"])?></td></tr><?php endwhile; ?></tbody></table></div><?php else: ?><p class="muted">No volunteers registered yet.</p><?php endif; ?></section>
<?php require "footer.php"; ?>
