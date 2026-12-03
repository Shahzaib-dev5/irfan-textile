-- Textile ERP: partial payments on Direct Sale invoices
-- Equivalent to migration 2026_12_02_000001_allow_partial_direct_sale_payments.php
-- Target: MySQL 8.4 or MariaDB / phpMyAdmin
--
-- Take a verified database backup first. Run exactly once after the original
-- 2026_11_30 stock-neutral Direct Sale migration has been applied. This changes
-- only the allowed payment-mode metadata; journal, receipt, settlement and open
-- item tables remain authoritative for paid and outstanding amounts.

-- MySQL uses DROP CHECK; MariaDB uses DROP CONSTRAINT. Some installations of
-- the original feature do not have the named CHECK. Detect both the engine and
-- constraint presence so the deployment can safely continue in either case.
SET @has_direct_sale_check = (
    SELECT COUNT(*)
    FROM `information_schema`.`TABLE_CONSTRAINTS`
    WHERE `CONSTRAINT_SCHEMA` = DATABASE()
      AND `TABLE_NAME` = 'sales_invoices'
      AND `CONSTRAINT_NAME` = 'chk_sales_direct_mode'
      AND `CONSTRAINT_TYPE` = 'CHECK'
);
SET @drop_direct_sale_check = IF(
    @has_direct_sale_check = 0,
    'SELECT 1',
    IF(
        VERSION() LIKE '%MariaDB%',
        'ALTER TABLE `sales_invoices` DROP CONSTRAINT `chk_sales_direct_mode`',
        'ALTER TABLE `sales_invoices` DROP CHECK `chk_sales_direct_mode`'
    )
);
PREPARE drop_direct_sale_check_stmt FROM @drop_direct_sale_check;
EXECUTE drop_direct_sale_check_stmt;
DEALLOCATE PREPARE drop_direct_sale_check_stmt;

ALTER TABLE `sales_invoices`
    MODIFY COLUMN `direct_payment_mode`
        ENUM('cash', 'partial', 'credit') NULL DEFAULT NULL;

ALTER TABLE `sales_invoices`
    ADD CONSTRAINT `chk_sales_direct_mode`
    CHECK (
        (`is_direct_sale` = 0
            AND `direct_payment_mode` IS NULL
            AND `direct_receipt_document_id` IS NULL)
        OR
        (`is_direct_sale` = 1
            AND `direct_payment_mode` IS NOT NULL
            AND (`direct_payment_mode` IN ('cash', 'partial')
                OR `direct_receipt_document_id` IS NULL))
    );

INSERT INTO `migrations` (`migration`, `batch`)
SELECT
    '2026_12_02_000001_allow_partial_direct_sale_payments',
    COALESCE(MAX(`batch`), 0) + 1
FROM `migrations`
HAVING NOT EXISTS (
    SELECT 1
    FROM `migrations` AS `existing`
    WHERE `existing`.`migration` = '2026_12_02_000001_allow_partial_direct_sale_payments'
);

-- Verification queries:
SHOW COLUMNS FROM `sales_invoices` LIKE 'direct_payment_mode';
SHOW CREATE TABLE `sales_invoices`;
SELECT `migration`, `batch`
FROM `migrations`
WHERE `migration` = '2026_12_02_000001_allow_partial_direct_sale_payments';
