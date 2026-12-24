<?php
require "db.php"; require "helpers.php"; require_admin();
if ($_SERVER["REQUEST_METHOD"]!=="GET") {
    http_response_code(405);
    header("Allow: GET");
    exit;
}
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
$result=$conn->query("SELECT rr.request_id,rr.requester_name,rr.beneficiary_phone,rr.disaster_type,
    rr.location,rr.city,rr.district,rr.state,rr.pin_code,rr.status,rr.tracking_status,
    rr.latitude,rr.longitude,rr.request_date,
    COALESCE(rr.requester_name,u.name,'Legacy requester') AS beneficiary_name,
    COALESCE(rr.beneficiary_phone,u.phone,'') AS contact_number
    FROM relief_requests rr LEFT JOIN users u ON u.user_id=rr.user_id
    WHERE rr.latitude IS NOT NULL AND rr.longitude IS NOT NULL
    ORDER BY rr.request_date DESC");
$points=$result->fetch_all(MYSQLI_ASSOC);
echo json_encode(["requests"=>$points],JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
