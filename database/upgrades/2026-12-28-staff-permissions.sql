-- Apply once after 2026-12-28-staff-access-audit.sql. Preserves all existing rows.
-- No subadmin receives a grant by default. Admin access is role based.
CREATE TABLE staff_permission (
  userID int(11) NOT NULL,
  permission_key enum('dashboard','bookings','payment_records','service_pdf_report','services_crud','website_preferences','operations_settings','payment_gateway','email_settings') NOT NULL,
  PRIMARY KEY (userID,permission_key),
  CONSTRAINT fk_staff_permission_admin FOREIGN KEY (userID) REFERENCES admin (userID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
