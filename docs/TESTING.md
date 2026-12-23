# Testing and validation

## Grey fabric sale invoice (2026-12-22)

Direct Sale and Warehouse Sale passed 12 tests with 219 assertions. Coverage
includes mixed meter and piece invoice lines, receipt allocation and retry,
customer ledger debit and credit, invoice PDF, edit form quantity retention,
and rejection of suits or fractional pieces.

The Edge smoke check verified searchable grey fabric items, M and PCS input
precision, per-unit rate labels, mixed-line totals, partial payment and the
confirmation form at desktop and mobile widths. Five Sales JavaScript tests
and the Vite build passed.

The standalone SQL ran twice against an isolated MariaDB fixture. Both existing
invoices retained the zero classification and the migration registered once.
Local Laravel migration preserved all 27 existing invoices and the before/after
totals for invoices, receipts, settlements, journal lines and stock movements.

The inline item popup was checked in Edge at a mobile width. Submitting it
selected the returned PCS item in a new row and preserved the existing quantity
and rate on the invoice. The Direct Sale suite passed 10 tests with 181
assertions, including catalog creation, incompatible unit rejection and
verification that the popup creates no stock movement or invoice.

## Inventory availability PDF and zero-stock filtering (2026-12-18)

The four focused tests passed with 78 assertions, covering a fully returned
vendor balance, zero-on-hand lots, stock report download and print, and
warehouse permissions. PDFium text extraction and visual review confirmed
the repeated company profile, table headings, and page numbers on the
single-page and multipage inventory fixtures.

## Ready suit availability PDF (2026-12-18)

Physical Suit Stock passed 17 tests with 179 assertions. Coverage includes
the PDF download, article and warehouse grouping, reservations, quality and
expiry filtering, and warehouse access. The 9-row A4 fixture fit on one
page. The 54-row fixture used four pages. PDFium text extraction and visual
review confirmed that all rows appeared once and that the company profile,
column headings, and page numbers appeared on each page.

## Warehouse sales workspace (2026-12-18)

The targeted Sales, Finance integration, and Inventory reversal run passed
28 tests and 306 assertions on the isolated local test database. It includes
warehouse list filtering, draft edit and delete, posted replacement and void,
rollback on insufficient stock, FIFO and ledger reconciliation, and guards
for permissions and invoice settlements. The Edge browser smoke test verified
automatic customer loading, stock search and invoice estimates at desktop and
mobile widths. Vite build and route registration passed.

A focused redirect rerun passed 4 tests with 106 assertions. It covered
confirming a new sale, a saved draft, and a replacement, including the invoice
PDF link on the warehouse sales list and access for the Wholesale operator.

The expanded Inventory run encountered an existing custody test that calls
the retired manual warehouse-location creation API. That test stopped while
setting up its contractor location.

## Automatic invoicing for warehouse sales (2026-12-18)

The Sales, guided workspace, and Finance integration tests cover confirmation
from the dispatch form and a saved draft, exact invoice quantities and prices,
discounts, the customer receivable, PDF download, and rollback when the invoice
cannot post. The order-based dispatch test checks that billing remains a
separate step. The independent-worker test confirms that concurrent retries
create one dispatch and one invoice. The Wholesale permission test checks
confirmation and invoice access with an assigned warehouse and rejects the
same sale without that assignment. Across two runs on PHP 8.4.9 and the
isolated local test database, 24 tests passed with 247 assertions.

## Multiple ready suit items (2026-12-17)

`PhysicalSuitStockTest` passed 15 tests and 164 assertions on PHP 8.4.9 with the
isolated test database. It covers costed opening lines, duplicate prevention
on retry, rollback when a later production line exceeds available stock, and
retention of form entries after a validation error. A headless Edge smoke test
used a synthetic form and simulated item creation to verify adding and removing
lines, independent warehouse choices, line-specific item selection and desktop
and mobile layouts. Blade compilation, Vite build, Pint, route registration and
`git diff --check` passed.

## Ready Suit textile item selection (2026-12-16)

After making batch number, opening reference and opening cost optional,
the focused Ready Suit suite passed 12 tests with 120 assertions on PHP 8.4.9.
It verified generated lot numbers, zero-cost openings and replay without
duplicate stock. A headless Edge fixture checked dropdown search matching,
clearing the search and independent filters.

`PhysicalSuitStockTest` passed 10 tests and 100 assertions on PHP 8.4.9 with
MariaDB 10.4.32. Coverage includes popup authorization and duplicate SKU
validation, selection by item ID, both posting sources, retry safety, production
and Wholesale compatibility, and rollback of the internal link if posting fails.
A headless Edge smoke check with a simulated API verified opening, cancelling,
validation feedback, auto-selecting the saved item and preserving the stock form.
Route registration, Blade compilation, Pint, the Vite build and `git diff --check`
passed.

The wider Catalog, Finance Sales, Finished Goods, Production and Sales test
selection ran 84 tests with 76 passing. All eight failures reproduced against
the original code at `d98d654` and concern workspace redirects, Catalog markup
expectations or a Processing request hash.

The Laravel migration ran on the isolated test database. The standalone SQL
ran separately on the local ERP database and registered batch 28. The existing
variant fingerprint and operational row counts matched before and after. Exact
MySQL 8.4 deployment and live operator acceptance remain pending.

## Ledger export dates and descriptions (2026-12-15)

Five focused Finance, Direct Supplier Bill and Direct Sale tests passed with
131 assertions. Print checks cover document labels, product details, the
supplier reference and DD/MM/YYYY dates. The downloaded General ledger PDF
was rendered and visually checked.

## Direct bill confirmation (2026-12-14)

The Direct Supplier Bill and Direct Vendor Bill feature tests assert that
confirmation returns to the corresponding list, which shows the success
message and bill number. Repeating the submission still posts a single bill.
Both suites passed on PHP 8.4.9 with 6 tests and 145 assertions.

## Transaction and ledger pagination (2026-12-14)

Fourteen focused Finance and operational workspace tests passed. With 21
payments, voucher filters survived page navigation, the ledger retained its
running balance on page two, and the print view still returned all filtered
rows. The Purchasing test verifies the existing overview redirect and the
10-record order page size.

## Money Transfer (2026-12-14)

Four feature tests passed with 64 assertions. They cover posted balances,
cashbox and bank transfers, idempotent confirmation, journal direction,
printable vouchers, reversals, invalid accounts, insufficient and backdated
funds, and Finance permissions. A combined Finance run on PHP 8.4.9 and
isolated MariaDB passed 26 of 27 tests. The existing Textile Bill menu test
expects a legacy menu ID in the disabled Finance subtabs.

The Laravel migration was exercised by the fresh test schema. The standalone
MySQL script was also imported twice into the isolated MariaDB schema and
produced one `MT` document type and one migration registration. Its read-only
balance query returned the configured cashbox.
The 404 follow-up verified that a missing voucher type displays a setup
message and records no voucher. All five Money Transfer tests passed with
72 assertions. Local activation recorded batch 27, with 104 documents and
120 journal lines before and after.

## Company logo and favicon (2026-12-14)

The branding checks upload PNG, JPEG and WebP through Company Settings and
verify the dashboard, settings preview, guest sign-in page, favicon, browser
cache revalidation and document logo. An invalid stored path falls back to
the bundled icon. The identity, foundation, Direct Sale, PDF layout and
focused Finance export runs passed 29 tests with 292 assertions on PHP 8.4.9
and the isolated MariaDB test schema. The combined PDF test run used a 512 MB
PHP CLI memory limit.

## Sale invoice previous outstanding (2026-12-14)

The Direct Sale feature test checks a zero opening balance, successive sales
on the same day, an earlier partial receipt and PDF download. The Finance
Sales integration test checks that a dispatch-matched invoice reprint keeps
the previous balance after a later multi-invoice receipt. The invoice checks
passed on PHP 8.4.9 and the isolated MariaDB test schema. Direct Sale and
dispatch-matched PDF samples were rendered and inspected. The broader run
passed 11 of 12 tests. The Wholesale workspace test expects a 200 response
from `/sales`, whose existing route redirects to the Sales list.

## Party selector search (2026-12-10)

Blade compilation and the Vite build passed. Ten focused PHP tests and six
Finance JavaScript tests passed. Three Finance browser fixtures passed on
desktop and mobile. They checked a no-match search, keyboard selection in
the guided payment form, and search selection submitting the supplier role
ID in Direct Supplier Bill.

## Ledger print and PDF (2026-12-10)

Five focused Finance and Direct Supplier Bill tests passed with 137
assertions. They covered filtered print output, blank zeros, exact amounts,
export independent of the screen page, PDF download, and report access.
Blade compilation and PHP lint passed. A local general ledger with 110
rows produced an eight-page download and a seven-page browser print PDF.
Both were reviewed visually. The existing Production document PDF regression
check also passed on a separate run with 40 assertions.

The compact layout produces five download pages and four browser print
pages for the same 110 rows. Both outputs were rendered and reviewed with
signed amounts and both labeled Company Settings contacts.

Three focused Finance tests passed with 61 assertions for the supplier summary
and existing exports. Coverage includes reversed payments, mixed supplier and
customer activity, a receivable-only filter, and a debit balance. The local
Bin Jamil example matched PKR 9,553,427 in purchases, PKR 3,800,000 in payments
and PKR 5,753,427 payable. Browser print and PDF download were visually
verified on one page each.

For the supplier sign convention, the local Bin Jamil export reconciled
all 16 running balances by adding withdrawals and subtracting deposits.
The one-page PDF was checked visually for signs, balances and the total.

## Cash receipt voucher allocations (2026-12-10)

Five focused Finance and Sales tests passed on local MariaDB with 134
assertions. They include a receipt applied to two invoices, partial balance,
unallocated credit, over-allocation rejection, retry, reversal, and existing
single-invoice receipt and payable flows. Six JavaScript tests passed. Chrome
verified the guided payment and receipt fixtures on desktop and mobile.
Blade compilation, PHP lint, and the Vite build passed.

