# Phase 12 — Accounting and finance

Voucher lists, transfer history, open items and bank statement history show
10 rows per page. General Ledger, General Ledger Journal and Party Statement
show 20 rows per page. Ledger print and PDF include the full filtered period.

## Money Transfer

Open **Finance → Money Transfer** to see the posted PKR balance of each
configured cashbox and bank account. Balances come from the ledger through
the current business date. To record a movement, choose two different active
accounts, enter the date and amount, and select **Confirm transfer**. Cashbox
to cashbox, cashbox to bank, bank to cashbox and bank to bank all use the same
form. Enter an optional deposit slip or bank reference with the transaction.

The voucher credits the source and debits the destination for the same amount.
Confirmation requires an open accounting period, honors bank reconciliation,
and checks the source funds for the selected date and subsequent posted dates.
The screen records money already moved between company accounts. Finance
viewers can see balances and history. Posting and reversals use the existing
Finance permissions. Open a voucher from **Transfer history** for its journal,
PDF or reversal.

Setup adds the `finance_money_transfer` document type with prefix `MT`.
Existing `bank_accounts`, `documents`, `journal_entries`, and `journal_lines`
provide the source, destination, amounts and history. The migration adds
configuration only. [MySQL script](../database/sql/2026_12_14_money_transfer.sql)

## Print or download a ledger

Open **General ledger** or **Party statement**, set the filters, and select
**View report**. **Print report** opens an A4 preview with its own print
button. **Download PDF** saves the same layout. Both exports include the full
filtered date range, regardless of the current screen page.

The export shows Date, Description, Debit, Credit and Balance. Both the
report period and transaction dates use DD/MM/YYYY. Descriptions show
available transaction details and references, with module labels omitted.
The compact header shows
Company Settings contacts with their labels, plus the selected party or
account. Debit, Credit and Balance display amounts without plus or minus
signs. Zero amounts are blank. On a supplier payable export, credits
increase the amount owed and debits reduce it.

With a party selected, the export shows a supplier summary when the filtered
ledger includes payable-account activity or an earlier balance. It shows net
purchases and bills, net payments, and any opening balance or other supplier
adjustments. A credit closing amount appears as **Payable to [party]** in
positive PKR. A debit closing amount appears as **Advance / debit balance**.
For parties with both supplier and customer activity, the supplier summary
uses supplier payable accounts only. The internal ledger keeps its signed
running balance.

## Voucher lists and corrections

Under **Finance → Voucher**, open **Cash payable voucher**, **Cash receipt
voucher** or **Company expense voucher** to see existing entries. Search by
voucher number, open a voucher for its journal, or use **New** to record one.
Confirm returns to the relevant list. Applying an advance in the guided form
returns to the originating list and records an allocation without moving cash.

On a new **Cash payable voucher**, select the supplier or vendor and the cash
or bank account. Under **Bills to pay**, select one or more unpaid bills for
the chosen role and payable account. Each amount starts at the bill's current
balance and can be reduced for a partial payment. The form shows each selected
bill's remaining balance and adds the entered amounts into one payment total.
Amounts use comma separators. The selected payments, voucher total and
payment on account also appear in English words.
Confirm posts one payment, and the posted voucher shows its bill allocations.
Leave all bills unselected to record a payment on account.

On a new **Cash receipt voucher**, select a customer and enter the total
received. Under **Invoices to apply this receipt to**, select one or more
unpaid invoices for that customer and receivable account. Each selected amount
can be reduced to leave part of the invoice open. The receipt posts once and
retains any unallocated amount on the customer account. Leave all invoices
unselected to record the entire receipt on account. The entry screen shows
comma-separated amounts and English words for the receipt and allocations.
The posted voucher shows the invoice numbers and amounts applied.

Finance viewers can open the lists. Posting access enables **New**. **Edit**
requires posting and reversal access and posts the reversal and replacement in
one transaction. **Delete** requires reversal access and reverses the entry.
Both require a reason and an eligible open-period date. The original stays in
the list as **Reversed**. Reconcile corrections through the existing bank
reconciliation reversal workflow first. Correct a receipt linked to a Direct
Sale from its Sales source. When a voucher has multiple active allocations,
editing carries them over at their existing amounts.

