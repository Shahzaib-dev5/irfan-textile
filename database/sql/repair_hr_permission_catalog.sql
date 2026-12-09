-- Run in the deployed ERP database after the HR routes and tables are installed.
-- Safe to rerun. The script adds missing catalog entries and preserves role assignments.

INSERT IGNORE INTO permissions (code, module_code, description)
VALUES
    ('hr-payroll.manage', 'hr-payroll', 'Manage employee records, attendance and leave requests.'),
    ('hr-payroll.approve', 'hr-payroll', 'Approve or reject leave requests.');

SELECT code, module_code
FROM permissions
WHERE code IN ('hr-payroll.view', 'hr-payroll.manage', 'hr-payroll.approve')
ORDER BY code;
