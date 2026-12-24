CREATE DATABASE IF NOT EXISTS reliefplus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE reliefplus;

CREATE TABLE IF NOT EXISTS users (
 user_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(100) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 phone VARCHAR(30),
 address VARCHAR(500) NULL,
 profile_photo VARCHAR(255) NULL,
 role ENUM('user','admin') NOT NULL DEFAULT 'user',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 admin_slot TINYINT GENERATED ALWAYS AS (IF(role='admin',1,NULL)) STORED,
 UNIQUE KEY uq_users_single_admin (admin_slot)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS relief_requests (
 request_id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NULL,
 requester_name VARCHAR(100) NULL,
 beneficiary_phone VARCHAR(30) NULL,
 disaster_type VARCHAR(100) NOT NULL,
 location VARCHAR(200) NOT NULL,
 city VARCHAR(120) NULL,
 district VARCHAR(120) NULL,
 state VARCHAR(120) NULL,
 pin_code VARCHAR(20) NULL,
 relief_type VARCHAR(100) NOT NULL,
 description TEXT NOT NULL,
 status ENUM('Pending','Approved','In Progress','Rejected','Completed') NOT NULL DEFAULT 'Pending',
 tracking_status ENUM('Request Received','Request Approved','Relief Prepared','Relief Distributed') NOT NULL DEFAULT 'Request Received',
 latitude DECIMAL(10,7) NULL,
 longitude DECIMAL(10,7) NULL,
 request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_requests_user_date (user_id,request_date),
 INDEX idx_requests_status (status),
 INDEX idx_requests_coordinates (latitude,longitude),
 CONSTRAINT chk_request_coordinates CHECK (
   (latitude IS NULL AND longitude IS NULL) OR
   (latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)
 ),
 FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS volunteers (
 volunteer_id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 phone VARCHAR(15) NOT NULL,
 skills VARCHAR(200) NOT NULL,
 location VARCHAR(200) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS resources (
 resource_id INT AUTO_INCREMENT PRIMARY KEY,
 resource_name VARCHAR(100) NOT NULL,
 category VARCHAR(50) NOT NULL DEFAULT 'Other',
 quantity INT NOT NULL DEFAULT 0,
 minimum_quantity INT NOT NULL DEFAULT 0,
 unit VARCHAR(30) NOT NULL DEFAULT 'units',
 location VARCHAR(200) NOT NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT chk_resource_quantity CHECK (quantity >= 0),
 CONSTRAINT chk_resource_minimum CHECK (minimum_quantity >= 0),
 INDEX idx_resources_category (category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS distributions (
 distribution_id INT AUTO_INCREMENT PRIMARY KEY,
 submission_token CHAR(64) NOT NULL,
 request_id INT NOT NULL,
 resource_id INT NOT NULL,
 admin_id INT NOT NULL,
 quantity INT NOT NULL,
 distributed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 beneficiary_name VARCHAR(100) NULL,
 beneficiary_details VARCHAR(500) NULL,
 distribution_location VARCHAR(200) NULL,
 remarks TEXT NULL,
 distribution_status ENUM('Relief Distributed') NOT NULL DEFAULT 'Relief Distributed',
 INDEX idx_distributions_request (request_id),
 INDEX idx_distributions_resource (resource_id),
 INDEX idx_distributions_admin (admin_id),
 INDEX idx_distributions_date (distributed_at),
 UNIQUE KEY uq_distribution_submission_token (submission_token),
 CONSTRAINT chk_distribution_quantity CHECK (quantity > 0),
 FOREIGN KEY (request_id) REFERENCES relief_requests(request_id) ON DELETE RESTRICT,
 FOREIGN KEY (resource_id) REFERENCES resources(resource_id) ON DELETE RESTRICT,
 FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_activity_logs (
 activity_id BIGINT AUTO_INCREMENT PRIMARY KEY,
 admin_id INT NOT NULL,
 description VARCHAR(500) NOT NULL,
 activity_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_activity_admin_date (admin_id,activity_at),
 INDEX idx_activity_date (activity_at),
 FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
