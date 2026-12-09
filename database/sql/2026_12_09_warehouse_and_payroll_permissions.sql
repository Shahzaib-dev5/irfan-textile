-- MySQL 8.4 / phpMyAdmin mirror of 2026_12_09_000002_add_warehouse_and_payroll_permissions.php.
-- Back up, select the ERP database and import once with the application idle.
-- Stop on errors. Use this SQL or Laravel migrate to install this migration.

CREATE TABLE warehouse_user (
    user_id BIGINT UNSIGNED NOT NULL,
    warehouse_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, warehouse_id),
    CONSTRAINT warehouse_user_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT warehouse_user_warehouse_id_foreign FOREIGN KEY (warehouse_id) REFERENCES warehouses (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO warehouse_user (user_id, warehouse_id)
SELECT users.id, warehouses.id FROM users CROSS JOIN warehouses;

UPDATE permissions
SET description = CASE code
        WHEN 'hr-payroll.view' THEN 'View employees, attendance and leave.'
        WHEN 'hr-payroll.manage' THEN 'Manage employee records, attendance and leave requests.'
        WHEN 'hr-payroll.approve' THEN 'Approve or reject leave requests.'
    END,
    updated_at = CURRENT_TIMESTAMP
WHERE code IN ('hr-payroll.view', 'hr-payroll.manage', 'hr-payroll.approve');

INSERT INTO permissions (code, module_code, description, created_at, updated_at)
VALUES
    ('hr-payroll.payroll.view', 'payroll', 'View payroll runs and salary amounts.', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('hr-payroll.payroll.manage', 'payroll', 'Prepare payroll drafts and update employee pay settings.', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
    ('hr-payroll.payroll.approve', 'payroll', 'Approve or reverse payroll payments with the corresponding Finance permission.', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO role_permissions (access_role_id, permission_id)
SELECT roles.id, payroll.id
FROM access_roles AS roles
CROSS JOIN permissions AS payroll
WHERE payroll.code IN ('hr-payroll.payroll.view', 'hr-payroll.payroll.manage', 'hr-payroll.payroll.approve')
  AND (
    roles.code = 'super-admin' OR EXISTS (
        SELECT 1 FROM role_permissions AS grants
        JOIN permissions AS hr ON hr.id = grants.permission_id
        WHERE grants.access_role_id = roles.id
          AND hr.code = CONCAT('hr-payroll.', SUBSTRING_INDEX(payroll.code, '.', -1))
    )
  );

INSERT INTO migrations (migration, batch)
SELECT '2026_12_09_000002_add_warehouse_and_payroll_permissions', COALESCE(MAX(batch), 0) + 1
FROM migrations;

COMMIT;

SELECT migration, batch FROM migrations
WHERE migration = '2026_12_09_000002_add_warehouse_and_payroll_permissions';
SELECT COUNT(*) AS warehouse_assignments FROM warehouse_user;
SELECT code, module_code FROM permissions WHERE module_code IN ('hr-payroll', 'payroll') ORDER BY code;
