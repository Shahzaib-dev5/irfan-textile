# Changelog

## 2026-12-22 - Grey fabric sale invoice

- Added a Sales entry for stock-neutral grey fabric invoices. Quantity and rate
  use the Textile Item base unit.
- Added an inline grey fabric catalog form that selects the new item on the
  invoice while preserving the entered lines.
- Reused Direct Sale receipts, customer settlements and invoice corrections,
  and added a voucher link for authorized Finance viewers.
- Added the grey fabric invoice classification with a matching manual SQL file.

## 2026-12-18 - Inventory availability export

- Added branded A4 PDF download and print options to Inventory availability.
- Hid zero-on-hand stock positions and summary entries from the availability
  screen and report.

## 2026-12-18 - Ready suit availability PDF

- Added A4 stock availability download and print options to Physical suit
  stock. The report repeats company details and column headings on
  continuation pages.

## 2026-12-18 - Warehouse sales workspace

- Redesigned warehouse sale entry with automatic customer loading, stock line
  totals, and a link to the searchable warehouse sales list.
- Added draft editing and cancellation, plus authorized reversal and replacement
  for eligible confirmed sales.

## 2026-12-18 - Warehouse sale invoices

- **Sell warehouse stock** and **Direct dispatch** post a linked invoice on
  confirmation, then return to the warehouse sales list, including when
  confirming a saved draft.

## 2026-12-17 - Multiple ready suit items

- Added **Add line** to ready suit entry so multiple opening or newly made suit
  items can be confirmed together.

## 2026-12-15 - Ledger export dates and descriptions

- General ledger and Party statement print previews and PDFs show dates as
  DD/MM/YYYY and omit module labels from transaction descriptions.

## 2026-12-14 - Ledger export amounts

- Removed plus and minus signs from amounts in ledger print and PDF exports.

## 2026-12-14 - Direct bill confirmation

- Confirming a new Direct Supplier Bill or Direct Vendor Bill returns to its
  bill list and shows a confirmation message.

## 2026-12-14 - Money Transfer

- Added an internal cashbox and bank transfer screen with posted balances,
  transfer vouchers and history in Finance.

## 2026-12-14 - Company branding

- Company Settings logo uploads now also update the dashboard, module headers,
  sign-in page and browser favicon. Printed documents use the same upload.

## 2026-12-10 - Search party selectors

- Added search fields for supplier, vendor, customer and existing-party
  selectors in forms and report filters.

## 2026-12-10 - Ledger print and PDF

- Added an A4 export for General ledger and Party statement with Withdrawal,
  Deposit and Balance columns, blank zero amounts, and the full filtered period.
- Added signed amounts and labeled company contacts to the compact export.
- Added a supplier closing summary with purchases, payments, adjustments and
  a positive, labeled payable or advance amount in print and PDF.
- Supplier payable exports now add withdrawals and subtract deposits so
  the running balance shows the amount owed.
- The export now labels its columns Debit and Credit.

## 2026-12-10 - Multiple invoices on Cash receipt vouchers

- Apply one customer receipt to multiple invoices and keep any unallocated
  amount on account.
- Show comma-separated amounts and English words on entry and invoice
  allocations on the posted voucher.

## 2026-12-10 - Payable voucher amount display

- Show comma separators on the guided Payable Voucher and spell out each
  payment and the voucher total in English.

## 2026-12-10 - Payable voucher bill selection

- Pay one or more bills for a supplier or vendor in one cash or bank payment.
- Enter a full or partial amount for each bill and review the combined payment
  and per-bill balances before confirming.
- See the bill references and applied amounts on the posted voucher.

## 2026-12-10 - Finance voucher lists

- Open payment, receipt and company expense lists from the Voucher menu.
- Confirm new vouchers and return to the list. Edit through reversal and
  replacement, or delete through reversal while keeping the original history.

## 2026-12-09 - Warehouse and Payroll authorization

- Added separate HR and Payroll role checkboxes and per-user warehouse assignments.
- Applied warehouse access to Inventory, Sales stock selection and stock postings.
- Added a manual SQL mirror for the assignments and payroll permission migration.

## 2026-12-09 - Direct Supplier Bills

- Added previous supplier bill entry under Finance > Textile bill, with
  free-text products, meter/piece/suit units, PKR discounts and PDF downloads.
