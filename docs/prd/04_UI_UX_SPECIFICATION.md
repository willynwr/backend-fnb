# 04 --- UI/UX Specification

## Android POS V1

## 1. UX goals

-   Cashier workflow must be fast and simple.
-   Sensitive settings must be difficult to access accidentally.
-   Owner/PIC can manage configuration remotely.
-   Financial reports must be readable on mobile.
-   Employee profile switching must be clear.
-   The application must show sync/offline status.

## 2. App entry flow

### First setup

1.  Install app.
2.  Owner/PIC selects Continue with Google.
3.  Backend creates or links business workspace.
4.  Owner/PIC configures business name, timezone, currency.
5.  Owner/PIC connects Google Sheets.
6.  Owner/PIC creates employee profiles.
7.  Owner/PIC configures products, menus, ingredients, prices, recipes,
    modifier groups, tax, and roles.
8.  App is ready for cashier use.

### Daily use

1.  Employee selects their internal profile.
2.  Employee enters their own PIN.
3.  App opens role-specific home screen.
4.  Cashier goes directly to POS.
5.  Owner/PIC can enter management area after Owner authentication.

## 3. Profile model

Employee profile screen: - Display name. - Profile avatar/color. - Role
label. - PIN input. - Switch profile. - Lock app.

PIN must not expose Settings access.

PIC management: - Create profile. - Edit display name. - Assign role. -
Set/reset PIN. - Deactivate profile. - View employee activity.

## 4. Cashier navigation

Cashier bottom navigation: 1. POS 2. Orders 3. Shift 4. Profile

Cashier must not see: - Settings. - HPP configuration. - Recipe
editor. - Modifier editor. - Tax configuration. - Chart of Accounts. -
Journal editor. - Employee management. - Google integration settings.

### POS screen

-   Search menu.
-   Category tabs.
-   Menu cards.
-   Cart.
-   Quantity controls.
-   Modifier selection.
-   Notes.
-   Discount only from authorized presets.
-   Tax preview.
-   Payment method.
-   Complete order.

### Modifier screen

-   Show modifier groups belonging to selected menu.
-   Show required/optional label.
-   Enforce min/max selections.
-   Show price difference.
-   Show final line price.
-   Do not show internal ingredient cost/HPP to cashier.

### Order screen

-   Transaction number.
-   Date/time.
-   Items and modifiers.
-   Payment state.
-   Receipt.
-   Refund/void action only if role permission permits.

### Shift screen

-   Open shift.
-   Opening cash.
-   Sales by payment method.
-   Cash in/out if allowed.
-   Close shift.
-   Expected cash.
-   Actual cash.
-   Variance.
-   Notes and submit.

## 5. Owner/PIC navigation

Owner/PIC navigation: 1. Dashboard 2. POS / Orders 3. Inventory 4.
Reports 5. Settings

Owner/PIC can see all modules according to permissions.

## 6. Settings security UX

Settings is protected.

Entry: 1. User selects Settings. 2. App verifies Owner/PIC identity. 3.
Require Settings PIN or fresh Owner authentication. 4. Show sensitive
settings. 5. For critical changes, ask confirmation and reason. 6. Save
change to backend. 7. Show new configuration version and sync status. 8.
Write audit log.

Sensitive settings: - Item prices. - HPP and recipe lines. - Modifier
groups/options. - Ingredient costs. - Supplier cost settings. - Tax
rates and tax rules. - Accounting mappings. - Employee roles and
permissions. - Google Sheets connection. - Period reopening. - Device
authorization.

Cashier PIN must never unlock Settings.

Settings PIN: - Separate from cashier PIN. - Hash only. -
Rate-limited. - Reset only by Owner/PIC re-authentication. - Session
timeout. - Audit every successful/failed access attempt where
appropriate.

## 7. Remote configuration UX

Owner/PIC can sign in with the same Google Account on a second Android
device.

Remote settings dashboard: - Business name. - Active devices. - Last
seen. - Last sync. - Current config version. - Pending changes. -
Employee profiles. - Product/menu settings. - HPP and recipe settings. -
Modifier settings. - Tax settings.

When saving a change: - Display impact summary. - Ask for
confirmation. - Save to server. - Increment configuration version. -
Push/poll sync to cashier devices. - Display success only after backend
confirms. - Show pending state if cashier device is offline.

Never tell the user that an offline cashier device has received the
update until sync confirmation arrives.

## 8. Owner dashboard

Top KPI cards: - Revenue today. - Revenue month-to-date. - HPP. - Gross
profit. - Net profit. - Expenses. - Transaction count.

Comparison panels: - This month vs previous month. - Month-to-date vs
same date range previous month. - Sales chart. - HPP chart. - Expense
chart. - Gross/net profit chart. - Top menu by quantity. - Top menu by
profit. - Most purchased ingredients. - Supplier price movement. - Waste
summary. - Stock alerts. - Shift variance.

Use clear labels for actual, theoretical, estimate, and finalized
values.

## 9. Inventory screens

-   Ingredient list.
-   Current stock.
-   Unit.
-   Average cost.
-   Minimum stock.
-   Supplier.
-   Purchase history.
-   Receive purchase.
-   Stock count.
-   Stock adjustment.
-   Waste entry.
-   Stock movement history.

Only authorized PIC/Manager can approve adjustments.

## 10. Accounting screens

Separate from POS: - Accounting overview. - Journal entries. - General
ledger. - Trial balance. - Profit & Loss. - Balance Sheet. - Cash
Flow. - Tax report. - Period closing.

Automatic journals should be viewable and traceable to source
transactions. Cashier cannot edit them.

## 11. Google Sheets screens

-   Connect Google account / authorize Sheets.
-   Workbook name and link.
-   Last successful sync.
-   Sync status.
-   Retry sync.
-   Report period selector.
-   Open workbook.

Google Sheets is a synchronized reporting surface. The app must clearly
indicate if data is stale or synchronization failed.

## 12. Visual guidelines

-   Mobile-first layout.
-   Large touch targets for cashier.
-   High contrast for prices and totals.
-   Modifier selections clearly visible.
-   Avoid exposing HPP to cashier.
-   Use neutral colors for ordinary information.
-   Use warning color only for meaningful alerts.
-   Keep dashboard charts legible on small screens.
-   Use Indonesian Rupiah formatting.
-   Display business timezone.
-   Show offline indicator persistently.
