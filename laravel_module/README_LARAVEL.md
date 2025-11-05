# Warehouse Inventory Module for Laravel (Bluehost-ready)

This module provides Locations, Products, Inventory management, Terms & Conditions with e-signature, searchable locations, Excel import for products, and CSV exports. It is designed to drop into a Laravel 10 app and deploy to Bluehost (or any PHP hosting).

## What’s included
- Eloquent Models: Location, Product, Inventory
- Migrations: tables with constraints
- Controllers: Locations, Products, Inventory, Admin, Terms
- Routes: web.php additions
- Blade Views: clean UI for locations, location detail with e-signature, products, admin
- Assets: minimal CSS and JS; SignaturePad CDN; XLSX (SheetJS) for static preview not used here; use PhpSpreadsheet server-side for Excel import

## Prerequisites
- Laravel 10 app already set up
- Composer available locally
- MySQL database configured in `.env`

## Install
1) Copy files into your Laravel app:
- Copy `laravel_module/app/Models/*` to `app/Models/`
- Copy `laravel_module/app/Http/Controllers/*` to `app/Http/Controllers/`
- Copy `laravel_module/database/migrations/*` to `database/migrations/`
- Copy `laravel_module/routes/web.append.php` into your existing `routes/web.php` (append routes)
- Copy `laravel_module/resources/views/*` to `resources/views/`
- Copy `laravel_module/public/css/style.css` to `public/css/style.css`

2) Install Excel import dependency:
```
composer require phpoffice/phpspreadsheet
```

3) Update routes:
- Open `routes/web.php`
- Append the contents of `laravel_module/routes/web.append.php` at the end (or integrate as needed).

4) Configure .env:
- Set your DB connection and `APP_KEY`:
```
APP_NAME="Warehouse"
APP_ENV=production
APP_KEY=base64:generate_with_php_artisan_key_generate
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=your_mysql_host
DB_PORT=3306
DB_DATABASE=your_db_name
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```

5) Run migrations:
```
php artisan migrate
```

6) Deploy to Bluehost:
- Upload the Laravel app to Bluehost (recommend placing the app in a folder and pointing the domain’s document root to `public/`).
- Ensure `storage/` and `bootstrap/cache/` are writable.
- Set PHP version to 8.2 or supported by Laravel 10.
- If using SSH, run `composer install --no-dev` and `php artisan key:generate` on the server.

## Features mapped
- Locations: add/delete, search 1000+ (server-side filtering)
- Products: Name, SKU; add/delete; Excel import (.xlsx via PhpSpreadsheet); CSV export
- Inventory: per-location add/update/delete; product selection from list
- Terms & Conditions: checkbox + signer name + e-signature pad (SignaturePad); stored base64 PNG
- Admin: total number of products/locations/quantity across all warehouses; CSV exports

## Notes
- Signature images are stored in DB as base64 data URL; if you prefer file storage, store PNGs under `storage/app/public/signatures` and use Laravel Filesystem.
- CSV exports are streamed responses with proper headers.
- Inventory add uses increment if existing (unique constraint on location_id+product_id).
- Searching locations uses `LIKE` queries; for large scale use MySQL fulltext or a dedicated search.

## Optional
- Add authentication (Laravel Breeze/Fortify) around admin routes.
- Add pagination on location/product lists if necessary.