Historical company expenses are found from two-line cash journals with an
expense debit and a cash/bank credit, excluding linked payroll entries. That
list can also show an equivalent entry made through the general cash/bank form.
The voucher lists and corrections use existing documents, journals, payments,
receipts and settlements. They require no migration.

## Direct-sale cash, partial payment and credit

Sales → Grey fabric sale invoice uses the same receipt, settlement and customer
ledger posting flow described here.

The Sales Direct Sale screen is stock-neutral. It always posts an invoice debit
to customer receivables and a credit to sales revenue, producing the normal
immutable customer open item. For **Paid cash now**, the same atomic operation
also posts a Finance cash receipt (debit cash, credit customer receivables) and
settles it against that invoice. For **Partially paid**, the entered amount uses
the same receipt and settlement path while only the remaining invoice balance
stays open in the customer ledger. For **On credit**, no cash is invented; the
operator later uses Finance -> Cash receipt voucher and applies the receipt to the
invoice. Direct-sale invoice lines never create stock movements, FIFO allocations,
COGS or warehouse changes. Reversing a receipt reopens the invoice balance in the
ledger; no editable customer balance exists. Printable invoices derive total,
paid and remaining amounts from the open item and settlement history.

Matched Supplier Bill and Vendor Bill confirmation can record invoice rates that
differ from the goods or processing receipt. The bill clears the matched accrual,
posts the actual payable and applies the signed cost difference. See
[bill cost adjustments](BILL_COST_ADJUSTMENTS.md).

Company expenses have a dedicated Finance tab at `/accounting/finance/expenses/create`.
The form selects a company cashbox or bank account, an active expense GL account,
amount, date and evidence. Authorized finance configurators can create a new
expense GL code and name in the same atomic confirmation. It posts through the
existing cash/bank journal with expense debit and cash/bank credit. Existing
journal reversal and period controls apply. No new schema is needed.

On new guided payments and receipts, the oldest active cashbox with a usable
ledger account is selected by default. Choosing a bank account switches the
method to bank transfer. Migration `2026_11_19_000001_provision_main_cashbox`
creates Main Cashbox and its cash asset account where no usable cashbox exists.
Setup posts no opening balance. The migration was applied locally and verified
with four frontend tests and a successful asset build.

## Fabric conversion and actual receipt rates (2026-11-18)

Fabric Out supports atomic warehouse M-to-PCS cutting and optional pending rates.
Fabric In supports actual PCS returns against dispatched M, retained-meter/loss
reconciliation, and per-receipt actual rate/unit snapshots used by vendor bills.
Original stock and rates are retained. This supersedes earlier same-unit-only and
mandatory dispatch-rate guidance below. Schema, workflows, files, limits and review
status: [Fabric conversion](FABRIC_CONVERSION.md).

Processing rate follow-up (2026-11-18): Fabric Out and direct vendor handover
record the actual agreed rate per dispatch without a published contract. Historical
job rates remain frozen; advanced contracts are retained. See [dispatch-agreed
rates](DISPATCH_AGREED_RATES.md) for the nullable-FK migration and limits.

## Direct purchase measurement follow-up (2026-11-17)

Direct purchase now creates missing fabric/material definitions inline, selects
actual receipt units (fabric M/PCS/SET/THAAN), and permits an invoice-free GRN
followed by a matched supplier bill. Shared definitions retain separate stock
identities per unit; optional thaan/set/meter totals are original receipt evidence,
not additional stock balances. One additive migration is applied locally; existing
stock units and posted costs are preserved. This supersedes earlier M-only/PCS-only
purchase guidance. Details and limits: [Direct purchase measurements](DIRECT_PURCHASE_MEASUREMENTS.md).

## Party creation opening follow-up (2026-11-16)

**Parties > Add party** can optionally confirm a customer's old receivable or a
supplier/vendor's old payable through the existing Finance opening service.
The form asks receive/pay, role, unpaid amount, evidence and dates. Creation and
posting are atomic; later receipts/payments settle the same open item. Opening
permission is required. No schema change or editable balance is added. See
[PARTY_OPENING_BALANCES.md](PARTY_OPENING_BALANCES.md).

