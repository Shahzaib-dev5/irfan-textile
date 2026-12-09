-- Matches 2026_12_09_000003_add_role_warehouse_scope.php for MySQL 8.4 / phpMyAdmin.
-- Back up, select the ERP database, and run once with the application idle.
-- Stop on errors. Use this file or Laravel migrate.

ALTER TABLE access_roles
    ADD COLUMN warehouse_scope ENUM('user', 'selected') NOT NULL DEFAULT 'user';

CREATE TABLE access_role_warehouse (
    access_role_id BIGINT UNSIGNED NOT NULL,
    warehouse_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (access_role_id, warehouse_id),
    CONSTRAINT access_role_warehouse_access_role_id_foreign
        FOREIGN KEY (access_role_id) REFERENCES access_roles (id) ON DELETE RESTRICT,
    CONSTRAINT access_role_warehouse_warehouse_id_foreign
        FOREIGN KEY (warehouse_id) REFERENCES warehouses (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO migrations (migration, batch)
SELECT '2026_12_09_000003_add_role_warehouse_scope', COALESCE(MAX(batch), 0) + 1
FROM migrations;

SELECT migration, batch FROM migrations WHERE migration = '2026_12_09_000003_add_role_warehouse_scope';
SELECT warehouse_scope, COUNT(*) AS roles FROM access_roles GROUP BY warehouse_scope;
SELECT COUNT(*) AS role_warehouse_assignments FROM access_role_warehouse;
