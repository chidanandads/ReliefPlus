USE reliefplus;

-- One-time additive migration for the stock, reporting, tracking, map, and
-- activity features. Existing requests and distribution records are retained.
ALTER TABLE resources
  ADD COLUMN minimum_quantity INT NOT NULL DEFAULT 0 AFTER quantity,
  ADD CONSTRAINT chk_resource_minimum CHECK (minimum_quantity >= 0);

ALTER TABLE relief_requests
  ADD COLUMN tracking_status ENUM('Request Received','Request Approved','Relief Prepared','Relief Distributed')
    NOT NULL DEFAULT 'Request Received' AFTER status,
  ADD COLUMN latitude DECIMAL(10,7) NULL,
  ADD COLUMN longitude DECIMAL(10,7) NULL,
  ADD INDEX idx_requests_coordinates (latitude,longitude),
  ADD CONSTRAINT chk_request_coordinates CHECK (
    (latitude IS NULL AND longitude IS NULL) OR
    (latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)
  );

UPDATE relief_requests
SET tracking_status=CASE status
  WHEN 'Approved' THEN 'Request Approved'
  WHEN 'In Progress' THEN 'Relief Prepared'
  WHEN 'Completed' THEN 'Relief Distributed'
  ELSE 'Request Received'
END;

ALTER TABLE distributions
  ADD COLUMN submission_token CHAR(64) NULL,
  ADD COLUMN beneficiary_name VARCHAR(100) NULL,
  ADD COLUMN beneficiary_details VARCHAR(500) NULL,
  ADD COLUMN distribution_location VARCHAR(200) NULL,
  ADD COLUMN remarks TEXT NULL,
  ADD COLUMN distribution_status ENUM('Relief Distributed') NOT NULL DEFAULT 'Relief Distributed',
  ADD INDEX idx_distributions_date (distributed_at),
  ADD UNIQUE KEY uq_distribution_submission_token (submission_token);

CREATE TABLE admin_activity_logs (
 activity_id BIGINT AUTO_INCREMENT PRIMARY KEY,
 admin_id INT NOT NULL,
 description VARCHAR(500) NOT NULL,
 activity_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_activity_admin_date (admin_id,activity_at),
 INDEX idx_activity_date (activity_at),
 FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