## Processing follow-up ? 2026-10-27

The authorized [Fabric Out / Fabric In workflow](PROCESSING_FABRIC_FLOW.md) adds automatic
processed output identities, laat/component evidence, per-suit embroidery contracts
and atomic direct vendor handovers. Daily entry no longer requires manual routes
or jobs; historical and Production-linked workflows remain available. One additive
flow-history table and one service configuration preserve existing stock, journals
and permissions. Physical base-unit quantities remain authoritative; component
counts do not automatically create finished suits. Earlier Processing workflow
requirements below are historical where superseded by that guide.


Implementation date: 2026-10-26. Verification and local activation results are
recorded in PROJECT_STATE.md and TESTING.md. Earlier phase exclusions of payments
and finance are superseded by this authorized phase; tax and payroll remain deferred.

## Guided entry follow-up (2026-10-29)

Payments, receipts and Apply existing credit now open a party-first guided screen.
Select the role to see current unpaid items and available advance/credit; choose
actual money movement or adjustment on the same screen. The matching control is
selected when unique. Amount suggestions remain editable and backend-validated.
The original forms below remain available through Advanced, including multiple
allocations. See [FINANCE_GUIDED_UX.md](FINANCE_GUIDED_UX.md). No schema change.

## Operator workflow

Physical Suit Stock now provides simplified opening/actual conversion entry and
Sales client history shows customer-role AR debit/credit and net balance. Existing
Finance settlements remain authoritative. See [PHYSICAL_SUIT_STOCK.md](PHYSICAL_SUIT_STOCK.md).

1. Open **Accounting & finance → Accounts & cash / bank**. Existing inventory,
   supplier and sales accounts are reused. Add ordinary accounts or non-posting
   groups as needed. For each actual bank account or cash box, first create an
   asset account with `bank_cash` control, then configure its named cash/bank record.
   No money or opening balance is seeded.
2. Keep the transaction date within an open financial year and accounting period.
   The existing Financial calendar screens remain authoritative. Future posting
   dates are rejected using the company business date.
3. Supplier and contractor bills already create payables. Use **Payments**, choose
   the shared supplier/vendor role, actual bank/cash account, AP control, method,
   amount and evidence. Select an unpaid bill and amount to apply, or leave the
   payment on account. Confirm posts both the voucher and any allocation atomically.
4. Sales invoices already create receivables. Use **Receipts**, choose the customer,
   AR control and actual money received. A partial receipt leaves the remainder
   outstanding. Receipts reduce Wholesale credit exposure through existing journals.
   They do not recognize sales revenue a second time.
5. **Apply existing credit** matches an existing debit and credit item for one party
   and control account. This handles advances, commercial credits and payment
   allocation to additional bills. It has no additional GL effect.
6. **Supplier return credits** links the supplier's credit reference to the billed
   receipt and physical return. Exact returned carrying value clears supplier-return
   clearing and debits AP. Then apply the debit open item to the invoice or retain
   it for a supplier refund. Unbilled returns already relieve GRNI and cannot be
   credited through this workflow. A supplier refund uses Receipts with supplier AP;
   a customer refund uses Payments with customer AR.
7. **Journal voucher** records ordinary debit/credit corrections. It cannot post to
   party, inventory or cash/bank controls. **Cash / bank journal** handles evidenced
   bank fees, ordinary cash expenses and transfers between configured bank/cash
   accounts; it cannot bypass party or inventory subledgers.
8. **Opening balances** requires the original signed schedule reference. Enter
   balanced financial lines; party-control lines require the actual role and due
   date. Inventory opening belongs in Inventory and already posts its valuation.
   Financial opening adds transactions; it never replaces existing balances. Review
   the migration schedule to avoid importing amounts already represented in ERP.
9. **Bank reconciliation** records signed statement transactions and immutable
   evidence. Opening plus statement inflows/outflows must equal closing. Match
   each statement transaction to book lines (split/combined matches are allowed).
   Every statement line must be fully matched; timing differences must equal
   unmatched book flows. First statement opening must agree to pre-statement books;
   start earlier when opening outstanding transactions need matching. No unexplained
   balancing plug or bank-fee shortcut is permitted. Reverse the reconciliation
   before backdated bank corrections; then reconcile again.
