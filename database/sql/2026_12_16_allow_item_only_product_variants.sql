-- Run against the existing ERP schema before deploying the Ready Suit update.
-- This only relaxes nullability. Existing variants, stock and journals are preserved.
ALTER TABLE product_variants
    MODIFY design_id BIGINT UNSIGNED NULL,
    MODIFY color_id BIGINT UNSIGNED NULL,
    MODIFY configuration_code VARCHAR(40) NULL,
    MODIFY piece_count TINYINT UNSIGNED NULL;

INSERT INTO migrations (migration, batch)
SELECT '2026_12_16_000001_allow_item_only_product_variants', next_batch.batch
FROM (SELECT COALESCE(MAX(batch), 0) + 1 AS batch FROM migrations) AS next_batch
WHERE (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_variants' AND IS_NULLABLE = 'YES'
      AND COLUMN_NAME IN ('design_id', 'color_id', 'configuration_code', 'piece_count')
) = 4
AND NOT EXISTS (
    SELECT 1 FROM migrations WHERE migration = '2026_12_16_000001_allow_item_only_product_variants'
);

-- Expect four nullable columns, the existing keys and checks, and one migration row.
SELECT COLUMN_NAME, IS_NULLABLE, COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_variants'
  AND COLUMN_NAME IN ('design_id', 'color_id', 'configuration_code', 'piece_count')
ORDER BY ORDINAL_POSITION;

SHOW CREATE TABLE product_variants;

SELECT migration, batch
FROM migrations
WHERE migration = '2026_12_16_000001_allow_item_only_product_variants';
