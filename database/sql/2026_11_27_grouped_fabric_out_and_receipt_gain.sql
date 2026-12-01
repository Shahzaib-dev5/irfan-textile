-- MySQL 8.4 / phpMyAdmin deployment script.
-- Take a verified database backup first. Run once, before deploying the matching application code.

ALTER TABLE processing_route_steps
    ADD COLUMN independent_input TINYINT(1) NOT NULL DEFAULT 0 AFTER step_number;

ALTER TABLE processing_job_steps
    ADD COLUMN independent_input TINYINT(1) NOT NULL DEFAULT 0 AFTER line_no;

ALTER TABLE processing_receipt_lines
    ADD COLUMN gain_quantity DECIMAL(20,6) NOT NULL DEFAULT 0 AFTER source_quantity;

SET @fabric_receipt_check_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'processing_receipt_lines'
              AND CONSTRAINT_NAME = 'chk_p8_b2e03d0b142bcfb8' AND CONSTRAINT_TYPE = 'CHECK'),
    'ALTER TABLE processing_receipt_lines DROP CHECK chk_p8_b2e03d0b142bcfb8',
    'SELECT 1'
);
PREPARE fabric_receipt_check_stmt FROM @fabric_receipt_check_sql;
EXECUTE fabric_receipt_check_stmt;
DEALLOCATE PREPARE fabric_receipt_check_stmt;

ALTER TABLE processing_receipt_lines
    ADD CONSTRAINT chk_p8_b2e03d0b142bcfb8 CHECK (
        line_no > 0
        AND disposition IN ('accepted','rejected')
        AND source_stock_position_id <> output_stock_position_id
        AND source_quantity > 0
        AND gain_quantity >= 0
        AND output_quantity > 0
        AND output_source_equivalent_quantity > 0
        AND normal_loss_quantity >= 0
        AND abnormal_loss_quantity >= 0
        AND accepted_service_quantity >= 0
        AND service_accrual_pkr >= 0
        AND abnormal_loss_cost_pkr >= 0
        AND source_quantity + gain_quantity = output_source_equivalent_quantity + normal_loss_quantity + abnormal_loss_quantity
        AND ((abnormal_loss_quantity = 0 AND abnormal_loss_account_id IS NULL)
             OR (abnormal_loss_quantity > 0 AND abnormal_loss_account_id IS NOT NULL))
        AND (disposition = 'accepted'
             OR (gain_quantity = 0 AND normal_loss_quantity = 0 AND abnormal_loss_quantity = 0
                 AND accepted_service_quantity = 0 AND service_accrual_pkr = 0
                 AND source_quantity = output_quantity))
    );
