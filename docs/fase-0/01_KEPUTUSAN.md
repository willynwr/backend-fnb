# Keputusan Fase 0

Disetujui Owner pada 8 Desember 2026.

| Topik | Keputusan |
|---|---|
| Backend | Laravel (PHP), REST API |
| Database server | MySQL 8.4 LTS, InnoDB |
| Aplikasi | Flutter + Drift (SQLite) |
| HP kasir | Dirancang bisa lebih dari satu |
| Printer | Thermal Bluetooth 58 mm |
| Open bill | Masuk V1 |
| Service charge | Masuk V1, bisa diaktifkan, default mati |
| Stok minus | Boleh, ditandai untuk ditinjau |
| Pajak | Menunggu konfirmasi konsultan pajak |
| Hosting | VPS |

Open bill dan service charge menambah ruang lingkup V1 di dokumen 01.

## Keputusan turunan

Owner menyerahkan pilihan ini (8 Desember 2026): ikuti dokumen spesifikasi, atau
pakai rekomendasi terbaik jika dokumen tidak mengatur.

Urutan kerja: uji login Google dilakukan sebelum atau di awal Fase 2, uji cetak
struk sebelum Fase 3.

1. Open bill disimpan di HP yang membuatnya dan baru dikirim ke server saat
   dibayar. Tidak bisa dipindah ke HP lain, dan stok belum berkurang sebelum
   dibayar.
2. Void dan refund hanya bisa dilakukan saat online.
3. Service charge dihitung dari subtotal setelah diskon. Kena pajak atau tidak
   diatur per usaha.