## Payable voucher amount display (2026-12-10)

Six Finance JavaScript tests and the guided Finance HTTP test passed.
Chrome verified the guided form on desktop and mobile, including grouped
amounts, English words, pasted commas, overpayment validation and exact
decimal form submissions. Blade compilation and the Vite build passed.

## Payable voucher bill selection (2026-12-10)

The Finance feature suite on local MariaDB passed 20 of 21 tests with 219
assertions. The payable tests cover a single partial payment, one payment
applied to two bills, rollback on overpayment, posting retries, and preserving
allocations during corrections. The unrelated Textile Bill navigation test
failed because it expects an element ID absent from the Finance index.

All five Finance JavaScript tests and 20 Chrome fixtures passed. The guided
screen passed on desktop and mobile, including form payloads for one bill,
two bills and an advance adjustment. PHP lint, Blade compilation and the Vite
build passed.

## Finance voucher lists (2026-12-10)

Five focused Finance tests passed with 107 assertions on local MariaDB.
Coverage includes list and form access, redirects after confirmation,
historical expenses, correction rollback, reversal and allocation unwind,
multiple allocation carry-over and safe edit retries. The compiled Finance
and navigation Blade templates passed PHP lint.

## Direct Supplier Bills (2026-12-09)

On PHP 8.4.9 and isolated MariaDB 10.4.32, the Direct Supplier Bill, Direct Vendor
Bill and Purchasing suites passed 23 tests and 262 assertions. Direct Supplier
Bill coverage includes a historical dated payable with all three units, duplicate
submission and reference handling, product lines and PDF output, supplier ledger
totals, atomic edit rollback, reversal retries, closed dates and releasing
applied payments. The Vite production build, PHP lint, Blade compilation
and six route registrations passed. Two legacy Finance navigation assertions
look for the inactive secondary navigation markup.

The standalone sql import was tested in a disposable MariaDB schema. Both
table definitions matched the Laravel migration, the expected configuration
and migration records were installed, and the preflight rejected a second import.

## Transaction PDF contacts and customer address (2026-12-03)

- Company Settings persistence passed: 1 test / 7 assertions, including both
  labelled contacts in the audited JSON setting.
- `DirectSaleTest` passed 5 tests / 88 assertions, including both contact labels,
  email on the PDF, clean Main address snapshot without legacy `Karachi, PK`,
  and absence of Stock effect.
- PHP syntax, Blade compilation, `git diff --check` and the 71-module Vite
  production build passed. No database migration or SQL deployment is required.

## Partially paid Direct Sale (2026-12-02)

`DirectSaleTest` covers the third payment option, atomic PKR 500 receipt and
allocation on a PKR 1,500 invoice, PKR 1,000 authoritative outstanding balance,
immutable settlement/audit linkage, no stock effect, invalid full-as-partial rejection and invoice
PAID / PARTIALLY PAID totals. Migration, request, service and PDF syntax plus the
focused test and production asset build are required before activation. The
focused PHP 8.4 run passed 5 tests / 83 assertions; the Vite production build
passed with 71 modules. Local activation verified enum
`ENUM('cash','partial','credit')`, the replacement CHECK, migration batch 22 and
zero retained document rows from the failed pre-migration request.

## Direct-sale discounts and invoice presentation (2026-12-01)

`DirectSaleTest` covers percentage item discount plus PKR overall discount,
immutable line discount storage, net receivable/outstanding, screen controls and
the Direct Sale-specific invoice text exclusions. PHP 8.4 verification passed all
four scenarios (45 assertions); after adding explicit blank-discount submission
coverage, the three unchanged scenarios passed and the corrected discount
scenario passed independently (8 assertions). Blade compilation and the Vite
production build also passed.

## Stock-neutral direct sale (2026-11-30)

- `DirectSaleTest`: 3 focused feature tests cover the credit invoice/open item,
  paid cash receipt and settlement, idempotent retry, printable payment status,
  inline-item/payment controls and the absence of stock movements.
- PHP 8.4.9 focused run completed; all 3 tests passed.
- PHP syntax checks passed for the new service/controller and changed Finance and
  document services. `php artisan view:cache` passed. `git diff --check` reported
  no direct-sale whitespace errors (only pre-existing CRLF notices in unrelated
  changed files).
- The default `php` executable is PHP 8.2.12 and cannot boot this Laravel install;
  verification used `C:\php8.4\php.exe` as required by Composer.

## Transaction list summaries (2026-11-26)

The focused feature run passed 11 tests and 358 assertions. It covers supplier,
vendor and customer names, units and quantities, rejected receipt quantities,
saved processing entries, warehouse transfers, manufacturing and packing
outputs, sales history, Finance access and the three-line preview with an
additional-line count. The local Purchase Orders page was checked in Chromium
at desktop and mobile widths, including dark mode. Vite build and Blade
compilation passed.

## Supplier and vendor invoice rate differences (2026-11-26)

112 PHP feature tests passed with 676 assertions across Purchasing, Processing,
Fabric Flow, Finance, Sales and Finished Goods. Focused scenarios cover signed
partial differences, warehouse transfer and reversal, supplier credits, vendor
costing through finished suits and COGS, mixed-return allocation, customer returns
before and after billing, and confirm replay. All 15 Purchasing and Processing
frontend tests passed. Vite build, Blade compilation and diff checks passed.

The new migration ran in the test database and the existing local MariaDB schema.
Posted document, stock, invoice, journal and open-item totals were compared before
and after local migration. The final migration passed four focused feature tests
with 73 assertions using an isolated Blade cache. Both bill screens displayed
the invoice-rate field against existing receipt data in the local ERP. Verification
left the local business transactions untouched.

## Mixed fabric returns (2026-11-25)

54 feature tests passed across Fabric Flow, Processing, and Physical Suit Stock
using an isolated database. The mixed-return case checks 23 complete sets and
two incomplete sets, warehouse lots and set references, meter and loss
reconciliation, remaining vendor custody, allocated stock value, one vendor
bill, and idempotent posting. It also receives the late dupatta under the same
set reference and consumes all four parts to post one finished suit. The
existing Processing rejection test was updated to expect the current loss
validation wording.
The Fabric Out/In browser smoke test passed against generated test HTML, including
mixed row controls, submitted fields, mobile width, and JavaScript error checks.
It also verifies that the incomplete-set checkbox is visible as soon as a meter
dispatch is loaded, selects SUIT when enabled, and preserves complete count and
retained meters when toggled.
Four focused feature tests passed for the always-visible checkbox update.
An authenticated HTTP check against the running local server verified the
checkbox placement and the link that opens with incomplete sets enabled.
The 71-module Vite build, Blade compilation, Pint on the new calculation and
mapping files, and diff checks passed. The additive migration ran locally.

## Direct Vendor Bill (2026-11-25)

Five PHP 8.4 feature tests passed with 79 assertions. The focused suite checks
multi-line totals and discounts, bill-only/full/partial payment, allocation and
vendor ledger balance, idempotent retry, rollback on invalid payment, receipt
independence, and the bill list, detail and PDF endpoints. The PDF skill's visual
check used the Windows PDF rasterizer to inspect the final one-page A4 sample.
The additive migration was applied and verified locally. No test bill was posted
in the work database.

## Complete suit returns from Fabric In (2026-11-23)

Four PHP 8.4 feature tests passed with 56 assertions. They cover the SUIT
selector without a Catalog variant, receipt into SET stock, later conversion
to finished stock with FIFO and vendor cost, replay, existing piece conversion,
shrinkage billing, and vendor handover. Blade compilation and diff checks passed.

## Fabric In loss and vendor bill adjustments (2026-11-23)

Two PHP 8.4 feature tests passed with 19 assertions. They cover actual loss
above the old allowance, pre-shrinkage dyeing charges, signed partial-bill
adjustments, posting replay, and historical conversion compatibility.
Eight Processing JavaScript tests, Blade compilation, and the 71-module Vite
build passed. No live receipt or bill was posted.

## IB Fashion branding (2026-11-19)

`TransactionPdfLayoutTest`: 1 passed, 10 assertions. It checks that the prepared logo is embedded in the print HTML and that the PDF still renders a multi-page document. Blade view cache and PHP lint passed. Navbar and favicon assets were checked in templates; no browser visual test was run.

## Local fresh start (2026-11-19)

Post-reset SQL checks passed: company 1, users 2, parties/items/documents/stock movements/journal lines/audit events 0, Main Warehouse 1, Main Cashbox 1, default item categories 8, processing services 8. The command's foreign-key integrity check passed and PHP lint passed. No full application test suite was run for the reset. See [fresh start reset](FRESH_START_RESET.md).

## Fabric conversion and actual receipt rates (2026-11-18)

Fabric Out supports atomic warehouse M-to-PCS cutting and optional pending rates.
Fabric In supports actual PCS returns against dispatched M, retained-meter/loss
reconciliation, and per-receipt actual rate/unit snapshots used by vendor bills.
Original stock and rates are retained. This supersedes earlier same-unit-only and
mandatory dispatch-rate guidance below. Schema, workflows, files, limits and review
status: [Fabric conversion](FABRIC_CONVERSION.md).

Verification for this follow-up (PHP 8.4, isolated MariaDB test database):

- Broad ProcessingFabricFlow/Processing/SimpleProcessingFlow/ProcessingWorkspace
  run: 50 passed, 3 stale overview-redirect expectations failed (315 assertions).
- Follow-up FabricFlow/Workspace run with new loss/handover/history cases:
  29 passed, 2 failed (227 assertions). The remaining vendor-sidebar expectation
  was updated to the current vendor directory. The legacy-history fixture now
  preserves the original automatic updated_at when simulating pre-migration rows.
- Focused rerun: 3 passed, 1 legacy-fixture failure / 48 assertions before
  that fixture correction; final
  history, receipt conversion/billing and cutting rerun: 3 passed / 28 assertions.
  Final Out/In fixture and handover render rerun: 2 passed / 22 assertions.
  Every failing case above subsequently passed; this is not a full-suite claim.
