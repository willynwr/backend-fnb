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
