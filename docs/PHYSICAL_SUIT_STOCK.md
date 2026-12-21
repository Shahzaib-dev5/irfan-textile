# Physical suit stock follow-up — 2026-10-28

## Available ready suits PDF

On **Inventory → Physical suit stock**, select **Download stock PDF** to export
all matching rows across the warehouses you can view. The report groups ready
suits by article and warehouse and shows on-hand, reserved, and available
quantities for released, unexpired stock in active warehouse storage. Articles
with no quantity available are omitted. The export uses the selected filters
and includes rows beyond the current screen page.

Choose **Print stock report** to open the same filtered PDF in a new tab.
Use the PDF viewer's print button to print it.

The A4 report uses the logo, company name, address, and contacts from Company
Settings. It fits on one page when space permits. For longer reports, the
company profile and column headings repeat and the footer shows page numbers.

## Enter multiple suit items at once — 2026-12-17

In **Add ready suits**, choose **Existing suits** or **New suits** and set the date
for the submission. Use **Add line** for each additional item. Each line has its
own quantity, warehouse, quality, batch and reference fields. Existing suits
have a cost per suit and opening schedule reference on each line. New suits
have a separate actual material list per line. A new line starts with the
previous line's warehouse, which you can change. **New item** selects the
created article on the line that opened the popup.

One confirmation saves up to 20 lines. Each line creates its usual opening
adjustment or production records. If any line fails, the entire submission rolls
back. Retrying the same confirmation does not duplicate stock. A submission
uses one stock source and date for all lines, with up to 400 material rows total.
The existing entry and confirmation routes handle the form. No database
migration is required.

## Select a finished textile item directly — 2026-12-16

In **Add ready suits**, select an active stock-managed **Finished Product** with
the **SUIT** unit. The picker shows its SKU, name and category from Textile Items.
For a missing SKU, **Add textile item** opens a popup for item code, name and
category. Saving creates a Finished Product in whole suits, selects it and
preserves the ready-suit form in progress. It requires Catalog management
permission as well as access to the Ready Suit entry screen. The category and
the SUIT unit must already be active. Saving the item creates no stock.

Confirming stock uses the existing opening or production process. On the first
confirmation for an unconfigured item, the posting transaction creates the
internal product variant link required by Production and Wholesale. Design,
color, configuration code and piece count are optional for this internal link.
Existing configured variants retain their details and eligibility checks. Use the
Catalog variant workflow before the first confirmation if the SKU needs a
formal design and color configuration.

