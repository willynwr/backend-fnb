# 01 --- Product Requirements Document (PRD)

## Android POS & Business Management System --- V1

## 1. Visi produk

Membangun aplikasi Android untuk usaha F&B dan Service yang
menghubungkan penjualan, modifier menu, inventory, HPP, pembukuan
otomatis, analitik, tutup buku, dan Google Sheets.

Pengguna tidak perlu mencatat transaksi kasir sekali lagi ke
spreadsheet. Transaksi dimasukkan satu kali di aplikasi. Sistem mengurus
pergerakan stok, jurnal, perhitungan HPP, laporan, dan sinkronisasi
spreadsheet secara otomatis.

## 2. Sasaran V1

-   Mempercepat dan merapikan pencatatan penjualan.
-   Memastikan kasir tidak dapat mengubah harga, HPP, resep, pajak, atau
    pengaturan.
-   Memungkinkan PIC mengelola harga, HPP, modifier, dan konfigurasi
    dari jarak jauh.
-   Menghitung HPP F&B berdasarkan bahan dan modifier yang dipilih.
-   Mendukung pencatatan pendapatan dan biaya jasa.
-   Menghasilkan jurnal double-entry otomatis.
-   Menyediakan laporan harian, bulanan, tahunan, dan komparasi bulan
    berjalan vs bulan sebelumnya.
-   Menyediakan satu Google Sheets master yang terus diperbarui.
-   Menyediakan proses tutup shift dan tutup buku.
-   Menyimpan histori transaksi dan snapshot HPP/pajak agar laporan lama
    tidak berubah saat konfigurasi baru diterapkan.

## 3. Pengguna dan model akses

### 3.1 Model akun V1

V1 menggunakan **satu Google Account Owner/PIC** sebagai akun utama
organisasi.

-   Google Account digunakan oleh Owner/PIC untuk autentikasi,
    sinkronisasi cloud, dan otorisasi Google Sheets.
-   PIC membuat profil internal karyawan dari menu Employee Profiles.
-   Karyawan tidak perlu memiliki Google Account.
-   Setiap karyawan memilih profilnya dan memasukkan PIN profil.
-   PIN profil digunakan untuk membedakan aktivitas karyawan, bukan
    untuk memberikan hak akses Settings.
-   PIC memiliki PIN/credential Settings terpisah dan autentikasi ulang
    Owner untuk tindakan paling sensitif.
-   Password Google tidak pernah disimpan atau dibagikan kepada
    karyawan.

### 3.2 Role V1

  -----------------------------------------------------------------------
  Role                    Hak utama               Tidak boleh
  ----------------------- ----------------------- -----------------------
  Owner/PIC               Semua pengaturan,       Berbagi kredensial
                          laporan, profil         Google
                          karyawan, approval,     
                          remote management       

  Manager (opsional)      Melihat operasional,    Mengubah konfigurasi
                          laporan tertentu,       inti kecuali diberi
                          menyetujui tindakan     izin spesifik
                          yang ditugaskan         

  Cashier                 Membuat order, memilih  Mengubah harga dasar,
                          modifier yang tersedia, HPP, resep, modifier,
                          menerima pembayaran,    pajak, akun jurnal,
                          melihat transaksi shift atau pengaturan sistem
                          sendiri                 

  Finance (opsional)      Melihat laporan         Mengubah recipe/HPP
                          keuangan, rekonsiliasi, tanpa izin PIC
                          proses closing jika     
                          diizinkan               
  -----------------------------------------------------------------------

PIC dapat mengaktifkan hanya role yang diperlukan. Untuk tim 3--5 orang,
role sederhana Owner/PIC, Manager, Cashier, dan Finance sudah cukup.

## 4. Ruang lingkup fitur V1

### 4.1 POS / Penjualan

-   Membuat order.
-   Menambahkan beberapa item dalam satu order.
-   Mendukung menu F&B dan item jasa.
-   Memilih modifier sesuai aturan menu.
-   Menampilkan harga item, tambahan modifier, diskon yang diizinkan,
    pajak, dan total.
-   Mendukung pembayaran tunai, transfer, QRIS/manual payment record,
    kartu, dan split payment sebagai pencatatan metode pembayaran.
-   Menyimpan nomor transaksi unik.
-   Menyimpan waktu transaksi, profil kasir, dan metode pembayaran.
-   Mencetak atau membagikan struk jika perangkat printer didukung.
-   Membatalkan order sebelum dibayar sesuai izin.
-   Refund/void setelah pembayaran memerlukan izin PIC/Manager dan
    alasan.
-   Menyimpan histori transaksi yang bisa dicari berdasarkan tanggal,
    nomor transaksi, item, dan kasir.

**Batas kasir:** kasir tidak boleh mengedit harga dasar. Diskon hanya
dapat dipilih dari promo/aturan yang telah dibuat PIC. Override harga
atau diskon khusus memerlukan approval.

### 4.2 Product, Menu & Modifier

Jenis item: - F&B menu. - Service item. - Add-on / modifier.

Setiap menu dapat memiliki modifier group sendiri.

