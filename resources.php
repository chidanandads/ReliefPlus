<?php
require "db.php"; require "helpers.php"; require_admin();
$page_title="Inventory | ReliefPlus"; $error="";
$categories=["Food","Clothes","Drinking Water","Other"];
if ($_SERVER["REQUEST_METHOD"]==="POST") {
    verify_csrf();
    $id=filter_input(INPUT_POST,"resource_id",FILTER_VALIDATE_INT);
    $name_raw=$_POST["resource_name"]??null; $category=$_POST["category"]??"";
    $quantity=filter_input(INPUT_POST,"quantity",FILTER_VALIDATE_INT);
    $minimum=filter_input(INPUT_POST,"minimum_quantity",FILTER_VALIDATE_INT);
    $unit_raw=$_POST["unit"]??null; $location_raw=$_POST["location"]??null;
    $name=is_string($name_raw)?trim($name_raw):"";
    $unit=is_string($unit_raw)?trim($unit_raw):""; $location=is_string($location_raw)?trim($location_raw):"";
    if ($id===false || $id===null || !is_string($name_raw) || !is_string($unit_raw) || !is_string($location_raw) ||
        !validate_text($name,100) || !in_array($category,$categories,true) ||
        $quantity===false || $quantity===null || $quantity<0 || $quantity>2147483647 ||
        $minimum===false || $minimum===null || $minimum<0 || $minimum>2147483647 ||
        !validate_text($unit,30) || !validate_text($location,200)) {
        $error="Enter a valid item name, category, non-negative quantity and minimum, unit, and storage location.";
    } elseif ($id>0) {
        $check=$conn->prepare("SELECT resource_id FROM resources WHERE resource_id=?");
        $check->bind_param("i",$id); $check->execute();
        if (!$check->get_result()->fetch_assoc()) {
            $error="The selected inventory item was not found.";
        } else {
            $conn->begin_transaction();
            $stmt=$conn->prepare("UPDATE resources SET resource_name=?,category=?,quantity=?,minimum_quantity=?,unit=?,location=? WHERE resource_id=?");
            $stmt->bind_param("ssiissi",$name,$category,$quantity,$minimum,$unit,$location,$id); $stmt->execute();
            log_admin_activity($conn,(int)$_SESSION["user_id"],"Updated stock item ".$name." (available ".$quantity.", minimum ".$minimum.")");
            $conn->commit();
            flash("Inventory item updated."); header("Location: resources.php"); exit;
        }
    } elseif ($id===0) {
        $conn->begin_transaction();
        $stmt=$conn->prepare("INSERT INTO resources(resource_name,category,quantity,minimum_quantity,unit,location) VALUES(?,?,?,?,?,?)");
        $stmt->bind_param("ssiiss",$name,$category,$quantity,$minimum,$unit,$location); $stmt->execute();
        log_admin_activity($conn,(int)$_SESSION["user_id"],"Added stock item ".$name." (available ".$quantity.", minimum ".$minimum.")");
        $conn->commit();
        flash("Inventory item added."); header("Location: resources.php"); exit;
    } else {
        $error="Invalid inventory item.";
    }
}
$item=["resource_id"=>0,"resource_name"=>"","category"=>"Food","quantity"=>0,"minimum_quantity"=>0,"unit"=>"units","location"=>""];
$edit_id=filter_input(INPUT_GET,"edit",FILTER_VALIDATE_INT);
if ($edit_id) {
    $stmt=$conn->prepare("SELECT resource_id,resource_name,category,quantity,minimum_quantity,unit,location FROM resources WHERE resource_id=?");
    $stmt->bind_param("i",$edit_id); $stmt->execute(); $found=$stmt->get_result()->fetch_assoc();
    if ($found) $item=$found;
}
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">SUPPLY MANAGEMENT</span><h1><?= $item["resource_id"]?"Update inventory item":"Add inventory item" ?></h1><p>Set an alert threshold so low and empty stock is easy to spot.</p></div>
<section class="form-card wide"><?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="resource_id" value="<?=h($item["resource_id"])?>">
<label>Item name<input name="resource_name" maxlength="100" required value="<?=h($item["resource_name"])?>" placeholder="Food packages, rice, shirts, blankets, water bottles"></label>
<div class="form-grid"><label>Category<select name="category"><?php foreach($categories as $category): ?><option value="<?=h($category)?>" <?=$item["category"]===$category?"selected":""?>><?=h($category)?></option><?php endforeach; ?></select></label>
<label>Available quantity<input type="number" name="quantity" min="0" required value="<?=h($item["quantity"])?>"></label></div>
<div class="form-grid"><label>Minimum quantity for low-stock alert<input type="number" name="minimum_quantity" min="0" required value="<?=h($item["minimum_quantity"])?>"></label>
<label>Unit<input name="unit" maxlength="30" required value="<?=h($item["unit"])?>" placeholder="packs, kg, pieces, bottles"></label></div>
<label>Storage location<input name="location" maxlength="200" required value="<?=h($item["location"])?>"></label>
<button class="button"><?= $item["resource_id"]?"Save changes":"Add item" ?></button> <?php if($item["resource_id"]): ?><a href="resources.php">Cancel</a><?php endif; ?></form></section>
<?php require "footer.php"; ?>
