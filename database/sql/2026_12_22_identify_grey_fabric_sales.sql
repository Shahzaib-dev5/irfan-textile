-- Select the ERP schema and take a verified backup before applying.
-- Apply after the Direct Sale and partial payment migrations, before deploying the new code.
-- Existing invoices default to 0. No receipt, journal or stock entry is replayed.
SET @grey_sale_ddl = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'sales_invoices'
          AND COLUMN_NAME = 'is_grey_fabric_sale'
    ),
    'SELECT 1',
    'ALTER TABLE sales_invoices
        ADD COLUMN is_grey_fabric_sale TINYINT(1) NOT NULL DEFAULT 0 AFTER is_direct_sale,
        ADD CONSTRAINT chk_sales_grey_fabric
            CHECK (is_grey_fabric_sale = 0 OR (is_grey_fabric_sale = 1 AND is_direct_sale = 1))'
);
PREPARE grey_sale_ddl_stmt FROM @grey_sale_ddl;
EXECUTE grey_sale_ddl_stmt;
DEALLOCATE PREPARE grey_sale_ddl_stmt;

INSERT INTO migrations (migration, batch)
SELECT '2026_12_22_000001_identify_grey_fabric_sales', COALESCE(MAX(batch), 0) + 1
FROM migrations
HAVING NOT EXISTS (
    SELECT 1 FROM migrations AS existing
    WHERE existing.migration = '2026_12_22_000001_identify_grey_fabric_sales'
);

SHOW COLUMNS FROM sales_invoices LIKE 'is_grey_fabric_sale';
SHOW CREATE TABLE sales_invoices;
SELECT migration, batch FROM migrations WHERE migration = '2026_12_22_000001_identify_grey_fabric_sales';
SELECT COUNT(*) AS invalid_classifications FROM sales_invoices
WHERE is_grey_fabric_sale NOT IN (0, 1) OR (is_grey_fabric_sale = 1 AND is_direct_sale <> 1);
