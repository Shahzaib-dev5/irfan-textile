# Warehouses without internal locations (2026-11-16)

The user clarified the requirement: **multiple warehouses can be added; no internal
locations or racks should be created or selected by operators**. This supersedes
the earlier single-warehouse interpretation in this conversation. No new phase,
schema migration, data reset or backup restoration is part of this correction.

## Current behavior

- `/warehouses`: lists accessible warehouses, with Add warehouse and Edit actions
  for warehouse managers.
- Existing create/edit/save routes accept unique code, name, address and status.
  Deactivation rejects warehouses with stock. Location-management requests are denied.
- Each new warehouse automatically receives one internal ledger location. Existing
  stock FKs and vendor custody records remain implementation details, not a rack UI.
- Receiving, physical suits, purchasing, processing, production, packing and sales
  returns select warehouse names only. A sole eligible warehouse is preselected;
  multiple eligible warehouses are offered without their internal location names.
- Warehouse transfers are available again through Inventory / Physical Suit Stock.
  Each line can search source stock by position ID, SKU, item name, lot, lot
  reference, roll or warehouse.
  **Confirm transfer** saves and posts in one atomic action; no separate draft/review
  step is required. Both inventory manage and post permissions are required. The
  existing stock/FIFO services remain authoritative, with the creation key reused
  for posting replay protection. Failed posting rolls back the draft and movements.
  After a successful confirmation, Inventory Documents opens with a confirmation
  message and the posted transfer in the list. Opening/adjustment screens retain
  their existing draft workflow.
  Transfer details and printouts show the item, both warehouse names and
  quantity with its unit. Batch numbers and lot references are hidden.
  Print document and Download PDF use the company-branded transaction layout
  with transfer remarks and separate quantity totals for each unit. The compact
  A4 layout keeps short transfers on one page. Longer transfers repeat the
  configured company header and column headings on continuation pages, with
  remarks and signatures following the last item.
- Stock reports show actual warehouse names and allow filtering by warehouse.
- Vendor custody is assigned automatically; it does not create another warehouse.
- Damaged/unchecked returns in any warehouse's default storage remain held and
  cannot be picked until properly released. No separate quarantine room is needed.

## Files and verification

Implementation touches WarehouseService, MainWarehouse (default storage/custody
helper), WarehouseController, warehouse views, shared warehouse selector/filter
components, transaction forms, navigation, warehouse display labels, Sales return
validation and Purchasing context selection. Existing stock/document services and
tables are reused. No new HTTP routes or database migrations.

Tests cover multiple warehouse creation, duplicate-code rejection, location API
rejection, one automatic storage record per warehouse, stock receipt and transfers,
deactivation with stock, held returns and multi-line browser selection. Current
results are in TESTING.md; prior single-warehouse results are historical only.

Transfer source search passed the warehouse and permission feature checks
(11 tests, 140 assertions). A headless Edge smoke check verified independent
search and selection on two lines, including keyboard and mouse selection.

Suggested commit: `feat(warehouses): support multiple warehouses without location setup`.

Ready for operator review: 30 tests / 165 assertions, two-warehouse browser checks,
Vite build, Blade compilation and diff checks passed. No additional data changes
were made to the application database during this correction.

## Earlier authorized local dummy reset (already completed)

Before the clarification, the user permitted deleting dummy data. The previous
reset removed 67 documents, 9 lots, 26 movements, 31 journals and linked operational
rows, one bank statement, 3 warehouses and 6 locations. Users, six parties,
catalog, recipes/routes, accounts, company and calendar were retained. It created
one initial Main Warehouse. No second reset is being performed. New warehouses
can now be added alongside it; old dummy transactions have not been restored.

Private full SQL backup: `storage/app/private/before-main-warehouse-20261116.sql`
(454,433 bytes), SHA-256
`2B7FD6FACB8B61CB9714C75E4AFB8DFAE5968CC207416D2CF870145BB097D3C6`.
Recovery should first restore the full dump to a separate database for verification.
Overwriting the active database would replace any transactions since the reset.

The non-production `warehouse:reset-dummy` command remains an explicitly destructive
maintenance tool with preview-by-default, exact-database/actor/backup requirements,
transaction rollback and FK checks. Never run it as a normal deployment/setup step.
No automatic deletion or consolidation is required to use warehouse-only screens.

Existing installations with multiple old internal locations retain those identities
for history; new receipt choices expose one default per warehouse. A dedicated data
consolidation of such legacy records is not included. Exact MySQL 8.4 and concurrency
stress remain unverified; local checks use PHP 8.4.9 and MariaDB.

## Assign warehouses to users

For role-wide access, open **Permissions**, load the role, tick the warehouses,
and save warehouse permissions. The same checkboxes appear on the role edit
form. A role with an explicit warehouse selection overrides individual user
assignments. Users with multiple active explicitly scoped roles get the
warehouses selected across those roles. Clearing a role's selections in
selected-warehouse mode grants that role no warehouses. The system
administrator role always sees every warehouse.

A system administrator can open **Users → Edit user → Warehouse access** and
check each warehouse the user needs. The user also needs the role permissions
for Inventory, Sales or another operational module. System administrators
have access to all warehouses. Existing users start with the existing
warehouses assigned to preserve access during deployment. New users and new
warehouses require explicit assignment for non-admin access.

Inventory stock, totals, movements and stock documents respect warehouse
assignments. In **Sales → Sell warehouse stock**, the selected warehouse limits
the listed products and lots. The server checks the real warehouse of the
position on dispatch, including manual submissions and drafts confirmed later.
Transfers require access to both warehouses. Stock postings in other modules
also check physical warehouse assignments. Vendor custody is managed by the
Processing workflow. Company-wide Finance and historical documents in other
modules continue to use their existing module permissions.