- Edge headless desktop 1440px and mobile 390px checks passed for optional rates,
  cutting fields, PCS retained meters, valid whole-piece number inputs, rejected
  returns and vendor handover field submission. Compiled Inter styles loaded;
  no JavaScript errors or page overflow. First stale-CSS fixture export was refreshed.
- Vite build: 71 modules. Blade view cache, PHP syntax checks, focused Pint and
  git diff whitespace check passed (Git reports existing CRLF normalization notices).
- Local application DB migrated after a 359740-byte private backup. Read-only
  verification confirmed all 3 historical posted processing hashes and unchanged
  counts: 6 documents, 6 stock movements, 6 value entries, 1 receipt line.
  No live stock, receipt or bill was posted as a test.

Coverage includes partial M-to-PCS receipts, differing actual rates per receipt,
receipt-based bill matching without stock replay, normal/abnormal losses,
conservation/fractional-piece/overreceipt rejection, pending versus explicit-zero
rates, atomic cutting/dispatch rollback and retry, direct PCS vendor handover,
legacy price/hash fallback, permissions, and existing processing workflows.

## Fabric Out dispatch-agreed rates (2026-11-18)

PHP 8.4 / isolated MariaDB: ProcessingFabricFlowTest, ProcessingTest and
SimpleProcessingFlowTest ran 39 tests: 38 passed, one failed solely because its
print-warning expectation was stale (229 assertions, 161.33 s). Updated that
assertion to the existing draft warning, then reran it plus the two new rate
tests: **3 passed / 18 assertions**, 53.23 s. All rate-related cases passed in
the broader run, including explicit 500/SUIT embroidery, handover costing,
rate-less contracts, immutable entered rates, blank rejection and explicit zero.

`FABRIC_BROWSER_FIXTURES=1` produced synthetic forms; `node
tests/Frontend/fabric-browser.mjs` passed desktop/mobile Out/In with no JS errors.
It verifies empty required rate, manual entry surviving date changes, and handover
field submission. Blade compilation, PHP formatting and whitespace checks passed.
Migration applied locally after backup; no live transaction or historical-rate
deletion was performed. Full suite, concurrent workers and exact MySQL 8.4 remain
unverified. See DISPATCH_AGREED_RATES.md for scope and deployment.

## Direct purchase measurement workflow (2026-11-17)

Final focused rerun after the last persistence/style changes: **9 tests / 83
assertions passed**, 58.65 s. Regenerated desktop/mobile browser fixtures passed
again. Local verification confirmed 0 items, 0 receipts and 0 textile definitions;
the migration did not create demo business data. THAAN is active with count precision 0.

- PHP 8.4 / isolated MariaDB: DirectFabricPurchaseTest, ProcessingFabricFlowTest
  and the two piece-unit catalog cases: **23 passed / 176 assertions**, 91.77 s.
  Initial direct-purchase run: 7 passed / 73 assertions.
- Coverage includes inline processed/grey item creation, no-invoice receipt,
  later exact-cost supplier bill without stock replay, 10 THAAN / 120 SET / 600 M
  evidence and pricing, different units under one shared definition, rejection
  of fractional counts/unsubstantiated rate quantities, atomic rollback, permission
  separation, duplicate submission and changed-payload rejection.
- `node --test tests/Frontend/direct-purchase.test.mjs tests/Frontend/catalog.test.mjs`:
  **12 passed**. Vite build: **71 modules**. Blade compilation and Pint passed.
- Synthetic browser check: `DIRECT_PURCHASE_BROWSER_FIXTURES=1` during the feature
  tests, then `node tests/Frontend/direct-purchase-browser.mjs`. Desktop/mobile
  tested inline fields, submitted measurement, optional invoice, rate calculation,
  independent lines and overflow; no JavaScript exceptions. Screenshots inspected.
  No live transaction submitted. Private fixture/screenshots are under
  `storage/framework/testing/direct-purchase-browser`.
- Live additive migration succeeded after backup. No production/MySQL 8.4/full
  suite/concurrent-worker claim. Earlier unrelated catalog UI expectation failures
  remain recorded below.

## Processed fabric piece units (2026-11-17)

Final focused run: **6 tests / 56 assertions passed**, 85.44 seconds: the two
new CatalogWorkspaceTest piece-unit cases and all DirectFabricPurchaseTest cases.
Checks cover protected identity, invalid fabric units/rolls, whole PCS quantity,
atomic rejection of fractional receipt quantity, stock display and supplier cost.

Frontend unit checks: 9 passed (`node --test tests/Frontend/catalog.test.mjs`).
Vite build: 70 modules passed (required sandbox escalation for config access).
Pint on changed PHP files, Blade compilation and git diff whitespace checks pass.

Broader CatalogWorkspaceTest / TextileMasterDataTest / DirectFabricPurchaseTest
run: 26 passed, 4 failed, 260 assertions. All three newly added tests passed.
The four failures concern existing UI expectations: two expect /catalog to
render an overview although its route redirects to items; one expects removed
category help text; one expects 20-item pagination although the controller uses
5. These unrelated expectations were not changed. PHP 8.4 / isolated MariaDB
test schema; no live stock was posted. Full suite and MySQL 8.4 not verified.

## Direct warehouse transfer confirmation (2026-11-16)

**7 tests / 58 assertions passed**, 49.763 seconds, PHP 8.4.9 / isolated MariaDB:
DirectWarehouseTransferTest and MainWarehouseTest. Coverage includes immediate
HTTP posting with correct source/destination balances, exact replay without duplicate
movement, changed-payload rejection, rollback of the draft/positions/movements after
an injected final posting failure, denial without inventory.post, confirming an
existing draft from edit, multi-warehouse transfers and warehouse protections.
Transfer form rendering verifies Confirm transfer replaces Save draft for review.
Changed PHP files passed Pint; Blade compilation and diff checks passed. No live
stock transfer, database reset or migration was performed. No additional interactive
browser run or full-suite/concurrency test was performed for this button/action change.

## Warehouse-only selection clarification (2026-11-16)

Current regression: **30 tests / 165 assertions passed**, 120.597 seconds on PHP
8.4.9 / isolated MariaDB. Suites: MainWarehouseTest, SalesTest, PhysicalSuitStockTest
and DirectFabricPurchaseTest. Tests now verify multiple warehouse creation, unique
codes, automatic internal storage, blocked location management, transfers between
warehouses, deactivation with stock and held returns in a renamed branch warehouse.
The updated browser check passed with two warehouses: independent selection in
added rows, warehouse names without internal locations, no JS exceptions and no
desktop/mobile overflow. Screenshots were visually reviewed. Build (70 modules),
Pint, Blade compilation and diff checks passed. No live data reset or schema
migration was performed for this clarification. Full-suite, exact MySQL 8.4 and
concurrency verification remain outside these checks.

## Earlier single-warehouse interpretation (superseded)

Final combined regression: **42 tests / 227 assertions passed**, 103.567 seconds.
Suites: MainWarehouseTest, SalesTest, ProcessingFabricFlowTest, PhysicalSuitStockTest
and DirectFabricPurchaseTest. `git diff --check` and new PHP syntax checks passed;
application caches were cleared after verification.

PHP 8.4.9, isolated `irfan_textile_phase3_test` on local MariaDB. Focused rerun:
**7 tests / 54 assertions passed** (MainWarehouseTest, DirectFabricPurchaseTest,
and automatic vendor-custody creation). Tests cover fixed receiving fields, duplicate
warehouse/location request rejection, address editing, opening stock, disabled
transfer entry, reset preview and exact-database/backup guards, direct purchase
stock/payable posting, and custody creation without another warehouse.
SalesTest additionally covers damaged returns held in Main Warehouse and rejected
by stock picking. Earlier screen assertions for the old transfer link, Processing
overview's redirect and the already-renamed direct-purchase heading were updated.

`node tests/Frontend/main-warehouse-browser.mjs` passed against synthetic PHPUnit
HTML: automatic destination submits correctly, added Alpine rows retain it, no
location selector, no JS exceptions, no desktop/mobile overflow. Both captured
screenshots were visually reviewed. No live transaction was submitted by the browser.
The first sandboxed browser run timed out; the approved headless run exposed and
then passed after correcting quoting in the test's selector expression.

Vite build passed (70 modules), Blade compilation passed and changed files were
formatted with Pint. The authorized local dummy reset completed and checked every
declared FK for orphan references before commit. Live verification found one MAIN
warehouse, one internal MAIN ledger location, zero documents and six retained
parties. The private full SQL recovery dump and exact deletion scope are documented
in [MAIN_WAREHOUSE.md](MAIN_WAREHOUSE.md). No schema migration was run.

Exact MySQL 8.4 validation, concurrency stress and full-suite verification were not
performed for this follow-up. This is not a migration of real operational data.

## New Party old unpaid balance (2026-11-16)

Final focused regression: **28 tests / 257 assertions passed**, PHP 8.4.9,
59.597 seconds, isolated `irfan_textile_phase3_test` on local MariaDB 10.4.32.
Suites: PartyOpeningBalanceTest (9), PhaseFourPartyManagementTest (3), FinanceTest
(16). Tests cover customer opening AR and partial receipt; supplier/vendor opening
AP and partial payments; one selected role on multi-role identities; no-balance
creation; exact-request replay and changed-payload rejection; invalid amounts,
directions, references and dates; closed-period and missing-account rollback;
Wholesale permission denial; and party editing without reposting an opening.

Initial failures were corrected: test vendor profiles needed an actual processing
service, Wholesale required its scoped setup seeder, and the closed-period fixture
needed the existing closed status plus closed_at/closed_by. Opening descriptions
now retain the original reference on ledger lines as well as the voucher header.
The final run above was fully green after these changes.

`node tests/Frontend/party-opening-browser.mjs` passed using rendered synthetic
test HTML. It checks disabled default fields and payload omission, customer versus
supplier/vendor filtering, a single eligible role being selected automatically,
receive/pay switching, preserved amount, desktop/mobile layout and no JavaScript
exceptions. Desktop/mobile screenshots were visually reviewed in ignored
`storage/framework/testing/party-opening-browser/`. No live form was submitted.

