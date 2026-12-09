-- Textile ERP HR & Payroll foundation
-- Equivalent to migration 2026_12_06_000001_create_hr_payroll_foundation.php
-- Target: MySQL 8.4 with InnoDB. Back up first and run once after the core ERP migrations.
-- Use this file or Laravel migrate. Stop on errors.
-- MySQL enforces the named CHECK constraints by default.

CREATE TABLE employees (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 employee_no VARCHAR(30) NOT NULL UNIQUE, full_name VARCHAR(180) NOT NULL,
 cnic VARCHAR(25) NULL UNIQUE, phone VARCHAR(40) NULL, email VARCHAR(254) NULL,
 department VARCHAR(100) NULL, designation VARCHAR(100) NULL, joined_on DATE NOT NULL,
 left_on DATE NULL, employment_status VARCHAR(12) NOT NULL DEFAULT 'active',
 pay_frequency VARCHAR(10) NOT NULL DEFAULT 'monthly', base_salary DECIMAL(20,4) NOT NULL DEFAULT 0,
 notes TEXT NULL, created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
 INDEX idx_employees_status_name (employment_status,full_name),
 CONSTRAINT chk_employees_status CHECK (employment_status IN ('active','inactive','left')),
 CONSTRAINT chk_employees_frequency CHECK (pay_frequency IN ('monthly','weekly','daily')),
 CONSTRAINT chk_employees_salary CHECK (base_salary >= 0),
 CONSTRAINT chk_employees_dates CHECK (left_on IS NULL OR left_on >= joined_on)
) ENGINE=InnoDB;

CREATE TABLE employee_attendance (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, employee_id BIGINT UNSIGNED NOT NULL,
 attendance_date DATE NOT NULL, status VARCHAR(12) NOT NULL, check_in TIME NULL, check_out TIME NULL,
 overtime_hours DECIMAL(8,2) NOT NULL DEFAULT 0, notes VARCHAR(500) NULL,
 recorded_by BIGINT UNSIGNED NOT NULL, created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
 UNIQUE KEY uq_employee_attendance_day (employee_id,attendance_date),
 CONSTRAINT fk_employee_attendance_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
 CONSTRAINT fk_employee_attendance_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
 CONSTRAINT chk_employee_attendance_status CHECK (status IN ('present','absent','leave','holiday','half_day')),
 CONSTRAINT chk_employee_attendance_overtime CHECK (overtime_hours >= 0)
) ENGINE=InnoDB;

