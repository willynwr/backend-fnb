# Android POS & Business Management System

## Dokumen Spesifikasi V1

**Versi:** 1.0\
**Status:** Baseline untuk development\
**Jenis usaha V1:** F&B dan Service\
**Platform utama:** Android\
**Pengguna awal:** 3--5 profil karyawan, satu Google Account Owner/PIC\
**Prinsip utama:** satu sumber data, pembukuan otomatis, kontrol akses
ketat, dan laporan identik di aplikasi serta Google Sheets.

## Isi paket

1.  `01_PRODUCT_REQUIREMENTS.md` --- ruang lingkup produk dan kebutuhan
    fungsional.
2.  `02_DATABASE_AND_ARCHITECTURE.md` --- arsitektur, entitas database,
    sinkronisasi, dan keamanan.
3.  `03_HPP_INVENTORY_ACCOUNTING.md` --- aturan HPP, modifier,
    inventory, jurnal otomatis, pajak, dan tutup buku.
4.  `04_UI_UX_SPECIFICATION.md` --- layar aplikasi, alur pengguna, dan
    akses berdasarkan profil.
5.  `05_ROADMAP_AND_ACCEPTANCE_TESTS.md` --- tahapan implementasi,
    prioritas, dan kriteria penerimaan.

## Keputusan produk yang sudah dikunci

-   V1 hanya mendukung **F&B dan Service**.
-   Aplikasi Android menjadi alat input transaksi dan pengelolaan
    operasional.
-   Google Sheets menjadi tampilan/laporan yang tersinkronisasi, bukan
    database utama.
-   Semua perhitungan inti berada di satu Business Logic / Reporting
    Engine.
-   Android dan Google Sheets menggunakan hasil perhitungan yang sama.
-   HPP, harga, resep, modifier, pajak, dan pengaturan keuangan dikelola
    PIC, bukan kasir.
-   Kasir hanya memasukkan order dan melakukan tindakan transaksi yang
    diizinkan.
-   Hanya satu Google Account milik Owner/PIC yang menjadi akun utama
    organisasi pada V1.
-   Karyawan tidak perlu memiliki atau memasukkan Google Account. PIC
    membuat profil karyawan di dalam aplikasi.
-   Setiap profil karyawan memiliki PIN masing-masing. Akses sensitif
    memerlukan autentikasi PIC terpisah.
-   PIC dapat mengelola konfigurasi dari jarak jauh melalui perangkat
    Android lain dengan masuk menggunakan Google Account Owner/PIC.
-   Semua perubahan sensitif wajib tercatat di audit log.
-   KDS dan Batch Production / Recipe Preparation ditunda ke V2.
-   V1 tetap memiliki recipe costing sederhana untuk menghitung HPP menu
    F&B; tidak memiliki proses produksi batch atau sub-recipe kompleks.
-   Fitur AI forecasting, integrasi marketplace delivery, loyalty,
    reservasi meja, multi-cabang, dan KDS tidak termasuk V1.

## Catatan keamanan akun

Satu Google Account adalah identitas Owner/PIC untuk mengelola
organisasi dan sinkronisasi Google Sheets. Jangan membagikan password
Google kepada kasir atau karyawan.

Karyawan menggunakan profil internal yang dibuat PIC. Profil internal
bukan akun Google dan tidak memberikan akses ke Settings yang
dilindungi.

Untuk pengelolaan jarak jauh, Owner/PIC harus login dengan Google
Account yang sama pada perangkat miliknya. Perubahan disimpan di server
dan disinkronkan ke perangkat kasir. Jika perangkat offline, perubahan
menunggu sinkronisasi dan tidak boleh diam-diam menimpa konfigurasi yang
lebih baru.
