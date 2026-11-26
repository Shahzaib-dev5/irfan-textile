# Supplier and vendor invoice rate differences

Under **Finance → Textile Bills**, choose **Supplier Bill** for a goods receipt or
**Vendor Bill** for accepted Fabric In service. Select the source line and billed
quantity and enter the actual invoice rate. The form shows the receipt rate and
estimated signed difference. The existing manual vendor bill adjustment is for
commercial additions or deductions separate from service unit prices. Direct
Vendor Bill records stand-alone services and their payable directly.

Confirmation clears the original GRNI or processing accrual for the matched
quantity and posts the actual invoice as a single payable. The supplier cost
difference uses the net price after any line discount. Unbilled quantity and
accrual are tracked separately. Partial bills conserve the accrual, with the last
match taking any decimal rounding residual. The bill, cost entries and payable
commit in one transaction under existing posting permissions.

The original lot's FIFO allocations and cost links take the difference to current
stock, vendor custody, downstream production and packed stock, or the original
expense such as COGS or abnormal loss. Customer returns posted before the bill
are separated from the still-sold share. Later returns restore their proportion of
the adjusted COGS. A mixed Fabric In uses its recorded retained-meter split across
the output lots. For a partial invoice, the variance computed on the billed quantity
is distributed across the eligible physical lineage of the matched lot. Billed
purchase returns use clearing and the matched actual invoice value at credit.
Unbilled returns relieve GRNI and the return cost difference uses account 5123.
An inventory transfer reversal restores the late valuation to the source FIFO
layer. The posting date must cover affected stock events in an open period.

The additive `2026_11_26_000001_add_bill_cost_adjustments` migration creates
`inventory_cost_adjustment_lines`, a signed record linked to the invoice line,
root layer and the specific inventory or expense allocation. It adds nullable
purchase return and supplier credit relief fields so historical rows remain
readable. The processing match check allows a different net invoice amount and
retains a nonnegative accrued relief. It provisions the supplier return cost
variance account. Existing `late_cost` value entries carry stock amounts and
quantity entries remain physical events. Existing bill and return routes are used.

The main services are `BillCostAdjustment`, `PurchasingService`, `ProcessingService`,
`SupplierCreditService`, `SalesService`, `InventoryService` and `StockLedger`.
Operator forms and billed rate detail appear in the Purchasing and Processing
workspaces. See [validation](TESTING.md).

Suggested commit `feat: post supplier and vendor bill cost differences`.