10. Review trial balance, P&L, balance sheet, GL, party statements, open items with
    due dates/overdue days and source reconciliation. Choose as-of dates and accounts.
    Supplier/customer roles on one party remain distinct controls; no automatic
    cross-account offset. Voucher pages have A4 PDF downloads and print views;
    report print explicitly covers the visible paginated page.

## Posting and source integration

| Source | Recognition / effect |
| --- | --- |
| Goods receipt | Existing Dr inventory / Cr GRNI |
| Matched supplier bill | Existing Dr GRNI / Cr supplier AP; no second receipt |
| Processing receipt | Existing actual service accrual into inventory or loss |
| Matched contractor bill | Existing Dr processing accrual / Cr supplier AP |
| Production / packing | Existing actual stock value transfer; cost-neutral conversion creates no fake expense |
| Sales dispatch | Existing Dr COGS / Cr inventory and Dr unbilled AR / Cr revenue |
| Sales invoice | Existing Dr customer AR / Cr unbilled AR |
| Payment | Dr selected party control / Cr actual bank or cash |
| Receipt | Dr actual bank or cash / Cr selected party control |
| Settlement | Append-only allocations; no new GL journal |
| Supplier physical return credit | Dr original invoice AP / Cr actual supplier-return clearing |
| Financial reversal | Equal opposite journal, unwind affected allocations, close original/opposite open items |

One journal header uses the original `documents.id` as its PK. No duplicate
invoice/finance root is generated. Existing `SourceJournal` is reused for supplier
credits; FinanceService writes dimensioned manual/opening/cash/reversal lines into
the same journal schema. Positive single-side lines, at least two lines and exact
four-decimal equality are validated before insert. Header/line/open-item constraints
provide further DB protection. Posted lines and original open amounts are immutable.

All commands run in DB transactions with the existing company-row mutex, active
actor permissions, row locks, date/period validation, document numbering and audit
events. Matching items are locked in ID order. Stable UUID keys plus validated
payload hashes replay identical confirmations and reject changed-key reuse. Cash
and optional settlement commit together. Settlement caps account for repeated lines
inside the same request as well as existing allocations. Allocation backdating
before existing item settlement history is rejected.

Outstanding is original open amount less signed posted allocations. Reversal
allocation rows reference the exact original pair/value; reversal-of-reversal is
blocked. A reversed voucher retains its original journal and gets one opposite
journal. Operational stock/processing/sales documents cannot be reversed through
finance alone. Matched bank vouchers require bank reconciliation reversal first.
Reports include both `posted` and `reversed` originals together with reversal entries.
No editable party balance or remaining-amount field exists.

## Schema and migration impact

Two additive migrations, no rewrite of existing operational rows or journal history:

* `2026_10_26_000003_create_finance_settlement_tables.php`: `bank_accounts`,
  `payments`, `receipts`, `settlement_batches`, `settlement_allocations`,
  `bank_statements`, `bank_statement_lines`, `bank_reconciliations`,
  `bank_reconciliation_matches` (nine tables, approved F05/F09-F12/F15-F18).
* `2026_10_26_000004_create_purchase_financial_credits.php`: `purchase_credit_notes`
  and `purchase_credit_note_lines` (approved F30-F31).

Account groups use approved `ledger_accounts.parent_id` with `is_postable=false`;
there is no redundant group master. Financial calendar, cost centres, ledger
accounts, journals, open items and posting-purpose accounts already existed.
All new relationships restrict delete/update. Document headers use source document
PK/FKs; line numbers, bank GL account mapping, statement references, reversals and
supplier credit references have unique constraints. Composite party/role ownership
FKs protect payment/receipt identity. DECIMAL(20,4) money, DECIMAL(20,6) credit quantity.

Approved implementation choices / differences from the complete Phase 1 design:

* Payments/receipts have no employee column until HR/payroll is implemented; existing
  journal employee dimension remains NULL-only. No employee/payroll controls are exposed.
* Tax child tables remain absent. CHECKs require bank amount = gross; supplier
  credits have zero tax/rounding and actual physical return only. No implied tax rates.
* Statement reconciliation `other_reconciling_amount` is constrained to zero;
  itemized supported book entries and matches must explain differences.
