# 03 --- HPP, Inventory & Automatic Accounting Rules

## Financial Logic Specification --- V1

## 1. Core principles

-   Sales, inventory, HPP, and accounting are connected but separate
    modules.
-   HPP must be reproducible from historical transaction snapshots.
-   Buying inventory is not automatically the same as recognizing HPP
    expense.
-   Customer tax collected is not automatically sales revenue.
-   A sale must not be posted twice.
-   All financial postings must balance.
-   The same calculation definitions feed Android and Google Sheets.

## 2. F&B HPP

### 2.1 Recipe-based theoretical HPP

For a menu:

`Menu Theoretical HPP = Sum(Ingredient Quantity × Ingredient Unit Cost) + Modifier HPP`

Example: - Coffee: Rp3,000 - Milk: Rp2,500 - Sugar: Rp500 - Cup: Rp500

Base HPP = Rp6,500.

If selected topping has: - Additional selling price: Rp3,000 -
Additional ingredient cost: Rp1,000

Final HPP = Rp7,500.

Selling price and HPP modifier deltas are separate fields. An option may
add price without consuming stock, consume stock without additional
price, or do both.

### 2.2 Modifier rules

Each menu can attach one or more modifier groups.

Example: - Sugar level: required, select one. - Ice level: required,
select one. - Topping: optional, select multiple. - Milk type: required,
select one.

Validation: - Enforce min/max selection. - Do not allow inactive
option. - Store selected options on sale line. - Store price and HPP
snapshot at sale time. - Store ingredient consumption snapshot. - Do not
change past sales when modifier config changes.

### 2.3 Costing method

V1 should implement Weighted Average Cost as the default costing method
for ingredient inventory. FIFO can be added after core stock ledger and
valuation tests are stable.

Weighted Average:
`New Average Cost = (Old Stock Value + Received Stock Value) / (Old Quantity + Received Quantity)`

Define handling for: - Purchase freight/additional landed costs. -
Supplier discounts. - Purchase returns. - Stock adjustments. - Negative
inventory (prefer block or explicit exception approval). - Unit
conversion.

The method and cost snapshot must be consistent across backend and
reports.

## 3. Service HPP

Service HPP can include: - Direct labor. - Outsourcing. - Consumables. -
Direct project costs. - Allocated overhead when configured.

V1 should allow direct cost entries linked to a service sale line or
project reference.

Do not automatically allocate all general operating expenses to each
service unless an explicit allocation rule exists.

`Service Gross Profit = Service Revenue (excluding applicable tax) - Direct Service Cost`

## 4. Inventory ledger

Every stock change must have a movement record: - Purchase receipt. -
Sale consumption. - Waste. - Stock count adjustment. - Refund/return
restock (only when goods are physically returned and usable). - Manual
correction. - Transfer types reserved for future multi-location support.

No screen may directly overwrite current stock quantity without creating
a movement.

### Unit conversion

Support dimension-safe conversions: - kg ↔ g - liter ↔ ml - box ↔ piece
only when a configured pack conversion exists.

Reject incompatible conversions.

### Stock count

Stock opname: 1. Create count session. 2. Capture system quantity. 3.
Enter physical quantity. 4. Calculate variance. 5. Require reason for
variance. 6. Require PIC/Manager approval according to threshold. 7.
Create adjustment movement. 8. Generate accounting impact where
applicable.

## 5. Waste

V1 waste reasons: - Spoilage / expired. - Spillage. - Preparation
loss. - Wrong order. - Customer return not reusable. - Staff meal. -
Complimentary. - Other.

Waste record: - Ingredient. - Quantity and unit. - Reason. - Cost
snapshot. - Employee profile. - Date/time. - Notes. - Approval status.

Waste reduces inventory and is reported separately from theoretical sale
consumption.

## 6. Theoretical vs actual food cost

Theoretical consumption:
`Theoretical Usage = Sum(Sold Quantity × Recipe Ingredient Quantity, including selected modifiers)`

Actual usage for a period:
`Actual Usage = Opening Stock + Purchases Received + Transfer In - Transfer Out - Closing Stock`

If waste is recorded separately: - Report theoretical sales
consumption. - Report recorded waste. - Report unexplained variance. -
Avoid adding waste twice if it is already reflected in actual usage.

`Usage Variance = Actual Usage - Theoretical Usage`