New PHP files and test passed Pint; changed PHP syntax checks, Blade compilation
and cache clearing, browser-script syntax and `git diff --check` passed. No package
or asset source changed; no Vite build was required. Tests used the explicitly
selected `C:/php8.4/php.exe`; default shell PHP remains 8.2.12. No application-data
posting or application schema migration was performed. Exact MySQL 8.4, concurrent
creation stress and live operator/accountant acceptance remain unverified.

Repeat with PHP 8.3+ and the existing isolated schema:

```powershell
$env:PARTY_OPENING_BROWSER_FIXTURES = '1'
& 'C:/php8.4/php.exe' vendor/phpunit/phpunit/phpunit tests/Feature/PartyOpeningBalanceTest.php tests/Feature/PhaseFourPartyManagementTest.php tests/Feature/FinanceTest.php
node tests/Frontend/party-opening-browser.mjs
```

Files, screens, accounting effects and deployment:
[PARTY_OPENING_BALANCES.md](PARTY_OPENING_BALANCES.md).

## Sales list PDF/print actions (2026-11-06)

Blade view compilation and `git diff --check` passed. Automated tests and
browser printing were not run. No database migration was added or applied.

## Finance labels and navigation follow-up (2026-11-06)

PHP syntax checks, Pint, Blade view compilation, Vite production build and
`git diff --check` passed.
Automated tests and browser interaction were not run. No database migration was
added or applied.

## Direct wholesale dispatch follow-up (2026-11-06)

Automated tests were not run. PHP 8.4 syntax checks and Pint passed for the
edited PHP files; Laravel Blade view caching/clearing, Vite production build,
focused Sales route listing and `git diff --check` passed. No application
migration or test database reset was performed. Target MySQL 8.4 migration and
browser workflow acceptance remain unverified.

## Sales navigation deduplication (2026-11-06)

No automated tests were run. Blade view compilation and the Sales-view diff
check passed.

## Searchable supplier bill receipt field (2026-11-05)

Automated tests were not run for this follow-up. PHP 8.4 Blade compilation and
the focused diff check passed; browser interaction remains unverified.

## Searchable goods receipt order field (2026-11-05)

Automated tests were not run for this follow-up. Blade compilation and formatting
checks were performed; browser interaction remains unverified.

## Direct purchase receipt without a PO follow-up (2026-11-05)

Automated tests were not run for this follow-up. PHP 8.4 syntax lint, Pint,
Blade view compilation and Purchasing receipt route listing passed. The live
browser flow and MySQL 8.4 acceptance remain outstanding.

## Physical Stock sidebar — 2026-10-31

`PhysicalSuitStockTest` passed 8 tests / 57 assertions on PHP 8.4.9 with the
isolated `irfan_textile_phase3_test` database, including active submenu and
permission-limited navigation. Blade cache compilation, Pint for the test file,
and `git diff --check` passed. No interactive browser run was performed.

## Guided Finance UX — 2026-10-29

- FinanceTest: **16 tests / 97 assertions passed**, PHP 8.3.35, isolated
  `irfan_textile_phase3_test` schema. Includes real bill/advance screen data,
  standard-form fallback, cash posting, settlements, reversals and permissions.
- `node --test tests/Frontend/finance.test.mjs`: **3 passed**. Role/account
  isolation, customer refund direction, capped exact four-decimal suggestions,
  excess on account, bank method defaults and validation-state restoration.
- Vite build: **70 modules passed**; changed PHP files Pint passed; Blade cache
  compilation passed and compiled views cleared afterward.
- Edge browser harness: **20 fixtures passed** desktop/mobile, no JavaScript
  errors. Real rendered guided form payloads exclude cash/bank fields during
  settlement and exclude settlement fields during new payments. Screenshots in
  ignored `storage/framework/testing/finance-browser/`. Browser runs against
  synthetic exported test HTML, not live company transactions.
- Initial default PHP 8.2 was rejected by Composer; verified using the existing
  PHP 8.3.35 runtime. An overlapping test run caused isolated-schema migration
  errors; stopped it and the final serial full FinanceTest run passed. Edge
  initially failed sandbox GPU startup; the approved outside-sandbox run passed.
- No full-system regression or exact MySQL 8.4 acceptance claimed. Application
  database unchanged. See [FINANCE_GUIDED_UX.md](FINANCE_GUIDED_UX.md).

## Physical Suit Stock and Sales invoice fix — 2026-10-28

Final focused regression: **22 tests / 102 assertions passed**, 78.633 seconds,
PHP 8.3.35, isolated `irfan_textile_phase3_test` database. Suites:
PhysicalSuitStockTest (6), FinanceSalesIntegrationTest (1), SalesTest (15).
Coverage includes actual opening/conversion value, retry/changed-payload rejection,
atomic shortage rollback, whole-suit precision, held input, duplicate batch,
HTTP confirmation, Wholesale denial, customer payment/AR and dated delivery
history, and invoice rendering without falling into return-only fields.
This is a focused run, not a full-system regression or new concurrency benchmark.

Vite build passed (69 modules). Four physical-stock routes registered. Blade cache
compilation passed; **167 compiled views** passed PHP syntax checks. Changed PHP
files formatted with Pint. Final source/feature tests passed after formatting.
No application data migration or business transaction was run. Exact MySQL 8.4
and interactive browser/operator acceptance remain pending.

Initial run failed during test-schema setup because C: had zero free bytes;
the new empty test file was restored after space was freed. A subsequent run
needed the PHP runtime's OpenSSL extension enabled for cookie encryption.
Both environment failures precede the successful final run above.

```powershell
$erpRuntime = Join-Path $env:TEMP 'irfan-textile-phase2-php83-retry'
& "$erpRuntime/php.exe" -d "extension_dir=$erpRuntime/ext" -d extension=mbstring -d extension=pdo_mysql -d extension=fileinfo -d extension=openssl vendor/phpunit/phpunit/phpunit tests/Feature/PhysicalSuitStockTest.php tests/Feature/FinanceSalesIntegrationTest.php tests/Feature/SalesTest.php
```

Workflow, file inventory, routes and limits: [PHYSICAL_SUIT_STOCK.md](PHYSICAL_SUIT_STOCK.md).

## Fabric flow follow-up verification (2026-10-27)

- Final focused regression: **51 passed / 340 assertions**, zero failures/errors/skips,
  234.12s. Covers new Fabric Out/In, stock/cost custody, per-suit embroidery with
  separate component counts, partial and rejected receipts, atomic direct handover,
  rollback, duplicate-key protection, HTTP/PDF output, Wholesale denial, period
  closure, whole-roll restrictions, existing Processing, Production integration and
  PDF layouts. Includes an independent simultaneous Fabric Out retry race.
- New Fabric Out/In and existing Processing browser harnesses passed Edge 156 on
  desktop/mobile, including service filtering, published rate fill, destination
  controls, submitted-field disabling, navigation and no JavaScript errors.
  New desktop/mobile screenshots were visually reviewed.
- Vite build passed (69 modules). Blade compilation and route cache/list/clear passed;
  four new route definitions. Changed PHP files checked with Pint; relative Markdown
  links have no missing targets.
- The system PHP is 8.2 and cannot load this project. Checks used the existing
  `irfan-textile-phase2-php83-retry/php.exe` runtime under TEMP. Initial test fixture
  omissions (Wholesale setup and closed-period actor/timestamp) were corrected before
  the final successful run. Chromium initially failed under sandbox restrictions;
  its approved unsandboxed headless run passed.
- Additional independent competing vendor-handover race: **1 passed / 10 assertions**,
  50.63s. Exactly one of two competing 60-meter handovers succeeded, with 40 meters
  remaining at the original vendor and 60 at the next. Final runs cover **52 distinct
  tests / 350 assertions**.
- Local activation: migration batch 11, verified 293,632-byte backup, 116 existing
  table fingerprints matched, empty new flow table, seven real GET pages returned 200.
- This is a focused regression, not a new run of the entire 236-case Phase 12 suite.
  Exact MySQL 8.4 and live operator acceptance remain outstanding.


## Phase 12 final verification (2026-10-26)

- Full regression: **236 passed / 1,683 assertions**, zero errors, failures or skips,
  1,314.31s. It includes the established module lifecycle, stock, cost, authorization
  and concurrency coverage.
- Final focused Finance run after the last bank-opening safeguard: **18 passed / 100
  assertions**, 146.57s. It covers independent same-key and competing-payment races,
  payment/receipt allocations, supplier-return credits without stock replay, finance
  reversals, period closure, source reconciliation, bank evidence/matching, report
  integrity and Wholesale/calendar authorization boundaries.
- Node frontend-state suite: **32 passed**. Vite production build: **69 modules**.
  Blade cache and route cache/list/clear passed; 14 Finance route definitions listed.
- Private finance browser fixtures ran desktop/mobile across 19 Finance views with
  dynamic journal-line editing and no JavaScript errors. The opening voucher PDF was
  rendered and visually reviewed as a one-page A4 finance document. Whole-repository
  Pint passed, and **290** relative documentation links had zero broken targets.
- Local activation used a private 264,744-byte SQL backup. Both finance migrations
  ran in batch 10 and setup seeded configuration plus eight existing-admin accounting
  grants. Sixteen real GET pages returned 200. Original operational row fingerprints,
  document history and unrelated role grants remained unchanged; all eleven new
  operational tables were empty. The local engine is MariaDB 10.4.32, so MySQL 8.4
  remains a deployment validation requirement.
- An earlier run was interrupted by lack of disk space. Disposable generated browser
  profiles were removed and the user freed space; all results above are subsequent
  successful checks.


## Phase 11 final verification (2026-10-26)

Environment: Laravel 13.38/PHP 8.3.35, guarded isolated
irfan_textile_phase3_test, MariaDB 10.4.32, Node 24.12, Vite 7.3.7, Edge 156.
Exact MySQL 8.4 and actual company/operator/accountant acceptance are pending.