- Bills post to supplier ledgers and open payables. Edit reverses and replaces
  the bill, and delete reverses it while preserving the original PDF and history.

## 2026-12-03 - Transaction PDF contacts and customer address

- Added two optional labelled invoice contacts to Company Settings using the
  existing audited `company_settings` JSON store; transaction PDFs show each
  name/number below the company address and the business email on its own line.
- Direct Sale now snapshots the customer's active Billing address, then Business
  address, then any active address; it no longer substitutes the legal name.
- Simplified Party `Main address` records print only the operator-entered address
  lines; the previous hidden `Karachi, PK` placeholder no longer leaks onto PDFs.
- Removed the internal `Stock effect` field from Direct Sale invoices while
  preserving the stock-neutral posting rule and audit history.

## 2026-12-02 - Partially paid Direct Sale

- Added **Partially paid** beside Paid cash now and On credit on Direct Sale.
- A partial confirmation atomically posts the full invoice, records and applies
  the entered cash receipt, and leaves only the remainder in the customer ledger.
- Direct Sale invoices now print net invoice total, amount paid, balance
  remaining and PAID / PARTIALLY PAID / CREDIT status from immutable open items
  and settlements.
- Expanded `sales_invoices.direct_payment_mode` to allow `partial`; no editable
  paid/outstanding balance column was added.

## 2026-12-02 - Permission-aware navbar dropdown positioning

- Fixed module dropdowns being clipped off the left or right side of the
  viewport when a restricted role sees fewer top-level modules.
- Module menus are removed from document layout with fixed positioning. Their
  initial trigger position is set before opening, then their rendered width is
  clamped within a 16px viewport margin. This prevents both first-click jumping
  and horizontal page overflow.

## 2026-12-01 - Direct-sale discounts and invoice PDF

- Added percentage/PKR item discounts and an optional overall percentage/PKR
  discount to Direct Sale, with live gross, discount and net totals.
- Allocated overall discounts into existing immutable invoice-line discounts so
  accounting, settlements and customer outstanding use the final net amount.
- Improved Direct Sale field emphasis and its invoice PDF; renamed document
  labels to invoice labels and removed direct/source/tagline/footer wording only
  from this invoice type.
- Added a complete bordered row/column grid to Direct Sale invoice lines and
  bolded the customer/detail values in the invoice header.
- Added gross total, combined item/overall discount and net invoice total to the
  Direct Sale PDF summary.
- Extended the bold company/detail values and complete bordered line-item grid
  across every transaction PDF while retaining each document type's own wording.
- Fixed Goods Receipt PDFs for receipts entered without a purchase order; their
  source column now states `Without purchase order` instead of dereferencing a
  missing PO relationship.
- Removed the `Textile manufacturing & wholesale` tagline from every shared
  transaction PDF.
- Unified all Finance report print/PDF layouts with the company header, bold
  report metadata, bordered row/column tables, report period and print footer.
  Wide General Ledger, Party Statement and Unpaid Bills reports print landscape;
  the remaining reports print portrait.
- Corrected Finance report printing so screen filters never enter the PDF,
  browser header/footer margin content is suppressed, and company information is
  followed immediately by the report filter summary in a controlled grid.
- Kept the Finance company banner visible in print by separating it from the
  application navigation `header`, which the global print stylesheet hides.
- Changed top module headings to open their module in the same tab, where the
  original hierarchical subcategory bar is shown. Nested groups such as Fabric
  Out/In, Fabric History, Reports/Payables, Voucher and Textile Settings are
  preserved; final subcategory page links continue to open in new tabs.
- Refined the top navigation into a two-level dropdown: main categories reveal
  their subcategories in one row, existing grouped subcategories retain nested
  dropdowns, and only leaf destinations open a new tab.
- Constrained top and nested dropdowns to the viewport; right-side Sales and
  Finance menus align from the right and wrap instead of overflowing the screen.
- Hid the Financial statements shortcut from the top Finance dropdown without
  removing or changing the underlying reports.

## 2026-11-30 - Stock-neutral direct sale

- Added a one-page customer/finished-suit/quantity/rate direct sale.
- Added permission-gated inline finished-item creation.
- Added atomic cash receipt and settlement for paid sales; credit sales remain
  collectible through the existing Finance cash receipt voucher.