Variance is an investigation indicator, not automatic proof of theft or
misconduct.

Reports: - By ingredient. - By menu. - By period. - By waste reason. -
By employee/shift where relevant.

## 7. Purchase & receiving

-   Purchase record can have ordered and received quantities.
-   Inventory increases only for received quantity.
-   Invoice price and landed costs affect inventory cost according to
    configured policy.
-   Difference between ordered and received quantity must be visible.
-   Supplier price history is retained.
-   Purchase payment creates cash/bank or payable accounting entries.

## 8. Automatic accounting --- example journal rules

Exact account names are configurable in Chart of Accounts. Default
mappings must be reviewed by PIC/finance.

### 8.1 Cash sale

Debit: - Cash / payment clearing account.

Credit: - Sales revenue. - Customer tax payable (if collected and
applicable).

### 8.2 Sale cost recognition

Debit: - Cost of Goods Sold / HPP.

Credit: - Inventory.

### 8.3 Inventory purchase on credit

Debit: - Inventory.

Credit: - Accounts Payable.

### 8.4 Pay supplier

Debit: - Accounts Payable.

Credit: - Cash / Bank.

### 8.5 Operating expense paid

Debit: - Relevant expense account.

Credit: - Cash / Bank or Accounts Payable.

### 8.6 Refund

Reverse or adjust the original revenue/tax/payment entries according to
refund method. Restock only if physical items are returned and usable.

### 8.7 Service sale

Debit: - Cash / receivable / payment clearing.

Credit: - Service revenue. - Applicable tax payable.

Direct service costs are recognized against the appropriate cost account
according to accounting policy.

## 9. Accounting controls

-   Double-entry journal.
-   Debit total equals credit total.
-   Source transaction and journal idempotency.
-   Posted journal is immutable.
-   Reversal/adjustment instead of delete.
-   Closed period lock.
-   Trial balance validation.
-   General ledger drill-down to source transaction.
-   No cashier access to journal edit.

## 10. Tax engine

Each tax profile: - Name. - Tax type. - Rate. - Taxable base rule. -
Inclusive/exclusive mode. - Applicable item/category. - Effective date
range. - Rounding policy. - Active status.

Support distinct configurations for: - Customer-facing tax. - Business
turnover tax estimate/liability. - Future withholding/input/output tax
if later required.

Do not combine tax types into one generic percentage. The PIC must
configure the applicable legal treatment.

Tax snapshot per transaction: - Tax profile. - Rate. - Taxable base. -
Tax amount. - Calculation mode.

Changing a rate applies only to new transactions from its effective
date.

## 11. Month closing

Pre-close validation: - All sales synchronized. - All payments
reconciled. - Stock movements processed. - Stock count completed or
exception acknowledged. - HPP calculated. - Journals balanced. -
Suspense/unclassified accounts reviewed. - Tax summary reviewed. - Cash
shifts closed or exceptions noted.

Closing: - Create period snapshot. - Lock period. - Record closing actor
and timestamp. - Generate monthly reports. - Sync Google Sheets. - Send
owner report if configured.

Reopening requires Owner/PIC re-authentication, reason, and audit log.

## 12. KPI definitions

Revenue: - Net sales excluding applicable customer tax. - Define
discount treatment consistently. - Refunds reduce net sales.

HPP: - Recognized cost of sold F&B items plus direct service cost
according to report scope.

Gross Profit: `Net Revenue - HPP`

Gross Margin: `Gross Profit / Net Revenue × 100`

Net Profit: `Gross Profit - Operating Expenses - Other applicable costs`

Average Transaction Value: `Net Sales / Completed Transactions`

Food Cost Percentage: `Recognized Food HPP / F&B Net Sales × 100`

Purchase Spend: - Amount of supplier purchases in the period. - Must not
be confused with HPP consumed in the period.

Comparison: - Current month vs previous full month. - Current
month-to-date vs equivalent date range in previous month. - If previous
baseline is zero, show New / No Baseline rather than divide by zero.

## 13. Reconciliation requirements

-   Sales totals reconcile to payment records and payment clearing.
-   Inventory ledger reconciles to stock valuation.
-   HPP journal reconciles to HPP report.
-   Journal debits equal credits.
-   Monthly totals reconcile to daily totals.
-   Annual totals reconcile to monthly totals.
-   Google Sheets values match Reporting API payloads.
