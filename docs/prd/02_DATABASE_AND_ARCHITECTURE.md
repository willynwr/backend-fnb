# 02 --- Database & System Architecture

## Android POS V1

## 1. Arsitektur

### Komponen

-   Android: Flutter.
-   Local database: SQLite melalui Drift.
-   Backend/database: Supabase PostgreSQL.
-   Authentication: Google OAuth untuk Owner/PIC.
-   Employee profiles: profil internal aplikasi dengan PIN, bukan Google
    accounts.
-   Authorization: server-side permission checks dan RLS.
-   Google Sheets: Google Sheets API.
-   Email reports: backend email provider.
-   Reporting Engine: perhitungan terpusat di backend.
-   Sync: outbox/inbox queue dengan idempotency.

### Alur data

1.  Kasir memilih profil internal dan memasukkan PIN.
2.  Kasir membuat order di aplikasi.
3.  Order disimpan lokal terlebih dahulu jika offline.
4.  Order disinkronkan ke backend.
5.  Backend memvalidasi harga, modifier, izin, dan konfigurasi aktif.
6.  Backend memproses transaksi, stok, HPP snapshot, pembayaran, dan
    jurnal.
7.  Reporting Engine memperbarui agregasi laporan.
8.  Android membaca laporan dari Reporting API.
9.  Google Sheets Sync mengambil hasil Reporting API dan memperbarui
    master workbook.

Google Sheets tidak boleh menghitung ulang logika HPP atau accounting
secara independen.

## 2. Model akun dan keamanan

### 2.1 Satu Google Account Owner/PIC

V1 memiliki satu organisasi dengan satu Google Account utama yang
menjadi Owner/PIC.

-   OAuth token disimpan aman di backend/token vault yang sesuai.
-   Jangan simpan password Google.
-   Jangan membagikan akun Google kepada kasir.
-   Google Sheets authorization dilakukan oleh Owner/PIC.
-   Bila Owner/PIC mengganti perangkat, login Google kembali dan lakukan
    device authorization.
-   Remote management berjalan melalui backend; tidak membutuhkan HP
    kasir berada di tangan Owner.

### 2.2 Employee Profiles

Tabel employee_profiles: - id - business_id - display_name -
employee_code - role_id - pin_hash - is_active - created_at -
updated_at - last_login_at

PIN: - Disimpan sebagai hash yang kuat, bukan plaintext. - Tidak boleh
ditampilkan kembali setelah dibuat. - PIC dapat reset PIN. - Terapkan
rate limit dan lockout setelah percobaan gagal. - PIN karyawan tidak
dapat membuka Settings. - PIN tidak boleh menjadi satu-satunya faktor
untuk tindakan kritis Owner.

### 2.3 Settings Protection

-   Settings sensitif hanya dapat diakses Owner/PIC.
-   Akses Settings memerlukan Google Owner session yang valid dan
    re-authentication / Settings PIN terpisah.
-   Perubahan harga, HPP, resep, modifier, pajak, akun, dan permission
    harus dikonfirmasi ulang.
-   Session Settings memiliki timeout otomatis.
-   Tindakan kritis memerlukan konfirmasi eksplisit.
-   Kasir tidak boleh mendapat akses hanya karena mengetahui PIN profil
    karyawan.
-   Permission diperiksa di backend, bukan hanya menyembunyikan tombol
    di UI.

Settings PIN adalah lapisan tambahan, bukan pengganti autentikasi Google
dan server-side authorization.

### 2.4 Remote management

Owner/PIC login pada perangkat pribadi dengan Google Account yang sama.
Backend memvalidasi identitas dan role Owner.

Perubahan konfigurasi: - Ditulis ke server. - Memiliki version number. -
Memiliki effective_at. - Memiliki audit record. - Dikirim ke perangkat
kasir melalui sync. - Tidak langsung diterapkan pada transaksi yang
sudah berjalan. - Perangkat menampilkan last_sync_at dan config_version.

