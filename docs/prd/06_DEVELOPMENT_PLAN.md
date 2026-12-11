# 06 — Development Plan V1

**Tanggal:** 8 Desember 2026
**Stack:** Flutter + Drift (SQLite) → REST API Laravel → MySQL 8.4 LTS

Dokumen ini memakai ruang lingkup V1 dari dokumen 01–05. Bagian backend
(Supabase, PostgreSQL, RLS) di dokumen 02 dan 05 digantikan oleh dokumen ini.

## 1. Perubahan urutan dibanding dokumen 05

Ini usulan. Cek dulu sebelum mulai.

| Perubahan | Alasan |
|---|---|
| Offline dan idempotency dikerjakan bersama POS, bukan di fase terakhir | Memengaruhi struktur data dan API |
| Pajak dan diskon masuk fase POS | Belum ada di fase mana pun |
| Shift dasar masuk fase POS | Penjualan tunai butuh shift |
| Pengeluaran, kas masuk/keluar, bayar hutang, saldo awal masuk fase akuntansi | Belum ada entitas atau fasenya |
| Versi konfigurasi dibuat sejak fase akses | Dipakai oleh snapshot dan sinkronisasi |

## 2. Susunan project

```
android-fnb/
  backend/     # Laravel, repository backend-fnb
    docs/      # spesifikasi dan rancangan
  mobile/      # Flutter, repository mobile-fnb
```

- **Backend:** controller tipis, aturan bisnis di `app/Services`
  (Sales, Costing, Inventory, Accounting, Tax, Reporting, Sync).
- **Mobile:** per fitur (`features/pos`, `features/auth`, dst.), Riverpod untuk
  state, Drift untuk data lokal, Dio untuk HTTP.
- **API:** diawali `/api/v1`.
- **Tes:** Pest atau PHPUnit di backend, `flutter test` di mobile. Tes backend
  dijalankan di MySQL, bukan SQLite.

## 3. Aturan teknis yang berlaku di semua fase

1. Rupiah disimpan `BIGINT`. Kuantitas dan biaya satuan `DECIMAL(18,6)`.
2. Waktu disimpan UTC.
3. Semua tabel bisnis punya `business_id` dengan global scope dan tes isolasi.
4. Data transaksi dari HP membawa UUID dengan unique index.
5. Penjualan, pembayaran, stok, dan jurnal diproses dalam satu transaksi
   database.
6. Transaksi dan jurnal tidak dihapus. Koreksi lewat reversal.
7. Hak akses dicek di server.
8. Aturan uang (pajak, pembulatan, HPP, jurnal) ditulis tesnya lebih dulu.

## 4. Rancangan yang harus diputuskan di awal

### Identitas perangkat dan pengguna

- Owner login Google di aplikasi. Laravel memverifikasi ID token.
- Owner mendaftarkan HP kasir. HP mendapat token Sanctum dengan hak terbatas.
- Karyawan memilih profil dan memasukkan PIN. Setiap event mencatat profil dan
  perangkat.
- Akses Settings butuh autentikasi Owner yang baru, dengan token berumur pendek.
- HP bisa dicabut aksesnya oleh Owner.

### Offline

- Order dan pembayaran disimpan lokal bersama baris outbox dalam satu transaksi.
- Nomor transaksi: `KODEHP-YYYYMMDD-URUT`.
- Transaksi yang sudah dibayar tetap diterima server walau harga sudah berubah,
  lalu ditandai untuk ditinjau.
- HPP dihitung server saat transaksi diproses.
- Transaksi terlambat untuk periode yang sudah ditutup diposting ke periode
  berjalan dan ditandai.
- PIN offline: batasi percobaan, simpan data seminimal mungkin dengan enkripsi.

## 5. Fase pengerjaan

Estimasi untuk satu developer penuh waktu dibantu AI. Angka kasar, ditinjau lagi
setelah Fase 0.