- Full regression: **220 passed / 1,585 assertions**, 2,361.69s, zero errors,
  failures or skips. Includes 20 independent concurrency cases (15 prior + five
  new Sales): identical dispatch, competing stock, duplicate invoice match,
  customer credit commitments and competing sales reservations.
- Final Sales/foundation/identity run after final integration safeguards:
  **44 passed / 219 assertions**, 260.16s, zero errors/failures/skips. Includes
  all 24 Sales cases and 20 existing authentication/foundation cases. Explicitly
  covers frozen GL-account mapping, required price/quantity fields, reservation
  retry hash, actual Wholesale login landing, filtered dashboard and prior auth.
  Runs overlap: 222 distinct cases verified. Do not add the run totals together.
- Domain checks include partial fulfillment/invoicing, discounts and residual
  rounding, exact FIFO COGS/AR/unbilled exposure, physical returns vs credits,
  immutable history and price snapshots, SET conversion changes, separate PACK
  stock, held/damaged returns, expired reservations, backorders, closed periods,
  customer/supplier-role validation, cross-module IDs and backend permissions.
- Initial fixture/integration failures were corrected before final checks: party
  fixture used the approved kind; user-role assigned_by supplied; binary hash
  storage corrected; reservation import restored; customer Blade adjacency fixed;
  period closure fixture now supplies closed_at/closed_by. No business assertion
  or concurrency barrier was removed. Final SQL tests ran sequentially on the
  disposable guarded test DB, never on company operational data.
- Node 32 tests passed. Final Vite build passed with 69 modules. Whole-repository
  Pint passed. 153 compiled Blade templates passed PHP lint; route cache/list/
  clear passed. Sales exposes 10 new route definitions plus six existing customer
  routes (16 under the prefix). Config/route/compiled caches cleared locally.
- Five new actual A4 PDFs independently opened/rendered with Windows PDF reader
  and visually reviewed: sales order, dispatch, invoice, physical return and
  commercial credit. Price precision remains exact; redundant trailing zeros in
  unit prices are trimmed to avoid wrapping. Previous transaction PDFs rendered
  too, including the nine-page fixture. These are private synthetic test artifacts.
- Wholesale nine-screen desktop/mobile run passed item search and unit selection,
  sidebar, stable dynamic line keys, direct confirmation, no JS errors or overflow.
  The fixture server uses synthetic item JSON, not localhost company data. Private
  fixture asset references were synchronized to the final Vite manifest for the
  final six-module browser regression. All six passed: Purchasing, Processing,
  seven Catalog screens, six Production screens, eight Finished Goods screens
  and nine Wholesale screens, on desktop/mobile with no JS errors or overflow.
- Local activation: fresh 236,429-byte SQL backup completed before migration batch
  9 and scoped SalesSetupSeeder. Nine real local admin GET pages returned 200.
  Existing operational counts and PK-ordered row fingerprints, document HEX payload/
  status hashes, users and unrelated role grants were preserved; eleven new
  tables empty. Five typed accounts, five document types, one Wholesale role and
  two permission-grant audit events added; no user/stock/order/balance fabricated.
  Seven total admin Sales permissions / six Wholesale grants verified. Restore
  rehearsal and exact target DB acceptance are not claimed.
- Final documentation check: 264 relative links, zero broken.

Prior dated checks below are historical.

## Phase 10 final verification (2026-10-26)

Environment: Laravel 13.38, PHP 8.3.35, guarded isolated
irfan_textile_phase3_test on MariaDB 10.4.32, Node 24.12, Vite 7.3.7, Edge 156.
Actual MySQL 8.4 and commercial operator/accountant acceptance remain pending.

- Full final regression: **198 passed / 1,433 assertions**, 877.97s; JUnit records
  zero errors, failures or skips. Includes 20 new Finished Goods cases and 15
  independent concurrency cases across the suite. Tests ran sequentially against
  the guarded test database, not company data.
- Tests cover exact packing/containers, full recovery, partial production sources,
  rejected stock and disposal/reversal, immutable history, unit compatibility,
  measured packaging in meters, actual processing/labor/overhead/conversion costs,
  rounding, changed idempotency payload, same/competing-source worker races,
  cross-module/Wholesale restrictions, HTTP/PDF flows and scoped setup.
- Initial 15-case focused run passed 128 assertions. A later disposal reversal
  test exposed exclusion of original entries once status became reversed; the
  read-only costing replay now includes both signed posted/reversed facts. Its
  focused correction passed, followed by the clean full suite above.
- 29 Node tests passed; Vite production build passed, 68 modules. Whole-repository
  Pint passed. 145 compiled Blade views passed PHP lint. Route cache/list/clear
  passed, including 16 Finished Goods routes; compiled/config caches cleared.
- All three new PDF fixtures independently opened/rendered using Windows PDF
  reader and were visually reviewed: packing conversion, packing actual costs,
  production batch actual costs. Previous transaction PDFs rendered too, including
  a nine-page document. Synthetic fixtures remain private under storage/framework.
- Local activation: backup completed before additive migration batch 8 and scoped
  setup. Six real local admin GET pages returned 200. Operational counts, document
  status/payload hashes and other-role grants were preserved; seven new tables
  empty, four admin grants verified. No new user or stock transaction. Backup
  restore drill and exact target database acceptance are not claimed.

- Final Edge 156 desktop/mobile runs passed for all five modules: Processing,
  Purchasing, seven Catalog screens, six Production screens and eight Finished
  Goods screens. Checked sidebar, dynamic forms, retained quantities, direct
  confirmation, no JS errors and no horizontal overflow. A first Catalog launch
  hit Windows EBUSY while reading DevToolsActivePort; a new-profile retry passed.
  No application assertion or business rule was relaxed.
- 234 relative documentation links checked, zero broken. One migration row and
  one Finished Goods grant audit event added locally; other-role grants preserved.

Prior dated phase results below remain historical.

## Phase 9 activation verification (2026-10-26)

- New scoped ProductionSetupSeeder plus Production workspace: **5 passed / 71
  assertions**, 32.88s, isolated test DB. Covers repeatable setup, retaining
  unrelated admin/Wholesale grants, no fabricated user/stock/documents, one audit
  event despite repeated setup, page/PDF flows and backend restrictions.
- Actual local irfan_textile: additive migration batch 7 applied successfully;
  nine Production tables and five existing-admin permissions verified. A private
  SQL backup completed before the migration; restore rehearsal was not performed.
- Seven local Production GET pages returned 200 with the existing admin; these
  read-only kernel checks used array sessions and did not sign a browser in or
  create users/documents. Existing operational counts, document payload/status
  hashes and other-role permission sets matched the pre-migration baseline.
- One new permission-grant audit record was verified. Config/route/view caches
  cleared. Local DB is MariaDB 10.4.32; exact MySQL 8.4 remains unverified.
- This adds one test to the previously reviewed 177-case suite (178 now). The
  earlier full 174 and final 24 Production runs below were not repeated wholesale
  for this seeder-only follow-up.

## Phase 9 verification (2026-10-26)

Environment: Laravel 13.38.0, PHP 8.3.35, guarded isolated
irfan_textile_phase3_test on MariaDB 10.4.32; Node 24.12.0, Vite 7.3.7, Edge 156.
No checks against target MySQL 8.4 or live company data are claimed.

- Initial focused domain/HTTP/cost/integration/concurrency run: 20 passed / 132
  assertions. Completion-only closure was subsequently added and passed.
- Node: 26 passed, including five new production state/reference tests.
- Production Edge desktop/mobile: six screens passed, nested sidebar, direct
  confirmation controls, dynamic input/output/wastage references, no horizontal
  overflow or JS errors. Initial sandbox Edge GPU startup failed; the approved
  external headless run passed. This was a browser launch restriction.
- Vite production build: 67 modules passed. Production route list: 14 routes.
- First full regression: 161 passed / 13 failed, 1,161 assertions, 1,178.67s.
  Rendering found an inline @php/block interaction in Processing and adjacent
  Blade directives in Catalog; both were corrected. Two separate-process races
  hit worker startup deadlines on the slow Windows/OneDrive environment. Worker
  startup limits were extended while retaining the mandatory simultaneous-ready
  barrier and separate PHP/PDO processes. No business assertion was removed.
- Clean full regression after the rendering/startup fixes: **174 passed / 1,262
  assertions**, 848.57s, zero errors/failures/skips. Includes **13 independent
  concurrency cases** (the previous 11 and two new production races).
- Subsequent final Production verification after WIP-origin safeguards: **24
  passed / 161 assertions**, 146.39s, zero errors/failures/skips. This includes
  three additional cases beyond the full-run discovery: same-batch WIP cannot
  satisfy a raw requirement twice, transferred WIP cannot fund another batch,
  and batch-linked Processing rejects foreign WIP but permits its own custody.
  These are overlapping runs, not 198 distinct tests; current suite has 177 cases.
- Final Edge 156 browser runs: Production six screens, Processing five,
  Purchasing five and Catalog seven all passed desktop/mobile, sidebar behavior,
  dynamic field/reference checks and no JS errors/horizontal overflow. Fixtures
  were regenerated from passing final HTTP tests and current Vite assets.
- Whole-repository `vendor/bin/pint --test`: passed. One prior warehouse migration
  received formatting only; its SQL/data semantics are unchanged.
- Blade compilation and PHP lint: **134 compiled views passed**. Cache cleared.
- Route cache/list/clear: passed; **14 Production routes**. View cache cleared.
- Actual batch/report PDF downloads passed MIME/signature/print content checks;
  both opened and rendered as one-page documents using Windows' independent PDF
  reader. Both layouts were visually reviewed. Existing eight transaction types
  and the nine-page draft also rendered successfully with that reader.
- All **220 relative Markdown links** passed validation.

Repeatable commands (supported PHP executable required):

