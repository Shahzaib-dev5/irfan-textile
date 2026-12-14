-- Run against the existing ERP schema after earlier Finance migrations.
-- Adds the Money Transfer document type only. It does not post any money.
START TRANSACTION;

INSERT INTO document_types (code, name, module_code, prefix, created_at, updated_at)
SELECT 'finance_money_transfer', 'Money Transfer', 'accounting', 'MT', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (
    SELECT 1 FROM document_types WHERE code = 'finance_money_transfer'
);

INSERT INTO migrations (migration, batch)
SELECT '2026_12_14_000001_add_money_transfer_document_type', next_batch.batch
FROM (SELECT COALESCE(MAX(batch), 0) + 1 AS batch FROM migrations) AS next_batch
WHERE EXISTS (
    SELECT 1 FROM document_types
    WHERE code = 'finance_money_transfer' AND module_code = 'accounting' AND prefix = 'MT'
) AND NOT EXISTS (
    SELECT 1 FROM migrations WHERE migration = '2026_12_14_000001_add_money_transfer_document_type'
);

COMMIT;

-- Verify that both queries return the expected rows.
SELECT code, name, module_code, prefix, is_active
FROM document_types
WHERE code = 'finance_money_transfer' OR prefix = 'MT';

SELECT migration, batch
FROM migrations
WHERE migration = '2026_12_14_000001_add_money_transfer_document_type';

-- Read-only cashbox and bank balances. Set the date to the company's business date.
SET @money_transfer_as_of = CURRENT_DATE;
SELECT b.code, b.name, b.account_kind, b.is_active,
       COALESCE(SUM(l.debit - l.credit), 0) AS book_balance_pkr
FROM bank_accounts AS b
LEFT JOIN (
    SELECT jl.ledger_account_id, jl.debit, jl.credit
    FROM journal_lines AS jl
    INNER JOIN documents AS d ON d.id = jl.journal_entry_id
    WHERE d.status IN ('posted', 'reversed') AND d.document_date <= @money_transfer_as_of
) AS l ON l.ledger_account_id = b.ledger_account_id
GROUP BY b.id, b.code, b.name, b.account_kind, b.is_active
ORDER BY b.account_kind, b.name;
