<?php
require "db.php"; require "helpers.php"; require_admin();
$page_title="Disaster map | ReliefPlus"; $bootstrap_page=true; $leaflet_page=true;
$result=$conn->query("SELECT rr.request_id,rr.requester_name,rr.beneficiary_phone,rr.disaster_type,
    rr.location,rr.city,rr.district,rr.state,rr.pin_code,rr.status,rr.tracking_status,
    rr.latitude,rr.longitude,rr.request_date,
    COALESCE(rr.requester_name,u.name,'Legacy requester') AS beneficiary_name,
    COALESCE(rr.beneficiary_phone,u.phone,'') AS contact_number
    FROM relief_requests rr LEFT JOIN users u ON u.user_id=rr.user_id
    WHERE rr.latitude IS NOT NULL AND rr.longitude IS NOT NULL ORDER BY rr.request_date DESC");
$points=$result->fetch_all(MYSQLI_ASSOC);
$json_flags=JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT;
require "header.php";
?>
<div class="page-heading"><span class="eyebrow">ADMINISTRATOR / RESPONSE MAP</span><h1>Disaster location map</h1><p>Location details appear only for requests with coordinates detected by the beneficiary or explicitly entered by an administrator.</p></div>
<div class="map-toolbar"><div class="map-legend"><span><i class="legend-dot pending"></i>Pending</span><span><i class="legend-dot approved"></i>Approved / In progress</span><span><i class="legend-dot completed"></i>Completed</span><span><i class="legend-dot rejected"></i>Rejected</span></div><span id="map-refresh-status" class="muted" role="status" aria-live="polite">Refreshing locations every 30 seconds</span></div>
<?php if(!$points): ?><div id="no-map-points" class="alert">No mapped requests yet. Beneficiaries can allow location detection when submitting a request, or an administrator can enter coordinates on the admin dashboard.</div><?php else: ?><div id="no-map-points" class="alert" hidden>No mapped requests yet.</div><?php endif; ?>
<div id="relief-map" role="application" aria-label="Map of disaster relief request locations"></div>
<p class="map-attribution">Map data © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap contributors</a>. Leaflet.js is used for map display.</p>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function(){
 const colors={Pending:"#f1a33c",Approved:"#2867d7","In Progress":"#2867d7",Completed:"#16845b",Rejected:"#d9534f"};
 const initialPoints=<?=json_encode($points,$json_flags)?>;
 const markers=new Map();
 const map=L.map("relief-map").setView([20.5937,78.9629],5);
 L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",{maxZoom:19,attribution:"&copy; OpenStreetMap contributors"}).addTo(map);
 const esc=value=>String(value??"").replace(/[&<>"']/g,char=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[char]));
 const pointsMessage=document.getElementById("no-map-points");
 const refreshStatus=document.getElementById("map-refresh-status");
 const focusRequest=new URLSearchParams(window.location.search).get("request");
 function popupContent(point){
   const locality=[point.city,point.district,point.state,point.pin_code].filter(Boolean).join(", ");
   return "<strong>"+esc(point.beneficiary_name)+"</strong>"+
     (point.contact_number?"<br>Contact: "+esc(point.contact_number):"")+
     "<br><strong>"+esc(point.disaster_type)+"</strong> · "+esc(point.status)+
     "<br>Tracking: "+esc(point.tracking_status)+
     "<br>"+esc(point.location)+(locality?"<br>"+esc(locality):"")+
     "<br>Coordinates: "+esc(point.latitude)+", "+esc(point.longitude)+
     "<br>Request #"+esc(point.request_id)+" · "+esc(point.request_date);
 }
 function updatePoints(points){
   const seen=new Set(),bounds=[];
   for(const point of points){
     const id=String(point.request_id),lat=Number(point.latitude),lng=Number(point.longitude);
     if(!Number.isFinite(lat)||!Number.isFinite(lng)||lat < -90||lat > 90||lng < -180||lng > 180)continue;
     seen.add(id);bounds.push([lat,lng]);
     const color=colors[point.status]||"#2867d7";
     const existing=markers.get(id);
     if(existing){
       existing.marker.setLatLng([lat,lng]);
       existing.marker.setStyle({color:color,fillColor:color});
       existing.marker.setPopupContent(popupContent(point));
       existing.marker.point=point;
     }else{
       const marker=L.circleMarker([lat,lng],{radius:9,color:color,fillColor:color,fillOpacity:.8,weight:2}).addTo(map);
       marker.bindPopup(popupContent(point));
       marker.point=point;
       markers.set(id,marker);
     }
   }
   for(const [id,marker] of markers){
     if(!seen.has(id)){map.removeLayer(marker);markers.delete(id);}
   }
   pointsMessage.hidden=markers.size>0;
   const now=new Date().toLocaleTimeString();
   refreshStatus.textContent="Updated "+now+" · refreshes every 30 seconds · "+markers.size+" mapped request(s)";
   if(focusRequest && markers.has(focusRequest)){
     const marker=markers.get(focusRequest); map.setView(marker.getLatLng(),15); marker.openPopup();
   }else if(!window.reliefMapInitiallyFitted && bounds.length){
     map.fitBounds(bounds,{padding:[28,28],maxZoom:12}); window.reliefMapInitiallyFitted=true;
   }
 }
 async function refreshPoints(){
   try{
     const response=await fetch("map_locations.php",{cache:"no-store",headers:{Accept:"application/json"}});
     if(!response.ok)throw new Error("Map locations request failed.");
     const data=await response.json();
     if(!Array.isArray(data.requests))throw new Error("Map location data is invalid.");
     updatePoints(data.requests);
   }catch(error){
     refreshStatus.textContent="Could not refresh map locations. Will retry in 30 seconds.";
   }
 }
 updatePoints(initialPoints);
 window.setInterval(refreshPoints,30000);
})();
</script>
<?php require "footer.php"; ?>