```powershell
php artisan test --compact
php artisan test --compact --filter='ProductionTest|ProductionWorkspaceTest|ProductionCostTest|ProductionProcessingIntegrationTest|ProductionConcurrencyTest'
node --test tests/Frontend/*.test.mjs
npm.cmd run build
php vendor/bin/pint --test
```

For browser fixtures, build first, set PRODUCTION_BROWSER_FIXTURES,
PROCESSING_BROWSER_FIXTURES, PURCHASING_BROWSER_FIXTURES and CATALOG_BROWSER_FIXTURES
to 1 and run the corresponding workspace feature tests. Then run the four
`tests/Frontend/*-browser.mjs` scripts. They serve synthetic HTML/assets locally,
not the app DB. TRANSACTION_PDF_FIXTURES=1 exports actual synthetic PDFs; the
render-transaction-pdfs.ps1 script opens/renders them independently on Windows.

Browser/PDF artifacts are synthetic PHPUnit fixtures under ignored storage. The
initial Processing browser attempt used stale fixtures because the form failed
to render; the final regenerated-fixture run passed. See
[PRODUCTION.md](PRODUCTION.md) for workflow coverage and known limits.

## Simple admin confirmation and PDF checks (2026-10-22)

- Final full regression: **153 tests passed / 1,111 assertions**, 427.33s,
  Laravel 13.38.0 / PHP 8.3.35, guarded isolated MariaDB 10.4.32. This includes
  all **11** independent races (nine existing plus simultaneous direct PO
  confirmation replay and competing direct dispatches with losing preparation
  rollback). No skipped/failing cases in the final full run.
- Purchasing and Processing Edge 155 desktop/mobile browser smoke: **passed**,
  including main Confirm/optional Save for later buttons, existing source/line
  interactions, navigation and no JS errors/horizontal overflow.
- Route cache/list/clear: **passed**, 42 Purchasing and 40 Processing routes,
  including shared party routes. Two new PDF GET routes; existing print/action
  URLs preserved. Blade compilation/lint: **125 templates passed**, cache cleared.
- Composer manifest/lock validation and **198 relative documentation links** passed.
- Focused direct-confirm/PDF suite: **10 tests / 175 assertions passed**.
  Covers all eight transaction kinds through real HTTP, optional saved entries,
  purchase submission/approval auditing, repeat create requests, changed-payload
  rejection, existing saved PO finalization, stale keys, rollback, partial receipt/
  return/bill reconciliation and preparation-only/Wholesale-only access denial.
- Final PDF-focused verification on the final renderer: **3 passed / 121
  assertions**, 28.72s. Regenerated all eight types and a nine-page draft, opened
  and rendered independently; the final footer includes the document reference.
- Targeted legacy-print and PDF pagination checks: **2 passed / 25 assertions**.
  The long draft uses 60 descriptive rows; multiple PDF pages, escaped external
  image markup, invalid-logo-path rejection and no stock posting were checked.
- The first full run passed 151 cases and failed one legacy print-button label
  assertion. The clean print toolbar now preserves "Print purchase order"; that
  legacy case and the new pagination test then passed. Final regression is
  recorded separately below.
- Actual PDF attachments for all eight kinds passed `%PDF-`/MIME/content checks.
  Clean HTML output includes references, quantities/units, rates/amounts where
  relevant, status and signature sections, with no application navigation.
- Windows' independent built-in PDF reader opened all eight generated files and
  rendered their first pages. PO and processing receipt renders were visually
  reviewed; the fixtures were one A4 page each with page counters and readable
  table/total/signature sections. Synthetic exports remain under ignored
  `storage/framework/testing/transaction-pdf`; no live data is exported.
- Node regression: **21 tests passed**. Pint and Vite build (66 modules) passed.
- Dompdf 3.1.6 was installed through Composer with four transitives; no existing
  dependency was upgraded. Composer reported no security advisories. Official PHP
  constraints were checked; actual integration runs on Laravel 13/PHP 8.3.35.
- An initial direct Processing confirmation exposed an unhydrated DB-default lock
  version; reloading the newly saved document fixed it. The focused suite then
  passed. An initial Windows render helper overload failed; explicit IAsyncAction
  handling fixed the test renderer, and all eight files rendered successfully.
- No application DB migration/reset, .env, credentials, role grants or business
  seeding. Tests use the guarded isolated MariaDB DB; exact MySQL 8.4 and live
  operator/accountant/printer acceptance remain pending.

Reproduce PDF checks after installing the lock file:

```powershell
$erpPhp = Join-Path $env:TEMP 'irfan-textile-phase2-php83-retry/php.exe'
$env:TRANSACTION_PDF_FIXTURES = '1'
& $erpPhp artisan test --filter='SimplePurchasingFlowTest|SimpleProcessingFlowTest|TransactionPdfLayoutTest'
Remove-Item Env:\TRANSACTION_PDF_FIXTURES
& ./tests/Frontend/render-transaction-pdfs.ps1
```

Windows rendering is optional verification; PDF generation in the application is
PHP-only and cross-platform. Enable GD for PNG/WebP logos; without GD, legal-name
branding/JPEG remain. See [SIMPLE_ADMIN_FLOW.md](SIMPLE_ADMIN_FLOW.md).

## Guided Textile master workspace verification (2026-10-22)

- Full regression: **140 passed / 910 assertions**, 403.15s, PHP 8.3.35 on
  guarded isolated MariaDB 10.4.32. All nine independent Inventory/Purchasing/
  Processing concurrency tests passed; there are no skipped/failing cases.
- New CatalogWorkspaceTest: **9 passed / 74 assertions**. Existing
  TextileMasterDataTest: **15 passed / 150 assertions**. Coverage includes setup
  presets with no stock writes, separate master screens, category/item guidance,
  compatible/duplicate alternate units, missing-unit configuration, frozen
  purchase-referenced identity, validation input and view/manage/no-access roles.
- Node frontend suite: **21 passed** (eight Catalog, five Purchasing, eight
  Processing). Catalog covers explicit M/SUIT/SVC suggestions, physical-unit
  compatibility, preserved tracking/edit values, read-only locks, inactive units,
  retained fabric input and missing mandatory units.
- Edge 155 desktop/mobile Catalog smoke: **passed** on all seven synthetic pages
  (overview, new item, edit, view, conversions, unit, category). Live Alpine type
  selection changes units/stock flags, retains typed fabric text, omits disabled
  fabric fields from service FormData, posts explicit booleans and enforces
  protected/read-only field display. Compatible alternate units, whole-roll help,
  sidebar toggling, no horizontal overflow and no runtime JS errors verified.
  Desktop/mobile screenshots were visually reviewed. No browser submits business
  forms or signs into the live app; HTTP/backend behavior is covered by PHPUnit.
- Existing Purchasing and Processing Edge desktop/mobile smoke: **passed** with
  the updated shared bundle/sidebar. An initial Purchasing browser attempt used
  previously exported HTML pointing at removed Vite hashes and timed out; after
  the full suite exported fresh fixtures, the same browser check passed. No
  application change was needed for that fixture issue.
- Pint: **passed** after formatting the new feature test. No domain changes.
- Vite production build: **passed**, 66 modules, no new dependency.
- Blade view cache and PHP syntax lint: **123 compiled templates passed**; cache cleared.
- Route cache/list/clear passed. Listing reports **11 Catalog route templates** (two new GET routes, nine
  preserved); the closed six-master parameter expands to 41 method/URL choices.
- Changed PHP syntax checks and **183 relative documentation links** passed.
- Application DB data, .env, credentials, migrations and seed configuration are
  unchanged. Tests use the guarded isolated test database. Exact MySQL 8.4 and
  live operator acceptance remain outstanding.

Build before exporting fixtures so generated HTML references current Vite assets:

```powershell
$erpPhp = Join-Path $env:TEMP 'irfan-textile-phase2-php83-retry/php.exe'
npm.cmd run build
$env:CATALOG_BROWSER_FIXTURES = '1'
& $erpPhp vendor/phpunit/phpunit/phpunit --filter=CatalogWorkspaceTest
Remove-Item Env:\CATALOG_BROWSER_FIXTURES
node --test tests/Frontend/catalog.test.mjs tests/Frontend/purchasing.test.mjs tests/Frontend/processing.test.mjs
node tests/Frontend/catalog-browser.mjs
```

The optional HTML/screenshots/headless profile stay under ignored
`storage/framework/testing/catalog-browser`. The Node runner owns/closes its
loopback static server and headless Chromium instance. Set `CATALOG_BROWSER` to
another compatible executable if needed; Windows Edge/Chrome paths are detected.
See [TEXTILE_MASTER_UX.md](TEXTILE_MASTER_UX.md) for the guide/completion report.

## Guided Purchasing workspace verification (2026-10-22)

- Full regression: **131 tests passed, 836 assertions**, 5m 41s, PHP 8.3.35,
  isolated `irfan_textile_phase3_test` on MariaDB 10.4.32. This includes 11 new
  Purchasing workspace cases, the existing 16 Purchasing tests, Processing and
  all nine independent Inventory/Purchasing/Processing race tests.
- New HTTP/read-model coverage: typed list/store/edit/review scope, unchanged
  submission/approval/draft editing, original source links and header context,
  receiving locations, partial/unbilled/returned capacities, complete/closed-source
  empty states, multiple orders/GRNs, transferred original stock, reservations,
  supplier/document permission separation, invalid references, validation input
  preservation and payable links using bill document IDs.
- Node frontend suite: **13 passed** (five Purchasing and eight Processing).
  Purchasing covers preserved initial draft values, original-cost suggestions,
  stable Add/Remove line keys, original lot/roll matching and whole-roll limits.
- Final Microsoft Edge 155 browser smoke: **passed** for synthetic Purchasing
  overview/order/GRN/return/bill pages at desktop 1440px and mobile 390px. Verified
  live Alpine selections, scoped source/stock metadata, bill price suggestions,
  line edits/removal/reindexing, sidebar toggle and no horizontal overflow or
  JavaScript errors. Existing Processing browser smoke also passed against the
  updated shared layout/bundle. Browser checks never submit business documents;
  actual HTTP transactions/posting are covered by PHPUnit.