- Added PAID / CREDIT status to printable direct-sale invoices.
- Preserved stock, FIFO, COGS and warehouse quantities exactly.

## Transaction list summaries (2026-11-26)

Added party, material and quantity previews to purchasing, processing, inventory,
manufacturing, packing and sales lists, as well as Finance journals and payables.
Goods receipt previews include rejected quantities when present. Fabric In and
Fabric Out history includes saved entries.

## Supplier and vendor invoice rate differences (2026-11-26)

Matched bills show actual rates and post signed differences to remaining stock,
transformed stock or original expense. Returns and transfer reversals restore
or clear their associated value.

## Mixed fabric returns (2026-11-25)

Added complete suits and incomplete component rows to the same Fabric In
receipt, with distinct stock lots, set references and one billable quantity.
The **Include incomplete sets** checkbox appears above quantities when a
meter-based dispatch is loaded.

## Direct Vendor Bill (2026-11-25)

Added direct vendor service billing to Finance with multiple lines, discounts,
optional cash or bank payment, vendor ledger posting, and bill detail/PDF.

## Complete suit returns from Fabric In (2026-11-23)

Added the SUIT return unit for complete sets. Fabric In records processed sets,
and Ready Suit Stock can convert them to a finished article later.

## Fabric In loss and vendor bill adjustments (2026-11-23)

Added one actual loss quantity to Fabric In, billed meter-based dyeing on
pre-shrinkage quantity, and added signed adjustments to vendor bills and PDFs.

## Inline textile items on direct goods receipts (2026-11-23)

Added the existing Catalog quick-add dialog to Purchase without order and
selected the new item and its base unit on the receipt line.

## IB Fashion branding (2026-11-19)

Added the supplied company logo as a prepared full mark and monogram icon. The monogram appears in the browser favicon, navigation header, and sign-in screen. The full mark is embedded in transaction PDFs and print views through the shared document renderer. No database migration or transaction data change.

## Local fresh start (2026-11-19)

Added guarded `erp:reset-business` command and used it after a full private backup to clear local business data while preserving company, admin access, and default setup. See [fresh start reset](FRESH_START_RESET.md).

## Fabric conversion and actual receipt rates (2026-11-18)

Fabric Out supports atomic warehouse M-to-PCS cutting and optional pending rates.
Fabric In supports actual PCS returns against dispatched M, retained-meter/loss
reconciliation, and per-receipt actual rate/unit snapshots used by vendor bills.
Original stock and rates are retained. This supersedes earlier same-unit-only and
mandatory dispatch-rate guidance below. Schema, workflows, files, limits and review
status: [Fabric conversion](FABRIC_CONVERSION.md).

- Fabric Out/handover now take an explicit dispatch-agreed rate without published
  rate lookup, autofill or override approval. Existing posting permissions remain.
  Nullable source-contract reference plus audit evidence preserve job pricing.
  Historical rates remain available for advanced jobs. See DISPATCH_AGREED_RATES.md.

- Direct purchase now offers simple inline fabric/material creation, actual stock
  unit selection, shared definitions with separate measurement identities, and
  original thaan/set/meter evidence with explicit rate basis. Supplier invoices
  are optional; missing invoices leave a posted GRN awaiting the existing matched
  bill flow. Added full-request replay protection and additive measurement metadata.
  See DIRECT_PURCHASE_MEASUREMENTS.md for scope and limits.

- Processed fabric now supports M or whole PCS in catalog validation and the
  guided item form. PCS fabric retains composition and stock management; roll
  tracking remains M-only. Existing SKU measurement locks remain. No migration
  or change to Processing's same-unit receipt rule.

- Warehouse transfer forms now use Confirm transfer. The existing save and post
  operations run in one transaction with permissions and replay protection. Failed
  posting leaves no partial movement/draft. No schema change or data reset.

- Inventory navigation now accurately labels the combined history as Inventory
  documents. Restored the permission-gated New warehouse transfer button and
  warehouse-transfer terminology in the document list. No database change.

## Main Warehouse follow-up (2026-11-16)

Clarification: multiple warehouses are supported. Only internal location/rack
setup is removed. Each warehouse provisions its hidden stock storage automatically;
receipts and transfers select warehouse names directly. Vendor custody and held
quality remain tracked. No schema migration or additional data reset is needed.
The earlier dummy reset has a private recovery backup. Current behavior is in
[Main Warehouse implementation and reset scope](MAIN_WAREHOUSE.md).