* New ancillary timestamps follow Phase 11's nullable Laravel TIMESTAMP(6) convention.
  Statement confirmation uses DATETIME(6). No historical timestamp conversion.
* Cash/bank fee/transfer journals use the existing journal tables with a distinct
  Finance document type and configured bank-account validation, not an extra ledger.
* Supplier price/service credits requiring downstream cost redistribution remain
  deferred. Actual return credits have cumulative quantity/value caps and residual
  rounding. Full reversal restores the physical-return credit capacity while the
  original supplier reference remains reserved for audit traceability.

Migration `down()` refuses destructive removal of financial history. Take a private
SQL backup, migrate forward, run scoped FinanceSetupSeeder, then verify original-row
fingerprints and empty new operational tables. Do not use migrate:fresh on application DB.

## Authorization and screens

The Finance tabs and sidebar group Company expense voucher, Cash payable voucher
and Cash receipt voucher under **Voucher** for users with finance posting access.
The **Textile bill** menu opens the existing Purchasing supplier bills and
Processing vendor bills screens according to the user's module permissions.
The bill list shortcuts are grouped in Finance. The source receipt pages still
offer their matched bill creation actions.

### Direct Supplier Bill

Use **Finance > Textile bill > Direct Supplier Bill** to enter earlier textile
purchases that still need to be recorded in the ERP. Select an active supplier,
enter the original bill date, and add one or more free-text product lines.
Choose meters, pieces or suits, with whole quantities for pieces and suits.
Enter a PKR rate per unit and any line discount in PKR. The supplier invoice
reference is optional. When supplied, it is checked against posted direct and
receipt-matched bills for the same supplier role.

Confirm returns to the Direct Supplier Bills list with a success message.
Select the bill number to open its details.

Confirmation debits Direct textile purchases (5124) and credits supplier
payable. The net amount appears in the supplier ledger and open payables.
This entry assumes the purchase is to be expensed on the selected date and the
full net bill is due on that date. Use Finance payments for actual historic
payments that also need recording. Stock, item definitions and GRNI are outside
this workflow. The bill list and detail offer **View PDF** in a new tab and
separate download controls. The detail also links to the supplier ledger.

Edit reverses the prior version and posts the replacement atomically. Delete
posts a reversal. The original bill, lines and PDF remain in the audit record.
Both actions default to the original bill date for the correction, with a
different open-period correction date available when needed. A reversal date
must be on or after the original bill date and applicable settlement history.
Corrections release allocations and preserve payment vouchers so recorded
payments can be applied again. Closing an accounting period protects
historical postings. New bills and replacements
require an open period for the selected bill date.

Migration `2026_12_09_000001_add_direct_supplier_bills.php` adds
`direct_supplier_bills`, `direct_supplier_bill_lines`, the DSB numbering type
and account 5124 with its posting mapping. It preserves existing rows and runs
forward only. Finance view opens the list, detail and PDF. Posting permits
creation, posting plus reversal permits edits, and reversal permits deletion.

### Direct Vendor Bill

**Finance > Textile bill > Direct Vendor Bill** lists bills for services
recorded directly in Finance. Create a bill using an active vendor and one or
more service lines. Each line records a fabric component, quantity in the
configured service unit, PKR rate, optional line discount and description. The
server calculates the net amount for each line and the bill total. A supplied
invoice reference is unique per vendor for this workflow. If due date is blank,
the bill date is used.

Confirm returns to the Direct Vendor Bills list with a success message.
Select the bill number to open its details.

Confirm debits Direct vendor services and credits the existing supplier payable
account for the vendor. Pay now is optional and can apply a full or partial cash
or bank payment to the bill in the same transaction. The existing payment voucher
and settlement records appear in the vendor ledger. The detail page and PDF
show the service lines, linked pay-now voucher and current outstanding amount.
The bill has no warehouse or processing receipt link. Use the existing Finance
reversal flow for corrections. An actual payment has its own voucher and
reversal, and reversing a bill unwinds allocations without returning cash.

Migration `2026_11_25_000001_add_direct_vendor_bills.php` adds
`direct_vendor_bills`, `direct_vendor_bill_lines`, document type `DVB`, and
expense account `5122` plus its posting mapping. Existing rows are preserved.
Run the migration before using the menu on another installation.

