# MarketHub — Multi-vendor Enquiry E-commerce (Laravel)

A Laravel storefront where customers **don't buy online**. Instead, each product page has a
**Send Enquiry** form (name, email, phone, quantity, message). Every enquiry lands in the
admin panel, linked to the product and its vendor.

## Features

**Storefront**
- Home page: categories, featured products, new arrivals, vendors
- Shop page with search, category and vendor filters, and sorting
- Category pages (include sub-categories) and vendor store pages
- Product page with image gallery, vendor info, related products and the enquiry form
- Products with no price are shown as "Price on request"
- Enquiry form: server-side validation, rate limiting (10/min/IP) and a honeypot anti-spam field
- About Us (`/about-us`) and Contact Us (`/contact-us`) pages; the contact form (5/min/IP, honeypot) saves messages for admins

**Panel (`/admin`)**: role-based, with two roles
| | Admin | Vendor |
|---|---|---|
| Dashboard stats | all | own |
| Products (CRUD, image + gallery upload) | all, assign to any vendor, mark featured | own only |
| Categories (CRUD, nested parent/child) | ✔ | ✖ |
| Vendors (CRUD, login accounts, enable/disable) | ✔ | ✖ |
| Enquiries: list, search, filter, status (New / Contacted / Closed), internal note, CSV export | all | own products only |
| Contact messages from the Contact Us page (read / unread, search, delete) | ✔ | ✖ |
| Profile & password | ✔ | ✔ |

Disabling a vendor blocks their login and hides their products from the store.
Enquiries keep a snapshot of the product name, so they survive if the product is deleted.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed      # SQLite by default; set DB_* in .env for MySQL
php artisan storage:link        # needed for uploaded images
php artisan serve
```

Open http://127.0.0.1:8000 for the store and http://127.0.0.1:8000/admin for the panel.

**Demo logins** (created by the seeder; change these before going live):
- Admin: `admin@example.com` / `password`
- Vendor: `vendor@example.com` / `password`

### Configuration (`.env`)
```
SHOP_NAME=MarketHub
SHOP_CURRENCY=₹
SHOP_CONTACT_EMAIL=
SHOP_CONTACT_PHONE=
SHOP_CONTACT_ADDRESS=
SHOP_BUSINESS_HOURS=
```
The contact details appear in the footer and on the Contact Us page when set.

No Node/Vite build is required: storefront styles are in `public/css/store.css`, panel styles in `public/css/app.css`.

The seeder copies illustrated demo images (products, categories, vendor logos) from
`database/seeders/images` to `storage/app/public/demo`. Replace them by uploading real
photos from the admin panel.

### Gift House Group catalog
The seeder also imports the full Gift House Group catalog (about 1,670 apparels, corporate
gifts and trophies) as the vendor `gifthouse@example.com` / `password`. Product data comes
from `database/seeders/data/gift-house-catalog.json`; product photos are downloaded from
gifthousegroup.com on first run (a few minutes), resized and stored in
`storage/app/public/gifthouse` (not committed). You can also run it on its own:

```bash
php artisan gifthouse:import             # import products, download missing photos
php artisan gifthouse:import --refresh   # first update the snapshot from the live site
php artisan gifthouse:import --no-images # data only
php artisan gifthouse:import --concurrency=2  # if gifthousegroup.com refuses parallel downloads
php artisan gifthouse:placeholders       # illustration for products whose photo could not be downloaded
```

Products whose photo could not be downloaded get a generated illustration instead
(`gifthouse/{catalog id}.svg`); re-running `gifthouse:import` replaces it with the photo once it downloads.

### Images and thumbnails
Product cards, category tiles and admin lists use small thumbnails (max 480 px) stored under
`storage/app/public/thumbs/`; product pages show the full image. Uploads and `gifthouse:import`
create them automatically. For images added any other way, run:

```bash
php artisan images:thumbnails            # add missing thumbnails (--force to rebuild all)
```

## Performance notes
- SQLite runs in WAL mode with `synchronous=normal` (`DB_JOURNAL_MODE`, `DB_SYNCHRONOUS` in `.env`).
- In production run `php artisan optimize` after each deploy (caches config, routes, views and events).
- Xdebug slows every request considerably; disable it (`xdebug.mode=off`) when not debugging.

This vendor is hidden on the storefront (`SHOP_HIDDEN_VENDORS`, comma-separated e-mails,
default `gifthouse@example.com`): no vendor page or listing, and its products show the shop's
own name as the seller. The admin panel and enquiries still show the real vendor.

## Tests
```bash
php artisan test
```
