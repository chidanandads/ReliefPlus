USE reliefplus;

-- This one-time migration targets the legacy schema currently in this database:
-- relief_requests.person_name/items_needed and users.role stored as VARCHAR.
-- It adds the ReliefPlus fields and retains the legacy columns and all rows.
ALTER TABLE users ENGINE=InnoDB;
ALTER TABLE relief_requests ENGINE=InnoDB;

UPDATE users SET role='user' WHERE role IS NULL OR role NOT IN ('user','admin');
UPDATE users
SET role='user'
WHERE role='admin'
  AND user_id NOT IN (
    SELECT user_id FROM (
      SELECT user_id FROM users WHERE role='admin' ORDER BY user_id LIMIT 1
    ) AS retained_admin
  );

ALTER TABLE users
  MODIFY email VARCHAR(100) NOT NULL,
  MODIFY phone VARCHAR(30) NULL,
  MODIFY role ENUM('user','admin') NOT NULL DEFAULT 'user',
  ADD COLUMN address VARCHAR(500) NULL AFTER phone,
  ADD COLUMN profile_photo VARCHAR(255) NULL AFTER address,
  ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN admin_slot TINYINT GENERATED ALWAYS AS (IF(role='admin',1,NULL)) STORED,
  ADD UNIQUE KEY uq_users_single_admin (admin_slot);

ALTER TABLE relief_requests
  MODIFY person_name VARCHAR(100) NULL,
  MODIFY location VARCHAR(200) NULL,
  MODIFY disaster_type VARCHAR(100) NULL,
  MODIFY status ENUM('Pending','Approved','In Progress','Rejected','Completed') NOT NULL DEFAULT 'Pending',
  ADD COLUMN user_id INT NULL AFTER request_id,
  ADD COLUMN requester_name VARCHAR(100) NULL AFTER user_id,
  ADD COLUMN relief_type VARCHAR(100) NULL AFTER disaster_type,
  ADD COLUMN description TEXT NULL AFTER relief_type,
  ADD COLUMN request_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD INDEX idx_requests_user_date (user_id,request_date),
  ADD INDEX idx_requests_status (status),
  ADD CONSTRAINT fk_relief_requests_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL;

UPDATE relief_requests SET requester_name=person_name, relief_type=items_needed;

CREATE TABLE IF NOT EXISTS volunteers (
 volunteer_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 phone VARCHAR(30) NOT NULL,
 skills VARCHAR(200) NOT NULL,
 location VARCHAR(200) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS resources (
 resource_id INT AUTO_INCREMENT PRIMARY KEY,
 resource_name VARCHAR(100) NOT NULL,
 category VARCHAR(50) NOT NULL DEFAULT 'Other',
 quantity INT NOT NULL DEFAULT 0,
 unit VARCHAR(30) NOT NULL DEFAULT 'units',
 location VARCHAR(200) NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT chk_resource_quantity CHECK (quantity >= 0),
 INDEX idx_resources_category (category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS distributions (
 distribution_id INT AUTO_INCREMENT PRIMARY KEY,
 request_id INT NOT NULL,
 resource_id INT NOT NULL,
 admin_id INT NOT NULL,
 quantity INT NOT NULL,
 distributed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_distributions_request (request_id),
 INDEX idx_distributions_resource (resource_id),
 INDEX idx_distributions_admin (admin_id),
 CONSTRAINT chk_distribution_quantity CHECK (quantity > 0),
 FOREIGN KEY (request_id) REFERENCES relief_requests(request_id) ON DELETE RESTRICT,
 FOREIGN KEY (resource_id) REFERENCES resources(resource_id) ON DELETE RESTRICT,
 FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
