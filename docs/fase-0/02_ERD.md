# ERD V1 (draf)

Definisi lengkap 58 tabel ada di [schema.sql](schema.sql). Diagram di bawah hanya
relasi inti.

```mermaid
erDiagram
    businesses ||--o{ authorized_devices : punya
    businesses ||--o{ employee_profiles : punya
    roles ||--o{ employee_profiles : "role"
    authorized_devices ||--o{ cashier_shifts : "dipakai"
    authorized_devices ||--o{ sync_events : mengirim
    cashier_shifts ||--o{ sales : berisi
    sales ||--|{ sale_lines : berisi
    sale_lines ||--o{ sale_line_modifiers : pilihan
    sales ||--o{ payments : dibayar
    sales ||--o{ tax_snapshots : pajak
    sales ||--o{ refunds : dikembalikan
    refunds ||--|{ refund_lines : rincian
    payment_settlements ||--o{ payments : mencairkan
    items ||--o{ recipes : versi
    recipes ||--|{ recipe_lines : bahan
    ingredients ||--o{ recipe_lines : dipakai
    ingredients ||--|| ingredient_balances : saldo
    ingredients ||--o{ stock_movements : ledger
    purchases ||--|{ purchase_lines : berisi
    journal_entries ||--|{ journal_lines : berisi
    chart_of_accounts ||--o{ journal_lines : akun
```

## Aturan rancangan

- **ID:** UUID. Data dari HP memakai ID yang dibuat di HP.
- **Pemisahan usaha:** setiap tabel bisnis punya `business_id`, dan FK antar
  tabel bisnis memakai `(business_id, id)`. Query tetap wajib difilter di
  Laravel, karena FK tidak membatasi pembacaan.
- **Owner:** punya satu baris di `employee_profiles` (role Owner) supaya kolom
  seperti `created_by` selalu menunjuk satu tabel.
- **Open bill:** disimpan di HP, jadi tidak ada tabel server untuk pesanan yang
  belum dibayar.
- **Saldo awal:** dicatat sebagai `stock_movements` dan `journal_entries` dengan
  sumber `opening`.
- **Dijaga di aplikasi, bukan database:** total debit = kredit, jurnal yang sudah
  diposting tidak diubah, ledger stok hanya ditambah, periode tertutup dikunci.
