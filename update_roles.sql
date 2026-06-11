-- 1. Ensure the users table role column supports the 'nurse' role
-- If your role column is an ENUM, run this:
ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'receptionist', 'doctor', 'nurse', 'lab_tech', 'pharmacist', 'cashier') NOT NULL;

-- 2. Add sample department for Nursing if it doesn't exist
INSERT IGNORE INTO departments (department_name, location) VALUES ('Nursing', 'Ward Block A');

-- 3. Verify standard role assignments
-- This just shows how roles are now mapped in the system logic:
-- 'admin', 'receptionist', 'doctor', 'nurse', 'lab_tech', 'pharmacist', 'cashier'