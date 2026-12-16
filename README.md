# Gnar Shop

Online shop for enduro and mountain bike parts: derailleur hangers and consumables.
Built from scratch in PHP 8 on a small custom MVC framework, with no external libraries.

![Home page](docs/screenshots/home.jpg)

## Features

- Product catalogue with categories and brands, on clean URLs such as `/katalog/ushi-za-derailyor` and `/produkt/uho-pilo-d24`
- Hanger finder: pick your bike and see the matching derailleur hanger, or send an inquiry with a photo when it is missing
- Session cart and checkout with cash on delivery
- Prices in EUR with optional BGN, VAT, shipping and cash-on-delivery fees, all set in config rather than in code
- Admin panel: products, photo upload (JPG, PNG and WebP, with a chosen main photo), orders with statuses, customer inquiries
- CSRF tokens on every form, hashed admin passwords and escaped output

## Stack

PHP 8.1 · MariaDB / MySQL · Apache with mod_rewrite · plain CSS and JavaScript

## Structure

| Path | Contents |
|---|---|
| `Core/` | The framework: router, config, database, base model, controller and view, URLs, CSRF, input and output |
| `App/Controllers/` | Home, Catalog, Finder, Cart, Checkout, Admin, Page, Errors |
| `App/Models/` | Product, Category, Bike, Order, Admin, Inquiry |
| `App/Services/` | Cart (session), Money (EUR/BGN and VAT), ProductPhoto (uploads), Marks (logo SVG paths) |
| `App/View/` | `layout.phtml` plus one folder per screen, `_shared/` for partials |
| `db/` | Numbered SQL migrations |
| `bin/` | `migrate.php` and `seed.php` |
| `configs/app/` | Database connection and shop settings |

## Routing

URLs follow `/{controller}/{action}/{param}`, with two kinds of exceptions in `Core/Boot.php`:

- **GREEDY_ROUTES** take the whole path: `/katalog/...`, `/produkt/...`, `/marka/...`
- **CONTROLLER_MAP** only rename a segment: `/kolichka/add` goes to `Cart::add`, `/poruchka/place` to `Checkout::place`

## Run locally

1. You need PHP 8.1+ with `pdo_mysql`, Apache with `mod_rewrite`, and MariaDB or MySQL.
   The shop works in the web root or in a subfolder such as `/gnarshop/`.
2. Copy the config and fill in your database and `baseUrl`:

   ```bash
   cp configs/app/config.example.json configs/app/config.json
   ```

3. Create the tables and the demo data:

   ```bash
   php bin/migrate.php
   php bin/seed.php
   ```

   `seed.php` deletes and recreates the demo data, so do not run it on a shop with real orders.
4. The admin panel is at `/admin`. The demo admin account is created by `bin/seed.php`.

## Shop settings

Everything commercial lives in `configs/app/config.json` under `shop`:

```json
"vat_enabled": true, "vat_rate": 20, "vat_included_in_price": true,
"bgn_rate": 1.95583, "show_bgn": true,
"shipping_fee_cents": 449, "cod_fee_cents": 100, "free_shipping_over_cents": 5000
```

---

Built by Ilian Elenkovski · [skoba.eu](https://skoba.eu)
