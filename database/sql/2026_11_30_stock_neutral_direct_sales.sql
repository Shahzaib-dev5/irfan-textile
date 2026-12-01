-- Textile ERP: stock-neutral Direct Sale
-- Equivalent to migration 2026_11_30_000001_add_stock_neutral_direct_sales.php
-- Target: MySQL 8.x / phpMyAdmin
--
-- Take a verified database backup first. Run this script exactly once on a
-- database where the sales_invoices and documents tables already exist.
-- Deploy the matching application files before making the Direct Sale screen
-- available to operators. This SQL does not create or alter any stock rows.

ALTER TABLE `sales_invoices`
    ADD COLUMN `is_direct_sale` TINYINT(1) NOT NULL DEFAULT 0
        AFTER `customer_party_role_id`,
    ADD COLUMN `direct_payment_mode` ENUM('cash', 'credit') NULL DEFAULT NULL
        AFTER `is_direct_sale`,
    ADD COLUMN `direct_receipt_document_id` BIGINT UNSIGNED NULL DEFAULT NULL
        AFTER `direct_payment_mode`,
    ADD UNIQUE KEY `sales_invoices_direct_receipt_document_id_unique`
        (`direct_receipt_document_id`),
    ADD CONSTRAINT `fk_sales_direct_receipt`
        FOREIGN KEY (`direct_receipt_document_id`)
        REFERENCES `documents` (`id`)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,
    ADD CONSTRAINT `chk_sales_direct_mode`
        CHECK (
            (`is_direct_sale` = 0
                AND `direct_payment_mode` IS NULL
                AND `direct_receipt_document_id` IS NULL)
            OR
            (`is_direct_sale` = 1
                AND `direct_payment_mode` IS NOT NULL
                AND (`direct_payment_mode` = 'cash'
                    OR `direct_receipt_document_id` IS NULL))
        );

-- Record the migration only when the live application uses Laravel's migrations
-- table and the ALTER TABLE above completed successfully.
INSERT INTO `migrations` (`migration`, `batch`)
SELECT
    '2026_11_30_000001_add_stock_neutral_direct_sales',
    COALESCE(MAX(`batch`), 0) + 1
FROM `migrations`
HAVING NOT EXISTS (
    SELECT 1
    FROM `migrations` AS `existing`
    WHERE `existing`.`migration` = '2026_11_30_000001_add_stock_neutral_direct_sales'
);

-- Verification queries:
SHOW COLUMNS FROM `sales_invoices` LIKE 'is_direct_sale';
SHOW COLUMNS FROM `sales_invoices` LIKE 'direct_payment_mode';
SHOW COLUMNS FROM `sales_invoices` LIKE 'direct_receipt_document_id';
SELECT `migration`, `batch`
FROM `migrations`
WHERE `migration` = '2026_11_30_000001_add_stock_neutral_direct_sales';
