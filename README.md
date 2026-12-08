# FnB POS - Backend

API Laravel untuk aplikasi POS F&B dan jasa.

Butuh PHP 8.3, Composer, dan MySQL. Buat database `fnb_pos` dan `fnb_pos_test`.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Tes: `php artisan test`

## Dokumen

- `docs/prd/` spesifikasi dan development plan
- `docs/fase-0/` keputusan, rancangan database, kontrak API, hasil uji

Bagian Supabase di PRD 02 dan 05 sudah diganti Laravel + MySQL (lihat plan 06).
