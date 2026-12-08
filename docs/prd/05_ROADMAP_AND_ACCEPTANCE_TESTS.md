# 05 --- Roadmap & Acceptance Tests

## Android POS V1

## 1. Development strategy

Build in small, testable modules. Do not ask the coding agent to
generate the entire application in one pass.

Suggested duration for one developer using AI assistance: approximately
10--14 weeks for a controlled V1, subject to testing and implementation
complexity. Do not promise a release date before repository setup and
technical spikes.

## 2. Roadmap

### Phase 0 --- Project foundation

-   Flutter project.
-   Supabase project.
-   Environment configuration.
-   CI basics.
-   Database migration framework.
-   Logging.
-   Design system.
-   Google OAuth proof of concept.

Deliverable: app starts, Owner/PIC can authenticate, database migrations
run.

### Phase 1 --- Access control & employee profiles

-   Owner/PIC Google login.
-   Business workspace.
-   Employee profiles.
-   PIN hashing and validation.
-   Role and permission model.
-   Settings protection.
-   Audit log.
-   Device registration.

Deliverable: cashier can use internal profile without Google login;
cashier cannot access Settings.

### Phase 2 --- Catalog, modifier & POS

-   Categories.
-   F&B and service items.
-   Modifier groups/options.
-   Modifier validation.
-   Cart.
-   Payments.
-   Transaction history.
-   Receipt.
-   Refund/void permissions.

Deliverable: complete test sale with modifiers.

### Phase 3 --- Inventory & HPP

-   Ingredient catalog.
-   Units and conversions.
-   Supplier.
-   Purchase receiving.
-   Stock ledger.
-   Recipe costing.
-   Modifier ingredient mapping.
-   Weighted Average Cost.
-   Stock count.
-   Waste log.
-   HPP snapshot.

Deliverable: sale reduces stock and stores correct historical HPP.

### Phase 4 --- Automatic accounting

-   Chart of Accounts defaults.
-   Journal posting.
-   Sales and payment journals.
-   HPP/inventory journals.
-   Purchase and payable journals.
-   Expense journals.
-   Refund/reversal.
-   General Ledger.
-   Trial Balance.
-   Profit & Loss.
-   Balance Sheet.
-   Cash Flow.

Deliverable: all sample transactions produce balanced journals.

### Phase 5 --- Reporting & Google Sheets

-   Reporting API.
-   Daily sales.
-   Monthly summary.
-   Monthly comparison.
-   Yearly summary.
-   HPP comparison.
-   Menu performance.
-   Purchase/supplier analysis.
-   Tax report.
-   Master Google Sheets template.
-   Idempotent Sheets synchronization.

Deliverable: Android and Sheets display identical report values.

### Phase 6 --- Shift, closing & remote settings

-   Cashier shift opening/closing.
-   Cash reconciliation.
-   Period pre-close validation.
-   Period lock.
-   Owner remote settings.
-   Config versioning.
-   Device sync.
-   Email reports (basic).

Deliverable: Owner can update a setting remotely; cashier device
receives it after sync.

### Phase 7 --- Offline, security & release testing

-   Offline order queue.
-   Retry and idempotency.
-   Conflict handling.
-   Backup/restore test.
-   RLS and authorization tests.
-   Financial reconciliation tests.
-   Android device testing.
-   Release APK/AAB.

Deliverable: release candidate with documented limitations.

## 3. V1 acceptance tests

### Authentication and access

-   Owner can log in using Google.
-   Employee can select internal profile and enter PIN.
-   Employee does not need Google Account.
-   Cashier cannot open Settings.
-   Cashier cannot modify base price.
-   Cashier cannot edit HPP or recipe.
-   Cashier cannot change modifier definitions.
-   Cashier cannot change tax.
-   Owner can reset employee PIN.
-   Failed PIN attempts are rate-limited.
-   Server rejects unauthorized settings requests even if client is
    modified.

### Remote settings

-   Owner logs in from a second device.
-   Owner changes menu price.
-   Backend saves new config version.
-   Cashier device receives update after synchronization.
-   Offline device shows pending/stale config.
-   Historical sales retain old price snapshot.
-   Every change appears in audit log.

### Modifier and HPP

-   Required modifier cannot be skipped.
-   Optional modifier can be omitted.
-   Multi-select limits are enforced.
-   Price delta is calculated correctly.
-   Ingredient consumption delta is calculated correctly.
-   Historical sale retains selected modifier and HPP snapshot.
-   Updating recipe does not rewrite old sales.

### Inventory

-   Purchase increases stock only by received quantity.
-   Sale reduces stock according to recipe and modifier.
-   Waste reduces stock with reason.
-   Stock count variance requires reason.
-   Adjustment creates stock movement.
-   Unit conversion is correct.
-   Stock ledger reconciles to stock balance.

### Accounting

-   Sale generates revenue journal.
-   Sale generates HPP journal.
-   Purchase generates inventory/payable or cash journal.
-   Expense generates correct journal.
-   Refund generates reversal/adjustment.
-   Debit equals credit.
-   Duplicate event does not create duplicate journal.
-   Posted journal cannot be silently deleted.
-   General Ledger drills down to source transaction.

### Tax

-   Exclusive calculation test.
-   Inclusive calculation test.
-   Tax-exempt item test.
-   Effective date test.
-   Historical rate snapshot test.
-   Tax payable is separated from revenue where applicable.
-   Tax report reconciles to tax journal.

### Reporting

-   Daily sales equal completed transaction totals.
-   Monthly total equals daily aggregation.
-   Yearly total equals monthly aggregation.
-   Month-to-date comparison uses equivalent date range.
-   Zero baseline does not cause divide-by-zero.
-   HPP report reconciles with HPP journal.
-   Purchase spend is not mislabeled as HPP.
-   Android KPI equals Reporting API result.
-   Google Sheets KPI equals Reporting API result.

### Offline and sync

-   Offline sale gets unique UUID.
-   Retry does not duplicate sale.
-   Retry does not duplicate stock movement.
-   Retry does not duplicate journal.
-   Sync status is visible.
-   Config version mismatch is visible.
-   Conflicting changes are not silently overwritten.

### Period closing

-   Pre-close checklist detects unresolved exceptions.
-   Closing period creates snapshot.
-   Closed period is locked.
-   Reopening requires Owner authorization and reason.
-   Reopening creates audit log.
-   Historical report remains reproducible.

## 4. Required test dataset

Before release, create a reproducible test dataset with: - F&B menu and
modifiers. - Ingredients and suppliers. - Different purchase prices over
time. - Service item and direct costs. - Cash and non-cash payments. -
Discounts. - Customer-facing tax. - Purchase invoice. - Expense. -
Waste. - Stock count variance. - Refund. - Offline transaction. - Month
boundary. - Period closing.

Run tests across at least two consecutive months. For annual reporting,
generate synthetic monthly data for a full year.

## 5. Release gates

Do not release if: - Cashier can change protected settings. - HPP
snapshots change retroactively. - Sales and stock movements do not
reconcile. - Journal debit and credit are unbalanced. - Duplicate sync
creates duplicate transactions. - Android and Google Sheets values
differ. - Closed period can be modified without authorized reopening. -
Backup restore has not been tested.

## 6. Deferred V2 scope

Explicitly do not implement in V1: - Kitchen Display System (KDS). -
Batch Production / sub-recipe preparation. - Delivery marketplace
integrations. - Loyalty and CRM advanced. - Reservation/table
management. - Multi-branch management. - AI demand forecasting. -
Advanced food safety temperature monitoring.

Keep architecture extensible, but do not build these features now.
