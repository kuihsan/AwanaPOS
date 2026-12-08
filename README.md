# Awana Seafood Ordering System

A Laravel 12 ordering desk built from the supplied Awana menu CSV. It supports menu search and categories, item variants and custom market prices, dine-in/takeaway/delivery orders, discounts, fees, payment tracking, server-stored order history, and printable receipts.

## Run locally

Requires PHP 8.4 or newer with SQLite support and Composer. From the project folder:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env; php artisan key:generate }
if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File -Path database\database.sqlite }
php artisan migrate
php artisan serve
```

The `.env` and SQLite file may already exist; do not overwrite them when setting up an existing installation. Open <http://127.0.0.1:8000>. Completed orders are stored in the server's SQLite database. The current unfinished draft remains in the browser.

## Notes

- Fixed-price dishes use the price in the menu CSV.
- Edit the supplied CSV to update menu prices or availability; reload the page to see changes. Previously saved orders retain their original prices.
- Seafood and set items require an agreed custom price before they can be added.
- Preparation details such as seafood cooking style, noodle type, and hot/iced preference can be entered in item notes.
- The previous standalone app's browser-local history is not automatically imported into Laravel.
- There is no authentication or access control. Use this application only on a trusted local machine/network; do not expose it publicly without adding appropriate security.
- Keep backups of `database\database.sqlite` and the `.env` application key. Never publish `.env` or the database.

Run the automated checks with `php artisan test`.
