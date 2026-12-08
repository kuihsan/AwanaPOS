# Awana Seafood Ordering System

A Laravel 12 ordering desk built from the supplied Awana menu CSV. It supports menu search and categories, item variants and custom market prices, dine-in/takeaway/delivery orders, discounts, fees, payment tracking, server-stored order history, and printable receipts.

## Run locally

Requires PHP 8.4 or newer with SQLite and XMLWriter support, and Composer. From the project folder:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env; php artisan key:generate }
if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File -Path database\database.sqlite }
php artisan migrate
php artisan serve
```

The `.env` and SQLite file may already exist; do not overwrite them when setting up an existing installation. Open <http://127.0.0.1:8000>. Completed orders are stored in the server's SQLite database. The current unfinished draft remains in the browser.

## Table QR ordering

Set `APP_URL` in `.env` to the stable address customers can reach from their phones (including the correct scheme and port), clear any cached configuration with `php artisan config:clear`, and run `php artisan migrate`. Open **Table QR codes** on the order desk, verify the address shown, and print the codes for tables 1–20. Customers scan their table's code, register their name and phone number, and send fixed-price items to the desk. Orders appear in order history with their table number and are marked unpaid; customers pay staff. Market-priced and custom-priced items must be ordered with staff.

Test a printed code from a phone on the intended network. `localhost` and `127.0.0.1` on a phone refer to the phone itself, not the server. Changing `APP_URL` requires reprinting the codes. Registrations and orders contain personal information in the database; secure and back them up appropriately.

## Notes

- Fixed-price dishes use the price in the menu CSV.
- Edit the supplied CSV to update menu prices or availability; reload the page to see changes. Previously saved orders retain their original prices.
- Seafood and set items require an agreed custom price before they can be added.
- Preparation details such as seafood cooking style, noodle type, and hot/iced preference can be entered in item notes.
- The previous standalone app's browser-local history is not automatically imported into Laravel.
- There is no authentication or access control, including for the staff desk and order history. Anyone on the network can access or modify orders and view customer data. Use only a trusted, isolated network; do not expose it to the public internet without adding appropriate security. Use HTTPS to protect names and phone numbers in transit.
- Keep backups of `database\database.sqlite` and the `.env` application key. Never publish `.env` or the database.

Run the automated checks with `php artisan test`.