CREATE TABLE employee_leave_requests (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, employee_id BIGINT UNSIGNED NOT NULL,
 leave_type VARCHAR(30) NOT NULL, starts_on DATE NOT NULL, ends_on DATE NOT NULL,
 days DECIMAL(7,2) NOT NULL, reason VARCHAR(1000) NOT NULL,
 status VARCHAR(12) NOT NULL DEFAULT 'pending', requested_by BIGINT UNSIGNED NOT NULL,
 reviewed_by BIGINT UNSIGNED NULL, reviewed_at DATETIME(6) NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6), updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
 INDEX idx_employee_leave_status (employee_id,status,starts_on),
 CONSTRAINT fk_employee_leave_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
 CONSTRAINT fk_employee_leave_requester FOREIGN KEY (requested_by) REFERENCES users(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
 CONSTRAINT fk_employee_leave_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id),
 CONSTRAINT chk_employee_leave_type CHECK (leave_type IN ('annual','sick','casual','unpaid','other')),
 CONSTRAINT chk_employee_leave_status CHECK (status IN ('pending','approved','rejected','cancelled')),
 CONSTRAINT chk_employee_leave_dates CHECK (ends_on >= starts_on AND days > 0),
 CONSTRAINT chk_employee_leave_review CHECK ((status IN ('pending','cancelled') AND reviewed_by IS NULL AND reviewed_at IS NULL) OR (status IN ('approved','rejected') AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE payroll_runs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, run_no VARCHAR(40) NOT NULL UNIQUE,
 period_start DATE NOT NULL, period_end DATE NOT NULL, payment_date DATE NOT NULL,
 status VARCHAR(12) NOT NULL DEFAULT 'draft', gross_total DECIMAL(20,4) NOT NULL DEFAULT 0,
 deduction_total DECIMAL(20,4) NOT NULL DEFAULT 0, net_total DECIMAL(20,4) NOT NULL DEFAULT 0,
 confirmed_by BIGINT UNSIGNED NULL, confirmed_at DATETIME(6) NULL, notes VARCHAR(1000) NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6), updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
 INDEX idx_payroll_runs_status_period (status,period_end),
 CONSTRAINT fk_payroll_run_confirmer FOREIGN KEY (confirmed_by) REFERENCES users(id),
 CONSTRAINT chk_payroll_run_status CHECK (status IN ('draft','confirmed','paid','reversed')),
 CONSTRAINT chk_payroll_run_dates CHECK (period_end >= period_start AND payment_date >= period_start),
 CONSTRAINT chk_payroll_run_totals CHECK (gross_total >= 0 AND deduction_total >= 0 AND net_total >= 0 AND gross_total - deduction_total = net_total),
 CONSTRAINT chk_payroll_run_confirm CHECK ((status='draft' AND confirmed_by IS NULL AND confirmed_at IS NULL) OR (status<>'draft' AND confirmed_by IS NOT NULL AND confirmed_at IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE payroll_run_lines (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, payroll_run_id BIGINT UNSIGNED NOT NULL,
 employee_id BIGINT UNSIGNED NOT NULL, basic_amount DECIMAL(20,4) NOT NULL,
 allowance_amount DECIMAL(20,4) NOT NULL DEFAULT 0, overtime_amount DECIMAL(20,4) NOT NULL DEFAULT 0,
 deduction_amount DECIMAL(20,4) NOT NULL DEFAULT 0, gross_amount DECIMAL(20,4) NOT NULL,
 net_amount DECIMAL(20,4) NOT NULL, notes VARCHAR(500) NULL,
 UNIQUE KEY uq_payroll_run_employee (payroll_run_id,employee_id),
 CONSTRAINT fk_payroll_line_run FOREIGN KEY (payroll_run_id) REFERENCES payroll_runs(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
 CONSTRAINT fk_payroll_line_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
 CONSTRAINT chk_payroll_line_amounts CHECK (basic_amount >= 0 AND allowance_amount >= 0 AND overtime_amount >= 0 AND deduction_amount >= 0 AND gross_amount=basic_amount+allowance_amount+overtime_amount AND net_amount=gross_amount-deduction_amount AND net_amount>=0)
) ENGINE=InnoDB;

CREATE TABLE payroll_run_documents (
 payroll_run_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, document_id BIGINT UNSIGNED NOT NULL UNIQUE,
 CONSTRAINT fk_payroll_document_run FOREIGN KEY (payroll_run_id) REFERENCES payroll_runs(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
 CONSTRAINT fk_payroll_document_document FOREIGN KEY (document_id) REFERENCES documents(id) ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB;

START TRANSACTION;

INSERT IGNORE INTO permissions (code, module_code, description)
VALUES
    ('hr-payroll.view', 'hr-payroll', 'View employee records, attendance, leave and payroll.'),
    ('hr-payroll.manage', 'hr-payroll', 'Create and update employee records, attendance and leave.'),
    ('hr-payroll.approve', 'hr-payroll', 'Review leave and confirm payroll runs.'),
    ('reporting.view', 'reporting', 'View read-only cross-module business reports.');

INSERT INTO migrations (migration, batch)
SELECT '2026_12_06_000001_create_hr_payroll_foundation', COALESCE(MAX(batch), 0) + 1
FROM migrations;

COMMIT;

-- Verification:
SELECT migration, batch FROM migrations
WHERE migration = '2026_12_06_000001_create_hr_payroll_foundation';
SELECT VERSION() AS mysql_version;
SHOW TABLES LIKE 'employee%';
SHOW TABLES LIKE 'payroll%';
SELECT code,module_code FROM permissions WHERE module_code IN ('hr-payroll','reporting') ORDER BY code;