Jika kasir offline, perubahan remote menunggu sinkronisasi. Untuk
menghindari transaksi dengan harga usang, aplikasi harus memiliki
kebijakan: - konfigurasi sensitif memiliki effective time; - kasir
melihat status offline dan versi konfigurasi; - transaksi baru dapat
dibatasi jika konfigurasi terlalu usang sesuai kebijakan PIC; - order
yang sudah dimulai mempertahankan snapshot konfigurasi saat order
dibuat.

## 3. Database entities

Semua tabel bisnis harus memiliki business_id, kecuali tabel global yang
memang tidak terkait bisnis.

### 3.1 Organization & access

`businesses` - id - name - business_timezone - currency_code -
owner_google_sub - created_at

`employee_profiles` - id - business_id - display_name - employee_code -
role_id - pin_hash - is_active - created_at - updated_at

`roles` - id - business_id - name

`permissions` - id - permission_key - description

`role_permissions` - role_id - permission_id

`authorized_devices` - id - business_id - device_name -
device_fingerprint - is_authorized - last_seen_at - config_version

`audit_logs` - id - business_id - actor_type - actor_id - action -
entity_type - entity_id - before_json - after_json - reason -
device_id - created_at

### 3.2 Catalog & modifier

`categories` - id - business_id - name - item_type

`items` - id - business_id - category_id - item_type (fnb/service) -
sku - name - description - base_price - is_active - tax_profile_id -
created_at - updated_at

`modifier_groups` - id - business_id - name - selection_type -
min_select - max_select - is_required - is_active

`modifier_options` - id - modifier_group_id - name - price_delta -
is_active - sort_order

`item_modifier_groups` - item_id - modifier_group_id - sort_order

`modifier_ingredient_mappings` - id - modifier_option_id -
ingredient_id - quantity_delta - unit_id - cost_behavior

### 3.3 Ingredient & recipe

`units` - id - business_id - name - abbreviation - dimension

`unit_conversions` - id - business_id - from_unit_id - to_unit_id -
conversion_factor

`ingredients` - id - business_id - name - sku - base_unit_id -
minimum_stock - is_active

`recipes` - id - item_id - version - effective_from - effective_to -
is_active

`recipe_lines` - id - recipe_id - ingredient_id - quantity - unit_id -
waste_factor

V1 recipe adalah single-level. Batch production dan sub-recipe kompleks
ditunda.

### 3.4 Supplier & purchasing

`suppliers` - id - business_id - name - contact - notes - is_active

`purchases` - id - business_id - supplier_id - invoice_number -
purchase_date - status - subtotal - discount - additional_cost - total -
payment_status - created_by

`purchase_lines` - id - purchase_id - ingredient_id - ordered_quantity -
received_quantity - unit_id - unit_price - line_total

`stock_movements` - id - business_id - ingredient_id - movement_type -
quantity_in - quantity_out - unit_cost - source_type - source_id -
occurred_at - created_by

`stock_counts` - id - business_id - count_date - status - created_by -
approved_by

`stock_count_lines` - id - stock_count_id - ingredient_id -
system_quantity - counted_quantity - variance_quantity - reason

`waste_logs` - id - business_id - ingredient_id - quantity - unit_id -
reason_code - cost_snapshot - notes - created_by - approved_by -
created_at

### 3.5 Sales & payments

`sales` - id - business_id - transaction_number - cashier_profile_id -
status - channel - subtotal - discount_total - tax_total - grand_total -
paid_total - change_total - created_at - completed_at - config_version

`sale_lines` - id - sale_id - item_id - item_name_snapshot - quantity -
base_price_snapshot - modifier_total_snapshot - discount_snapshot -
tax_snapshot - hpp_snapshot - line_total - line_hpp - line_profit

`sale_line_modifiers` - id - sale_line_id - modifier_option_id -
modifier_name_snapshot - price_delta_snapshot - hpp_delta_snapshot -
ingredient_consumption_snapshot

`payments` - id - sale_id - payment_method - amount - reference_number -
paid_at - status

`refunds` - id - sale_id - amount - reason - approved_by - created_at

### 3.6 Service costing