- An intermediate browser-test assertion was corrected to read a primitive value
  from Alpine's reactive metadata; no application change was needed for that
  assertion. The final browser runs passed with approved host browser access.
- Pint and changed PHP syntax checks: **passed**.
- Vite production build: **passed**, 65 modules; no package installed or changed.
- Route cache/list/clear: **passed**, 41 Purchasing routes including six shared
  Supplier routes (25 new UI routes plus ten preserved document/inquiry routes).
- Blade compilation and PHP lint: **passed**, 119 compiled templates; cleared.
- Relative documentation links: **passed**. No application DB migration/reset,
  business-data seeding, environment edit or credential change was performed.
- Exact MySQL 8.4 and live operator/accounting/printing acceptance remain pending.

Build assets before exporting browser fixtures, so Vite URLs match the manifest:

```powershell
$erpPhp = Join-Path $env:TEMP 'irfan-textile-phase2-php83-retry/php.exe'
npm.cmd run build
$env:PURCHASING_BROWSER_FIXTURES = '1'
& $erpPhp vendor/phpunit/phpunit/phpunit --filter=PurchasingWorkspaceTest
Remove-Item Env:\PURCHASING_BROWSER_FIXTURES
node --test tests/Frontend/purchasing.test.mjs tests/Frontend/processing.test.mjs
node tests/Frontend/purchasing-browser.mjs
```

The optional export writes synthetic HTML only under ignored
`storage/framework/testing/purchasing-browser`. Screenshots and browser profiles
also stay in that test directory. The runner starts/closes its own loopback
static server and headless Chromium instance. Set `PURCHASING_BROWSER` to a
compatible executable if the Windows Edge/Chrome defaults do not apply. A managed
sandbox may require host execution approval for Chromium renderer/GPU helpers.


## Phase 8 guided workspace verification (2026-10-22)

- Full regression suite: **120 passed, 726 assertions**, 5m 55s, PHP 8.3.35,
  isolated `irfan_textile_phase3_test` on MariaDB 10.4.32. All nine independent
  Inventory/Purchasing/Processing concurrency tests passed.
- After the final active-unit stock filter and sidebar/breadcrumb refinements,
  the focused `ProcessingWorkspaceTest` suite passed: **10 tests, 103 assertions**.
  It covers typed lists/stores, wrong-kind/context rejection, workflow links,
  eligible stock/reservations, whole-roll rollback, partial receipt/bill limits,
  complete-source empty states, permission-scoped navigation and validation input.
- Node preview/state checks: **8 passed**. These include meter/PCS charges,
  loss equations, outstanding quantities, whole-roll guidance, duplicate-source
  over-allocation, rejection and stable Add/Remove line keys.
- Final headless Microsoft Edge 155 browser smoke: **passed** on synthetic rendered
  overview, job, dispatch, receipt and bill pages. Verified live Alpine options,
  line addition/removal/reindexing, 40 M closed = 38 M returned + 2 M normal loss,
  60 M remaining, PKR 76 receipt preview and PKR 40 bill preview. Desktop 1440px
  and mobile 390px navigation/width checks passed, with no JavaScript errors.
  This checks rendered fixtures and interactions; real HTTP service transactions
  are covered by PHPUnit, not submitted by the browser runner. An initial managed
  sandbox GPU access-denied failure was resolved by running this browser check
  with approved permissions. No browser security flags were disabled.
- Pint: **passed** for Processing PHP and the new feature test.
- Vite production build: **passed**, 64 modules; no new dependency installed.
- Route cache/list/clear: **passed**, 39 Processing routes including shared vendors.
- Blade compilation and PHP lint: **passed**, 116 compiled templates; views cleared.
- No application DB migration/reset, business-data seeding, credentials or `.env`
  changes were performed. Target MySQL 8.4 and live operator/printing acceptance
  remain outstanding.

Run from the repository root with a supported PHP runtime. Build **before** exporting
fixtures so their Vite asset URLs match the manifest:

```powershell
$erpPhp = Join-Path $env:TEMP 'irfan-textile-phase2-php83-retry/php.exe'
npm.cmd run build
$env:PROCESSING_BROWSER_FIXTURES = '1'
& $erpPhp vendor/phpunit/phpunit/phpunit --filter=ProcessingWorkspaceTest
Remove-Item Env:\PROCESSING_BROWSER_FIXTURES
node --test tests/Frontend/processing.test.mjs
node tests/Frontend/processing-browser.mjs
```

The browser runner detects installed Edge/Chrome on Windows; set
`PROCESSING_BROWSER` to another compatible Chromium executable if needed.
Fixture HTML/screenshots/browser profiles are disposable ignored test artifacts
under `storage/framework/testing/processing-browser`. The runner binds a temporary
loopback static server and closes it and its own headless browser afterwards.
No application sign-in session or business database is used by that runner.


> Historical Phase 7 implementation report (2026-10-21): purchase orders/approval, partial GRNs,
> original lots/rolls, supplier returns, exact-cost stock bill matching and AP
> source records are implemented. See [PURCHASING.md](PURCHASING.md) for the
> actual schema, operating rules and limits. Processing/production/sales,
> payments and tax remain future scope; MySQL 8.4 validation is outstanding.

## Phase 5 verification

`php artisan test`: **39 tests passed, 241 assertions**, including 15 new
TextileMasterDataTest cases and the full Phase 2-4 suite. New checks exercise
fabric create/update/read and specification persistence, explicit classifications,
stock-quantity rejection, SKU uniqueness, exact conversion/precision rules,
whole suits versus pieces/sets, roll rejection, category cycles and parent
deactivation, variant business keys, collections, policies/read-only screens,
all master forms, filtering/pagination, idempotent configuration seeders,
factories, audited metadata and direct FK/CHECK rejection.

The suite uses PHP 8.3.35 and the dedicated `irfan_textile_phase3_test` schema
through PDO MySQL on MariaDB 10.4.32. It does not touch the application database.
The new migration has not been validated on MySQL 8.4. Independent-connection
contention remains a validation task; tests currently exercise serialized
services functionally. No claim of stock posting or inventory testing is made.
BCMath is an explicit platform requirement and quantity calculations use strings.

Run `php artisan test --filter=TextileMasterDataTest` for focused regression.
Run Pint, Composer validation/platform checks, view/route-cache checks and the
Vite build for the full phase checks, with PHP 8.3+ selected on PATH.

Phase 5 final quality results: Pint passed; Composer strict validation and
platform requirements passed; Blade view cache and route cache/list/clear
passed (58 application routes excluding vendor routes); Vite production build
passed. Composer lock package versions were not changed; ext-bcmath was added
to the root platform requirements.

## Phase 4 verification

The current full suite verifies shared party CRUD paths, adding a vendor role to
an existing supplier identity, contacts/addresses, module permission denial,
Dyeing meter-unit configuration, PKR rate publication, prospective successor
closure, overlap rejection, and vendor-rate screen rendering. It also reruns all
foundation and Phase 3 identity/company/calendar tests.

Run the checks from the repository root with PHP 8.3+ and Node.js available:

```powershell
composer run format:check
php artisan test
npm run build
php artisan route:list --except-vendor
php artisan view:cache
```

Tests use `RefreshDatabase` against the isolated `irfan_textile_phase3_test`
schema configured in `phpunit.xml`; the test runner migrates and writes to that
schema. Provision it separately and never point PHPUnit at production or the
application database.

Phase 4 checks passed on PHP 8.3.35 and the local MariaDB 10.4.32 server through
PDO MySQL. The migration and constraints have **not** been validated on MySQL
8.4 LTS. Run a clean migration and full suite on the authoritative target before
production. The tests do not assert independent-connection contention; rate
serialization uses the parent-row lock, but a race test remains required.

## Phase 2/3 verification history

Run the current foundation checks from the repository root with PHP 8.3+ and
Node.js available on `PATH`:

```powershell
composer run format:check
php artisan test
npm run build
php artisan route:list
```

Feature tests verify Laravel's `/up`, login and dashboard routing, module
registration, database-backed `/health`, active/inactive sign-in, session
revocation, module permissions, privilege-delegation limits, user/password
handling, company setup and audit, financial-year/period overlap and close rules.
Tests use `RefreshDatabase`, so PHPUnit migrates and writes its dedicated
`irfan_textile_phase3_test` schema. Provision that schema separately and never
point PHPUnit at the application or production database.

Phase 3 checks passed on PHP 8.3.35 and local MariaDB 10.4.32 through PDO MySQL.
The migration and tests have **not** been validated on MySQL 8.4 LTS; run the
clean migration and full suite on the authoritative target before production.
Vite build and Pint checks do not validate database DDL.

## Database architecture validation for future implementation

Run business migrations against the exact supported MySQL 8.4 LTS version, strict
mode and InnoDB in a disposable schema. Verify `SHOW CREATE TABLE`, information
schema indexes/FKs/checks, exact DECIMAL precision and status constraints. Add a
clean install and migration-up ordering check, plus a reviewed non-destructive
upgrade/backfill rehearsal. Never use a destructive reset against production.

Required transaction tests should cover:

- Schema constraints: FK mismatch rejection, unique role/profile mappings,
  nullable roll uniqueness, status checks, deletion restrictions and precision.
- Posting: receipt/GRNI, service accrual/bill variance, transfers, production
  consumption/output/waste costing, packing, dispatch/invoice, returns/credits,
  balanced journals and audit transitions.
- Concurrency: last-stock issue, rate interval overlap, idempotency retries,
  settlement allocation, period close vs posting, sequence generation, credit
  limit and contractor custody return caps.
- Reconciliation: balances rebuilt from ledgers; inventory value agrees with
  stock GL; journals balance; trial balance and open items agree; FIFO and cost
  genealogy conserve source amounts; reversals net their original effects.
- Security: policies for posting/reversal/rate overrides/payroll/party bank data,
  user deactivation, private attachments and sensitive audit redaction.