## 2026-11-16

- Added optional old unpaid balance entry to Parties > Add party, with plain
  receive/pay wording, selected customer/supplier/vendor role, amount and evidence.
- Reused Finance opening posting atomically with party creation, including
  request replay protection, period validation and immutable open items.
- Preserved separate opening permission and Finance receipt/payment settlement;
  party editing cannot repost an opening. No schema migration.

## 2026-11-11

- Added an Inventory-stock entry point for direct purchases of ready processed fabric.
- A single confirmation atomically posts the existing direct goods receipt and matched
  supplier bill, plus an optional allocated cash/bank payment.
- Added permission-gated inline creation of a reusable PCS ready-material Textile Item;
  no free-text stock identity, editable balance, duplicate posting, or schema change.
- Extended direct entry to multiple purchase lines/lots, including counted ready
  components in PCS, and added expandable item totals with lot details in Inventory.

## 2026-11-09

- Made the dispatch warehouse selector optional so each line can source stock
  from different warehouses; returns still require a warehouse. Added a
  migration to allow dispatch headers without one fixed warehouse.
- Added filter-aware inventory availability totals for internal company stock,
  vendor-held company stock and physical suits by warehouse.
- Added a permission-gated Party ledger tab under Parties, reusing the existing
  party statement report.
- Renamed the Sales Orders tab and related screen actions to Sale orders.

## 2026-11-10

- Added a permission-gated inline Add customer dialog to Sale orders. It saves
  through the shared Parties service and selects the customer for the order.
- Refreshed the shared branded A4 template for transaction PDFs and print views
  across Purchasing, Processing, Production, Finished Goods, Sales and Finance.

## Sales list PDF and print actions (2026-11-06)

- Added direct PDF download and print-preview links to each Sales document row.
- Reused existing Sales document routes; no schema, route or permission changes.

## Finance navigation and voucher labels (2026-11-06)

- Removed repeated Finance subnavigation from individual Finance screens.
- Removed the numbered Finance overview instructions and restored its existing
  form, table and panel styles in the main stylesheet.
- Renamed payment/receipt labels to Cash payable voucher and Cash receipt
  voucher across navigation, forms, lists, document details and PDFs.
- Kept internal document codes, routes, permissions and accounting postings
  unchanged; no database migration is required.

## Direct dispatch without a sales order (2026-11-06)

- Added Direct dispatch inside Sales > Dispatch; the existing order-based
  dispatch path remains available.
- Direct dispatch records customer, released stock lot, actual quantity and
  agreed price/discount, then uses the existing stock/FIFO and unbilled-revenue
  posting. The invoice and Finance receipt remain separately recorded.
- Added an additive migration for nullable order links and direct item/price
  snapshots. Hosting must apply the migration before using the new path.
- Tagged direct dispatch in the sales list, document detail and PDF.

## Remove repeated Sales page navigation (2026-11-06)

- Removed the duplicate in-page Sales links; the top Sales navigation remains the module switcher.
- No routes, permissions, or data changed.

## Searchable goods receipt order field (2026-11-05)

- Replaced the approved order dropdown with type-to-search by PO number or supplier.
- Selecting a suggestion immediately loads that order's supplier, warehouse and receipt lines.
- Kept multi-order receiving and the direct receipt path available.

## Searchable supplier bill receipt field (2026-11-05)

- Supplier bills now search GRNs by receipt number or supplier and load receipt lines immediately on selection.
- Multi-receipt bill preparation remains available.

## Direct purchase receipt without a PO (2026-11-05)

- Added a Goods receipts path for purchases that arrived without an order.
- Captures supplier, warehouse, item/unit, accepted/rejected quantity, actual
  base-unit cost, lot/roll, location and an audited reason.
- Reuses posted GRN stock/GRNI, exact-cost bill matching, payable and return
  paths. No migration, duplicate stock or party balance was added.
- See [PURCHASING_UX.md](PURCHASING_UX.md) for the workflow and limits.

## Catalog list layout refinement (2026-11-05)

