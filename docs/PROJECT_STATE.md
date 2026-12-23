## Grey fabric sale invoice (2026-12-22)

Sales offers a dedicated grey fabric invoice form using each SKU's base unit.
It reuses Direct Sale posting, receipt vouchers, customer ledger and reversals.
The additive invoice classification migration has a standalone MySQL SQL file.
[Sales guide](SALES.md#grey-fabric-sale-invoice)

## Inventory availability PDF (2026-12-18)

Inventory availability exports all matching nonzero stock positions to a
branded A4 PDF with warehouse or vendor custody, lot, quality, and unit.
The screen hides zero-on-hand stock and summary rows. Historical movements
remain available in the stock ledger.

## Ready suit availability PDF (2026-12-18)

Physical suit stock exports released, unexpired ready suit availability by
article and warehouse. The A4 download uses the existing company profile,
warehouse access rules, and stock ledger. [Operator guide](PHYSICAL_SUIT_STOCK.md#available-ready-suits-pdf)

## Warehouse sales workspace (2026-12-18)

Selecting a customer loads the redesigned warehouse sale form automatically.
The dedicated list provides invoice links, draft editing and cancellation, and
permission-controlled posted corrections through reversals. The existing
schema supports all three workflows. [Sales guide](SALES.md#warehouse-sales-list-and-corrections)

## Automatic invoicing for warehouse sales (2026-12-18)

Confirming a direct warehouse dispatch posts its linked invoice in the same
transaction and opens the warehouse sales list with a link to the invoice.
A saved direct dispatch draft follows the same workflow. Order-based dispatch
and previously posted unbilled dispatches use manual invoice matching.
Finance records customer payments separately.
[Sales workflow](SALES.md#automatic-invoicing-for-warehouse-sales)

## Multiple ready suit items in one confirmation (2026-12-17)

**Add ready suits** supports adding and removing item lines for both opening
stock and new production. Lines share the source and date and keep their own
warehouse, quantity, quality and costs or material usage. They post together
through the existing stock documents. See the [operator guide](PHYSICAL_SUIT_STOCK.md#enter-multiple-suit-items-at-once--2026-12-17).

## Ready Suit textile item selection (2026-12-16)

Add ready suits selects a Finished Product in whole SUIT directly from Textile
Items. The screen can create and select a missing SKU through a Catalog-authorized
popup. On stock confirmation, Production and Wholesale reuse the existing product
variant link or get one automatically for the item. See the
[operator guide](PHYSICAL_SUIT_STOCK.md#select-a-finished-textile-item-directly--2026-12-16)
and [deployment instructions](DEPLOYMENT.md#ready-suit-textile-item-selection-2026-12-16).

## Direct bill confirmation (2026-12-14)

Confirming a new Direct Supplier Bill or Direct Vendor Bill opens its Finance
list with a success message. The newest bills appear first and their numbers
open the voucher details. No database migration is required.

## Transaction and ledger pagination (2026-12-14)

Voucher, invoice, bill and operational document lists show 10 records per
page. Finance, party, customer and stock ledger screens show 20 entries
per page. Ledger exports include the full filtered date range.

## Money Transfer (2026-12-14)

Finance includes a dedicated transfer screen with PKR book balances,
confirmation and voucher history. A transfer posts one balanced cash/bank
journal and can use the existing reversal workflow. The additive migration
registers the `MT` document type and has a standalone MySQL equivalent.
The local migration ran in batch 27. Document and journal-line counts matched
before and after. A missing or inactive voucher type now shows a setup message
on the transfer page and blocks confirmation.
See [Finance guide](ACCOUNTING_FINANCE.md#money-transfer).

## Company logo across the ERP (2026-12-14)

Upload a logo under **Company settings** and save. The existing logo setting
now drives the dashboard and module headers, sign-in screen, browser favicon,
settings preview and branded documents. Browser logo URLs change on each
replacement. The bundled artwork remains the fallback. There is no migration.

## Previous outstanding on sale invoices (2026-12-14)

Direct Sale and dispatch-matched invoice downloads and A4 previews show the
customer's net receivable before the invoice posted. The amount comes from
the existing ledger and can be calculated for historical invoices. No schema
change is required. See [Sales guide](SALES.md#previous-outstanding-on-sale-invoices).

## Party selector search (2026-12-10)

Finance, Purchasing, Inventory, Processing, Sales and Party Management use
a shared search field beside their party selectors. Users can search the
option text and choose a match with the mouse or keyboard. The search
submits the same party or role ID as the dropdown and keeps existing
eligibility and transaction rules.

## Ledger print and PDF (2026-12-10)

General ledger and Party statement use an A4 export template with
Debit, Credit and Balance, blank zero amounts, and opening and
closing balances. Supplier exports label the closing payable or debit
balance and derive purchases, payments and adjustments from payable journals.
Export dates use DD/MM/YYYY. Descriptions show transaction details and
references with module labels omitted. The export uses all matching rows and
existing Finance permissions. See [operator guide](ACCOUNTING_FINANCE.md#print-or-download-a-ledger).

## Receive against multiple invoices (2026-12-10)

The guided Cash receipt voucher accepts multiple full or partial allocations
for one customer role and receivable account. One receipt posts the actual
total received, and any excess stays on account. The entry screen uses commas
and English words, and the voucher detail lists the applied invoices. This
uses existing Finance routes, payment controls and settlement tables.
See [operator guide](ACCOUNTING_FINANCE.md#voucher-lists-and-corrections).

## Pay multiple bills from one voucher (2026-12-10)

The guided Cash payable voucher lets an operator select one or more unpaid
bills for one supplier or vendor role and payable account. The operator can
reduce any selected amount for a partial payment. The sum posts as one
payment with the existing settlement allocations and journal. The Finance
voucher detail shows the applied amounts. No migration or new route is needed.
The entry screen groups digits with commas and shows the entered amounts and
voucher total in English words. It submits exact decimals.
See [operator guide](ACCOUNTING_FINANCE.md#voucher-lists-and-corrections).

## Finance voucher lists (2026-12-10)

Cash payable, cash receipt and company expense menus open voucher lists.
The existing creation forms return to their lists after confirmation. The
list links to voucher details and supports authorized corrections through the
existing Finance reversal and settlement services. Edit posts a replacement in
the same transaction and carries over multiple allocations. Delete reverses the
posted voucher. Existing Finance permissions govern the actions.

The Accounting routes, controller, voucher service and Blade views implement
the workflow at `/accounting/finance/vouchers/{kind}`. No schema or permission
migration is required. See [operator guide](ACCOUNTING_FINANCE.md#voucher-lists-and-corrections)
and [verification](TESTING.md#finance-voucher-lists-2026-12-10).

## Warehouse selection on the Permissions page (2026-12-09)

**Permissions** now lets a system administrator load a role, tick its warehouses
and save the warehouse permissions directly. The role edit form has the same
checkboxes. Explicit selections control the warehouses, stock, movements and
warehouse-linked Sales records the role can access. The Stock and Sales services
also use this selection when posting. Existing roles use individual assignments
until configured. System administrators have access to every warehouse.

The Identity controllers, role request and service, Permissions screen and
shared role form fields reuse the existing WarehouseAccess query and guards.
The save route is `PUT /identity/permissions/roles/{role}/warehouses`.
Migration `2026_12_09_000003_add_role_warehouse_scope.php` adds
`access_roles.warehouse_scope` and `access_role_warehouse`. Local MariaDB batch
26 applied after backup. Eight operational and authorization table checksums
matched. No role selection was set during migration.

The focused Identity, Payroll and Warehouse suite passed 16 tests and 118
assertions. Blade compilation, Vite and the standalone SQL import passed.
The role test used two warehouses and verified that a selected role supersedes
legacy user assignments, hides stock and denies a forged sale. Company-level
Finance, and historical screens outside Inventory and Sales, retain existing
module permissions. See [warehouse access](MAIN_WAREHOUSE.md#assign-warehouses-to-users)
and [manual SQL](../database/sql/2026_12_09_role_warehouse_scope.sql).
Ready for operator selection. Suggested commit `feat(identity): configure warehouse access from permissions`.

## Warehouse access and HR/Payroll permissions (2026-12-09)

**Roles → Edit role** groups View, Manage and Approve checkboxes separately
for HR and Payroll. Payroll payment and reversal use the corresponding Finance
permissions. **Users → Edit user** allows system administrators to assign
warehouses. Inventory stock, totals, documents and movements, Sales
availability and the stock dispatch and return workflows use those assignments.
**Sales → Warehouse sales → New warehouse sale** opens the warehouse and lot
picker. Forged stock selections are denied by the backend. Module permissions still govern
access, and wholesale access remains separate.

Files span the Identity forms and user service, HR/Payroll routes and views,
the shared WarehouseAccess service, Inventory and Sales queries and posting
checks, stock ledger callers, Reporting and the permission tests. Existing
routes are reused, including `/identity/users/{user}/edit`,
`/identity/roles/{role}/edit`, `/hr-payroll/payroll`, `/inventory` and
`/sales/documents/create?kind=dispatch&direct=1`.

Local MariaDB batch 25 applied
`2026_12_09_000002_add_warehouse_and_payroll_permissions.php` after backup.
It added `warehouse_user`, three Payroll permissions, and the corresponding
grants for existing roles. Existing users were assigned the existing
warehouses. Checksums matched across nine existing tables, including stock,
journals, payroll and identity. See the
[standalone SQL](../database/sql/2026_12_09_warehouse_and_payroll_permissions.sql).

Focused verification passed 15 PHP tests and 89 assertions, four Sales
frontend tests, eight local screen requests, Blade compilation and the Vite
build. The SQL mirror passed an isolated MariaDB import and repeat-import
check. Two broader legacy cases still assume manual contractor location
creation and an old processing validation message. MySQL 8.4 remains
unverified. Company Finance and other modules' historical document views
retain their existing module access.

Ready for local operator review. See [warehouse access](MAIN_WAREHOUSE.md#assign-warehouses-to-users)
and [HR and Payroll access](HR_REPORTING.md#hr-and-payroll-access).
Suggested commit `feat(identity): scope warehouse access and separate payroll permissions`.

## Direct Supplier Bills (2026-12-09)

**Finance > Textile bill > Direct Supplier Bill** records previous textile
purchases as a supplier payable. The operator selects a supplier and bill date
and enters one or more free-text products in meters, pieces or suits, with a PKR
rate and optional line discount. Detail pages link to the supplier ledger and
downloadable A4 PDF. Editing creates an atomic reversal and replacement. Deleting
reverses the bill and keeps the original printable record.

The six list, create, confirm, edit, update and delete routes are under
`/accounting/finance/direct-supplier-bills`. Detail, print and PDF reuse Finance
document routes. Files include the Accounting controller, request, posting
service and three views, two bill models, Finance journal/PDF and shared
navigation integrations, a matched-purchase duplicate-reference guard and
`DirectSupplierBillTest`.

Applied migration `2026_12_09_000001_add_direct_supplier_bills.php` to local
MariaDB in batch 24 after a verified private backup. It added two tables, DSB
numbering and the account 5124 posting mapping. Both bill tables were empty
after migration. Seven history-table checksums matched before and after,
including documents, journals, open items, stock and existing bill tables.

The focused Direct Supplier Bill, Direct Vendor Bill and Purchasing run passed
23 tests and 262 assertions. PHP syntax, Blade compilation, route registration
and the 71-module Vite build passed. The local list and create routes returned
HTTP 200. Two broader Finance assertions still
expect the inactive secondary navigation markup. MySQL 8.4 remains unverified.

Bill dates need an open period. Locally open calendar coverage starts
2026-07-01. A bill correction releases allocations and preserves payment vouchers.
Direct supplier posting records expense and payable without stock movement.
See [Accounting and Finance](ACCOUNTING_FINANCE.md#direct-supplier-bill) and
[deployment](DEPLOYMENT.md#direct-supplier-bills-migration-2026-12-09).
Ready for local operator review. Suggested commit
`feat(accounting): add historical direct supplier bills`.

## HR & Payroll operational workflows (2026-12-06)

The earlier HR overview foundation is now expanded with employee create/edit, daily attendance entry, leave requests and approval/rejection, payroll draft preparation, employee/period overlap checks, linked Finance payment journal and Finance reversal. Payroll uses DECIMAL snapshots; confirmation debits selected salary expense for gross pay, credits net pay to a configured cash/bank account, and credits any deductions to a selected liability account. The immutable Finance source document is linked to the payroll run. Payroll posting requires HR approval and Finance posting permissions; reversal additionally requires Finance reversal permission. Existing Finance services enforce balanced journal, company business date, open-period, audit and bank reconciliation controls. No employee or payroll transactions were seeded or posted.

Schema stays on the six tables from migration `2026_12_06_000001_create_hr_payroll_foundation.php`; no further schema changes. HR screens/routes: `/hr-payroll`, `/hr-payroll/employees/create`, `/hr-payroll/{attendance,leave,payroll}`. Reporting remains its own read-only `/reporting` screen. Checks: PHP syntax, 14 HR route registrations, Blade view compilation and `git diff --check` passed. No tests or live payroll posting were run. Known limits: payroll amounts are operator-entered and not calculated from attendance; payslips, deduction remittance, employee advances, automatic payment execution and statutory filing are not included. Docs: [HR & Reporting](HR_REPORTING.md). Suggested commit: `feat(hr-payroll): add employee attendance leave and finance-linked payroll workflows`. Ready for code review; verify with authorized operators before first real payroll.

## HR & Payroll and Reporting foundation (2026-12-06)

Authorized follow-up adds protected `/hr-payroll` and `/reporting` entry screens and an additive HR/payroll schema foundation. HR schema covers employee identity, dated attendance, reviewed leave requests, payroll run totals/lines and a link to the existing source document/journal root. Reporting reads posted invoice and stock source data; stock remains grouped by item base unit. No employee/payroll data was seeded, no existing balances or posting history changed, and no database migration was run. The standalone SQL mirror is `database/sql/2026_12_06_hr_payroll_foundation.sql`.

The initial implementation was a read-only foundation and was superseded later the same day by the operational HR follow-up directly above. Reporting currently includes date-filtered posted invoice totals, confirmed payroll totals and current stock only. The initial Artisan check used PHP 8.2.12 and could not run; later HR route/view checks used PHP 8.4.9. See [HR & Reporting](HR_REPORTING.md).

# Project state and phase completion reports

## Transaction PDF contact and address follow-up (2026-12-03)

Company Settings stores up to two labelled invoice contact numbers in the
existing audited JSON settings table. Shared transaction PDF headers print those
contacts below the company address and print email on a separate line. Direct
Sale snapshots the actual active customer address using Billing, Business and
any-active priority, prints `Address not recorded` when none exists, and omits
the internal Stock effect metadata. Simplified Main address records omit legacy
backend-only `Karachi, PK` placeholders. No schema, stock or accounting change was
introduced.

## Partially paid Direct Sale (2026-12-02)

Direct Sale supports paid cash, partially paid and full-credit confirmation. A
partial sale posts the full customer invoice and an atomic Finance cash receipt
and settlement for the entered amount; only the unpaid remainder stays open in
the customer ledger. The invoice renders total, paid and remaining amounts from
the existing immutable open-item/allocation history. The additive migration only
extends the direct-payment-mode enum; receipt linkage remains in the existing
settlement and audit history. It adds no independent customer balance and makes
no stock movement.

The forward migration is applied to the local `irfan_textile` database in batch
22. The failed pre-migration request rolled back completely; no orphan document,
invoice, receipt, settlement, journal or stock row was retained.

## Permission-aware navbar dropdown positioning (2026-12-02)

The shared module navbar removes each permission-filtered dropdown from page
layout, positions it below its actual trigger before opening, then clamps it
inside the viewport. Restricted
roles no longer lose the first or last submenu actions when hidden modules move
Sales, Finance or another visible module to a different horizontal position. No
permission, route, schema or business workflow changed.

## Direct-sale discounts and invoice presentation (2026-12-01)

Direct Sale now accepts a percentage or PKR discount on every item and an
optional percentage or PKR discount on the post-line-discount subtotal. The
overall discount is allocated into immutable invoice-line discounts, so the net
invoice, customer receivable, cash receipt or credit outstanding and PDF remain
one consistent amount. Direct-sale invoice PDFs use a cleaner invoice-only
layout, while other transaction PDFs retain their existing presentation. No
schema or stock movement changed; Phase 12 remains the stopping boundary.

The later presentation follow-up applies the bold company/detail values and
bordered row/column line grid to every shared transaction PDF. Document-specific
titles and labels remain appropriate to invoices, bills, receipts and challans.

## Stock-neutral direct sales (2026-11-30)

Sales now has a one-page Direct Sale workflow for customer, finished SUIT item,
quantity, rate and paid-cash or credit selection. An authorized Catalog manager
can create the finished item identity without leaving the page. Confirmation
creates the immutable invoice, customer open item and balanced revenue journal
without a stock movement. Paid cash additionally creates and fully applies a
Finance cash receipt in the same transaction, so the printable invoice shows
PAID. Credit remains outstanding for the existing Finance cash receipt voucher.
The additive invoice metadata migration preserves all existing sales, stock and
customer history. Phase 12 remains the stopping boundary.

## Grouped Fabric In by challan (2026-11-27)

One warehouse receipt can close multiple lines from the same Fabric Out challan. Each fabric keeps separate quantities, gain, loss, quality, FIFO cost and service accrual. Partial returns leave outstanding quantities with the vendor. The operation reuses the existing forms, receipt tables and audit records. See [Grouped Fabric Out and gain](GROUPED_FABRIC_OUT_AND_GAIN.md).

## Grouped Fabric Out and measured gain (2026-11-27)

Fabric Out can confirm the main fabric and additional independent fabrics such as a chiffon dupatta on one vendor/service challan. Each line retains separate FIFO stock, custody and return tracking. Fabric In records an evidenced nonnegative gain without changing issued quantity or history. The additive migration and phpMyAdmin SQL add independent-input flags and receipt gain with database conservation checks. See [Grouped Fabric Out and gain](GROUPED_FABRIC_OUT_AND_GAIN.md). Phase 12 remains the stopping boundary.

The migration is applied to local `irfan_textile` in batch 20. A private backup was taken and the posted history checks matched before and after the migration.

## Transaction list summaries (2026-11-26)

Purchasing, Processing, Inventory, Production, Finished Goods, Sales and Finance
show party and item details where applicable on their transaction lists. The
first three lines show quantities in their original units, with a count for
additional lines and a link to the full document. Fabric In and Fabric Out
history also lists saved entries for operators who can manage them. The summaries
read existing documents and preserve source permissions in Finance. This follow-up
uses the existing routes and database schema.

## Supplier and vendor invoice rate differences (2026-11-26)

Supplier and Vendor Bills accept actual invoice rates and post the difference
through the original inventory cost lineage. Supplier credits, customer returns
and inventory reversals reconcile applied valuation. See [bill cost adjustments](BILL_COST_ADJUSTMENTS.md).

## Mixed fabric returns (2026-11-25)

Fabric In allows one accepted meter dispatch to return complete sets and loose
components together. The receipt records missing parts by set and posts SET and
PCS lots together with one billable quantity. Ready Suit Stock consumes released
lots when a finished article is selected. The additive component item mapping
migration is applied locally. See [Fabric conversion](FABRIC_CONVERSION.md).

## Direct Vendor Bill (2026-11-25)

Finance can enter multiple direct vendor service lines and optionally confirm a
full or partial cash or bank payment on the same screen. The bill uses the vendor
subledger, the existing Finance payment and settlement path, and the shared PDF
renderer. Inventory is outside this flow. Bill tables and the DVB document type
are additive and the migration is applied locally. See [Accounting and Finance](ACCOUNTING_FINANCE.md).

## Complete suit returns from Fabric In (2026-11-23)

Fabric In receives complete suit sets from a meter dispatch before the finished
article is selected. The receipt creates a processed-material SET lot. Add ready
suits later to consume the released lot and post finished SUIT stock. No schema
or route changes. See [Fabric conversion](FABRIC_CONVERSION.md).

## Fabric In loss and vendor bill adjustments (2026-11-23)

Fabric In accepts a single measured loss with no advance allowance. Dyeing
billed per meter uses the quantity being closed before shrinkage. The vendor
bill accepts a signed adjustment, captured in the existing audit stream and
posted separately from receipt accrual. Processing account 5121 was configured
locally. No schema or route changes. See [Fabric conversion](FABRIC_CONVERSION.md).

## Inline textile items on direct goods receipts (2026-11-23)

Purchase without order shares the Purchase Order stock-item picker and quick-add
dialog. Catalog-authorized operators can create a textile item and select its base
unit on the current receipt line. The existing Catalog endpoint and receipt
workflow are used. No route or schema changes are required.

## Quantity-only purchase orders (2026-11-22)

Purchase Orders now capture the supplier, warehouse, item, unit and ordered
quantity without asking for a rate or discount. Supplier reference and notes
remain optional. Actual supplier cost is required when the goods are received so
inventory/GRNI valuation is never created at zero; the supplier bill continues
to use the existing exact-cost matching flow. Existing posted order and stock
history is preserved, and no schema or migration changed.

## Purchase-order inline textile item creation (2026-11-22)

Purchase Order lines now provide a permission-gated **Add new textile item**
dialog. Catalog managers can create a validated reusable stock identity without
leaving or losing the order, and the new item and its base unit are selected on
the current line immediately. The existing Catalog service remains authoritative;
no stock quantity, lot, journal or balance is created until the normal GRN flow.
No schema or migration changed. The additive JSON endpoint is
`POST /purchasing/items/quick` and requires `catalog.masters.manage`.

Focused verification passed on PHP 8.4: 2 tests / 8 assertions; Purchasing
JavaScript regression passed 5 tests. PHP syntax and diff checks passed. Blade
and production-build results are recorded in TESTING.md. Stop remains Phase 12.

## Local fresh start (2026-11-19)

User-authorized local dummy data reset is complete. Company and default configuration remain; transactions, parties, items, and stock are empty. See [fresh start reset](FRESH_START_RESET.md) for backup, exact scope, and checks. Earlier row counts below describe the pre-reset state.

## Fabric conversion and actual receipt rates (2026-11-18)

Fabric Out supports atomic warehouse M-to-PCS cutting and optional pending rates.
Fabric In supports actual PCS returns against dispatched M, retained-meter/loss
reconciliation, and per-receipt actual rate/unit snapshots used by vendor bills.
Original stock and rates are retained. This supersedes earlier same-unit-only and
mandatory dispatch-rate guidance below. Schema, workflows, files, limits and review
status: [Fabric conversion](FABRIC_CONVERSION.md).

Implemented and activated locally after private backup. Final focused checks:
3 tests / 28 assertions and 2 render/handover tests / 22 assertions passed;
desktop/mobile browser checks passed. Earlier regression failures were corrected
and rerun, as detailed in TESTING.md. All 3 pre-existing posted processing payloads
remain valid. New tables are fabric_measurement_items and fabric_cuttings; job
pending-rate and receipt actual-pricing columns are additive. Existing Out/In
screens plus the read-only cutting record are ready for operator review. File list,
limits and suggested commit are in FABRIC_CONVERSION.md. Stop at Phase 12.

## Dispatch-agreed vendor rates (2026-11-18)

Fabric Out and direct vendor handover now require manually agreed PKR rates and
do not depend on published contracts. Job snapshots and audit evidence preserve
the exact rate for receipt costing and billing. Historical contracts and advanced
jobs remain available; legacy rate pages are labelled accordingly. One nullable
FK migration applied locally after backup; no history deleted or live posting
performed. Existing routes are reused. Files, schema, known limits and suggested
commit: [DISPATCH_AGREED_RATES.md](DISPATCH_AGREED_RATES.md). Actual checks in
TESTING.md. Focused rerun passed 3 tests / 18 assertions after correcting one
stale print-text assertion; all rate cases in the broader 39-test run passed.
Desktop/mobile Out/In browser checks passed. Ready for operator review.

## Direct purchase with flexible measurements (2026-11-17)

Implemented the authorized direct-purchase workflow: simple inline item creation,
per-purchase stock measurement, original thaan/set/meter evidence and selectable
rate basis. Invoice-free receipts post stock/GRNI and expose Create supplier bill;
invoice-backed confirmation still atomically posts receipt, bill and optional
payment. Whole counts, unit-separated stock, exact costs, permissions and full
payload replay protection are enforced.

Local additive migration applied after a private backup. New tables are
textile_definitions, receipt_measurements and direct_purchase_confirmations;
items gains a nullable definition FK/unique definition-unit pair, fabric composition
becomes nullable for inline setup, and THAAN is provisioned. Existing document,
stock and accounting tables are reused without replay. No live purchase was posted.
Routes are the existing Inventory direct-purchase GET/POST and Purchasing receipt
and bill screens. Files, deployment, limitations and suggested commit are in
[DIRECT_PURCHASE_MEASUREMENTS.md](DIRECT_PURCHASE_MEASUREMENTS.md).

Verification: 23 tests / 176 assertions passed across direct purchasing,
Processing Fabric Flow and focused catalog regression; 12 JavaScript checks,
71-module build and synthetic desktop/mobile browser flow passed. Original
measurement totals do not decrement on issue; primary-unit stock does. No automatic
M-to-PCS Processing conversion is added. Exact MySQL 8.4, full suite and concurrent
worker tests remain unverified. Final focused rerun: 9 tests / 83 assertions passed;
regenerated browser checks passed. Ready for operator review.

## Authorized unused textile-item deletion (2026-11-17)

At the user's request, deleted all 9 local textile items after confirming there
were no stock lots, purchase/sales lines, processing jobs or manufacturing batches.
Removed their dependent 6 routes/6 steps, 3 BOMs/5 lines, 1 variant and 6 fabric
specifications in one transaction with foreign keys enabled and deletion audits.
Categories, units, parties and warehouses are preserved. This was not a repeat
of the warehouse dummy reset. No schema change. Recovery backup is private:
`storage/app/private/before-item-delete-20261117.sql` (315582 bytes).
The deferred-unit purchase workflow remains a proposal, not implemented.

## Processed fabric piece-unit follow-up (2026-11-17)

Catalog change ready for review: 6 focused tests / 56 assertions, 9 frontend
checks, build, Pint and Blade compilation passed. Broader run has four existing
UI expectation failures detailed in TESTING.md.

Catalog supports processed fabric in M or whole PCS, retaining composition,
stock management and protected SKU measurement identities. Roll tracking is
M-only; the form clears it when selecting PCS. Existing catalog item create/edit
routes are reused. No tables, migrations, live data edits or stock replay.

Changed implementation: CatalogService, CatalogWorkspace, item-fields.blade.php,
resources/js/catalog.js; coverage in CatalogWorkspaceTest,
DirectFabricPurchaseTest and tests/Frontend/catalog.test.mjs. README, master
guides, business rules, architecture, PRD, overview, phases, deployment, changelog
and testing documentation describe the new unit choice. Suggested commit:
`feat(catalog): support processed fabric measured in pieces`.

Limit: this extends catalog classification and existing whole-piece stock entry;
Processing still requires matching input/output base units. Meter-to-piece
Processing returns are not implemented by this follow-up. Exact MySQL 8.4 and
browser interaction were not tested. See TESTING.md for actual check results.

## Direct warehouse transfer confirmation (2026-11-16)

Inventory transfer POST/PUT now calls InventoryService::confirmTransfer: save and
post under one outer transaction/company lock. Transfer forms show Confirm transfer;
both inventory.manage and inventory.post are required. Existing drafts can also be
confirmed from edit. Openings/adjustments retain their existing behavior. No new
routes, tables or migrations; no application data was posted or reset. Files:
InventoryService, InventoryController, SaveInventoryRequest, Inventory form/list
and transfer navigation. Verification: DirectWarehouseTransferTest and
MainWarehouseTest (results in TESTING.md). Suggested commit:
`feat(inventory): confirm warehouse transfers directly`.

Ready for review: 7 tests / 58 assertions passed; Blade compilation, Pint and
diff checks passed. Full-suite/concurrent posting and exact MySQL 8.4 checks remain
unverified for this follow-up.

## Main Warehouse follow-up (2026-11-16)

Corrected to multiple warehouses without internal location setup. Ready for
operator review: 30 tests / 165 assertions passed, plus two-warehouse desktop/mobile
browser verification, Vite build and Blade compilation. This correction performs
no data reset. The earlier authorized dummy reset retains its private SQL backup.

Clarification: multiple warehouses are supported. Only internal location/rack
setup is removed. Each warehouse provisions its hidden stock storage automatically;
receipts and transfers select warehouse names directly. Vendor custody and held
quality remain tracked. No schema migration or additional data reset is needed.
The earlier dummy reset has a private recovery backup. Current behavior is in
[Main Warehouse implementation and reset scope](MAIN_WAREHOUSE.md).

## New Party old unpaid balance (2026-11-16)

The authorized New Party follow-up adds an optional receive/pay opening section
to `/parties/create`. Customer receivables and supplier/vendor payables use the
configured party control and opening equity accounts through FinanceService.
The existing POST `/parties` now creates the identity, selected roles/profiles
and opening voucher atomically, with replay protection and existing permissions.
Party editing rejects opening submissions; existing Finance settlement and
reversal workflows remain authoritative. No schema, migration, package or new
route is added. Files, operator steps, known limits and suggested commit are in
[PARTY_OPENING_BALANCES.md](PARTY_OPENING_BALANCES.md); actual verification is in
[TESTING.md](TESTING.md). Final focused tests passed 28 / 257 assertions on PHP
8.4.9 with the isolated MariaDB schema; the fixture-based desktop/mobile browser
check, PHP syntax, new-file Pint, Blade compilation and diff checks passed.
No live application data was posted or migrated. Exact MySQL 8.4 and live
operator/accountant acceptance remain pending. Ready for operator review.

## Inventory direct processed-fabric purchase (2026-11-11)

Added **Direct fabric purchase** to Inventory availability for authorized Purchasing
operators. One screen reuses the existing direct GRN, exact-cost supplier bill and
optional Finance payment/allocation services inside one atomic transaction. Existing
processed-fabric or counted ready-material items can be selected; users with Catalog
maintenance permission can create a reusable PCS material item inline. The posted
GRN remains the stock source, the bill remains the sole payable source, and an actual
payment remains a separate cash/bank voucher and settlement. No editable stock,
free-text stock identity, independent party balance, duplicated journal or schema
change was added. New route: `/inventory/direct-fabric-purchase`. Focused tests were
added but could not run locally because the available PHP CLI is 8.2.12 while Composer
requires PHP 8.3 or newer; PHP syntax checks and the 70-module Vite build passed.

Follow-up: the Inventory form now accepts multiple received lines/lots in one
supplier invoice. Existing meter-based processed fabric remains supported, while
counted ready textile components such as Dhank Dupatta use reusable material items
measured in PCS. Inventory now groups current quantities by item and expands each
total into its contributing lots, locations, quality and stock-history links. No
schema or independent quantity field was added.

## Inline customer creation for Sale orders (2026-11-10)

Added a permission-gated customer dialog to the Sale order customer picker. It
uses the existing Party validation and PartyManagementService to save the shared
party identity and customer role/profile, or assign the customer role to an
existing eligible party, then selects the customer and continues to the order
form. Payment terms, sales notes, and credit permissions follow the existing
Customers form. The POST endpoint is `sales.customers.quick-store`, gated by
`sales.customer.manage`; the dialog is available in the Sale order customer
picker. Changes are in PartyManagementController, the Parties routes,
SalesWorkspace, the Sales form, SALES.md and CHANGELOG.md. No tables or
migrations changed. PHP syntax checks, route listing and Blade compilation
passed; `git diff --check` passed. Pint's check reported formatting differences
in the two existing PHP files checked. Automated tests and interactive browser
verification were not run.

## Shared branded transaction PDF template (2026-11-10)

Refreshed the shared A4 transaction document layout used by Purchasing,
Processing, Production, Finished Goods, Sales and Finance PDFs/print views. It
organizes company branding, document number/status, transaction metadata, line
items, totals, notes and signature areas consistently. A configured company logo
is shown; a company-initials mark is used when no logo is configured. No routes,
permissions or database schema changed. Blade view caching and sample PDF
generation succeeded; HTML layout was visually reviewed. A local PDF rasterizer
was unavailable for direct PDF-page image inspection.

## Multi-warehouse dispatch source selection (2026-11-09)

The dispatch warehouse filter is optional. When blank, each dispatch line may
pick an eligible source position from any active internal warehouse; each option
shows its warehouse/location. Selecting a warehouse limits every line to it, and
changing the selection clears incompatible line sources. Posting validates the
warehouse restriction when present and continues to post exact per-position stock
and FIFO movements. Returns still require one receiving warehouse.

An additive migration makes `sales_dispatches.warehouse_id` nullable; existing
records are unchanged. Apply the migration before using an unrestricted or
multi-warehouse dispatch. Rollback is blocked once a null-warehouse dispatch is
saved. Direct dispatch and order-based dispatch both use this flow.

## Sales order labels (2026-11-09)

Renamed the Sales navigation tab to **Sale orders** and clarified the list,
creation heading and button labels. Internal document codes, routes and storage
remain unchanged.

## Party ledger tab (2026-11-09)

Added a **Party ledger** tab under Parties that opens the existing posted-journal
party statement with its party, account and date filters. It reuses FinanceReports
and the existing report view; access requires `accounting.finance.view`. No schema
or accounting posting behavior changed.

## Filtered stock summary (2026-11-09)

Added a compact summary above Inventory availability: internal company stock by
base unit, company-owned stock at contractor locations by vendor, and physical
suits in internal warehouses. The existing position table and movement links
remain unchanged. Search, warehouse and quality filters apply to both the
summary and detail table. Totals come from posted movement, reservation and
value histories; no schema or route changes.

## Sales list PDF/print actions (2026-11-06)

Added per-row **Download PDF** and **View / Print** links to Sales document
tables, so orders, dispatches, invoices and other Sales documents can be opened
or printed without first opening the detail page. Existing routes and PDF
generation are reused; no schema or permission changes. Blade compilation and
`git diff --check` passed. Automated tests and browser printing were not run.

## Finance navigation and voucher labels (2026-11-06)

Removed the repeated in-page Finance navigation; the global module/sidebar
navigation remains. Renamed payment/receipt actions and historical document
labels to **Cash payable voucher** and **Cash receipt voucher** across Finance
navigation, forms, lists, details and PDFs. Internal document codes, routes,
permissions, journals and balances are unchanged. Updated the configuration
seeder for new installations; no database migration or data rewrite is needed.
Removed the numbered Start here panel from the Finance overview and restored
Finance-specific form, table and panel styles in the application stylesheet,
keeping the existing layout without duplicate page navigation. PHP syntax,
Pint, Blade compilation, Vite build and `git diff --check` passed. Automated
tests and browser acceptance were not run.

## Direct sales dispatch follow-up (2026-11-06)

**Feature:** Sales > Dispatch now supports Direct dispatch with no sales order,
while preserving the order-based path. Direct dispatch uses released finished
stock, customer, warehouse, quantity and frozen unit price/discount. Posting
reuses the existing FIFO/COGS/unbilled-revenue source journal. Invoice is then
matched to dispatch, and Finance records/allocates any receipt through the
existing receipt flow. Direct dispatch is tagged on the list, document detail
and PDF. Existing credit hold/limit rules still apply.

**Files:** SalesService, SalesWorkspace, SalesController, SalesDispatchLine,
SalesDocument, Sales form/list/detail views, sales.js, SALES.md,
database/COMMERCIAL_FINANCE.md, CHANGELOG.md, TESTING.md.

**Schema/migration:** additive migration
`2026_11_06_000001_add_direct_wholesale_dispatch.php` makes dispatch and invoice
order-line references nullable; adds direct item/price/discount snapshots and a
dispatch source CHECK. No table count changes or existing data rewrite. Apply
this migration on hosting before enabling the feature. Rollback is unsafe after
direct dispatch history exists.

**Routes/permissions:** no route or permission changes; existing Sales manage,
confirm and view permissions govern both paths. **Checks:** PHP 8.4 syntax,
Pint, Blade compilation, Vite production build, focused route listing and
`git diff --check` passed. No automated tests were run. Browser interaction and
target MySQL migration have not been verified.
**Known limit:** dispatch, invoice and cash/bank receipt remain separate
documents; direct dispatch cannot bypass the configured customer credit hold or
limit and does not support immediate payment inside the dispatch transaction.

## Sales navigation deduplication (2026-11-06)

Removed the repeated in-page Sales navigation from Sales list, availability,
form, history, overview and document screens. The top Sales navigation remains
the single module switcher. No schema, route, or permission changes. Blade
compilation and focused diff checks passed.

## Searchable supplier bill receipt field (2026-11-05)

Supplier bills now search GRNs by receipt number/supplier and immediately load
the matching billable receipt lines. Multi-receipt bills remain supported. PHP
8.4 Blade view compilation passed; no schema or route changes. Browser interaction
and automated tests were not run.

## Searchable goods receipt order field (2026-11-05)

The receipt source field searches approved orders by order number and supplier
name, and selecting a match immediately loads its supplier, warehouse and lines.
Multi-order receiving and direct receipt remain available. PHP 8.4 Blade view
compilation passed. No schema or route changes; browser interaction and automated
tests were not run.

## Direct receipt without a purchase order follow-up (2026-11-05)

Goods receipts now support purchases made without an approved PO. The receiving
screen captures supplier, warehouse, stocked item/unit, quantities, actual cost
per base unit, lot/roll, location and a required reason stored in audit history.
Posting reuses the existing GRN stock/GRNI path, so supplier bills still match
the receipt and create the same single payable/open item. Returns continue to
reference the original receipt line. The existing nullable PO-line reference
was reused; no migration or new balance was added. PHP 8.4 syntax checks,
Pint, Blade view compilation and Purchasing receipt route listing passed. The
automated test suite was not run for this UX follow-up.
Details: [PURCHASING_UX.md](PURCHASING_UX.md).

## Direct module tabs follow-up (2026-11-03)

Added permission-aware horizontal module tabs below the application header. Each
tab opens its first operational list directly; the nested sidebars remain for
workflow-specific screens. Removed the long “Overview / Start here” entries from
module sidebars and redirected the old module-root overview URLs to their normal
work lists, preserving those route names for existing links. Dashboard workspace
cards now use the operational destinations. No schema changes. PHP 8.4 syntax,
Blade compilation and dashboard rendering passed; relevant routes were listed.
The top bar also shows a context-aware second row with only the selected
module's permitted submodule tabs. These reuse existing routes and permissions.

## Unified Party directory follow-up (2026-11-03)

Party maintenance now has a shared `/parties` list and create/edit form for
supplier, vendor and customer roles. One party identity can carry multiple roles;
existing role-specific profile settings, service capabilities, credit controls,
permissions and historical rate workflows remain on their established data model.
The directory shows permitted roles together with search/status filters and
edit/deactivate actions. Its Delete action deactivates every role atomically and
retains transaction/audit history; it does not hard-delete a party. Existing
Purchasing, Processing and Sales role URLs remain available for compatibility.
No schema/migration or independent party balance was introduced. Verification
is pending because the available PHP CLI is 8.2.12 while dependencies require
PHP 8.3+; PHP syntax checks passed for the edited controller and request.

## Physical Stock sidebar follow-up (2026-10-31)

The Physical Suit Stock sidebar is now a permission-aware dropdown for its existing
stock, processed-fabric and related action screens. No schema, posting or business
data changed. Focused verification passed 8 tests / 57 assertions; Blade cache,
Pint and diff checks passed. Browser review remains pending. Files, routes, limits
and suggested commit: [PHYSICAL_SUIT_STOCK.md](PHYSICAL_SUIT_STOCK.md).

## Separate clean local database (2026-10-30)

Created `irfan_textile_clean` with the existing 118-table schema, preserving exact
data in 44 master/setup tables and leaving 74 transaction/system tables empty.
Source `irfan_textile` fingerprints and the application's existing connection
were preserved. All 295 FK relationships passed orphan checks and Laravel reports
all 13 migrations as run on the new database. Full source SQL backup and private
verification evidence were saved. See [CLEAN_DATABASE.md](CLEAN_DATABASE.md) for
the retained data, checks, limits and optional future connection switch.

Follow-up: after rechecking all 74 empty tables, selected `irfan_textile_clean` in
the local `.env` and cleared configuration cache to resolve old entries appearing
through the original database connection. The original database remains preserved.

## Guided Finance follow-up (2026-10-29)

Implemented party-first payments, receipts and advance adjustments using existing
FinanceService commands. Exact-role/account unpaid and available-credit summaries,
automatic unique control choice, capped editable application suggestions and
cash/bank method defaults simplify daily entry. Advanced multiple allocations remain.
No migrations, new permissions or application business-data changes. Full files,
workflow, limits, commit suggestion and review readiness: [FINANCE_GUIDED_UX.md](FINANCE_GUIDED_UX.md).
Actual verification is recorded in TESTING.md; this remains within Phase 12.

## Physical Suit Stock follow-up (2026-10-28)

The authorized [Physical Suit Stock workflow](PHYSICAL_SUIT_STOCK.md) simplifies ready-suit
entry, adds processed-fabric inventory and dated customer deliveries/debit-credit
history. Existing stock/FIFO/journals remain authoritative; no migration or duplicate
balances. Production and packing remain under Advanced Manufacturing. The guide
records files, routes, ledger effects, deployment and limits; see TESTING.md for
verification results.

Final focused tests: **22 passed / 102 assertions**; Vite 69-module build,
four-route listing and 167 compiled-view syntax checks passed. No migration or
new grants are needed. Ready for operator review; interactive browser and exact
MySQL 8.4 checks remain pending. Source directory has no Git repository, so no
commit was made. Suggested commit and full report are in the workflow guide.

## Local activation and completion ? 2026-10-27

Implemented the authorized simplified Processing follow-up: Fabric Out/In, automatic
processed output identity, per-suit embroidery, separate laat/component evidence,
and atomic vendor-to-vendor handovers. Daily screens and sidebar are active; existing
advanced/Production workflows, PDF downloads and matched bills remain available.

Final focused regression: **51 tests / 340 assertions**. The additional independent
competing-handover race passed **1 test / 10 assertions**: **52 distinct tests / 350
assertions** across these final runs. Both existing/new Processing Edge desktop/mobile
harnesses, 69-module Vite build, changed-file Pint, Blade/route checks and documentation
link checks passed. This does not claim a full-system rerun. See TESTING.md.

The single additive migration ran locally as **batch 11** after a verified private
**293,632-byte SQL backup**. All **116 pre-existing table fingerprints** matched
(the pre-existing processing-service rows were compared separately from the new
configuration row). The new flow-history table is empty. Setup added the per-suit
embroidery service without creating a vendor, rate, user, grant or business transaction.
Seven real Processing GET pages returned 200 using the existing admin with in-memory
sessions. Local engine remains MariaDB 10.4.32; exact MySQL 8.4 and live operator
acceptance are still pending. Backup restore was not rehearsed.

Private evidence: `storage/app/private/backups/fabric-activation-state.json` and
`fabric-page-checks.json`. Full file inventory, four routes, migration impact,
operator guide, limits and suggested commit are in
[PROCESSING_FABRIC_FLOW.md](PROCESSING_FABRIC_FLOW.md). Physical base-unit stock
remains authoritative; component counts are receipt evidence, not a second stock
ledger. Tracked roll splitting and automatic complete-suit assembly remain outside
this follow-up. Ready for operator review; stop here.


## Processing follow-up ? 2026-10-27

The authorized [Fabric Out / Fabric In workflow](PROCESSING_FABRIC_FLOW.md) adds automatic
processed output identities, laat/component evidence, per-suit embroidery contracts
and atomic direct vendor handovers. Daily entry no longer requires manual routes
or jobs; historical and Production-linked workflows remain available. One additive
flow-history table and one service configuration preserve existing stock, journals
and permissions. Physical base-unit quantities remain authoritative; component
counts do not automatically create finished suits. Earlier Processing workflow
requirements below are historical where superseded by that guide.


## Phase 12 completion and local activation (2026-10-26)

Phase 12 is implemented and locally activated. It adds auditable accounts, bank/cash
configuration, opening and cash journals, payments/receipts, partial settlements,
controlled finance reversals, supplier-return credits, statements, bank
reconciliation, party statements and financial reports. Direct Confirm is retained;
Wholesale remains unable to access Finance.

The final full regression passed: **236 tests / 1,683 assertions**, zero errors,
failures or skips. A final focused Finance run after the reconciliation safeguard
passed **18 tests / 100 assertions**, including independent payment races, partial
receipts/payments, controlled reversals, supplier credits, source reconciliation,
closed periods, bank matching and authorization. Node browser-state tests passed
**32**, Vite built **69 modules**, and Blade route/cache checks passed.

Two additive migrations ran as batch 10 and created eleven approved tables. A fresh
private 264,744-byte SQL backup preceded activation. FinanceSetupSeeder added the
eight accounting permissions to the existing super-admin without creating a user,
bank account, balance or transaction. Sixteen local Finance pages returned 200;
pre-existing operational row fingerprints, documents and unrelated role grants were
preserved, and every new operational table is empty. Local DB is MariaDB 10.4.32;
exact MySQL 8.4 verification remains pending. See [ACCOUNTING_FINANCE.md](ACCOUNTING_FINANCE.md).

**Ready for Phase 12 code review and accountant/operator approval. Stop after 12.**
The Phase 11 report below is historical, not the active scope.


## Current Phase 11 completion and local activation (2026-10-26)

Phase 11 is implemented and locally activated. Stop after Phase 11. Wholesale
Sales uses shared Customer profiles and actual finished stock for orders/backorders,
credit limits, line reservations, partial dispatch, matched invoices, physical
returns, commercial credits, customer history, availability and A4 documents.
Guided separate screens, direct Confirm / optional draft preview and a Sales-only
Wholesale role preserve the agreed operator flow. Credit administration is separate.
Sales-only login defaults to Sales overview; the generic dashboard now shows
only authorized active workspaces, replacing obsolete Phase 3 placeholders.

One additive migration ran as **batch 9**: eleven approved operational Sales
tables plus nullable sales_order_line_id / composite order parent FK on existing
reservations. Application tables: **105** (106 including Laravel migrations).
Tax children, payments, settlements and general accounting/payroll CRUD remain
future. No existing stock/history reset or duplicated customer identity.
Full file inventory, table/route list, workflow, limits and all nine completion
report sections: [SALES.md](SALES.md).

Verification: full regression **220 passed / 1,585 assertions**, zero errors/
failures/skips, 2,361.69s, including 20 independent concurrency cases. Subsequent
final Sales/login/foundation suite **44 passed / 219 assertions**, 260.16s, covers
final frozen-account, required-field, reservation retry and Wholesale landing/
dashboard changes. Runs overlap; **222 distinct cases** are verified, not 264.
There are 24 new Sales cases and 20 existing foundation/identity cases in that
final suite. Node 32, Vite 69-module build, whole-repository Pint and 153 compiled
Blade/PHP checks passed. All six module browser harnesses passed desktop/mobile;
five new A4 documents independently rendered and visually reviewed.
Detailed browser/PDF/route evidence: [TESTING.md](TESTING.md).

Local activation followed a fresh private 236,429-byte SQL backup with completion
marker and SHA-256 checked. Scoped SalesSetupSeeder provisioned five document
types, five typed posting accounts, five new existing-admin permission grants
(seven total Sales permissions) and a new Wholesale role with six Sales-only
grants excluding credit administration. No user was created/assigned. Existing
unrelated role grants were preserved; two system grant audit events were added.

Nine actual local GET pages returned 200 using the existing admin with in-memory
sessions. All eleven new operational tables remain empty. Pre-existing operational
row counts and SHA-256 fingerprints of their original columns/PK-ordered rows,
including users, document payload/status, stock and journal history, match the
backup baseline. Document fingerprints encode binary payload hashes as HEX.
No user, password, .env, company profile, stock, cost, opening balance or business
transaction was fabricated/edited. Private evidence:
storage/app/private/backups/phase11-activation-state.json. Restore drill was not
performed. Local engine is MariaDB 10.4.32; exact MySQL 8.4 remains unverified.

**Ready for Phase 11 code review and operator approval**, subject to exact target
DB and accountant/operator acceptance of recognition, credit and return allocation
rules. No negative-stock/credit override, tax/payment/refund entry, serialized
package shipment or automatic posted-document void is claimed. Corrections use
returns/credits and order closure. Assign the real Wholesale user's role through
existing User Management; their credentials remain unchanged.

Older dated phase reports below are historical and superseded as current scope.

## Current Phase 10 completion and local activation (2026-10-26)

Phase 10 is implemented and locally activated. Stop after Phase 10. Finished
Goods adds versioned packing specifications, actual packing/full recovery,
container contents, finished stock quality/disposal, batch/per-suit actual costing,
current valuation, source trace and conversion/costing PDFs. Production completion
and Catalog SUIT variants are reused; output is never received twice. PACK is a
separate whole-count SKU with explicit contents, never a meter/SUIT conversion.

One additive migration created approved IP38-IP44's seven tables as batch 8:
product_pack_specs, product_pack_spec_lines, packing_orders,
packing_material_lines, packing_output_lines, packages and package_contents.
There are 94 application tables (95 including Laravel migrations). No existing
DDL/history rewrite was needed. Full file inventory, 16 routes/screens, operator
instructions and all nine completion-report sections are in
[FINISHED_GOODS_COSTING.md](FINISHED_GOODS_COSTING.md).

Full final regression: **198 tests / 1,433 assertions**, zero failures/errors/skips,
877.97s, including 15 independent concurrency cases. Node: 29 passed; Vite build:
68 modules; whole-repository Pint passed; 145 compiled Blade views linted; route
cache/list/clear passed. All five module browser harnesses passed desktop/mobile,
three new PDFs were independently rendered/visually reviewed and 234 relative
links passed. Detailed evidence is in [TESTING.md](TESTING.md).

A fresh private SQL backup (223,244 bytes, completion marker and SHA-256 checked)
preceded local migration. Scoped FinishedGoodsSetupSeeder added PACK/PK config
and four permissions to the existing active super-admin, preserving unrelated
roles and grants. Six actual local GET pages returned 200 with in-memory admin
sessions. Existing operational row counts and document status/payload-hash
fingerprint matched the backup baseline; seven new operational tables are empty.
No business stock/cost/document/user/password/.env/company profile was invented
or changed. Private evidence: storage/app/private/backups/phase10-activation-state.json.
Backup restore was not rehearsed. Local database is MariaDB 10.4.32.

**Ready for Phase 10 code review and operator approval** with exact MySQL 8.4 and
company/accountant acceptance pending. Limits: full-recovery unpack only, no
nested packs or serialized package shipping, no new expense/payroll/late-cost
adjustment editor. Posted source values supply costs; historic acquisition and
current carrying value are separate reports. Sales/Wholesale, payments, tax and
general accounting/payroll CRUD remain outside this phase.

All older dated phase reports below are historical and their stop/scope text is
superseded by this current Phase 10 entry.

## Approved local Phase 9 activation (2026-10-26)

The user explicitly requested applying the code and running the migration. The
existing Phase 9 implementation is now activated on the configured local
`irfan_textile` database (MariaDB 10.4.32). The approved migration ran as batch 7:
nine tables plus the nullable indexed Processing-job batch FK. A complete SQL
backup was created and its completion marker/size/SHA-256 checked first; it is
private under storage/app/private/backups, outside public assets and version control.
A backup restore drill was not performed.

New `ProductionSetupSeeder` provisions Production configuration and only the five
Production permission definitions/grants for the existing active super-admin.
It preserves other roles and existing grants, is repeatable, and audits new admin
grants as `production_permissions_granted` without creating a user or role.
Configuration, route and compiled-view caches were cleared.

Verification: seven actual local Production GET pages returned HTTP 200 using the
existing admin in an in-memory authentication/session context. Operational table
row counts and document status/payload-hash fingerprint match the pre-migration
baseline; other-role permissions are unchanged. One activation audit event was
added. The isolated setup/Production workspace suite passed **5 tests / 71
assertions**. Current suite has 178 cases; the earlier full/Production regression
counts below are historical runs, not a new 178-case full run.

Source additions: database/seeders/ProductionSetupSeeder.php and
tests/Feature/ProductionSetupTest.php. No business transaction, stock quantity,
password, .env or company profile was fabricated or edited. Exact MySQL 8.4 and
operator/accountant acceptance remain pending. Stop after this Phase 9 activation.

Updated: 2026-10-26 (Asia/Karachi)

## Current phase: Phase 9 Manufacturing and Production

The explicit user request authorizes Phase 9 after the completed Phase 8/admin UX
work. Implementation adds published recipe versions, frozen batch plans and actual
partial/final conversion through existing stock/FIFO/journal services. Physical
WIP, retained rejects, measured loss, actual cost inputs, configurable Processing
batch links, guided screens, history and batch/report PDFs are implemented.

One additive migration adds nine approved IP29-IP37 tables and one nullable indexed
Processing-job batch FK; 87 application tables in total. Legacy unlinked job
payload hashes are preserved. The initial implementation used only the isolated
test schema; the subsequently authorized local migration/configuration activation
is recorded above. No .env, credentials, business history or dependencies changed.

The full file inventory, migration impact, route list, operator guide, limits and
all nine required completion report sections are in [PRODUCTION.md](PRODUCTION.md).
Final checks are in [TESTING.md](TESTING.md). **Ready for code review / Phase 9
approval** with these passing checks:

- Full regression: 174 tests / 1,262 assertions, including 13 independent races.
- Subsequent final Production suite: 24 tests / 161 assertions, including three
  additional WIP-origin cases. Runs overlap; that review covered 177 distinct cases before the activation setup test.
- 26 Node tests; all four Catalog/Purchasing/Processing/Production Edge 156
  desktop/mobile browser runs; Vite build (67 modules); whole-repository Pint.
- 134 compiled Blade/PHP lint checks; route cache/list/clear (14 Production routes);
  220 relative links; batch/report PDFs independently rendered and visually reviewed.

The previous warehouse migration received Pint formatting only, with identical
DDL/data behavior. Earlier failed verification and corrections are documented;
there are no failing/skipped cases in the final runs above.

Packing, sales/wholesale transactions, payments, tax and general accounting/payroll
CRUD remain outside scope. Stop after Phase 9. Exact MySQL 8.4 checks and company
operator/accountant acceptance remain deployment prerequisites.

## Historical follow-up: simple admin confirmation and transaction PDFs

One admin operates Purchasing/Processing and a separate Wholesale operator must
remain restricted. The authorized follow-up implements direct Confirm on the
existing eight transaction forms, optional Save for later, one-action saved PO
confirmation, plain state/effect wording and direct next actions. Purchase order
submission/approval remains auditable but no longer needs separate admin screens.
Save, submission and posting are atomic with existing locks/hash/ledger checks;
failed confirmation rolls back preparation and effects together.

Proper A4 PDF attachments and clean printable documents are implemented for PO,
GRN, purchase return, supplier bill, processing job, dispatch challan, processing
receipt and contractor bill. Downloads are private, policy-protected and read-only.
Dompdf 3.1.6 plus four transitives is added without upgrading existing packages.
Two GET routes are added; existing print URLs now show clean documents. No schema,
new permissions, automatic grants, live accounts, .env or application data changes.

Final full regression: **153 tests / 1,111 assertions**, 427.33s, including all
**11 independent concurrency tests**. **21 Node tests**, Purchasing/Processing
Edge desktop/mobile smoke, Pint, Vite build (66 modules), Composer validation,
route cache/list/clear and lint of **125 compiled Blade templates** passed.
All eight actual PDFs and the long multipage draft opened/rendered independently;
representative layouts were visually reviewed. See [TESTING.md](TESTING.md) for
full/focused evidence and [SIMPLE_ADMIN_FLOW.md](SIMPLE_ADMIN_FLOW.md) for the guide
and all nine completion report sections. Ready for code review/operator acceptance.

Stop after this follow-up. Wholesale sales, payments/credits, manufacturing,
vendor opening-stock import and roll splitting remain outside scope. MySQL 8.4 and
live operator/accountant/printer acceptance remain outstanding. JPEG/text PDF
branding works locally; GD is needed for PNG/WebP logos.

## Previous follow-up: guided Textile master screens

The user requested simpler Textile item master entry and the same separate-screen
navigation as Processing/Purchasing. It is implemented: Textile master data now
contains Overview / Start here, Textile items, Item categories, Units of measure,
Designs, Colors, Finished product variants and Collections / seasons. Guided item
entry chooses type first, suggests compatible unit/stock settings, explains roll
tracking, requires fabric composition, collapses optional specifications and links
to a separate alternate-unit page and permitted next actions.

Existing seven classifications, exact unit conversions, frozen identity rules,
permissions, audit/transaction services and inventory/posting behavior remain.
No schema, permission, configuration seed or package change. Two new GET routes
bring Catalog to 11 registered route templates (41 concrete method/URL combinations
when the closed six-master parameter is expanded).

Final full regression: **140 tests / 910 assertions**, 403.15s, including all nine
independent Inventory/Purchasing/Processing race tests. **21 Node tests** passed.
Catalog, Purchasing and Processing Edge 155 desktop/mobile smoke passed; Catalog
also verifies live Alpine type changes, submitted field payloads, protected edits
and compatible alternate units. Pint, Vite build (66 modules) and route
cache/list/clear and lint of **123 compiled Blade templates** passed. See
[TESTING.md](TESTING.md) for evidence and
[TEXTILE_MASTER_UX.md](TEXTILE_MASTER_UX.md) for the operator guide, all nine
completion-report sections, changed files and suggested commit.

Ready for review of this authorized UX follow-up. Exact MySQL 8.4 and live operator
acceptance remain outstanding. No application DB migration/reset, business-data
seeding, .env or credential change was run. Stop here; no next business phase,
payments, manufacturing, vendor opening-stock import or roll splitting was started.

## Previous follow-up: guided Purchasing screens

The user requested the same separate-screen UX for Purchasing. It is implemented:
Purchasing now contains Overview / Start here, shared Suppliers, Purchase orders,
Goods receipts, Purchase returns, Supplier bills, Payable sources and Prices &
history. Typed list/create/review/edit/save URLs, source-first guidance, original
stock/remaining capacity, named filters and direct next steps are working.
Supplier payable links now open the bill document rather than using a journal ID.

Existing draft editing, submission/approval, partial receipts, multi-order/multi-GRN
preparation, physical returns, exact-cost matching and permission separation are
preserved. PurchasingService, PurchaseDocuments and accounting/posting services
are unchanged. No schema, seed configuration, package or new permission is added.
There are 25 new routes, 41 under Purchasing including six shared supplier routes.

Final checks: **131 PHPUnit tests / 836 assertions** (including all nine races),
**13 Node tests** (five Purchasing, eight Processing), final Purchasing and
Processing desktop/mobile Edge smoke passed. Pint, Vite build (65 modules), route
cache/list/clear and lint of **119** compiled Blade templates passed. See
[TESTING.md](TESTING.md) for evidence/commands and
[PURCHASING_UX.md](PURCHASING_UX.md) for the operator guide and all nine completion
report sections, changed files, route inventory and suggested commit.

Ready for review and approval of this Purchasing UX follow-up. Target MySQL 8.4
and live operator/accountant/printed-document acceptance remain outstanding.
No application DB migration/reset, business-data seeding, .env or credential edit
was run. Stop here; no next business phase, payments, supplier credit workflow,
Production, opening-vendor-stock import or roll-split feature has been started.

## Previous follow-up: Phase 8 guided Processing UX

The requested interface follow-up is implemented and ready for review. Processing
now has a collapsible sidebar category, separate setup/types/routes/jobs/dispatch/
receipt/custody/bill/payable/report screens, prerequisite guidance, scoped stock
choices, quantity/charge previews and direct next actions. Sidebar scrolling is
independent of long page content; the duplicate Dashboard link is removed.

No tables/migrations, packages, seed data or permissions are added. Nineteen
routes are added (39 under Processing including existing shared vendor routes).
Existing generic URLs, posting authorization, frozen rates, custody and immutable
ledger/journal protections remain. Existing whole-roll and correction limits apply.

Validation: full suite **120 tests / 726 assertions**; final focused follow-up
**10 tests / 103 assertions**; **8 Node tests**; final Edge desktop/mobile browser
smoke passed. Pint, Vite build, route cache/list/clear and lint of **116** compiled
Blade views passed. See [TESTING.md](TESTING.md) for actual scope/results and
[PROCESSING_UX.md](PROCESSING_UX.md) for the operator guide and all nine required
completion-report sections, files, URLs, limits and suggested commit.

Ready for code review and Phase 8 UX approval; exact MySQL 8.4 and live
operator/accounting/printing acceptance remain outstanding. No application DB
migration/reset, business-data seeding or .env/credential edit was performed.
Stop after Phase 8. Existing-vendor opening stock, pre-dispatch roll splitting,
Production, payments and later modules have not been implemented.

## Current state

**Phase 8 Processing and Contractor Management is implemented and ready for
code review and phase approval, subject to the stated deployment limits.** The explicit Phase 8 request supersedes the earlier Phase 7
scope. Earlier completion reports below remain historical. Laravel 13.38.0 / PHP
8.3.35, Node 24.12.0 and local MariaDB 10.4.32 are used. Exact MySQL 8.4 validation
remains outstanding.

Configurable versioned processing routes, frozen job rates/authorized negotiated
overrides, multi-vendor sequential stages, dispatch challans, exact-layer custody,
partial accepted/rejected returns, normal/abnormal loss costing, traced output
rolls, job progress/history/printing and exact-rate contractor bills/AP sources
are implemented. Existing Purchasing, Catalog, Inventory and Identity foundations
are preserved. Production/packing, sales, payments/tax and general GL/payroll CRUD
remain outside this phase.

Migrations define **78 application tables**, excluding migration bookkeeping:
68 through Phase 7 plus ten approved processing/custody/match tables. No application
.env edit, application DB migration/reset or business-data seeding was performed.
Install pending additive migrations/configuration on the intended connection
before use. Configuration creates no stock, users, passwords or jobs.

See PROCESSING.md for the operator flow, schema impact, costing rules and explicit
parallel-vendor, positive-output, direct-custody-transfer, reversal and basic-bill
boundaries. Stop after Phase 8; no later phase is authorized.

## Phase 2 mandatory completion report

### 1. Features implemented

- Laravel 13.38.0 application using Laravel's standard project structure and
  Composer PSR-4 autoloading, plus an `App\Modules\` namespace.
- Configurable MySQL connection through environment variables; English locale,
  Asia/Karachi display dates, UTC application timestamps and PKR presentation.
- Registry/provider loads route files inside Laravel's `web` middleware and
  resolves namespaced Blade views for Core, Identity, Parties, Catalog,
  Purchasing, Inventory, Warehouses, Processing, Production, FinishedGoods,
  Sales, Accounting, HRPayroll and Reporting.
- Responsive Blade ERP layout, Inter font assets, Alpine.js mobile navigation,
  reusable brand/flash components, login/logout session flow and generic error
  views.
- Framework `/up` endpoint, database-backed `/health` page and protected
  `/dashboard` shell. Business navigation is present as inactive future scope.
- Laravel Pint formatting scripts, PHPUnit feature tests, environment example
  and setup/development commands.

### 2. Files created and modified

Created the Laravel 13 foundation (`app`, `bootstrap`, `config`, `database`,
`public`, `resources`, `routes`, `storage`, `tests`, `vendor`-ignored setup,
`composer.json`/lock and Vite/npm manifests), module route/view scaffolds for all
14 modules, Identity login controller/routes, Core dashboard/health/layout, ERP
Blade components and error pages. Updated `AGENTS.md`, `README.md`, the Phase 1
schema status metadata, and project/development/testing/deployment/changelog
documentation. `.env` is local and gitignored.

### 3. Tables and migrations

One Laravel migration defines only the architecture-approved `users`,
`sessions` and `password_reset_tokens` tables. The `users` columns include
`is_active` and `last_login_at` per Phase 1. No business table was created or
migrated. No migration was run against the local database.

### 4. Routes and screens

- `GET /up`: Laravel liveness.
- `GET /health`: database connectivity health page.
- `GET /login`, `POST /login`, `POST /logout`: session authentication shell.
- `GET /`: redirect to dashboard; `GET /dashboard`: protected shell.
- Blade screens: login, dashboard, health, shared ERP layout, and 403/404/500
  error pages.

### 5. Tests and checks

- `php artisan test`: **8 passed, 17 assertions** (PHPUnit, PHP 8.3.35).
- `npm run build`: **passed** (Vite production build, local Inter font files and
  Alpine.js bundle).
- `php artisan route:list`: **passed**, 9 registered application/framework
  routes. `php artisan route:cache`, cached `route:list` and `route:clear` also
  passed.
- `composer dump-autoload`, Laravel package discovery, app key generation and
  `php artisan optimize:clear`: passed.
- `npm install alpinejs @fontsource/inter`: completed with **0 reported
  vulnerabilities** in npm's install audit.
- Database smoke query ran using Laravel's PDO MySQL driver against the local
  server, which identifies itself as **MariaDB 10.4.32**, not MySQL 8.4. No claim
  of MySQL 8.4 runtime validation is made.

### 6. Known issues and limitations

- The installed system runtime is PHP 8.2.12 and local database is MariaDB
  10.4.32. Phase 2 verification used an isolated PHP 8.3.35 runtime in the OS
  temp directory. Install PHP 8.3+ and MySQL 8.4 LTS for normal development and
  validate the schema/migrations on MySQL 8.4 before business-module work.
- `.env.example` targets a new `irfan_textile` MySQL database. The local ignored
  `.env` points to the existing `test` database only for read-only smoke checks;
  change it to your provisioned database before using the application.
- No account provisioning, password-reset UI, authorization roles/policies,
  operational module screens, or business transactions are in scope. Without an
  existing active user, the protected dashboard cannot be signed into yet.
- The database smoke test checks connection/query execution only; it does not
  run migrations or test MySQL 8.4-specific DDL behavior.

### 7. Updated documentation

Updated README setup, AGENTS phase authorization, approved Phase 1 architecture
status, project state, changelog, development phases, testing and deployment
documents. Architecture decisions and business rules remain unchanged; open
company policy gates remain explicit.

### 8. Suggested Git commit message

`feat: establish Laravel ERP foundation`

### 9. Phase readiness

**Ready for review and approval with the MySQL 8.4 validation limitation above.**
Phase 2 is complete. Do not start business CRUD or migrations until the user
requests the next phase.

## Phase 3 mandatory completion report

### 1. Features implemented

- Active-user session login/logout, login throttling, session regeneration,
  password hashing and reset-token flow with generic reset-request responses.
- User administration with active status, role assignment, strong password
  validation, immutable user history by deactivation, and protection against
  removal/deactivation of the last active system administrator.
- Separate `access_roles` and `permissions` authorization graph, module-keyed
  route middleware, Laravel policies, Form Request authorization, role/permission
  screens, and permission-delegation checks that prevent privilege escalation.
- One-time interactive `erp:admin:create` console bootstrap. It requires seed
  configuration, accepts no password argument, refuses noninteractive use, and
  refuses bootstrap once any account exists.
- Company singleton profile, address/contact details, validated timezone, logo
  upload to private local storage, company settings JSON key for the logo path,
  and an immutable PKR currency master entry.
- Financial-year and accounting-period management with cross-range overlap
  protection, company/year row locks, audit snapshots, period close/reopen, and
  year close only after contiguous full coverage by closed periods.
- Audit events for sensitive identity and setup changes. Snapshots omit
  passwords/tokens; model updates and deletion are rejected.
- Purchasing and inventory remain outside this phase.

### 2. Files created and modified

Created module models, Form Requests, controllers, middleware, policies, services,
views, the administrator bootstrap command, static permission/currency seeders,
factories and `tests/Feature/PhaseThreeIdentityAndSetupTest.php`. Modified the
Laravel base controller, `User` model/factory, module routes/provider setup,
permission configuration, `DatabaseSeeder`, `phpunit.xml`, company/dashboard/login
views and the Phase 2 layout. Updated `AGENTS.md`, README and the architecture,
schema, decisions, ERD, business-rules, migration, project-state, changelog,
development, PRD, overview, testing and deployment documents.

### 3. Tables and migrations

- Existing foundation migration `0001_01_01_000000_create_users_table.php`:
  `users`, `sessions`, `password_reset_tokens`.
- Added `2026_10_20_000001_create_identity_company_and_calendar_tables.php`:
  `currencies`, `companies`, `company_settings`, `access_roles`, `permissions`,
  `user_roles`, `role_permissions`, `financial_years`, `accounting_periods`,
  `audit_events`; it adds a boolean CHECK to the existing `users.is_active`.
- Phase 3's `currencies` table is one additive table beyond the Phase 1 design,
  constrained to PKR. `audit_events.document_id` FK waits for the future documents
  root. Migration rollback throws to protect configured and audit data.
- No purchase, stock, warehouse, processing, manufacturing, sales, journal or
  payroll tables were created.

### 4. Routes and screens

- Authentication: `GET/POST /login`, `POST /logout`, `GET/POST /forgot-password`,
  `GET /reset-password/{token}`, `POST /reset-password`.
- Identity: user list/create/update, role list/create/update, permission catalog
  under `/identity/*`.
- Core: company profile/settings at `/settings/company` and protected logo at
  `/settings/company/logo`.
- Accounting setup: financial years and periods at `/accounting/calendar` and
  the associated create/close/reopen actions.
- Blade screens: login, reset request/confirmation, users, roles, permissions,
  company settings, financial calendar, dashboard and shared layout.

### 5. Tests run and results

- `php artisan test`: **21 passed, 60 assertions** (including existing Phase 2
  route/database tests and Phase 3 auth, access, company, audit and calendar
  tests), using PHP 8.3.35 and isolated MySQL-driver database
  `irfan_textile_phase3_test`.
- The Phase 3 migration and constraints executed successfully against local
  MariaDB 10.4.32. MySQL 8.4 LTS was not available, so target-version validation
  remains outstanding.
- `php vendor/bin/pint --test`: passed.
- `npm run build`: passed (Vite production assets).
- `php artisan route:list --except-vendor`: passed, 29 routes.
- Existing `.env` database was not migrated or reset. PHPUnit now targets a
  dedicated test schema; the only database writes were in that isolated schema.

### 6. Known issues and limitations

- Validate the Phase 3 migration on MySQL 8.4 LTS before production. Current local
  server is MariaDB 10.4.32 and is not the authoritative target.
- Password-reset email requires production mail transport configuration. The
  local `.env.example` mailer is `log`, which writes the reset notification to
  application logs.
- The company logo uses private local storage. Production must configure durable,
  private storage and include it in backup/restore procedures; prior logo files
  are retained when replaced so audit snapshots do not point to deleted files.
- The July fiscal-year start is a configurable proposal, not an accountant-approved
  statutory policy. Calendar posting validation and all accounting documents are
  still future scope.
- The first-admin command's refusal conditions are automated; successful
  interactive operation needs a manual install rehearsal.
- Calendar overlap logic is covered functionally and serialized by parent-row
  locks; independent-connection contention tests remain future validation.
- The audit document FK is deferred until `documents` exists; changes require a
  later named FK migration after null-data verification.

### 7. Updated documentation

Updated `AGENTS.md`, README, `PROJECT_STATE.md`, changelog, development phases,
PRD, overview, architecture, database schema/decisions/ERD/business rules/migration
plan, testing and deployment instructions. D28 documents the PKR-only currency
master extension. Earlier Phase 2 completion details remain as a historical
report above.

### 8. Suggested Git commit message

`feat: implement authentication and company setup`

### 9. Phase readiness

**Ready for review and approval, with MySQL 8.4 migration validation and a
manual interactive bootstrap rehearsal remaining. Phase 3 is complete; stop here.**

## Phase 4 mandatory completion report

### 1. Features implemented

- Implemented one shared `parties` identity with Supplier, Vendor and Customer
  role assignments and one-to-one role profiles. A party can be selected from
  the other module to gain another role without creating another identity.
- Added party contacts and addresses, role-level activation/deactivation with
  audit snapshots, supplier screens in Purchasing, vendor screens in Processing
  and customer screens in Sales. Inactive roles remain listed and can be
  reactivated; no physical-delete route exists.
- Added vendor processing capabilities and effective-dated PKR rates. The
  `vendor_services` parent row is locked while checking/publishing rates;
  half-open overlaps are rejected, a current open rate may be closed
  prospectively for a successor, units must match the service, and rate records
  are immutable except that closure operation. Future processing jobs can select
  a dated rate and snapshot the source rate ID, unit and amount.
- Seeded Dyeing, Dan, Combined Dan/Dyeing, Embroidery, Pressing, Calendaring and
  Finishing. Fabric-length capabilities default to meters; Embroidery defaults
  to pieces/sets as an initial business assumption. Dyeing is PKR per meter.
- Added approved `units` and `payment_terms` masters because the Phase 1 party
  profiles and processing-rate FKs depend on them and they were not created in
  earlier phases.
- No purchase orders, processing jobs, inventory/warehouse movements,
  manufacturing, finished goods, sales invoices or accounting postings were
  implemented.

### 2. Files created and modified

Created the party migration, Eloquent models, transactional party/rate service,
Form Requests, controller, supplier/vendor/customer and rate Blade screens,
configuration seeder and Phase 4 feature tests. Updated module routes, shared
navigation, permission definitions, audit entity allowlist, project instructions,
README and architecture, PRD, schema, ERD, decision, business-rule, migration,
project-state, changelog, review, development-phase and testing documentation.

### 3. Tables and migrations

- Added `2026_10_20_000002_create_party_management_tables.php` with thirteen
  approved tables: `units`, `payment_terms`, `parties`, `party_role_types`,
  `party_roles`, `party_contacts`, `party_addresses`, `supplier_profiles`,
  `vendor_profiles`, `customer_profiles`, `processing_services`,
  `vendor_services` and `vendor_service_rates`.
- Foreign keys use restrictive deletion/update behavior, proper unique/index
  constraints and row-level checks. The migration is forward-only to protect
  identity and vendor-rate history. Existing application `.env` was not migrated;
  tests use the dedicated PHPUnit database.
- No operational document, stock, production, sales or ledger tables were added.

### 4. Routes and screens

- Supplier CRUD/deactivation: `/purchasing/suppliers`.
- Vendor CRUD/deactivation: `/processing/vendors`; service rate history and
  publication: `/processing/vendor-services/{vendorService}/rates`.
- Customer CRUD/deactivation: `/sales/customers`.
- All screens support indexed search, status filters, pagination, validation
  feedback and module permission checks. Deactivation retains records; role
  creation and profile consistency are transactional.

### 5. Tests and checks

- Full `php artisan test`: **24 passed, 91 assertions**. This includes shared
  supplier-to-vendor identity, rate overlap/successor behavior, permission
  denial, screen rendering and all Phase 2/3 tests.
- Party migration and constraints successfully executed by `RefreshDatabase`
  against local MariaDB 10.4.32 through PDO MySQL. MySQL 8.4 has not been
  exercised.
- `php vendor/bin/pint --test`: passed.
- `php artisan route:list --except-vendor`: passed, 49 routes.
- `php artisan view:cache`: passed.
- `npm run build`: passed (Vite production assets).
- Existing `.env` application database was not migrated, reset or cleared.

### 6. Known issues and limitations

- Validate the migration and constraints on MySQL 8.4 LTS before production;
  MariaDB 10.4.32 is not the authoritative database target.
- Vendor-rate concurrency uses a parent-row lock, but separate-connection race
  tests remain future validation. Job-date invalidation checks and rate snapshots
  belong to the future Processing Job phase because no processing jobs exist yet.
- `PartyConfigurationSeeder` uses first-create semantics to avoid changing a
  used unit or service billing basis on repeated seeding. Initial billing
  conventions, especially Embroidery per piece/set, should be confirmed before
  rate entry. Service catalog maintenance UI is not part of this phase.
- Cross-row role/profile type consistency is enforced by the transaction
  service; direct SQL writes bypass that application invariant.

### 7. Updated documentation

Updated `AGENTS.md`, README, schema table specifications, party ERD, database
decision D29, business rules, migration ordering, project overview, PRD,
architecture, database review, testing, development phases, changelog and this
project state. Documentation distinguishes the implemented party slice from
future purchasing/processing/sales/accounting transactions.

### 8. Suggested Git commit message

`feat: implement shared party and vendor rate management`

### 9. Phase readiness

**Ready for approval.** MySQL 8.4 validation and an independent-connection rate
concurrency test remain known follow-up checks. Phase 4 is complete; do not
start another phase until explicitly requested.

## Phase 5 mandatory completion report

### 1. Features implemented

- Textile master maintenance for units, hierarchical categories, raw grey/kora
  and processed fabric, materials/consumables, packaging, finished suit SKUs,
  scrap and nonstock service items. SKUs/status are maintained under audit.
- Typed fabric composition/weave/width/GSM definitions, design/collection labels,
  colors and positive-piece finished product variants. One finished SKU maps to
  one design/color/configuration; collection browsing uses designs.season.
- Meter fabric measurement, whole SUIT/PCS/SET and other unit definitions,
  item-specific compatible conversions, exact BCMath calculations and rejection
  of fixed roll lengths, cross-dimension factors and component-piece-to-suit
  conversion. Count precision and output precision are checked without floats.
- Shared responsive Blade list/read/create/edit forms, category/type/status/
  collection filters, pagination and contextual validation. Unit conversions
  are maintained on item details. View-only users cannot reach write actions.
- CatalogPolicy, Form Requests, transactional CatalogService, company-row tree
  mutex, protected referenced identities, audited changes and deactivation.
- Reference seeders and eight relational factories. No quantity/opening-stock
  input, balance column, inventory ledger or future operational workflow.

### 2. Files created and modified

Created:

- `database/migrations/2026_10_21_000001_create_textile_catalog_tables.php`.
- `app/Models/CatalogMaster.php`, `ItemCategory.php`, `Item.php`,
  `ItemUnitConversion.php`, `FabricSpecification.php`, `Design.php`, `Color.php`,
  `ProductVariant.php`; extended the existing `Unit.php`.
- `app/Modules/Catalog/CatalogRegistry.php`, `Services/CatalogService.php`,
  `Http/Controllers/MasterDataController.php`, `Http/Requests/SaveMasterRequest.php`
  and `SaveConversionRequest.php`; `app/Policies/CatalogPolicy.php`.
- Catalog `Resources/views/masters/{nav,index,form,collections}.blade.php` and
  `resources/views/components/erp/master-field.blade.php`.
- Factories for Unit, ItemCategory, Item, ItemUnitConversion,
  FabricSpecification, Design, Color and ProductVariant;
  `database/seeders/CatalogConfigurationSeeder.php`;
  `tests/Feature/TextileMasterDataTest.php`.
- `docs/TEXTILE_MASTER_DATA.md` (functional guide, implemented schema and review).

Modified Catalog routes, AppServiceProvider policy registration, permission
configuration, audit allowlist, ERP navigation, Tailwind module view scanning,
DatabaseSeeder, composer.json/lock (ext-bcmath only; package versions unchanged),
README, AGENTS and the documentation listed below. No .env file was changed.

### 3. Tables and migrations

One additive, forward-only migration creates seven approved tables:
`item_categories`, `items`, `item_unit_conversions`, `fabric_specifications`,
`designs`, `colors`, `product_variants`. It uses existing units, matching FK types,
restrictive relations, unique SKUs/design-color-configuration keys, explicit
indexes, exact decimals and row checks. No existing table or production data was
reset. Phase 2-5 migrations define 33 tables; planned operational tables remain
architecture only. Full columns/defaults/indexes are in TEXTILE_MASTER_DATA.md.

### 4. Routes and screens

- `/catalog/{master}` for units/categories/items/designs/colors/variants:
  GET list, GET create, POST store, GET detail, GET edit, PUT update.
- `/catalog/collections`: collection-label browsing and links to filtered designs.
- POST `/catalog/items/{item}/conversions` and PUT
  `/catalog/items/{item}/conversions/{conversion}` for scoped conversion factors.
- Nine parameterized route definitions; 58 total application routes excluding
  vendor routes. All use auth/active-user and catalog permissions. There are no
  physical-delete endpoints.

### 5. Tests and checks

- `php artisan test`: **39 passed, 241 assertions**, including 15 Phase 5 tests
  and all earlier tests. Factories, HTTP/service validation, measurements,
  cycles, variant keys, filters/pagination, read-only access, audit snapshots,
  schema FK/CHECK rejection and stock-quantity absence were exercised.
- Runtime: PHP 8.3.35, Laravel 13.38.0, PDO MySQL against MariaDB 10.4.32.
  Migration writes ran only in the dedicated `irfan_textile_phase3_test` schema.
  A read-only query confirmed the available database version. Application .env
  migrations were not applied or reset by this phase.
- Pint formatting/check: passed. Composer strict validation and platform checks:
  passed, including ext-bcmath. Composer lock refresh changed no package versions.
- Blade view cache, route cache/cached listing/clear: passed. Route cache was
  cleared after verification. Vite production build: passed.

### 6. Known issues and limitations

- MySQL 8.4 target DDL validation and independent-connection mutex/race testing
  remain outstanding; the current server is MariaDB 10.4.32.
- Collections are season labels, not separately identified records with custom
  metadata. Configurable typed attributes follow the approved schema; no EAV or
  arbitrary attribute-table extension is included.
- Inventory must extend item identity freezing to stock usage, snapshot factors
  on document lines and implement quantity ledgers before stock posting. No
  master record is a source of stock quantity.
- Catalog writes serialize on the company row; this deliberately favors safe
  low-frequency master maintenance. Company setup is required before edits.
- Install the migration and configuration seeders on the intended application
  connection using normal migrate/db:seed commands to enable these screens.

### 7. Updated documentation

Updated README, AGENTS, project overview, PRD, architecture, schema index and
CORE_CATALOG status, ERD, business rules, database decisions D30/D31, migration
plan, review, development phases, testing, deployment, changelog and project
state. Added TEXTILE_MASTER_DATA.md with exact implementation mappings,
constraints, measurement examples, lifecycle and review checklist.

### 8. Suggested Git commit message

`feat: implement textile catalog and product master data`

### 9. Phase readiness

**Ready for review and approval**, with the database-target and concurrency
limitations above. Phase 5 is complete. Stop here; Inventory/Phase 6 is not
authorized until explicitly requested.

## Phase 6 mandatory completion report

### 1. Features implemented

Multiple warehouses/storage locations; company-owned contractor custody using
existing vendor roles; grey fabric lots and unique tracked rolls; immutable stock
movements and FIFO allocation/value history; evidenced opening stock, count
gains/losses, damage/write-off issues; warehouse/transit transfers; availability
and reservations; audited quality control; draft/version/post/cancel/reverse
lifecycle; unique posting keys and locked numbering; concurrency-safe stock
checks; balanced opening/variance journals; stock/ledger/printable reports;
reconciliation and guarded rebuilding of derived projections. No purchasing,
processing jobs, manufacturing or sales workflows were introduced.

### 2. Files created and modified

Created:

- `database/migrations/2026_10_21_000002_create_warehouse_and_inventory_tables.php`.
- `app/Models/{InventoryRecord,InventoryHistory,InventoryDocumentPart,Document,
  DocumentType,DocumentSequence,DocumentStatusEvent,Warehouse,WarehouseLocation,
  StockLot,FabricRoll,StockPosition,StockBalance,StockMovement,StockCostLayer,
  InventoryLayerAllocation,InventoryValueEntry,InventoryCostLink,StockReservation,
  InventoryAdjustment,InventoryAdjustmentLine,InventoryTransfer,
  InventoryTransferLine,LedgerAccount,CostCentre,PostingAccount,JournalEntry,
  JournalLine}.php`.
- `app/Modules/Inventory/Services/{InventoryGuard,InventoryService,StockLedger,
  InventoryInquiry}.php`, `Support/Decimal.php`,
  `Http/Controllers/InventoryController.php`,
  `Http/Requests/{SaveInventoryRequest,InventoryActionRequest}.php` and
  `Resources/views/{nav,stock,documents,form,show,movements,reconcile}.blade.php`.
- `app/Modules/Warehouses/Services/WarehouseService.php`,
  `Http/Controllers/WarehouseController.php`,
  `Http/Requests/SaveWarehouseRequest.php`,
  `Resources/views/{index,form}.blade.php`.
- `app/Policies/{InventoryPolicy,WarehousePolicy}.php`;
  `database/factories/{WarehouseFactory,WarehouseLocationFactory}.php`;
  `database/seeders/InventoryConfigurationSeeder.php`.
- `tests/Feature/{InventoryTest,InventoryConcurrencyTest}.php`;
  `tests/Support/{InventoryFixtures,inventory_worker}.php`;
  `docs/WAREHOUSES_INVENTORY.md`.

Modified both module `Routes/web.php` files, Core layout/navigation,
Core AuditLogger, Accounting FinancialCalendarService, Catalog CatalogService,
AppServiceProvider, erp_permissions config, DatabaseSeeder and the Phase 5 test
assertion that now checks item-master quantity absence instead of absence of the
new separate stock ledger. Documentation changes are listed in section 7.
No packages, credentials or `.env` contents changed; no Git repository was
initialized. Build output remains ignored by the existing project configuration.

### 3. Tables and migrations

One additive forward-only migration defines 25 approved tables, bringing the
application total to 58, excluding migration bookkeeping. Full inventory, order,
constraints and minimum accounting dependencies are in WAREHOUSES_INVENTORY.md.
Existing audit-document FK is completed; the unused future employee journal
column is NULL-only until its real FK can be added. No production data was reset
or application migration applied. Tests install only in the isolated schema.

### 4. Routes and screens

17 new route definitions: five warehouse/setup routes and twelve inventory
routes. There are 75 application route definitions excluding vendor routes.
Screens cover warehouse/location setup, stock availability by lot/roll/custody,
document list/create/edit/review and lifecycle actions, stock movement history,
printable stock/documents, reservations, quality and reconciliation. Actual
paths and permission boundaries are in WAREHOUSES_INVENTORY.md.

### 5. Tests and results

- Full `php artisan test --compact`: **60 passed, 388 assertions** (final rerun).
- Three actual independent-PHP/PDO races passed: competing issues accept one
  issue without overdrawing; duplicate simultaneous posting creates one stock
  effect/journal; competing reservations cannot overcommit.
- Pint formatting/check, Composer strict validation/platform checks, Vite build,
  Blade cache compilation, route cache/cached route listing/clear passed. Caches
  were cleared after compilation checks. No dependencies were added.
- PHP 8.3.35 / Laravel 13.38.0 / PDO MySQL, local MariaDB 10.4.32. All migration
  writes were restricted to `irfan_textile_phase3_test`. No MySQL 8.4 validation
  or interactive browser/device acceptance is claimed.

### 6. Known issues and limitations

Validate exact MySQL 8.4 DDL/runtime before production. The conservative company
mutex serializes inventory writers; assess throughput before expanding load.
Obtain accountant/operations acceptance of seeded stock accounts and opening
evidence. Reservations require explicit audited release after expiry. Transfers
move tracked rolls whole; splitting/joining and related lineage are future work.
Contractor custody is location-based, without processing-job return matching.
Receipt/issue workflows cover openings/counts/disposal only; procurement, production,
packing, sales, late-cost and general accounting/payroll remain unimplemented.
Browser/device acceptance of Alpine multi-line forms is still outstanding.

### 7. Updated documentation

AGENTS.md, README.md, PROJECT_OVERVIEW, PRD, ARCHITECTURE, DATABASE_SCHEMA, ERD,
DATABASE_DECISIONS (D32), BUSINESS_RULES, DEVELOPMENT_PHASES, PROJECT_STATE,
CHANGELOG, TESTING, DEPLOYMENT, MIGRATION_PLAN, DATABASE_REVIEW and all three
`docs/database/` domain chapters. Added WAREHOUSES_INVENTORY.md with operating
steps, permissions, schema inventory, lifecycle, reversal/rounding/locking
contracts, migration impact, files/routes and review checklist. Historical phase
reports remain intact and are explicitly identified as historical.

### 8. Suggested Git commit message

`feat: implement warehouse and transactional inventory ledger`

### 9. Phase readiness

**Ready for code review and phase approval with the stated MySQL 8.4 and browser
acceptance limitations; not a claim of production acceptance.** Install pending
additive migrations/configuration on the intended connection before using the
screens. Phase 6 stops here. Do not begin the next phase without explicit request.

## Phase 7 mandatory completion report

### 1. Features implemented

Shared-Supplier purchase orders and lines; submission, approval/return-to-draft
and closure of unfulfilled commitments; partial GRNs with accepted/rejected
quantities, supplier challans, original lots and tracked rolls; entirely rejected
delivery evidence; zero accepted-quantity over-receipt tolerance; bounded physical
supplier returns; partial exact-cost receipt matching and basic AP source bills;
price/history filtering; printable purchase orders; source movement references;
policies/Gates, fresh service authorization, atomic/idempotent posting and
independent database race tests. No separate supplier identity or duplicate
inventory/payable balance master was introduced.

### 2. Files created and modified

Created:

- `database/migrations/2026_10_21_000003_create_purchasing_tables.php`.
- `app/Models/{PurchaseOrder,PurchaseOrderLine,GoodsReceipt,GoodsReceiptLine,
  PurchaseReturn,PurchaseReturnLine,PurchaseInvoice,PurchaseInvoiceLine,
  PurchaseInvoiceReceiptMatch,PartyOpenItem}.php`.
- `app/Modules/Purchasing/Services/{PurchasingService,PurchaseDocuments}.php`;
  `Http/Controllers/PurchasingController.php`;
  `Http/Requests/{SavePurchaseRequest,PurchaseActionRequest}.php`;
  `Resources/views/{nav,index,form,show,history,payables}.blade.php`.
- `app/Modules/Accounting/Services/SourceJournal.php`;
  `app/Policies/PurchasingPolicy.php`;
  `database/seeders/PurchasingConfigurationSeeder.php`.
- `tests/Feature/{PurchasingTest,PurchasingConcurrencyTest}.php`;
  `tests/Support/{PurchasingFixtures,DatabaseRace}.php`;
  `docs/PURCHASING.md`.

Modified:

- Purchasing module routes; `app/Providers/AppServiceProvider.php` Gates;
  `config/erp_permissions.php`; `database/seeders/DatabaseSeeder.php`.
- `app/Models/JournalLine.php` source-document/party relationships;
  Accounting FinancialCalendarService sequence initialization;
  Inventory InventoryService shared journal/scoped root handling;
  InventoryController and movement view for owning-document references;
  CatalogService operational item identity guards.
- Core Blade layout navigation; `resources/css/app.css` print rules;
  `tests/Feature/InventoryConcurrencyTest.php` shared race harness;
  `tests/Support/inventory_worker.php` purchasing worker support.
- Documentation listed in section 7. No new package, credential, application
  `.env` change, Git initialization or production reset.

### 3. Tables and migrations

One additive forward-only migration creates ten approved tables: purchase_orders,
purchase_order_lines, goods_receipts, goods_receipt_lines, purchase_invoices,
purchase_invoice_lines, purchase_invoice_receipt_matches, purchase_returns,
purchase_return_lines and party_open_items. Application schema total is 68 tables,
excluding migration bookkeeping. Existing stock/documents/journals/parties are
reused. InnoDB, DATETIME(6), exact decimals, restrictive candidate-key FKs,
short deterministic names, unique movement/control source keys and CHECKs apply.
Future tax and processing dimensions are blocked with NULL-only/stock-only subset
checks pending real prerequisite FKs; migration impact is documented in D33.
No application migration/reset was run; test DDL writes use the isolated schema.

### 4. Routes and screens

Ten new route definitions: purchase document list/create/store/show/edit/update,
print, lifecycle POST action, price/history and payable-source inquiry. There are
85 application routes excluding vendor routes; existing shared Supplier screens
remain under /purchasing/suppliers. Forms cover approval, partial GRN/rejection,
returns and matched bills. Lists have filtering/pagination; print hides navigation
and actions. Inventory movement references link to the owning purchasing document
only with purchasing view permission. Exact URLs are in PURCHASING.md.

### 5. Tests and results

- Final `php artisan test --compact`: **78 passed, 513 assertions**; this
  includes 16 Phase 7 functional tests and two new independent-process races,
  together with all 60 prior tests and the three existing inventory races.
- Pint check, Composer strict validation/platform checks, Vite production build,
  Blade view cache and route cache/cached listing/clear: passed. Compilation
  caches were cleared after verification. No package versions were changed.
- 85 application routes excluding vendor routes; ten new Purchasing definitions.
- Documentation UTF-8, Markdown fence and document-link checks: passed.
The new functional tests cover full/partial and duplicate receipt, approval and
closure, rejection evidence, supplier-role validation, conversion/price snapshots,
bill matching/ref uniqueness/variance rejection, returns and original AP/GRNI
semantics, roll identity, reservations, HTTP lifecycle/permissions, schema shape,
views/printing/history and cross-module endpoint isolation. Actual synchronized
PHP/PDO processes test competing GRNs and competing bills; both scenarios passed.
All DDL/test writes use irfan_textile_phase3_test; no MySQL 8.4 runtime or browser
acceptance result is claimed. No new dependency/package was required.

### 6. Known issues and limitations

MySQL 8.4 migration/runtime validation remains outstanding; tests use MariaDB
10.4.32 with PHP 8.3.35 and Laravel 13.38.0. Dynamic forms and print pages have HTTP
render checks but still need browser/device acceptance. Confirm accountant
acceptance of GRNI/AP/return-clearing accounts before live use. Company-first
locking intentionally serializes writers.

Basic bills support stock-only exact receipt cost, zero tax and zero rounding.
Price variance/late cost, processing/service/expense bills, supplier credit notes,
payments, settlements, full AP aging and posted purchasing reversals are not
implemented. Physical returns on billed receipts leave AP intact pending a future
credit; complex partially billed return reconciliation may reject further basic
matching until that workflow exists. Cancelled bill references remain reserved.
Direct PO-less receipts are now available as a documented follow-up. Over-receipt
overrides, post-approval amendments, finished-goods purchasing and roll split/join
remain unavailable. Replacements require a new order.

### 7. Updated documentation

AGENTS.md, README.md, PROJECT_OVERVIEW, PRD, ARCHITECTURE, DATABASE_SCHEMA, ERD,
DATABASE_DECISIONS D33, BUSINESS_RULES BR15, DEVELOPMENT_PHASES, PROJECT_STATE,
CHANGELOG, TESTING, DEPLOYMENT, MIGRATION_PLAN, DATABASE_REVIEW and all three
`docs/database/` chapters. PURCHASING.md documents usage, table inventory,
authorization/lifecycle, zero tolerance, conversions, source-journal/AP contracts,
returns, files/routes, validation and review checklist. Earlier reports remain
historical; later modules remain architecture only.

### 8. Suggested Git commit message

`feat: implement supplier purchasing and receipt-matched payable sources`

### 9. Phase readiness

**Ready for code review and phase approval**, subject to the stated
MySQL 8.4, browser acceptance and basic-bill scope limits. This is not a claim of
production acceptance. Install pending additive migrations/configuration on the
intended connection before using the screens. Phase 7 stops here. Do not proceed
to processing jobs or another phase without an explicit request.

## Phase 8 mandatory completion report

### 1. Features implemented

Configurable service types and immutable route versions/stages; shared Vendor
assignments and historical job rate snapshots; audited negotiated overrides;
approved jobs; FIFO dispatch challans; company-owned contractor custody;
partial accepted/rejected receipts and rejected-fabric re-dispatch, including
later stages; normal/abnormal loss reconciliation/costing; new output lots/rolls
and physical lineage; job progress and execution/bill history; print views;
exact-accrual partial contractor bills and shared AP source records. Added
permission middleware, processing policies, service authorization, company mutex,
UUID/version/payload guards, quantity/precision validation and audit events.

### 2. Files created and modified

See [PHASE_8_FILES.md](PHASE_8_FILES.md) for the complete source/documentation
manifest. Principal additions: Processing module services/controller/requests,
nine Blade templates/partials, ten Eloquent models, ProcessingPolicy, one route
factory, additive migration, configuration seeder and four test/support files.
Integration changes cover the existing module route file, permission catalog,
provider gates, calendar sequence setup, audit allowlist, stock issue guard,
source links/navigation, prospective vendor rate safety, stock price-history
filtering, DatabaseSeeder and shared race worker. Other listed prior source
changes are formatter-only; there are no new dependencies or .env edits.

### 3. Tables and migrations

One forward-only migration: 2026_10_21_000004_create_processing_tables.php.
It adds processing_route_versions, processing_route_steps, processing_jobs,
processing_job_steps, processing_dispatches, processing_dispatch_lines,
processing_receipts, processing_receipt_lines, fabric_roll_lineage and
purchase_invoice_processing_matches. It adds the real deferred invoice job-step
FK and expands the stock-only invoice CHECK to permit processing matches.
Existing stock rows remain valid; no data is deleted, reset or reclassified.

### 4. Routes and screens

Twelve new routes under /processing: document index/create/store/show/print,
post/cancel action, route index/store/publish, service-type store, custody and
receipt/payable reports. Shared /processing/vendors and capability rate routes
remain owned by Parties and are reused. Screens include route/type setup, job
stage/vendor/rate preparation and approval, dispatch challans, inspected partial
receipts/rejected returns, exact-rate contractor bills, progress/history and
print views, custody reconciliation and original payable sources.

### 5. Tests run and results

- Final complete PHPUnit suite: **110 passed, 625 assertions**, 5m 17s, using
  PHP 8.3.35 and the isolated irfan_textile_phase3_test MariaDB database.
- This includes 32 Processing tests (21 lifecycle/HTTP/authorization/cost/range,
  seven route/configuration and four independent-PHP/PDO race tests) and all
  78 earlier regression tests. All nine Inventory/Purchasing/Processing race
  tests are included. The four final numeric/unit/calendar checks also passed
  separately (four tests, seven assertions).
- Pint --test app database tests config: passed.
- Composer validate --strict and check-platform-reqs: passed; no dependencies added.
- Final npm run build: passed (Vite 7.3.7, 63 modules).
- Route cache compilation and cached route listing: passed, 20 Processing routes
  including eight existing shared vendor/rate routes; route cache cleared.
- Blade cache compilation and PHP syntax checking: passed for 112 compiled PHP
  templates; compiled views cleared afterward. Rendered form/show/print/report
  screens and denied backend access are covered in the full suite.
- Relative documentation link check: passed.

An intermediate print-template syntax error was corrected; the final complete
suite and compiled-template checks are green. No application database migration,
reset, user/password creation or business-data seeding was performed. Exact
MySQL 8.4 and interactive browser/printed-page acceptance remain unexecuted.

### 6. Known issues and limitations

Exact MySQL 8.4 validation, interactive browser/mobile/printing and accountant
acceptance remain required. Approved schema assigns one vendor per route stage
per job; parallel vendors use separate jobs. Physical stages retain a common
base unit; PCS embroidery billing records a separate evidenced count. Receipts
require positive usable output; total-loss-only closure is not enabled. Fabric
returns through internal storage before another contractor dispatch. No posted
processing reversal/correction UI, tax/variance/late-cost engine, supplier credit,
payments/settlements, Production or sales implementation is claimed. Drafts have no edit screen; job/challan/receipt drafts may
be cancelled/recreated. Contractor bill references remain reserved, including
cancelled drafts; reference corrections need a reviewed amendment workflow.
Posted history must never be edited or bypassed with
inventory adjustments. See PROCESSING.md for the exact operating boundary.

### 7. Updated documentation

AGENTS.md, README, PROCESSING.md, PHASE_8_FILES.md, PROJECT_STATE, project overview,
PRD, architecture, database schema/ERD/decisions D34/review, business rules,
migration/development plans, changelog, testing/deployment, earlier operating
guides and the three detailed architecture specification chapters. Architecture
outside the implemented subset remains design only.

### 8. Suggested Git commit message

`feat: implement configurable textile processing and contractor custody`

### 9. Phase readiness

**Ready for code review and Phase 8 approval**, subject to the documented
MySQL 8.4, browser/printing, accounting and operational boundaries. This is not a
claim of production acceptance. Install pending additive migrations/configuration
on the intended connection before using Processing. Stop after Phase 8; no
Production or later phase was started or is authorized.
# Textile item edit and guarded delete (2026-12-01)

Textile Items now expose manager-authorized Edit and Delete actions on the list.
Edit continues to use the existing Catalog validation and protected-identity rules.
Delete is intentionally limited to unused standalone items: shared textile
definitions and references from purchasing, inventory, processing, production,
finished-goods specifications or sales block deletion and direct the operator to
mark the item inactive instead. Successful deletion removes the item's fabric
specification and unit conversions in one transaction and records an audit event.
No schema change or new business phase was introduced.
# Purchasing, Processing and Sales draft maintenance (2026-12-01)

Purchasing continues to provide full draft editing and now provides an explicit
Delete draft action. Processing and Sales saved entries also provide Delete draft.
Deletion uses each module's existing locked cancellation service, so unfinished
records leave active work while their document number/reference and audit history
remain available. Confirmed documents never expose Edit/Delete because their
stock, custody, journal and party-open-item effects are immutable; corrections
continue through returns, credits and reversals. Fabric Out/In drafts retain their
existing dedicated editor. No schema or SQL deployment change was required.