Properti modifier group: - Nama grup. - Required atau optional. -
Minimum pilihan. - Maksimum pilihan. - Single-select atau
multi-select. - Daftar option. - Tambahan harga jual. - Pemetaan
bahan/ingredient yang dikonsumsi. - Tambahan atau pengurangan HPP. -
Status aktif/nonaktif. - Urutan tampilan.

Contoh: - Es Kopi Susu: level gula, es, topping, pilihan susu. - Menu
lain dapat memiliki modifier yang berbeda. - Modifier yang dipilih harus
tersimpan di detail transaksi. - Perubahan modifier hanya berlaku untuk
transaksi baru, tidak mengubah transaksi lama.

### 4.3 F&B Recipe Costing sederhana

V1 mendukung resep langsung (single-level recipe) untuk menu F&B: -
Bahan baku. - Kuantitas per porsi. - Satuan. - Biaya per satuan. -
Yield/portion jika diperlukan. - Ingredient mapping untuk modifier. -
HPP teoritis per menu. - HPP aktual historis per transaksi.

**Tidak termasuk V1:** batch production, sub-recipe bertingkat, produksi
saus/sirup/adonan sebagai proses stok terpisah. Ini masuk V2.

### 4.4 Service Management

-   Daftar jasa.
-   Harga jasa.
-   Kategori jasa.
-   Biaya langsung per jasa/proyek.
-   Biaya tenaga kerja atau outsourcing yang dicatat.
-   Status pembayaran.
-   Pendapatan dan margin jasa.
-   Histori transaksi jasa.

V1 tidak harus menjadi project management lengkap. Cukup menyediakan
pencatatan biaya langsung dan pendapatan jasa agar laba per layanan
dapat dihitung.

### 4.5 Inventory

-   Daftar bahan baku dan satuan.
-   Konversi satuan, misalnya kg ke gram dan liter ke ml.
-   Supplier.
-   Purchase entry.
-   Penerimaan barang (receiving).
-   Stock movement ledger.
-   Stock opname.
-   Stock adjustment dengan alasan dan approval.
-   Minimum stock alert.
-   Histori harga beli.
-   Pengurangan stok berdasarkan resep dan modifier yang terjual.
-   Waste log sederhana dengan alasan: rusak, tumpah, salah buat, staff
    meal, complimentary, atau lainnya.

### 4.6 Purchasing & Receiving

-   Mencatat supplier.
-   Mencatat pembelian dan invoice.
-   Mencatat kuantitas dipesan dan kuantitas diterima.
-   Mencatat harga beli, diskon supplier, biaya tambahan, dan total.
-   Stok bertambah berdasarkan jumlah yang benar-benar diterima, bukan
    jumlah yang dipesan.
-   Mencatat pembayaran tunai atau hutang supplier.
-   Menyimpan histori harga beli untuk analisis perubahan harga.

Purchase Order approval workflow kompleks dapat ditunda. V1 cukup
menyediakan pembelian dan receiving yang dapat diverifikasi PIC.

### 4.7 Automatic Accounting

Semua transaksi yang relevan menghasilkan jurnal double-entry secara
otomatis: - Penjualan. - Penerimaan pembayaran. - HPP dan pengurangan
persediaan. - Pembelian. - Pengeluaran. - Refund/retur. - Pembayaran
hutang. - Setoran modal dan penarikan owner jika digunakan.

Menu accounting terpisah dari POS: - Chart of Accounts. - Journal
Entries (read-only untuk jurnal otomatis; adjustment terbatas untuk
PIC/Finance). - General Ledger. - Trial Balance. - Profit & Loss. -
Balance Sheet. - Cash Flow. - Accounts Payable sederhana. - Accounts
Receivable sederhana.

Kasir tidak dapat membuka atau mengubah jurnal.

### 4.8 Tax Management

-   Pajak dapat dikonfigurasi oleh PIC.
-   Mendukung pajak customer-facing inclusive/exclusive.
-   Mendukung konfigurasi pajak omzet dengan basis perhitungan yang
    jelas.
-   Tarif, basis, periode berlaku, kategori yang dikenai, dan metode
    pembulatan disimpan.
-   Tarif pajak pada transaksi disimpan sebagai snapshot.
-   Pajak yang dipungut dari pelanggan dipisahkan dari pendapatan bila
    secara akuntansi merupakan kewajiban.
-   Estimasi pajak usaha dipisahkan dari pajak yang dipungut dari
    pelanggan.
-   Status pembayaran pajak dapat dicatat.

Aplikasi adalah alat pencatatan dan kalkulasi yang dapat dikonfigurasi,
bukan pengganti konsultasi kepatuhan pajak. Tarif dan basis harus
ditentukan sesuai status dan peraturan yang berlaku.

### 4.9 Shift & Cash Reconciliation

-   Buka shift dengan modal kas awal.
-   Catat penjualan tunai per shift.
-   Catat cash in/cash out yang diizinkan.
-   Tutup shift dengan kas aktual.
-   Hitung kas yang diharapkan.
-   Tampilkan selisih.
-   Minta alasan untuk selisih.
-   Simpan nama profil kasir dan waktu.
-   Koreksi memerlukan approval.