| Fase | Isi | Estimasi |
|---|---|---|
| 0 | Keputusan, rancangan, uji teknis | 1 minggu |
| 1 | Fondasi project | 1 minggu |
| 2 | Akses, perangkat, profil karyawan | 2 minggu |
| 3 | Katalog, pajak, POS, offline, shift, open bill, service charge | 5–6 minggu |
| 4 | Inventory, pembelian, HPP | 3–4 minggu |
| 5 | Akuntansi otomatis | 3–4 minggu |
| 6 | Laporan dan Google Sheets | 2–3 minggu |
| 7 | Tutup buku, remote settings, email | 2 minggu |
| 8 | Hardening dan rilis | 2 minggu |
| **Total** | | **21–25 minggu** |

### Fase 0 — Keputusan dan uji teknis

- [x] Jawab daftar pertanyaan di bagian 7 (pajak masih menunggu konsultan).
- [ ] ERD MySQL final, termasuk tabel tambahan di bagian 6 (draf sudah ada di
  `docs/fase-0/`, menunggu persetujuan).
- [x] Draf kontrak API untuk login, katalog, dan sinkron penjualan.
- [ ] Uji: Google Sign-In di Flutter diverifikasi Laravel.
- [ ] Uji: outbox Drift mengirim ulang tanpa membuat data dobel (lolos di Mac,
  lihat `docs/fase-0/04_HASIL_UJI_OFFLINE.md`; belum di HP asli).
- [ ] Uji: cetak struk di printer yang akan dipakai.

**Selesai jika:** tiga uji berhasil di HP asli dan ERD disetujui.

### Fase 1 — Fondasi

- [x] `git init`, struktur `backend/` dan `mobile/`.
- [x] Laravel, Sanctum, MySQL lokal (9.6, tanpa Docker), queue database.
  Belum ada tugas terjadwal.
- [x] Flutter, Riverpod, Drift, Dio, tema dasar.
- [ ] Konfigurasi environment, logging, CI (file CI sudah ada, belum pernah
  jalan). Layanan pelaporan error belum dipilih.
- [ ] Server staging.
- [ ] Aplikasi dicoba di HP Android.

**Selesai jika:** aplikasi memanggil API staging dan CI hijau.

### Fase 2 — Akses

- [x] Login Owner, pembuatan workspace usaha (backend; verifikasi Google
  asli menunggu Client ID Web, saat ini diuji dengan verifikator palsu).
- [x] Pendaftaran dan pencabutan perangkat.
- [x] Profil karyawan, PIN (hash, rate limit, lockout, verifier offline).
- [x] Role, permission, middleware (policy per modul menyusul di fase fiturnya).
- [x] Proteksi Settings (PIN + token elevated), audit log, versi konfigurasi.
- [ ] Sisi aplikasi: Google Sign-In, layar PIN, pairing perangkat.

**Selesai jika:** semua tes "Authentication and access" di dokumen 05 yang tidak
bergantung pada fitur fase berikutnya lulus.

### Fase 3 — POS

- [ ] Kategori, item F&B dan jasa, modifier beserta validasi min/max.
- [ ] Profil pajak (inclusive/exclusive, pembulatan, snapshot).
- [ ] Preset diskon dan approval.
- [ ] Keranjang, pembayaran, split payment, struk, riwayat.
- [ ] Void dan refund per item dengan izin.
- [ ] Buka dan tutup shift.
- [ ] Open bill (tahan dan lanjutkan pesanan).
- [ ] Service charge (bisa diaktifkan, default mati).
- [ ] Cache katalog, outbox, retry, status sinkron.
- [ ] Layar PIC untuk transaksi yang ditolak server.

**Selesai jika:** penjualan dengan modifier berhasil saat offline, tersinkron
tepat satu kali, dan tes pajak serta modifier lulus.

### Fase 4 — Inventory dan HPP

- [ ] Bahan, satuan, konversi.
- [ ] Supplier, pembelian, penerimaan, retur pembelian.
- [ ] Ledger stok (append-only).
- [ ] Resep, pemetaan bahan untuk modifier, biaya langsung jasa.
- [ ] HPP rata-rata tertimbang dan snapshot.
- [ ] Waste, stock opname, penyesuaian.

