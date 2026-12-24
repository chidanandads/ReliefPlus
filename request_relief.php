<?php
require "db.php"; require "helpers.php"; require_login();
$page_title="Request Relief | ReliefPlus"; $leaflet_page=true; $error="";
$user_id=(int)$_SESSION["user_id"];
$stmt=$conn->prepare("SELECT name,phone FROM users WHERE user_id=?");
$stmt->bind_param("i",$user_id); $stmt->execute(); $account=$stmt->get_result()->fetch_assoc();
if (!$account) { http_response_code(404); exit("User account not found."); }
$post_value=static function($key,$default="") {
    return is_string($_POST[$key]??null)?$_POST[$key]:$default;
};

if ($_SERVER["REQUEST_METHOD"]==="POST") {
    verify_csrf();
    $disaster=$_POST["disaster_type"]??null;
    $relief_type=$_POST["relief_type"]??null;
    $beneficiary_raw=$_POST["beneficiary_name"]??null;
    $phone_raw=$_POST["beneficiary_phone"]??null;
    $location_raw=$_POST["location"]??null;
    $city_raw=$_POST["city"]??"";
    $district_raw=$_POST["district"]??"";
    $state_raw=$_POST["state"]??"";
    $pin_raw=$_POST["pin_code"]??"";
    $description_raw=$_POST["description"]??null;
    $latitude_raw=$_POST["latitude"]??"";
    $longitude_raw=$_POST["longitude"]??"";
    $string_inputs=[$disaster,$relief_type,$beneficiary_raw,$phone_raw,$location_raw,$city_raw,$district_raw,$state_raw,$pin_raw,$description_raw,$latitude_raw,$longitude_raw];
    $inputs_are_strings=true;
    foreach ($string_inputs as $input) if (!is_string($input)) $inputs_are_strings=false;

    if (!$inputs_are_strings) {
        $error="Invalid form data. Please review the request details.";
    } else {
        $disaster=trim($disaster); $relief_type=trim($relief_type);
        $beneficiary=trim($beneficiary_raw); $phone=trim($phone_raw); $location=trim($location_raw);
        $city=trim($city_raw); $district=trim($district_raw); $state=trim($state_raw); $pin_code=trim($pin_raw);
        $description=trim($description_raw); $latitude_raw=trim($latitude_raw); $longitude_raw=trim($longitude_raw);
        $allowed_disasters=["Flood","Earthquake","Landslide","Cyclone","Fire","Other"];
        $allowed_relief=["Food","Drinking water","Medicine","Shelter","Clothing","Rescue support","Other"];
        if (!in_array($disaster,$allowed_disasters,true) || !in_array($relief_type,$allowed_relief,true) ||
            !validate_text($beneficiary,100) || !preg_match('/^[0-9+().\s-]{7,30}$/',$phone) ||
            !validate_text($location,200) || strlen($city)>120 || strlen($district)>120 || strlen($state)>120 ||
            strlen($pin_code)>20 || !validate_text($description,2000)) {
            $error="Enter a valid beneficiary name, contact number, disaster, relief need, location, and description.";
        } elseif (($latitude_raw==="")!==($longitude_raw==="")) {
            $error="Location coordinates must include both latitude and longitude.";
        } else {
            $latitude=null; $longitude=null;
            if ($latitude_raw!=="" && $longitude_raw!=="") {
                if (!is_numeric($latitude_raw) || !is_numeric($longitude_raw) ||
                    !is_finite((float)$latitude_raw) || !is_finite((float)$longitude_raw)) {
                    $error="The detected coordinates are not valid numbers. Clear the location and try again.";
                } else {
                    $latitude=(float)$latitude_raw; $longitude=(float)$longitude_raw;
                    if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                        $error="Latitude must be between -90 and 90 and longitude between -180 and 180.";
                    }
                }
            }
            if ($error==="") {
                $stmt=$conn->prepare("INSERT INTO relief_requests
                    (user_id,requester_name,beneficiary_phone,disaster_type,location,city,district,state,pin_code,
                     latitude,longitude,relief_type,description)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param("issssssssddss", $user_id,$beneficiary,$phone,$disaster,$location,$city,$district,$state,$pin_code,$latitude,$longitude,$relief_type,$description);
                $stmt->execute();
                flash("Relief request submitted successfully.");
                header("Location: dashboard.php"); exit;
            }
        }
    }
}
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">REQUEST ASSISTANCE</span><h1>Relief request</h1><p>Share your assistance needs and, if available, confirm your current location. Location access is optional.</p></div>
<section class="form-card wide"><?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif;?>
<form method="post" id="relief-request-form"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
<div class="form-grid"><label>Disaster type<select name="disaster_type" required><option value="">Choose disaster</option><option>Flood</option><option>Earthquake</option><option>Landslide</option><option>Cyclone</option><option>Fire</option><option>Other</option></select></label>
<label>Relief needed<select name="relief_type" required><option value="">Choose assistance</option><option>Food</option><option>Drinking water</option><option>Medicine</option><option>Shelter</option><option>Clothing</option><option>Rescue support</option><option>Other</option></select></label></div>
<div class="form-grid"><label>Beneficiary name<input name="beneficiary_name" maxlength="100" required value="<?=h($post_value("beneficiary_name",$account["name"]))?>"></label>
<label>Contact number<input type="tel" name="beneficiary_phone" maxlength="30" required value="<?=h($post_value("beneficiary_phone",$account["phone"]??""))?>" placeholder="+91 98765 43210"></label></div>
<div class="location-tools"><div><strong>Current location</strong><p class="muted">Allow location access to place your request on the response map. You can still submit if location access is unavailable.</p></div>
<div class="location-buttons"><button class="button secondary" id="detect-location" type="button">Detect my location</button><button class="button secondary" id="clear-location" type="button">Clear detected coordinates</button></div></div>
<div id="location-message" class="location-message" role="status" aria-live="polite">Requesting browser location permission…</div>
<input type="hidden" name="latitude" id="latitude" value="<?=h($post_value("latitude"))?>">
<input type="hidden" name="longitude" id="longitude" value="<?=h($post_value("longitude"))?>">
<label>Address / location<input name="location" id="location-address" required maxlength="200" placeholder="House, street, area, city" value="<?=h($post_value("location"))?>"></label>
<div class="form-grid"><label>City<input name="city" id="location-city" maxlength="120" value="<?=h($post_value("city"))?>"></label>
<label>District<input name="district" id="location-district" maxlength="120" value="<?=h($post_value("district"))?>"></label></div>
<div class="form-grid"><label>State<input name="state" id="location-state" maxlength="120" value="<?=h($post_value("state"))?>"></label>
<label>PIN code<input name="pin_code" id="location-pin" maxlength="20" value="<?=h($post_value("pin_code"))?>"></label></div>
<p class="geocoder-notice">If you choose location detection, approximate address details are looked up using OpenStreetMap Nominatim. Your location is shared only when you allow browser access.</p>
<div id="request-location-map" aria-label="Map preview of your request location"></div>
<label>Describe your need<textarea name="description" required rows="5" maxlength="2000" placeholder="Explain the assistance required"><?=h($post_value("description"))?></textarea></label>
<button class="button">Submit request</button></form></section>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function(){
 const latitude=document.getElementById("latitude"),longitude=document.getElementById("longitude");
 const message=document.getElementById("location-message"),detectButton=document.getElementById("detect-location");
 const addressInput=document.getElementById("location-address"),cityInput=document.getElementById("location-city");
 const districtInput=document.getElementById("location-district"),stateInput=document.getElementById("location-state");
 const pinInput=document.getElementById("location-pin");
 let map=null,marker=null,geocodeInProgress=false,geolocationStarted=false,detectionAttempt=0;
 if(window.L){
   map=L.map("request-location-map").setView([20.5937,78.9629],5);
   L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",{maxZoom:19,attribution:"&copy; OpenStreetMap contributors"}).addTo(map);
 }else{document.getElementById("request-location-map").textContent="Map preview is unavailable. You can still submit your address manually.";}
 function showCoordinates(lat,lng){
   latitude.value=String(lat); longitude.value=String(lng);
   if(map){if(marker)marker.setLatLng([lat,lng]);else marker=L.marker([lat,lng]).addTo(map);map.setView([lat,lng],15);}
 }
 function fieldValue(object,keys){
   for(const key of keys)if(object[key])return String(object[key]);
   return "";
 }
 async function reverseGeocode(lat,lng){
   if(geocodeInProgress)return;
   geocodeInProgress=true;
   try{
     const url="https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&lat="+encodeURIComponent(lat)+"&lon="+encodeURIComponent(lng);
     const response=await fetch(url,{headers:{Accept:"application/json"}});
     if(!response.ok)throw new Error("The address service did not respond.");
     const result=await response.json(),parts=result.address||{};
     const address=fieldValue(parts,["house_number"])?
       [fieldValue(parts,["house_number"]),fieldValue(parts,["road","pedestrian","footway"]),fieldValue(parts,["suburb","neighbourhood","village","town","city"])].filter(Boolean).join(", "):
       fieldValue(parts,["road","pedestrian","suburb","neighbourhood","village","town","city"])||result.display_name||addressInput.value;
     addressInput.value=Array.from(address).slice(0,200).join("");
     cityInput.value=fieldValue(parts,["city","town","village","municipality","hamlet"])||cityInput.value;
     districtInput.value=fieldValue(parts,["state_district","county","district"])||districtInput.value;
     stateInput.value=fieldValue(parts,["state","region"])||stateInput.value;
     pinInput.value=fieldValue(parts,["postcode"])||pinInput.value;
     message.textContent="Location detected. Review or edit the address details before submitting.";
   }catch(error){
     message.textContent="Coordinates were detected, but the address lookup failed. Enter or correct the address manually.";
   }finally{geocodeInProgress=false;}
 }
 function detectLocation(){
   if(geolocationStarted)return;
   geolocationStarted=true;
   const attempt=++detectionAttempt;
   if(!navigator.geolocation){geolocationStarted=false;message.textContent="This browser does not support location detection. Enter your address manually.";return;}
   message.textContent="Waiting for browser location permission…";
   navigator.geolocation.getCurrentPosition(function(position){
     if(attempt!==detectionAttempt)return;
     const lat=position.coords.latitude,lng=position.coords.longitude;
     if(!Number.isFinite(lat)||!Number.isFinite(lng)||lat < -90||lat > 90||lng < -180||lng > 180){
       message.textContent="The browser returned invalid coordinates. Enter your address manually.";return;
     }
     showCoordinates(lat,lng);
     message.textContent="Coordinates found. Looking up the approximate address…";
     reverseGeocode(lat,lng);
   },function(error){
     if(attempt!==detectionAttempt)return;
     const messages={1:"Location permission was denied. Enter your address manually; location is optional.",2:"Your device could not determine its location. Enter your address manually; location is optional.",3:"Location detection timed out. Enter your address manually or try again."};
     message.textContent=messages[error.code]||"Location detection failed. Enter your address manually; location is optional.";
     geolocationStarted=false;
   },{enableHighAccuracy:true,timeout:15000,maximumAge:60000});
 }
 detectButton.addEventListener("click",detectLocation);
 document.getElementById("clear-location").addEventListener("click",function(){
   detectionAttempt++;geolocationStarted=false;
   latitude.value="";longitude.value="";
   if(map&&marker){map.removeLayer(marker);marker=null;map.setView([20.5937,78.9629],5);}
   message.textContent="Detected coordinates cleared. Submit with your manually entered address if preferred.";
 });
 if(latitude.value!==""&&longitude.value!==""&&Number.isFinite(Number(latitude.value))&&Number.isFinite(Number(longitude.value))){
   showCoordinates(Number(latitude.value),Number(longitude.value));
   message.textContent="Saved coordinates loaded. Review the address and map point.";
 }else{
   detectLocation();
 }
})();
</script>
<?php require "footer.php"; ?>