### 4.10 Analytics & Reporting

Dashboard: - Omzet hari ini. - Omzet bulan ini. - HPP. - Laba kotor. -
Pengeluaran. - Laba bersih. - Jumlah transaksi. - Rata-rata nilai
transaksi. - Menu terlaris. - Menu paling menguntungkan. - Bahan paling
sering dibeli dari supplier. - Pengeluaran berdasarkan kategori.

Komparasi: - Bulan ini vs bulan lalu. - Periode tanggal setara (misalnya
tanggal 1--10 bulan ini vs tanggal 1--10 bulan lalu). - Omzet. - HPP. -
Gross profit. - Net profit. - Expense. - Jumlah transaksi. - Average
transaction value. - Kuantitas item terjual. - Pembelian bahan dari
supplier. - Perubahan harga beli.

Grafik harus mendukung tampilan berdampingan / kiri-kanan dan trend
chart.

Tahun: - Ringkasan 12 bulan. - Total omzet, HPP, biaya, laba. -
Perbandingan tahun-ke-tahun bila tersedia data.

### 4.11 Google Sheets

-   Satu Google Account Owner/PIC menghubungkan Google Sheets.
-   Sistem membuat satu master workbook dari template.
-   Workbook memiliki sheet: Dashboard, Daily Sales, Monthly Summary,
    Yearly Summary, Menu Performance, HPP & Costing, Inventory,
    Purchases, Supplier Analysis, Waste Log, Expenses, General Ledger,
    Journal Entries, Profit & Loss, Cash Flow, Tax Report, Shift
    Closing, Comparison.
-   Sheet diisi dan diperbarui otomatis.
-   Bulan baru ditambahkan ke tabel historis; bukan membuat workbook
    baru setiap bulan.
-   Spreadsheet bukan sumber transaksi utama.
-   Data yang tampil harus sama dengan Android.
-   Sel sumber/hasil sinkronisasi dilindungi dari edit manual.
-   Jika pengguna mengubah spreadsheet secara manual, perubahan tidak
    boleh diam-diam menimpa database. V1 memperlakukan spreadsheet
    sebagai laporan read-only untuk data sistem.
-   Sinkronisasi memiliki status, timestamp, error log, dan retry.

### 4.12 Remote Settings

Owner/PIC dapat masuk dari perangkat lain dengan Google Account utama
untuk: - Mengubah harga. - Mengubah HPP/resep. - Mengubah modifier. -
Mengubah pajak. - Mengubah supplier dan bahan. - Mengelola profil
karyawan dan PIN. - Mengatur izin. - Melihat audit log. - Melihat status
sinkronisasi perangkat.

Perubahan disimpan di backend dan didistribusikan ke perangkat.
Perangkat kasir menerima konfigurasi terbaru setelah online. Aplikasi
harus menampilkan versi konfigurasi dan waktu sinkronisasi terakhir.

## 5. Fitur yang ditunda ke V2

-   Kitchen Display System (KDS).
-   Batch Production / Recipe Preparation / sub-recipe.
-   Integrasi GoFood/GrabFood/ShopeeFood.
-   Loyalty dan customer CRM lanjutan.
-   Reservasi dan table management.
-   Multi-cabang.
-   Demand forecasting / AI recommendation.
-   Food safety temperature monitoring.
-   Payroll lengkap.

Fitur tertunda tidak boleh membuat arsitektur V1 buntu. Database dan
modul harus dirancang agar bisa diperluas tanpa membangun ulang POS.

## 6. Non-functional requirements

-   Offline-first untuk pembuatan order dasar.
-   Sinkronisasi aman ketika koneksi kembali.
-   Tidak boleh ada transaksi ganda saat retry.
-   Setiap transaksi memiliki UUID unik.
-   Server adalah sumber kebenaran untuk konfigurasi dan laporan.
-   Uang disimpan sebagai integer dalam satuan rupiah terkecil (IDR
    tidak menggunakan pecahan sen dalam transaksi normal).
-   Timestamp disimpan konsisten dan ditampilkan menurut timezone
    bisnis.
-   Semua perubahan konfigurasi dan transaksi penting memiliki audit
    log.
-   Backup database terjadwal.
-   Role dan permission divalidasi server-side.
-   Data organisasi tidak dapat diakses oleh organisasi lain.
-   Laporan lama mempertahankan snapshot historis.

## 7. Prinsip produk

1.  Kasir hanya menginput order dan pembayaran yang diizinkan.
2.  PIC mengendalikan seluruh konfigurasi bisnis.
3.  Tidak ada pencatatan ulang transaksi ke spreadsheet.
4.  Satu business logic menghasilkan angka untuk Android dan Google
    Sheets.
5.  Histori transaksi, HPP, harga, dan pajak tidak boleh berubah secara
    retroaktif.
6.  Keamanan dan akurasi keuangan lebih penting daripada banyaknya
    fitur.