**Selesai jika:** penjualan mengurangi stok dengan benar, HPP lama tidak berubah
saat resep diubah, dan saldo stok cocok dengan ledger.

**Titik pilot:** setelah fase ini, uji coba di toko untuk POS, stok, dan HPP.
Pembukuan resmi belum dipakai. Data pilot harus ikut dihitung saat saldo awal
dan jurnal dibuat di Fase 5.

### Fase 5 — Akuntansi

- [ ] Chart of Accounts bawaan dan pemetaan akun.
- [ ] Jurnal: penjualan, pembayaran, HPP, pembelian, refund.
- [ ] Pengeluaran, kas masuk/keluar, bayar hutang, piutang, modal dan prive.
- [ ] Pencairan QRIS/kartu beserta potongan MDR.
- [ ] Saldo awal.
- [ ] General Ledger, Trial Balance, Laba Rugi, Neraca, Arus Kas.

**Selesai jika:** semua jurnal seimbang, event dobel tidak membuat jurnal dobel,
dan neraca cocok pada data uji.

### Fase 6 — Laporan dan Google Sheets

- [ ] Reporting API dan tabel ringkasan.
- [ ] Dashboard dan perbandingan periode.
- [ ] Otorisasi Google, template workbook.
- [ ] Sinkron lewat queue dengan batch, retry, dan log.

**Selesai jika:** angka di aplikasi, API, dan Sheets sama, dan retry tidak
menggandakan baris.

### Fase 7 — Tutup buku dan remote

- [ ] Checklist sebelum tutup, snapshot, kunci periode, buka ulang.
- [ ] Remote settings dari HP Owner, status sinkron per perangkat.
- [ ] Email laporan.

**Selesai jika:** perubahan harga dari HP Owner sampai ke HP kasir dan periode
tertutup tidak bisa diubah tanpa izin.

### Fase 8 — Rilis

- [ ] VPS production: HTTPS, queue worker, scheduler, firewall.
- [ ] Backup terjadwal di luar server, dan tes restore.
- [ ] Dataset uji minimal dua bulan, rekonsiliasi keuangan.
- [ ] Tes offline, tes keamanan, tes di beberapa HP.
- [ ] Verifikasi OAuth Google sesuai scope yang dipakai.
- [ ] APK/AAB rilis.

**Selesai jika:** semua release gate di dokumen 05 bagian 5 lolos.

## 6. Tabel tambahan

Belum ada di dokumen 02: `expenses`, `cash_movements`, `supplier_payments`,
`purchase_returns`, `customers`, `receivable_payments`, `discount_presets`,
`refund_lines`, `payment_settlements`, `ingredient_balances` (stok dan biaya
rata-rata), `settings_credentials`.

Kolom tambahan: catatan di `sales` atau `sale_lines`; aturan pembulatan dan
cakupan item di `tax_profiles`.

## 7. Keputusan awal

Disetujui 8 Desember 2026, kecuali pajak yang masih menunggu konsultan. Rincian
ada di `docs/fase-0/01_KEPUTUSAN.md`.

| Pertanyaan | Keputusan |
|---|---|
| Berapa HP kasir? | Rancang untuk lebih dari satu |
| Printer apa? | Thermal Bluetooth 58 mm |
| Perlu open bill? | Ya, untuk F&B |
| Perlu service charge? | Bisa diaktifkan, default mati |
| Stok boleh minus? | Boleh, ditandai |
| Pajak apa yang berlaku? | Konfirmasi dengan konsultan pajak |
| Hosting di mana? | VPS |

Open bill dan service charge menambah ruang lingkup V1. Tambahan sekitar 1 minggu
sudah masuk estimasi Fase 3.

## 8. Cara kerja dengan AI

- Satu sesi untuk satu modul kecil.
- Sertakan dokumen spesifikasi yang relevan.
- Minta tes dulu untuk logika uang dan stok.
- Commit setiap modul yang sudah lulus tes.
