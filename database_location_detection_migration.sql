USE reliefplus;

-- Add optional beneficiary/contact/address fields to the existing request table.
-- Existing location, request_date, latitude and longitude are reused unchanged.
ALTER TABLE relief_requests
  ADD COLUMN beneficiary_phone VARCHAR(30) NULL AFTER requester_name,
  ADD COLUMN city VARCHAR(120) NULL AFTER location,
  ADD COLUMN district VARCHAR(120) NULL AFTER city,
  ADD COLUMN state VARCHAR(120) NULL AFTER district,
  ADD COLUMN pin_code VARCHAR(20) NULL AFTER state;

-- No fake values are assigned to legacy coordinates. Existing coordinates,
-- requests, status and timestamps remain unchanged.
