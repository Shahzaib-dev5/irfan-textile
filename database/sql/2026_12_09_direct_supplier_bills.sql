-- Direct Supplier Bills for MySQL 8.4 / phpMyAdmin.
-- Matches 2026_12_09_000001_add_direct_supplier_bills.php.
-- Back up and select the ERP database with the prior migrations installed.
-- Import once with the application idle and the client set to stop on errors.
-- Use this script or Laravel migrate. Both register the same migration.

CREATE TEMPORARY TABLE direct_supplier_bill_install_guard (
    ready TINYINT NOT NULL,
    CONSTRAINT chk_direct_supplier_install_ready CHECK (ready = 1)
);

-- A failed check means the migration or one of its identifiers already exists.
INSERT INTO direct_supplier_bill_install_guard (ready)
SELECT NOT (
    EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_09_000001_add_direct_supplier_bills')
    OR EXISTS (
        SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME IN ('direct_supplier_bills', 'direct_supplier_bill_lines')
    )
    OR EXISTS (
        SELECT 1 FROM document_types
        WHERE code = 'finance_direct_supplier_bill' OR prefix = 'DSB'
    )
    OR EXISTS (SELECT 1 FROM ledger_accounts WHERE code = '5124')
    OR EXISTS (SELECT 1 FROM posting_accounts WHERE purpose_code = 'direct_supplier_purchase_expense')
);

DROP TEMPORARY TABLE direct_supplier_bill_install_guard;

CREATE TABLE direct_supplier_bills (
    document_id BIGINT UNSIGNED NOT NULL,
    supplier_party_role_id BIGINT UNSIGNED NOT NULL,
    replaces_document_id BIGINT UNSIGNED DEFAULT NULL,
    reference VARCHAR(100) DEFAULT NULL,
    total_pkr DECIMAL(20,4) NOT NULL,
    PRIMARY KEY (document_id),
    UNIQUE KEY direct_supplier_bills_replaces_document_id_unique (replaces_document_id),
    KEY idx_direct_supplier_reference (supplier_party_role_id, reference),
    CONSTRAINT direct_supplier_bills_document_id_foreign
        FOREIGN KEY (document_id) REFERENCES documents (id) ON DELETE RESTRICT,
    CONSTRAINT direct_supplier_bills_replaces_document_id_foreign
        FOREIGN KEY (replaces_document_id) REFERENCES direct_supplier_bills (document_id) ON DELETE RESTRICT,
    CONSTRAINT direct_supplier_bills_supplier_party_role_id_foreign
        FOREIGN KEY (supplier_party_role_id) REFERENCES party_roles (id) ON DELETE RESTRICT,
    CONSTRAINT chk_direct_supplier_total CHECK (total_pkr > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE direct_supplier_bill_lines (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    document_id BIGINT UNSIGNED NOT NULL,
    line_no SMALLINT UNSIGNED NOT NULL,
    product VARCHAR(250) NOT NULL,
    unit_code ENUM('m', 'pc', 'suit') NOT NULL,
    quantity DECIMAL(20,6) NOT NULL,
    unit_price_pkr DECIMAL(20,8) NOT NULL,
    discount_pkr DECIMAL(20,4) NOT NULL,
    net_pkr DECIMAL(20,4) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY direct_supplier_bill_lines_document_id_line_no_unique (document_id, line_no),
    CONSTRAINT direct_supplier_bill_lines_document_id_foreign
        FOREIGN KEY (document_id) REFERENCES direct_supplier_bills (document_id) ON DELETE RESTRICT,
    CONSTRAINT chk_direct_supplier_line CHECK (
        line_no > 0 AND CHAR_LENGTH(TRIM(product)) > 0 AND quantity > 0
        AND (unit_code = 'm' OR quantity = FLOOR(quantity))
        AND unit_price_pkr > 0 AND discount_pkr >= 0 AND net_pkr >= 0
        AND net_pkr = ROUND(quantity * unit_price_pkr, 4) - discount_pkr
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO document_types (code, name, module_code, prefix, created_at, updated_at)
VALUES ('finance_direct_supplier_bill', 'Direct Supplier Bill', 'accounting', 'DSB', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO ledger_accounts (code, name, account_type, normal_balance, control_type, created_at, updated_at)
VALUES ('5124', 'Direct textile purchases', 'expense', 'debit', 'none', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO posting_accounts (purpose_code, ledger_account_id, description, created_at, updated_at)
VALUES ('direct_supplier_purchase_expense', LAST_INSERT_ID(), 'Historical direct supplier bills', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO migrations (migration, batch)
SELECT '2026_12_09_000001_add_direct_supplier_bills', COALESCE(MAX(batch), 0) + 1
FROM migrations;

COMMIT;

-- Verification
SELECT migration, batch FROM migrations
WHERE migration = '2026_12_09_000001_add_direct_supplier_bills';
SELECT code, prefix FROM document_types WHERE code = 'finance_direct_supplier_bill';
SELECT accounts.code, accounts.name, posting.purpose_code
FROM posting_accounts AS posting
JOIN ledger_accounts AS accounts ON accounts.id = posting.ledger_account_id
WHERE posting.purpose_code = 'direct_supplier_purchase_expense';
SELECT
    (SELECT COUNT(*) FROM direct_supplier_bills) AS bill_count,
    (SELECT COUNT(*) FROM direct_supplier_bill_lines) AS line_count;
