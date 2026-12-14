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

**Panel (`/admin`)**: role-based, with two roles
| | Admin | Vendor |
|---|---|---|
| Dashboard stats | all | own |
| Products (CRUD, image + gallery upload) | all, assign to any vendor, mark featured | own only |
| Categories (CRUD, nested parent/child) | ✔ | ✖ |
| Vendors (CRUD, login accounts, enable/disable) | ✔ | ✖ |
| Enquiries: list, search, filter, status (New / Contacted / Closed), internal note, CSV export | all | own products only |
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
```

No Node/Vite build is required: storefront styles are in `public/css/store.css`, panel styles in `public/css/app.css`.

The seeder copies illustrated demo images (products, categories, vendor logos) from
`database/seeders/images` to `storage/app/public/demo`. Replace them by uploading real
photos from the admin panel.

## Tests
```bash
php artisan test
```