- Consolidated list filters in an expandable panel and removed repeated item-type chips.
- Tightened the list header and rows; added a visible result-range summary with existing pagination.
- Items show five rows per page with vertical page scrolling so all data and pagination remain reachable; the table fits the available width.
- Textile master navigation tabs remain available; only the repeated item-type chips inside the item list were consolidated into its filter dropdown.
- No data, route, permission or schema changes. See [TEXTILE_MASTER_UX.md](TEXTILE_MASTER_UX.md).

## Guided Finance follow-up (2026-10-29)

- Simplified payment/receipt/advance adjustment entry around the selected party role.
- Added scoped unpaid/credit summaries, account/method defaults and exact capped
  amount suggestions. Adjustment submits no new bank/cash movement.
- Retained original Advanced forms and existing posting/permission safeguards.
- No schema changes. See [FINANCE_GUIDED_UX.md](FINANCE_GUIDED_UX.md).

## Ready Suit textile item selection (2026-12-16)

- Select a Finished Product Textile Item by SKU, name and category when adding
  ready suits. Create missing items through the permission-controlled popup.
- Stock confirmation creates the variant link automatically when needed.
  Production and Wholesale continue to use the same SKU and stock records.
- The migration makes design, color, configuration and piece count optional for
  the internal link. See the [Ready Suit guide](PHYSICAL_SUIT_STOCK.md) and
  [deployment instructions](DEPLOYMENT.md#ready-suit-textile-item-selection-2026-12-16).

## Physical Suit Stock follow-up (2026-10-28)

The authorized [Physical Suit Stock workflow](PHYSICAL_SUIT_STOCK.md) simplifies ready-suit
entry, adds processed-fabric inventory and dated customer deliveries/debit-credit
history. Existing stock/FIFO/journals remain authoritative; no migration or duplicate
balances. Production and packing remain under Advanced Manufacturing. The guide
records files, routes, ledger effects, deployment and limits; see TESTING.md for
verification results.

## Processing follow-up ? 2026-10-27

The authorized [Fabric Out / Fabric In workflow](PROCESSING_FABRIC_FLOW.md) adds automatic
processed output identities, laat/component evidence, per-suit embroidery contracts
and atomic direct vendor handovers. Daily entry no longer requires manual routes
or jobs; historical and Production-linked workflows remain available. One additive
flow-history table and one service configuration preserve existing stock, journals
and permissions. Physical base-unit quantities remain authoritative; component
counts do not automatically create finished suits. Earlier Processing workflow
requirements below are historical where superseded by that guide.


## 2026-10-26 — Phase 12 finance

Added finance vouchers, audited chart/groups and bank setup, payments/receipts,
partial settlements, controlled journal reversals, source/party/inventory checks,
financial statements and bank evidence/matching. Connected supplier return credits
to billed purchase returns without another stock movement. Added guided screens,
backend permissions, A4 document downloads and independent payment races. Scoped
seeding preserves Wholesale access boundaries and other users. See
[ACCOUNTING_FINANCE.md](ACCOUNTING_FINANCE.md) for files/migrations and actual checks.


## Phase 11 - Wholesale Sales (2026-10-26)
Added eleven operational Sales tables and nullable line-bound reservation FK,
shared-customer orders/backorders, credit controls, finished inventory reservation,
partial dispatch, matched invoice, physical return, commercial credit and history.
Added guided sidebar/screens, item lookup, invoice previews, A4 PDFs and separate
Wholesale role/backend permissions. Inventory/FIFO and source journals are reused;
customer credit editing and Catalog references are protected. No dependency change.
Checks/activation: [TESTING.md](TESTING.md), [PROJECT_STATE.md](PROJECT_STATE.md).

## 2026-10-26 - Phase 10 Finished Goods and Costing

Added the approved seven-table packing slice, PACK measurement without hidden
SUIT conversion, immutable contents, actual FIFO packing/full recovery, container
trace and finished stock/quality/disposal inquiries. Added source-backed batch/
per-suit cost and historical/current value separation, including original/reversal
signed facts. Reused Production completion and Inventory posting, extracted shared
cost distribution/private PDF rendering, added costing/packing PDFs and guided
permission-aware screens. Added domain/HTTP/cost/race/setup/browser/Node checks.
No package, duplicated identity master, guessed cost or business stock seed.
Actual final verification/local activation is in PROJECT_STATE/TESTING.

## 2026-10-26 - Authorized local Production activation

Added scoped ProductionSetupSeeder and its idempotency/authorization/audit test.
Backed up the configured local database, applied the existing Phase 9 migration
(batch 7), seeded Production configuration/five existing-admin grants, and cleared
configuration/route/view caches. Verified seven local pages, preserved operational
history and other-role grants. Setup/workspace checks: 5 passed / 71 assertions.
No business transactions, credentials or .env edits. Target MySQL 8.4 acceptance
remains pending.

## 2026-10-26 - Phase 9 Manufacturing and Production

- Added nine approved BOM/batch/report/material/output/loss/cost tables and an
  optional Processing-job batch link; no existing posted history rewritten.
- Added immutable recipe versions, frozen batch plans, partial/final conversion,
  physical WIP lineage, retained rejects, actual FIFO and source-capped conversion
  cost absorption through existing StockLedger/SourceJournal boundaries.
- Added guided Production navigation, recipes, batches, consumption/output,
  progress/history and policy-protected batch/report PDF/print documents.
- Added production authorization, configuration seed/factories, domain/HTTP/cost/
  integration tests, two independent posting races and browser/Node checks.
- Preserved earlier Processing hash shape for unlinked jobs; protected absorbed
  cost sources and published master references. No application data/reset/.env or
  package changes. See [PRODUCTION.md](PRODUCTION.md) for actual checks and limits.

## 2026-10-22 - Direct admin confirmation and transaction PDFs

- Direct save/confirm across Purchasing/Processing, optional saved entries,
  one-action PO confirmation, retained approval audit and restricted-user access.
- Atomic preparation/finalization and stable replay keys reuse existing posting,
  locks, quantities, frozen rates, immutable history and journal rules.
- Eight professional A4 PDFs and clean print views; private authorized downloads
  never repeat posting. Dompdf 3.1.6 and four transitives added; no schema changes.
- Final full regression: 153 tests / 1,111 assertions including 11 races; 21 Node
  tests, Edge desktop/mobile checks, real PDF rendering, Pint, Vite, Composer,
  route cache/list/clear and 125 compiled-template checks passed.
- See SIMPLE_ADMIN_FLOW.md for the guide/completion report and TESTING.md for
  focused/full regression, race, rendering and browser evidence. Stop here.

## 2026-10-22 - Guided Textile master data

- Separate permission-aware Catalog sidebar, setup overview and master screens.
- Type-first item entry, compatible unit suggestions, clear stock/roll explanations,
  protected edit fields, optional fabric specifications and separate alternate units.
- Categories versus textile SKUs and definition-versus-stock examples; all seven
  item types and existing backend validation/posting remain unchanged.
- Two GET routes; no migration, package, permission or configuration changes.
- Full regression: 140 tests / 910 assertions, all nine races; 21 Node tests,
  Catalog/Purchasing/Processing desktop/mobile Edge smoke, Pint, Vite build
  (66 modules) and route cache/list/clear passed.
- See TEXTILE_MASTER_UX.md for the guide and completion report and TESTING.md
  for final regression evidence. Stop after this authorized UX follow-up.

## 2026-10-22 - Guided Purchasing screens

- Added a permission-aware Purchasing sidebar category, shared Supplier submenu,
  separate order/GRN/return/bill lists and preparation/review/edit URLs, overview,
  prerequisites, context loading and direct next-step links. Legacy URLs work.
- Preserved approval, draft editing and multi-order/multi-GRN preparation. Show
  remaining accepted/unbilled/return capacities, available original lot/roll stock,
  original receipt-cost suggestions and names in history filters. Corrected payable
  deep links to use the bill document ID. Posting services/schema are unchanged.
- Full suite: 131 tests / 836 assertions; 13 Node checks; final Purchasing and
  Processing desktop/mobile browser smoke; Pint, Vite build, route cache/list/clear
  and 119 compiled-template syntax checks passed. No application data/configuration
  seed or credential change. See PURCHASING_UX.md and TESTING.md.
- Ready for review; MySQL 8.4 and live acceptance remain pending. Stop after this
  authorized interface follow-up; no next business phase started.


## 2026-10-22 - Phase 8 guided Processing workspace

- Added permission-aware Processing sidebar submenus, independent sidebar scroll,
  a prerequisite checklist and separate service-type, route, job, dispatch,
  receipt, custody, contractor-bill, payable-source and report screens.
- Added source-scoped forms with inferred vendor, eligible ledger-derived stock,
  outstanding/unbilled limits, clear whole-roll guidance, quantity/charge previews
  and direct job-to-dispatch-to-receipt-to-bill links. Existing write protection
  remains authoritative; no schema, package or configuration seeder changes.
- Full regression: 120 tests / 726 assertions; final focused follow-up: 10 tests /
  103 assertions; eight Node tests, Edge desktop/mobile smoke, Pint, Vite build,
  route cache/list/clear and 116 compiled-template syntax checks passed.
- See PROCESSING_UX.md for the guide and completion report. Stop after Phase 8;
  MySQL 8.4 and live acceptance remain outstanding.


> Historical Phase 7 implementation report (2026-10-21): purchase orders/approval, partial GRNs,
> original lots/rolls, supplier returns, exact-cost stock bill matching and AP
> source records are implemented. See [PURCHASING.md](PURCHASING.md) for the
> actual schema, operating rules and limits. Processing/production/sales,
> payments and tax remain future scope; MySQL 8.4 validation is outstanding.

## 2026-10-21 - Phase 5 textile master data

- Added seven approved catalog tables for hierarchical categories, classified
  SKUs, fabric specifications, item conversions, designs, colors and finished
  variants, reusing units. Collections use design-season labels. No stock
  quantity or unapproved attribute/collection table was added.
- Added shared Catalog list/read/create/edit and conversion screens, filters,
  pagination, policies, audited transactions, company-row cycle locking,
  exact BCMath conversions, factories and safe reference seeders.
- Full suite: 39 tests passed, 241 assertions. Pint, Composer validation/platform,
  Blade/route caching and Vite build passed. MariaDB 10.4.32 was available;
  target MySQL 8.4 and independent-connection contention remain unverified.
- Phase 5 is ready for review. Inventory and further phases were not started.

## 2026-10-21 - User approval

- User approved all completed phases (1-4). Target MySQL 8.4 validation remains
  outstanding; no next phase was started.

## 2026-10-20 - Phase 4 party management

- Implemented the approved shared party identity, business roles/profiles,
  contacts/addresses, vendor service capabilities and effective-dated rate
  management. Supplier, vendor and customer screens use Purchasing, Processing
  and Sales permissions while sharing one identity record.
- Added the approved unit/payment-term prerequisites and stable configuration
  seeder, rate overlap locking, audit events, role deactivation and Blade CRUD
  screens. No purchase orders, jobs, stock movements, invoices or postings were
  added.
- Full suite: 24 tests and 80 assertions pass; Pint formatting, route, view and
  Vite checks are recorded in `PROJECT_STATE.md`. Runtime was MariaDB 10.4.32;
  MySQL 8.4 validation remains outstanding.

## 2026-10-20 - Phase 3 authentication and company setup

- Added active-user session authentication, throttled login/password-reset flows,
  one-time interactive administrator bootstrap, and policy/middleware-backed
  role and module-permission administration.
- Added company singleton setup with private logo storage, PKR-only currency
  master, configurable financial-year start, financial years and periods.
- Added redacted append-only audit events, transaction services, migrations,
  seeders, factories and 13 Phase 3 feature tests. Full suite: 21 tests passed;
  Pint, route-list and Vite production build passed.
- Executed migration/tests on local MariaDB 10.4.32; MySQL 8.4 target validation
  remains outstanding. No Purchasing or Inventory functionality was added.

## 2026-10-20 — Phase 2 Laravel foundation

- Initialized Laravel 13.38.0 on the official Laravel project skeleton with PHP
  8.3+, Composer, Blade, Tailwind CSS 4, Alpine.js, Inter and Vite.
- Added a config-driven registry and route/view conventions for all 14 ERP
  modules, session login/logout, responsive ERP layout, health endpoints and
  dashboard shell.
- Added only the Phase 1-approved users/session/password-reset migration. No
  business CRUD, tables or transactions were implemented.
- Added route/database smoke tests, Pint scripts, environment examples and
  runnable setup instructions. Eight tests and the production asset build pass.
- The database smoke test used local MariaDB 10.4.32 via PDO MySQL; MySQL 8.4
  validation remains outstanding.

## 2026-10-20 — Phase 1 database architecture approved

- Approved the documented 138-table MySQL 8.4 architecture by authorizing Phase
  2. The schema remains documentation, not business DDL.
- Preserved company/accountant approval gates for specific posting policies and
  statutory rates.

## 2026-10-21 - Phase 6 Warehouses and Inventory

Added warehouse/location setup and contractor-role custody, lots/rolls, immutable
stock and FIFO/value ledgers, typed evidenced opening/count/damage/write-off and
transfer documents, reservations, posting keys/version checks, locked numbering,
exact cost reversals, balanced stock journals and reconciliation/repair screens.
Added 25 approved tables, minimum accounting prerequisites, eight permissions,
policies, services, requests, Blade screens, factories/configuration and actual
independent-worker race tests. Extended audit metadata, financial-year sequences
and Catalog stock-use identity guards. No operational quantities are seeded.
See WAREHOUSES_INVENTORY.md and PROJECT_STATE.md for scope, checks and target-DB
limitations. Stop after Phase 6.

## 2026-10-21 - Phase 7 Purchasing

Implemented shared-Supplier purchase orders/submission/approval/closure,
partial GRNs with original lot/roll identities and rejected-delivery evidence,
zero accepted-quantity tolerance, bounded supplier stock returns, exact-cost
receipt-matched bills/AP sources, historical prices and purchase-order printing.
Added ten approved tables, six permissions, purchasing models/services/policy/
requests/controller/views/routes/configuration and functional/concurrency tests.
Shared SourceJournal now serves Inventory and Purchasing; Inventory document
operations reject purchasing roots. Extended Catalog operational references,
financial-year sequences and navigation/printing. No production reset, fabricated
stock, tax/processing jobs or subsequent phase implementation.

## 2026-10-21 ? Phase 8 processing and contractor management

Added configurable service types and versioned routes, audited immutable job rate
snapshots/negotiated overrides, contractor dispatch challans, partial accepted and
rejected returns, normal/abnormal loss costing, traced output rolls, exact-layer
custody balances/reconciliation and exact-rate contractor bill/AP-source matching.
Added ten approved tables, eight permissions, Blade screens/printing and lifecycle,
route, authorization, conservation and independent-connection concurrency tests.
Reused shared parties, FIFO/value ledgers, document numbering and SourceJournal;
blocked generic inventory depletion of job custody. Updated phase documentation
and installation guidance. No application reset, fabricated stock, new dependencies,
Production/sales/payment implementation or phase advancement occurred.

## 2026-11-22

- Added permission-gated inline textile-item creation to Purchase Order lines,
  reusing Catalog validation and selecting the new item's base unit without
  creating stock or accounting history.
- Simplified Purchase Orders to quantity commitments only. Rates and discounts
  are no longer entered or displayed on orders; actual cost is captured at GRN,
  while supplier reference and notes remain optional.
# 2026-11-27

- Added multi-line Fabric Out for independent fabrics on one vendor/service challan.
- Added measured Fabric In gain with stock, costing, audit and database conservation controls.
- Added an additive Laravel migration and a MySQL 8.4 phpMyAdmin deployment script.
- Sequential route errors now identify the mismatched stage and item. Grouped Fabric Out receipts and dispatch stock choices respect each fabric line's independent status.
- The Processing routes form fills sequential stage inputs from the previous output. Existing drafts show proposed item corrections and can link their inputs before publishing.
- Fabric In receives selected fabrics from one challan on one warehouse receipt, with measurements, stock lots and charges per line.
# 2026-12-01

- Added Edit and guarded Delete actions to Textile Items for Catalog managers.
- Unused standalone items can be deleted with confirmation; referenced or
  shared-definition items remain protected and must be marked inactive.
- Item deletion is transactional, removes owned fabric specifications and unit
  conversions, and writes an audit event. No schema change was required.
# 2026-12-01 - transaction draft maintenance

- Added permission-gated Delete draft actions to Purchasing, Processing and Sales.
- Reused locked module cancellation services so linked stock, custody, accounting
  and party history cannot be orphaned or bypassed.
- Preserved Purchasing draft editing and the existing Fabric Out/In draft editor.
- Confirmed documents remain immutable. No database schema change was made.
