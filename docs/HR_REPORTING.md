# HR & Payroll and Reporting foundation (Phase 13)

This additive foundation follows the existing single-company textile ERP. It does not alter parties, stock, vendor custody, posted source journals, settlement history or existing balances.

## HR & Payroll

Employees are a staff master, not Parties and not login Users. The current foundation stores employee number, identity/contact details, department/designation, employment dates/status, pay frequency and base salary. Attendance is recorded once per employee per date; leave requests retain requester/reviewer and approval history. Payroll periods have employee line snapshots for basic pay, allowances, overtime, deductions and calculated gross/net totals. Payroll source documents link back to the existing `documents` journal root so a completed posting can use the authoritative Finance journal and payment systems. No employee data or opening balances are seeded.

HR provides employee create/edit, daily attendance entry, leave request/review, payroll draft preparation with decimal-safe line totals, period-overlap protection, and cash/bank payment posting. The payroll draft snapshots employee pay lines; an authorized reviewer with Finance posting permission confirms payment to an expense account and configured cash/bank account through the existing balanced Finance cash/bank journal. The linked source document and run history are retained, and authorized reversals use the existing Finance reversal service.

## Reporting

The first screen is read-only and date-filtered. It summarizes posted sales invoices and supplier bills, confirmed payroll totals, and current stock quantities grouped by item and base unit. Stock comes from posted stock movements; incompatible units are never combined. Financial statements, party statements, production/processing/purchasing drilldowns and exports should continue to use their source module services and are not duplicated here.

## Schema and files

Migration `2026_12_06_000001_create_hr_payroll_foundation.php` adds `employees`, `employee_attendance`, `employee_leave_requests`, `payroll_runs`, `payroll_run_lines` and `payroll_run_documents`, along with four permission catalog entries. The [standalone phpMyAdmin script](../database/sql/2026_12_06_hr_payroll_foundation.sql) installs the same tables and permissions. For an existing manual installation with missing HR permissions, see the [deployment repair](DEPLOYMENT.md#missing-hr-permissions-after-a-manual-import).

Routes: `/hr-payroll`, `/hr-payroll/attendance`, `/hr-payroll/leave`, `/hr-payroll/payroll` and `/reporting`. View, manage and approve permissions gate HR actions; payroll payment also requires Finance posting permission, and reversal requires Finance reversal permission. All entry points require authenticated active users. Reporting never writes business data.

## Limits and next work

Payroll amounts are entered by an authorized operator; attendance does not automatically calculate salary. Payroll payment requires operator-selected salary expense and cash/bank accounts and an evidence reference. Payslips, deduction remittance workflow, employee advances, biometric imports, automatic bank execution and formal leave accrual policy remain out of scope; tax/statutory filing is explicitly excluded. Reporting still needs production/processing drilldowns, source reconciliation and export.
## HR and Payroll access

In **Roles → Edit role**, set **View**, **Manage**, and **Approve** separately
under **Human Resources** and **Payroll**. Select View with the actions the role
needs. HR controls employees, attendance and leave. Payroll controls pay
settings, payroll drafts and approval. Posting or reversing payroll payments
also requires the corresponding Finance permission.

Users with HR access alone can manage employee details without accessing
payroll amounts. Reporting displays payroll totals only with Payroll View.
Existing HR grants seed the corresponding Payroll grants during deployment.
