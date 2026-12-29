-- Existing Admin accounts remain approved. Apply after earlier dated migrations.
ALTER TABLE user MODIFY userType enum('Customer','Admin','Subadmin') NOT NULL;
ALTER TABLE admin ADD COLUMN access_status enum('Pending','Approved','Rejected','Revoked') NOT NULL DEFAULT 'Approved';
CREATE TABLE audit_event (
  event_id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
  stream enum('Customer','Staff') NOT NULL,
  actor_id int DEFAULT NULL,
  actor_role enum('Guest','Customer','Admin','Subadmin') NOT NULL,
  action varchar(48) NOT NULL,
  resource varchar(48) NOT NULL,
  resource_id int DEFAULT NULL,
  outcome enum('Success','Denied','Failed') NOT NULL,
  occurred_at timestamp NOT NULL DEFAULT current_timestamp(),
  KEY idx_audit_stream_time (stream,occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