`service_cost_entries` - id - business_id - sale_line_id - cost_type -
description - quantity - unit_cost - total_cost - created_by

### 3.7 Accounting

`chart_of_accounts` - id - business_id - account_code - account_name -
account_type - normal_balance - is_system_account - is_active

`journal_entries` - id - business_id - journal_number - source_type -
source_id - journal_date - description - status - idempotency_key -
created_at

`journal_lines` - id - journal_entry_id - account_id - debit - credit -
description

`accounting_periods` - id - business_id - period_start - period_end -
status - closed_at - closed_by - snapshot_version

`tax_profiles` - id - business_id - name - tax_type - rate -
calculation_mode - taxable_base_rule - effective_from - effective_to -
is_active

`tax_snapshots` - id - sale_id - tax_profile_id - rate_snapshot -
taxable_base - tax_amount - tax_type

### 3.8 Shifts

`cashier_shifts` - id - business_id - employee_profile_id - opened_at -
opening_cash - closed_at - expected_cash - actual_cash - variance -
closing_notes - status - approved_by

### 3.9 Reporting & integration

`reporting_snapshots` - id - business_id - period_type - period_start -
period_end - report_key - payload_json - generated_at - source_version

`google_integrations` - id - business_id - provider -
google_account_email - encrypted_refresh_token_reference -
spreadsheet_id - status - connected_at

`spreadsheet_sync_logs` - id - business_id - spreadsheet_id -
sheet_name - sync_range - source_version - status - error_message -
synced_at

`email_delivery_logs` - id - business_id - recipient - report_type -
period_start - period_end - status - provider_message_id - sent_at

## 4. Data integrity requirements

-   Use database transactions for sale completion, stock movements, and
    journal generation.
-   Unique transaction number per business.
-   Unique idempotency key for journal source event.
-   Debit total must equal credit total before journal posting.
-   Posted journal entries cannot be silently edited or deleted.
-   Corrections use reversal/adjustment entries.
-   Sale line stores item, price, modifier, tax, and HPP snapshots.
-   Stock movement is append-only; corrections use adjustment movement.
-   Config changes use versioning and effective dates.
-   Closed periods are locked.
-   All timestamps use UTC in storage and business timezone for display.
-   Currency stored as integer minor units / integer rupiah according to
    currency rules; avoid floating-point money calculations.

## 5. Sync design

Local SQLite tables: - pending_sales - pending_payments - sync_outbox -
sync_status - cached_catalog - cached_modifier_config -
cached_employee_profiles (minimum required data) -
cached_business_config

Sync process: 1. Create local transaction UUID. 2. Store order locally.
3. Add event to outbox. 4. Send event to backend when online. 5. Backend
validates event and idempotency key. 6. Backend processes sale exactly
once. 7. Backend returns canonical transaction and server version. 8.
Local record changes to synced. 9. Failed events remain queued with
retry/backoff. 10. Conflicts are surfaced; never silently overwrite
financial records.

## 6. Google Sheets integration

-   Owner/PIC authorizes the Sheets API.
-   Create master workbook from versioned template.
-   Store spreadsheet ID in integration table.
-   Use reporting API output as source values.
-   Write values and formatting through Sheets API.
-   Protect report ranges where supported.
-   Keep sync logs.
-   Use idempotent updates to known ranges/keys.
-   Do not append duplicate monthly rows on retry.
-   Keep one row per business + period + metric key.
-   If sync fails, app reports last successful sync and allows retry.

## 7. Reporting API

All calculations are centralized in backend services / SQL views /
materialized aggregates where appropriate.

Suggested endpoints: - GET /reports/dashboard - GET
/reports/daily-sales - GET /reports/monthly-summary - GET
/reports/month-comparison - GET /reports/yearly-summary - GET
/reports/menu-performance - GET /reports/hpp - GET /reports/inventory -
GET /reports/purchases - GET /reports/tax - GET /reports/shift-closing -
POST /integrations/google-sheets/sync

Android and Sheets must consume the same report payloads and KPI
definitions.