Six new permissions: finance view, post, configure, opening, reverse and reconcile
under `accounting.finance.*`. Existing calendar permissions are separate.
FinanceSetupSeeder attaches accounting permissions to the existing super-admin
without altering other roles/users. Wholesale receives no finance grants. Fresh
calendar-admin seeding explicitly restricts that role to calendar permissions.
FinancePolicy protects journal/source detail and PDF access; authenticated active
user/permission middleware protects every entry point, with service-layer checks.

Routes under `/accounting/finance`: overview, create, document confirm/detail/PDF/
print, chart, bank configuration, financial reports, bank reconciliation, statement
confirmation and supplier return credits. Sidebar has separate task links; the
existing calendar remains accessible. Confirm is one action; no extra approval
hop or mandatory draft stage is introduced for the single authorized admin.

## File inventory

* Accounting services: FinanceService, FinanceAccounts, FinanceReports,
  BankReconciliationService, SupplierCreditService, FinanceDocument.
* FinanceController, FinanceRequest, FinancePolicy, Accounting Routes/web.php.
* Accounting finance Blade views: nav, index, form, show, accounts, report, bank,
  supplier-credit; reusable ERP finance-navigation sidebar component.
* Models: BankAccount, Payment, Receipt, SettlementBatch, SettlementAllocation,
  BankStatement, BankStatementLine, BankReconciliation, BankReconciliationMatch,
  PurchaseCreditNote, PurchaseCreditNoteLine.
* FinanceConfigurationSeeder, FinanceSetupSeeder; DatabaseSeeder,
  IdentityAuthorizationSeeder and erp_permissions integration.
* Core AuditLogger allowlist; core layout and shared transaction PDF reversed-state
  presentation. Prior purchasing/processing/production/sales posting logic is reused.
* FinanceTest, FinanceConcurrencyTest, FinanceSalesIntegrationTest,
  FinanceFixtures and independent-worker integration; additional checks below.

## Review checklist and limits

- [x] Shared party identity; no fake financial balances or invented bank account.
- [x] Exact balanced posting and one journal per financially posting source.
- [x] Partial payments, advances, explicit allocation and controlled reversal.
- [x] Company/row locks, keys, period validation and backend authorization.
- [x] Existing source recognition reused; no duplicated stock/revenue/manufacturing cost.
- [x] Actual supplier-return clearing gap connected to matched financial credit.
- [x] Reports derive from posted journals; source/party/inventory reconciliation is read-only.
- [x] Full regression, browser/PDF evidence and safe local activation: see
  [PROJECT_STATE.md](PROJECT_STATE.md) and [TESTING.md](TESTING.md).
- [ ] Exact MySQL 8.4 validation and accountant/operator acceptance.

Local engine remains MariaDB 10.4.32, not the MySQL 8.4 production target.
No tax, payroll, statutory filings, automated financial-year closing, multicurrency,
bank API/CSV import or automatic payment execution. Statements are manually entered
evidence. These features do not send money. Finance-only reversing operational stock
sources is intentionally blocked. Report page printing is paginated; full report
export is not claimed. No draft editing for finance vouchers; confirm or cancel the
unsubmitted form. Account activation changes do not remove historical entries.

## Completion report

Features, files, tables and screens are listed above. The complete regression passed
236 tests / 1,683 assertions; the final Finance-focused run passed 18 tests / 100
assertions; Node passed 32 tests; and Vite built 69 modules. Both migrations ran as
local batch 10 after a private backup. Eleven new operational tables remain empty,
while prior operational/history fingerprints and unrelated role grants were
preserved. Sixteen Finance pages returned 200. See [PROJECT_STATE.md](PROJECT_STATE.md)
and [TESTING.md](TESTING.md) for the evidence and current MariaDB/MySQL limitation.
Documentation includes this operator guide plus architecture, schema/ERD, decisions,
migration, business rules, deployment, PRD, state and changelog updates.

Suggested commit: `feat(accounting): add auditable finance vouchers settlements and statements`.
Stop after Phase 12; do not begin HR/payroll or tax without a separate request.