Race tests must use independent connections and assert final ledger facts, not
only HTTP status. Test duplicate retries after both an uncommitted failure and a
committed lost response. Review `DATABASE_REVIEW.md` and `BUSINESS_RULES.md` before
writing business posting tests.

## Phase 6 executed inventory checks

InventoryTest covers evidenced openings, typed draft HTTP create/edit/post,
request validation, FIFO balances/rounding, transfer quantity/value conservation,
reservations/expiry/release/fulfilment/cancellation, stale counts/versions,
compensating reversals/downstream limits, zero-cost stock, roll identity,
contractor custody, permissions, immutable history, schema CHECK/generated-key
constraints, stock-use Catalog guards, late-line rollback and projection repair.

InventoryConcurrencyTest uses committed fixtures and separate PHP/PDO worker
processes synchronized by a start barrier. It tests competing issues, identical
posting retries and competing reservations, then asserts persisted ledger facts.
It may recreate only `irfan_textile_phase3_test`, guarded by APP_ENV and exact DB
name. Do not run tests against application data, concurrently with another test
suite on that schema, or against production. Worker DB secrets are passed through
environment variables, never command arguments or task files.

Run `php artisan test`, Pint, Composer validation/platform checks, route/view
cache compilation and Vite build using PHP 8.3+. Final counts/results are in
PROJECT_STATE.md. MySQL 8.4 DDL/runtime and interactive browser acceptance remain
outstanding; MariaDB success is not proof of target compatibility.

## Phase 7 purchasing validation

PurchasingTest covers approval/submission/closure, full and partial receipts,
accepted/rejected goods, zero tolerance, Supplier roles, immutable conversion
snapshots, duplicate posting/invoice references, partial/exact-cost matches,
physical returns and inventory/GRNI/AP conservation, reservations, roll identity,
HTTP lifecycle validation, view/print/history/payable pages, module permissions
and cross-module bypass rejection. Schema checks validate DATETIME(6) and blocked
future tax dimensions.

PurchasingConcurrencyTest launches independent synchronized PHP/PDO workers for
competing partial GRNs and competing supplier bills. Final stock/open-item facts
are asserted. Shared DatabaseRace/inventory_worker helpers retain the original
inventory race tests. They reset only the hard-guarded isolated
irfan_textile_phase3_test schema, never application data. Do not run concurrent
test suites against the same disposable database. Final executed results are in
PROJECT_STATE.md; MySQL 8.4 and browser/device acceptance remain outstanding.

## Phase 8 processing validation

ProcessingTest covers full/partial accepted receipts, zero-cost rejected returns
and re-dispatch, normal/abnormal loss costing, period-bound document posting,
historical master-rate changes versus frozen job rates, negotiated rate authority,
repeat request keys, stock/cost/GL conservation, protected custody, partial and
duplicate bill matching, roll genealogy, output reconciliation, cancellation,
all form/show/print/report routes, denied access and numeric precision boundaries.
ProcessingRoutesTest covers arbitrary combined/separate service sequences,
versioning/immutability, multi-vendor stage continuity and later-stage rejected
return re-dispatch, unit mismatch, route continuity and configurable new services.

ProcessingConcurrencyTest runs synchronized separate PHP processes and PDO
connections for competing dispatches, duplicate dispatch retries, over-receipts
against the same custody line and competing contractor bill matches. Persisted
stock quantities and AP sources are asserted. The shared worker retains the five
existing Inventory/Purchasing race tests. Only APP_ENV=testing and the exact
irfan_textile_phase3_test database may be reset. Never run two suites concurrently
on this database or substitute the application connection.

Final complete suite: **110 passed, 625 assertions** (PHPUnit 12.5.40, PHP 8.3.35,
MariaDB 10.4.32; 5m 17s). This includes 32 Processing tests and all 78 prior tests,
with nine real independent-connection race tests overall. The four final decimal,
unit-conversion and stale-period tests also passed separately (seven assertions).
No tests were skipped or left failing. Use the compatible PHP executable for:

```powershell
php vendor/phpunit/phpunit/phpunit --stop-on-error --stop-on-failure
php vendor/bin/pint --test app database tests config
```

Composer validate --strict and check-platform-reqs passed. Final Vite production
build passed. Route caching/listing passed (20 Processing routes including the
eight existing vendor/rate routes); route cache was cleared. Blade compilation
and PHP syntax checks passed for 112 compiled templates; compiled views were
cleared. Form/show/print/report HTTP rendering is covered by the full suite.
Relative documentation links passed validation. An intermediate print-template
typo was corrected before the final green suite/cache checks. Exact MySQL 8.4,
interactive browser/mobile and printed-page acceptance remain separate deployment
requirements. No application database was migrated/reset or populated by tests.
## Direct processed-fabric purchase follow-up (2026-11-11)

- Added `DirectFabricPurchaseTest` coverage for an unpaid direct purchase and a
  fully paid purchase with automatic open-item allocation. Follow-up coverage
  also verifies two PCS lots on one invoice and the expandable 100-PCS Inventory total.
- PHP syntax checks passed for the controller, request, service, routes and test.
- Vite production build passed with 70 transformed modules.
- `git diff --check` passed (line-ending conversion warnings only).
- The focused PHPUnit run could not start: the available PHP CLI is 8.2.12 while
  Composer requires PHP 8.3 or newer. No automated runtime, Blade compilation,
  browser, or target MySQL 8.4 result is claimed for this follow-up.

## Purchase-order inline textile item creation (2026-11-22)

- PHP 8.4 focused feature tests: 2 passed, 8 assertions.
- Node Purchasing regression tests: 5 passed.
- PHP syntax checks passed for the changed controller and route file.
- Blade compilation passed and the Vite production build transformed 71 modules.
- `git diff --check` passed (line-ending notices only for pre-existing/user files).

## Quantity-only purchase orders (2026-11-22)

Focused Purchasing checks cover a rate-free order, optional supplier reference
and notes, zero-valued legacy storage columns, required receipt actual cost, and
unchanged receipt/bill posting. PHP 8.4 results: 3 Purchasing tests / 26
assertions and 1 transaction-PDF test / 10 assertions passed. Blade compilation,
Pint and 5 Purchasing JavaScript tests passed. The production-build retry was
blocked before compilation by a transient Windows/OneDrive access-denied error
resolving `vite.config.js`; the immediately preceding build for the same JS bundle
had passed with 71 modules.
# Grouped Fabric Out and receipt gain (2026-11-27)

- PHP syntax passed for the changed Processing services, request, model and migration on PHP 8.2.12 (with the existing duplicate `mysqli` warning).
- `git diff --check` passed before the final documentation update.
- The normal focused command could not start because Composer requires PHP >= 8.3.0 and the available CLI is PHP 8.2.12. A diagnostic run with the platform check bypassed initially found one historical-payload fixture that still modeled only the earlier rate-column migration. After updating it to omit the new zero gain default as a true pre-migration payload, the focused rerun passed: 26 tests / 235 assertions in 115.11 seconds, including both new scenarios.
- New feature coverage checks one challan with two independent FIFO/custody lines and a 100 M close returning 105 M with a recorded 5 M gain. Exact MySQL 8.4 remains pending.
- The production Vite build passed outside the restricted sandbox: 71 modules transformed.
- Blade template compilation passed with the PHP platform check bypassed; `git diff --check` passed with line-ending warnings only.
- Route continuity follow-up passed 43 tests and 366 assertions on PHP 8.4.9 with the isolated MariaDB 10.4.32 database. `ProcessingFabricFlowTest`, `ProcessingRoutesTest`, and `ProcessingWorkspaceTest` covered grouped confirmation through the form endpoint, separate custody, redispatch stock, and sequential route validation.
- Linked route form and draft repair passed 44 tests and 391 assertions across the same suites and runtime. The Chromium smoke test verified that following inputs update when an output changes or a stage is removed. It also passed the existing workspace and mobile checks after aligning two assertions with the rendered navigation and job list.
- Local activation verified the three new columns, the receipt check and matching before-and-after checksums for nine operational tables. The separate MariaDB test database rerun passed grouped Fabric Out and measured Fabric In gain on PHP 8.4.9 (2 tests, 17 assertions).
- Grouped Fabric In passed 37 tests and 391 assertions on PHP 8.4.9 and isolated MariaDB. The feature test received a shirt in meters and a dupatta in pieces on one receipt, checked separate rates and stock, verified rollback on an invalid second line and checked draft, print and retry behavior. Chromium passed the grouped and individual forms on desktop and mobile, including exclusion of unreceived lines. The Vite production build passed with 71 modules.
# Textile item edit and guarded delete (2026-12-01)

- PHP 8.4 syntax checks passed for the changed Catalog service, controller,
  models and policy.
- Focused `CatalogWorkspaceTest` coverage passed: 2 tests / 16 assertions. It
  verifies editing, deleting an unused item and its specification, blocking a
  purchase-referenced item, hiding Delete from a view-only user, and rejecting
  the unauthorized DELETE request.
- The complete Catalog workspace file produced 9 passes and 5 failures. Four
  failures are existing navigation/redirect assertion drift unrelated to this
  change; the fifth was corrected in the new viewer assertion before the focused
  green rerun.
# Transaction draft maintenance (2026-12-01)

- Purchasing draft edit/delete HTTP coverage passed: 1 test / 14 assertions.
- Processing draft delete and preparation-only authorization coverage passed:
  1 test / 11 assertions.
- Sales draft delete, idempotency and cancellation coverage passed: 1 test / 7
  assertions.
- PHP syntax, route registration and Blade compilation passed. No migration or
  SQL deployment script applies because the existing document state, lock version
  and audit model are reused.

# Permission-aware navbar dropdown positioning (2026-12-02)

- PHP syntax passed for the shared module-tabs Blade component.
- Direct Sale feature coverage now asserts the viewport positioning hooks and
  fixed layout-independent anchor, synchronous pre-open positioning, and guards
  against restoring the hard-coded Sales/Finance `right-0` menu class.
- `git diff --check` passed with line-ending warnings only.
