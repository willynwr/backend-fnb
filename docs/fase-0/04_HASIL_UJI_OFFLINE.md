# Hasil uji: kirim ulang offline tanpa data dobel

**Tanggal:** 8 Desember 2026
**Kode:** kode percobaan `spikes/offline-sync/` tidak disimpan di repository.
Dokumen ini mencatat hasil dan polanya.

## Lingkungan

macOS, Laravel 13, MySQL 9.6 sementara dengan `schema.sql`, klien Dart dengan
Drift dan SQLite bawaan macOS.

## Hasil

Tujuh skenario lolos, juga pada lima run berturut-turut dengan skrip final.

| # | Skenario | Hasil |
|---|---|---|
| 1 | Offline, aplikasi ditutup lalu dibuka lagi | Antrean tetap ada, lalu terkirim |
| 2 | Server sudah menyimpan, balasan hilang | Kirim ulang tidak menggandakan |
| 3 | Server gagal di tengah proses | Tidak ada data setengah jadi |
| 4 | Sepuluh kiriman kembar bersamaan | 1 `accepted`, 9 `duplicate` |
| 5 | `event_id` sama, isi beda | Ditolak `EVENT_CONFLICT` |
| 6 | Nomor transaksi bentrok | Ditolak `DUPLICATE_DATA`, tetap ada di antrean |
| 7 | Gagal menulis antrean di HP | Penjualan lokal ikut batal |

## Pola yang dipakai

- Server menyisipkan baris `sync_events` lebih dulu, dalam transaksi yang sama
  dengan penjualan. Primary key menahan kiriman kembar.
- HP menyimpan isi event sebagai JSON beku, sehingga kiriman ulang identik.
- HP menyimpan penjualan dan antrean dalam satu transaksi lokal.

## Temuan

Penjualan yang sudah dibayar tetapi `rejected` perlu layar penanganan untuk PIC.
Kalau tidak, uang sudah diterima tetapi tidak tercatat di server.

## Belum diuji

- HP Android asli, termasuk aplikasi dimatikan paksa saat mengirim.
- MySQL 8.4.
- Autentikasi dan token perangkat.
- Validasi harga, pajak, dan total di server.
- Stok, jurnal, dan event shift.
- Pengiriman otomatis di latar belakang dan jeda retry.
