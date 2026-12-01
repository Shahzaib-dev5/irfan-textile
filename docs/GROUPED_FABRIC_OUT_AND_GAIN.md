# Grouped Fabric Out and measured Fabric In gain

Implemented 2026-11-27 as a Processing UX and stock-control follow-up. The Phase 12 boundary is unchanged.

## Operator flow

- Fabric Out keeps one vendor, service, date and challan while allowing up to 20 independent fabric lines. Each line selects its own released internal stock position, quantity and fabric identity details. This supports sending the main fabric and a chiffon dupatta together.
- The first and additional lines remain separate immutable dispatch lines with their own FIFO issue, vendor-custody position and outstanding balance.
- In a sequential Processing route, choose the first input and each stage's output. The form sets later inputs from the preceding outputs, and the server checks the links when saving and publishing. For an older mismatched draft, review the proposed item changes and select **Link stage inputs**, then **Publish route**. The repair updates the draft inputs and records an audit event. For separate fabrics on one challan, select **Add fabric** in Fabric Out. Receiving one grouped line leaves the other lines in vendor custody.
- Cut-before-dispatch remains a single-line atomic conversion. It cannot be mixed with grouped lines because each physical cutting needs its own measurement evidence.
- In **Fabric In**, select the Fabric Out challan and choose **Load challan**. All outstanding lines from that challan can return to one warehouse on one receipt. Enter actual quantities, quality, loss or gain and billing for each fabric. Uncheck any line still at the vendor. Each line closes only its entered source quantity and creates its own stock lot and cost record.
- Enter a nonzero measured gain only when the physical source-unit quantity increased during processing. Conservation is `quantity closed + gain = returned source-equivalent quantity + loss`. The grouped warehouse form supports same-unit returns, cut pieces and complete sets. Use the individual-line option for incomplete suit sets or direct vendor handover.
- Gain does not alter the original dispatch or custody quantity. The issued material cost is spread over the actual returned quantity and the normal receipt service cost is added. The receipt, stock movement and audit payload retain the gain.

## Database and deployment

Migration `2026_11_27_000001_add_grouped_fabric_out_and_receipt_gain` adds only:

- `processing_route_steps.independent_input` and `processing_job_steps.independent_input`, both false by default;
- `processing_receipt_lines.gain_quantity DECIMAL(20,6)`, zero by default;
- a revised receipt conservation CHECK that includes gain and prohibits gain on rejected returns.

Existing rows receive zero/false defaults. No stock is replayed, no posted document is updated, and historical payload hashes omit those defaults. Take a backup, deploy the code and run `php artisan migrate --force`. For phpMyAdmin, run `database/sql/2026_11_27_grouped_fabric_out_and_receipt_gain.sql` once instead of the Laravel migration, then mark/coordinate the migration state in the normal deployment process so it is not run twice.

The local `irfan_textile` migration ran in batch 20 on MariaDB 10.4.32. The local schema lacked the original receipt check, so the migration installed the revised check directly. The pre-migration backup is stored privately at `storage/app/private/before-grouped-fabric-migration-00946062.sql`. Before-and-after checksums matched for documents, dispatches, stock movements, balances, FIFO layers, inventory values and journals. The existing receipt quantities, cost and movement references also matched.

Grouped Fabric In reuses the existing receipt and receipt-line tables, Fabric Flow draft payload and document routes. The warehouse form does not require another migration or SQL script.

## Known limits

Grouped dispatch lines share the vendor, processing service and agreed rate. Warehouse receipts retain each line's inspected quantities and actual rate. Each receipt can include up to 100 dispatch lines. Cut-before-dispatch supports one fabric at a time. See [Testing](TESTING.md) for the local test runtime and results. MySQL 8.4 verification is pending.

Suggested commit: `feat(processing): group fabric dispatch and record receipt gain`.