The existing entry screen is GET `/physical-stock/create` and the item popup
saves through POST `/physical-stock/items`. Confirmation remains POST
`/physical-stock`. Apply the [migration](../database/migrations/2026_12_16_000001_allow_item_only_product_variants.php)
or the equivalent [standalone MySQL SQL](../database/sql/2026_12_16_allow_item_only_product_variants.sql)
before rolling out the application changes. The migration relaxes nullability on
four columns of `product_variants` and retains existing keys and posted data.
See [deployment](DEPLOYMENT.md#ready-suit-textile-item-selection-2026-12-16).

## Sidebar navigation follow-up — 2026-10-31

Physical Suit Stock now has a collapsible sidebar menu using the same navigation
pattern as the other modules. It opens automatically on its own screens and links
to suit stock, processed fabric, adding ready suits, warehouse transfers, count
correction/damage, stock ledger, ready-stock inspection and Wholesale. Links are
shown only with the same existing permissions as the corresponding page shortcuts;
the routes and backend authorization remain unchanged. The original in-page
shortcuts remain available. No migration, new table, posting rule or business-data
change is involved. The feature test verifies the active route and restricted users.
Focused PhysicalSuitStockTest passed 8 tests / 57 assertions on PHP 8.4.9 using
the isolated test database; Blade cache compilation, Pint for the changed test,
and `git diff --check` passed. Interactive browser testing was not performed.

Changed: `app/Modules/Core/Resources/views/layouts/app.blade.php`,
`resources/views/components/erp/physical-stock-navigation.blade.php`,
`tests/Feature/PhysicalSuitStockTest.php` and this guide. No new routes or screens.
Suggested commit: `feat(inventory): add physical stock sidebar navigation`.

User-authorized simplification of daily Production/Finished Goods entry and
Wholesale client history. Tax, payroll and statutory filing remain outside scope.

## Operator flow

Processing → Processed fabric inventory → Physical Suit Stock → Add ready suits
→ Wholesale order/dispatch/invoice → Finance receipt and settlement.

Physical Suit Stock lists article/SKU, name, category, optional design, color and suit configuration,
warehouse, quality, on-hand, reserved,
available and carrying value. Ready suits hide batch and volume references and
exclude positions with zero on-hand quantity before pagination. Article definitions still belong to Catalog.
Vol reference uses the existing lot external reference; it is not a new master.
Batch number is a unique stock lot. Add Ready Suits generates one when the
field is blank. Warehouse transfers preserve that identity.
Source-history links reuse existing layer traceability and processing job history.

Stock entry has two sources:

* Existing suits at system opening: enter the actual whole suit count. The
  opening schedule reference and cost per suit are optional on this screen.
  A blank cost records zero carrying value and no journal. A cost entered
  generates an opening equity posting for any nonzero stock value. Enter only
  goods already held when opening the system.
* New suits made from our material: select actual source lots and consumed
  quantities, finished article, actual suit count and destination. One transaction
  creates an actual recipe, confirmed batch and completed output report through
  existing Production services. Full-batch quantities avoid per-suit rounding.
  Source FIFO cost (including recorded processing charges) transfers to output.

Source / inspection notes are optional. Opening stock uses the schedule
reference in its adjustment explanation when supplied and uses a Ready Suit
opening count explanation when both fields are blank. A production receipt
marked Rejected records the selected status in its report note. Stock source
uses two radio options. Finished textile item search and selection share one
field. Material lots and categories in the textile item popup also have search.
The Ready Suit form defaults Quality to Inspected and ready for sale (`released`).

No manual editable balance or cost-free daily stock creation is introduced.
Complex WIP, separately measured wastage, recoverable scrap, added conversion
costs and packing remain under Advanced Manufacturing in the sidebar. The main
module tabs omit Production and Finished Goods. The simple conversion
records all entered material as consumed into the finished output and does not
claim separate wastage reporting or a pre-approved standard recipe.
Purchased finished suits should use Purchasing; physical count corrections and
damage use the linked Inventory workflow. Transfers use existing warehouse moves.
Pending/held/rejected stock needs appropriate quality release before sales.

## Stock and client ledgers

Stock pages derive quantity/reservations/value from existing ledgers. Existing
Sales dispatch reduces the same stock and records COGS/revenue; invoices establish
AR, and Finance receipts/credits/reversals feed the same client ledger. The new
Sales customer history includes dated deliveries (article, batch, warehouse,
quantity and sale amount), debit/credit entries and net billed balance filtered
to this customer role and receivable accounts. Credit exposure remains separately
labelled because it also includes unbilled deliveries and order commitments.
Payment allocation does not post a second receipt. Finance permissions remain
separate; Wholesale can see its customer history, not general Finance controls.

## Files and routes

New Inventory PhysicalSuitStock service, PhysicalSuitRequest, PhysicalSuitController,
physical/index and physical/create Blade views, PhysicalSuitStockTest.
Changed Inventory routes/inquiry, core layout, Processing navigation, Sales
workspace/history/show views and FinanceSalesIntegrationTest.

* GET `/physical-stock`: warehouse suit/pack balances.
* GET `/physical-stock/processed-fabric`: processed fabric balances/history.
* GET `/physical-stock/create`: simple ready-suit entry.
* POST `/physical-stock`: atomic confirm.
* Existing `/sales/customer-history/{customer}`: delivery and client ledger.

Existing inventory view/manage/post and production manage/confirm permissions
are enforced at routes and posting services. No new role grants or passwords.
UUID-derived child keys, input hashes and company locks preserve retry safety.
Failed conversion rolls back recipe, batch, output, stock, cost and audit together.

## Schema, deployment and verification

No new tables or migrations. No application business data, opening balances or
transactions are seeded. Existing stock, production, journal and open-item tables
remain authoritative. Deploy PHP/Blade changes and rebuild CSS assets; clear
route/view caches if previously cached. Do not run migrate:fresh on the app DB.

The Sales invoice error (attempt to read lot on null) was caused by Blade
directives touching plain text: invoice rendering continued into return-only
fields. Separate directive boundaries fix this without altering stock history.

Verification results are recorded in TESTING.md. The first attempt failed during
isolated test-schema setup because C: was full, before any assertions. The empty
new test file was restored after space was freed. No application migration ran.

Suggested commit: `feat: simplify physical suit stock and expose customer ledger`.
Final checks: 22 tests / 102 assertions passed; Vite build (69 modules), four-route
registration, Blade compilation and 167 compiled PHP view syntax checks passed.
Ready for operator review. Interactive browser acceptance and exact MySQL 8.4
verification remain pending. No Git repository was present, so no commit was made.
