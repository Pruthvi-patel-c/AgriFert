# AgriFert — PHP + MySQL edition

The same AgriFert store as the React/Cloudflare edition, rebuilt as a classic
LAMP application with **plain HTML, CSS, PHP and MySQL**. No framework, no build
step, no Node.js. Upload it to any PHP host and it runs.

## What is included

- **Storefront** — home page, five categories, 20 products with pack size, MRP,
  stock, dose and suitable crops.
- **Search and filters** — category pills, keyword search, price and name sorting.
- **Accounts** — registration and login with `password_hash()` / `password_verify()`,
  HttpOnly session cookies, CSRF tokens and login-attempt throttling.
- **Server-side cart** — saved in MySQL for signed-in farmers, in the session for
  guests. Guest carts merge into the account on login.
- **Checkout** — saved or new delivery address, cash / UPI / card on delivery,
  transactional order creation with stock reduction and an order snapshot.
- **My account** — profile and password, order history, saved addresses and saved
  soil plans.
- **Soil and crop advisor** — two dropdowns (six soils × ten crops) produce a
  four-product starter plan with doses and reasons, in all three languages.
- **Three languages** — English, हिन्दी and ಕನ್ನಡ, remembered in a cookie.
  Times New Roman throughout, with Noto Serif Devanagari and Kannada fallbacks.

## Requirements

- PHP **8.1 or newer** with `pdo_mysql`
- MySQL **5.7+** or MariaDB **10.4+**
- Apache with `mod_rewrite` (optional) or any PHP-capable web server

## Quick start

### Option A — XAMPP / WAMP / Laragon

1. Copy the `agrifert-php` folder into `htdocs` (or `www`).
2. Open `config/config.php` and set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
   The defaults are `127.0.0.1`, `agrifert`, `root`, empty password.
3. Make sure MySQL is running.
4. Visit `http://localhost/agrifert-php/setup.php`.
   This creates the database, all tables and the 20-product catalogue.
5. Delete `setup.php` when installation succeeds.
6. Open `http://localhost/agrifert-php/`.

### Option B — PHP built-in server

```bash
cd agrifert-php
php -S localhost:8000
```

Then open `http://localhost:8000/setup.php`, complete setup, delete `setup.php`,
and open `http://localhost:8000/`.

### Manual database import

If you prefer to create the database yourself:

```bash
mysql -u root -p -e "CREATE DATABASE agrifert CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p agrifert < sql/schema.sql
```

The tables are created, but products are seeded by `setup.php`. Run setup once
after importing the schema.

## Folder map

```
agrifert-php/
├── index.php              Home
├── shop.php               Catalogue, search, filters
├── product.php            Product detail
├── cart.php               Cart and cart actions
├── checkout.php           Delivery, payment, order creation
├── order-success.php      Confirmation
├── login.php              Sign in
├── register.php           Create account
├── logout.php             POST-only sign out
├── account.php            Profile, orders, addresses, soil plans
├── advisor.php            Soil and crop advisor
├── assistant.php           AI farming assistant (chat)
├── admin-login.php         Administrator sign in
├── admin.php               Admin: add / edit / delete items, photos, icons
├── admin-orders.php        Admin: monitor orders and change status
├── download.php            Serves the packaged zip from the project root
├── about.php               Story and technology
├── 404.php                 Not found
├── setup.php               One-time installer and seeder
├── api/cart.php            JSON cart endpoint for AJAX
├── api/ai-chat.php         JSON chat endpoint for the assistant
├── config/
│   ├── config.php          Database and shop settings
│   └── db.php              PDO singleton
├── includes/
│   ├── bootstrap.php       Loads config, database and helpers
│   ├── functions.php       Session, i18n, auth, cart, advisor, SVG art
│   ├── header.php          Shared header
│   ├── footer.php          Shared footer
│   ├── admin-catalog.php   Admin guard + catalogue helpers
│   ├── admin-orders.php    Admin order queries and status changes
│   ├── ai-client.php       Talks to the Python AI service
│   └── product-card.php    Reusable product card
├── data/
│   ├── catalog.php         20 products in EN / HI / KN
│   └── advisor.php         Six soils, ten crops, plan rules
├── lang/
│   ├── en.php              English strings
│   ├── hi.php              Hindi strings
│   └── kn.php              Kannada strings
├── sql/
│   ├── schema.sql           MySQL schema
│   ├── ai_features.sql      Adds the role column and AI tables
│   └── admin_catalog.sql    Adds products.image_path
└── assets/
    ├── css/style.css       Complete design system
    ├── js/app.js           Mobile nav, AJAX cart, toasts, quantity controls
    └── img/favicon.svg
```

## Database tables

`users`, `addresses`, `products`, `cart_items`, `orders`, `order_items`,
`soil_profiles`.

Orders copy the delivery address and product names at the moment of purchase, so
later edits to an address or product do not rewrite history. Prices and stock are
always read from MySQL on the server; the browser cannot choose what an order
costs.

## Editing the catalogue

Products live in `data/catalog.php`. Each product has English, Hindi and Kannada
copy plus price, MRP, unit, stock, art style and tone. After editing:

1. Visit `setup.php?force=1` to reseed, or
2. Update the `products` row directly in MySQL.

The `art` field accepts `bag`, `bottle`, `seed`, `tool` or `leaf`. The `tone`
field accepts `green`, `amber`, `clay`, `blue` or `olive`.

## Languages

Every visible string lives in `lang/en.php`, `lang/hi.php` and `lang/kn.php`.
`t('key')` returns the current language and falls back to English when a key is
missing. Switch languages from the header, the footer, or with `?lang=hi` /
`?lang=kn`. The choice is stored in the session and a one-year cookie.

The advisor notes and product copy are stored as `en` / `hi` / `kn` arrays and
rendered with `localized()`.

## Security notes

- All SQL uses PDO prepared statements.
- Passwords use PHP's `password_hash()` with the default bcrypt algorithm.
- Every POST form carries a CSRF token; the JSON cart endpoint checks the same
  token.
- Session cookies are HttpOnly and SameSite=Lax.
- Sign-out is POST-only.
- All output is escaped with `htmlspecialchars()`.
- Internal folders are blocked by `.htaccess`, and `.sql` / `.md` files are not
  served.
- **Delete `setup.php` after installation**, especially on a public server.

## Demonstration limits

This is a demonstration store. No payment is collected and nothing is shipped.
Orders are stored with status `pending` and can be inspected in **My account**.
For production you would add a payment gateway, email receipts, GST invoices,
courier integration and an admin panel.

## Troubleshooting

**"SQLSTATE[HY000] [1049] Unknown database"** — run `setup.php`, or create the
database manually and import `sql/schema.sql`.

**"SQLSTATE[HY000] [2002] Connection refused"** — MySQL is not running, or
`DB_HOST` / `DB_PORT` are wrong.

**"Call to undefined function curl_init()"** (or `curl_setopt`) — your PHP build
has no cURL extension. The AI client now works without it: it uses PHP's own
HTTP stream wrapper, so `allow_url_fopen = On` in `php.ini` is enough. To use
cURL instead, open `php.ini`, uncomment or add `extension=curl`, and restart
Apache.

**"AI service unavailable"** on the assistant page — the Python chat service is
not running. Start it: open a terminal in `python-ai/`, then run
`python run.py start` (or `python run.py status` to check). Everything else in
the shop still works without it.

**Blank page** — enable PHP error display temporarily in `config/config.php`:
`ini_set('display_errors', '1'); error_reporting(E_ALL);`.

**Styles missing** — make sure the `assets` folder was uploaded and the site is
opened through the web server, not as a `file://` path.

**Changing URLs on Windows** — the app uses relative `.php` links, so it works in
a subfolder such as `htdocs/agrifert-php` without extra configuration.

## Admin — add an item with a picture

1. Open `setup.php` once. It adds the nullable `products.image_path` column
   (from `sql/admin_catalog.sql`), so existing rows and queries keep working.
2. Sign in with an admin account. Two ways to become one:
   - `UPDATE users SET role = 'admin' WHERE email = 'you@example.com';`
   - or list the email in `ADMIN_EMAILS` in `config/config.php`.
3. Open `admin-login.php` — the dedicated admin sign-in. The **Admin** and
   **Orders** links also appear in the main navigation for administrators only.

From there you can:

- **Add an item** — names in English/Hindi/Kannada, category, unit, price,
  MRP, stock, short line, description, dose, crops, featured flag.
- **Upload a photo** — JPG, PNG or WEBP, up to 5 MB, at least 120×120 px.
  Files are stored in `uploads/products/` with a random name and are
  re-encoded through GD when GD is available. Products without a photo keep
  the built-in drawn artwork (shape + colour are selectable).
- **Pick an icon** — every item without a photo shows a drawn icon. Choose
  bag, bottle, seed packet, tool or leaf, and a colour, from the icon tiles on
  the form. A new item pre-selects the icon that matches its category
  (fertilizer → bag, seeds → seed packet, protection → bottle, tools → tool,
  organic → leaf), and you can change it at any time.
- **Edit** price, stock, text or photo, **remove the photo**, or **delete** an
  item (its photo file is deleted with it).

## Admin — monitor orders

- `admin-login.php` — the staff sign-in. Customers who open an admin page are
  sent here, and accounts without the admin role are refused with a clear
  message. Five wrong passwords lock the form for five minutes.
- `admin-orders.php` — every order, newest first: number, date, customer,
  item count, total, payment method and status, with the counts and order value
  across the shop at the top. Filter by status or search by order number,
  name, email or city.
- `admin-orders.php?order=12` — one order: the items with their photos/icons,
  quantities and line totals, the delivery address, the money summary, and a
  status selector (pending, paid, shipped, delivered, cancelled).

The orders view is read-only apart from the status change; nothing is ever
deleted from `orders` or `order_items`.

Security notes:

- `admin.php` and `admin-orders.php` require a signed-in administrator;
  everyone else is redirected to `admin-login.php`.
- Every write is a POST with the CSRF token.
- Uploads are validated by MIME type and image dimensions, renamed, and the
  folder ships an `.htaccess` that blocks script execution.
- `uploads/products/` must be writable by PHP.

## AI: farming assistant chatbot (no API key)

The assistant answers from the bundled trilingual knowledge base
(`lang/en|hi|kn` on the PHP side, `python-ai/app/knowledge.py` on the service
side), so it runs with **no OpenAI / Gemini key, no signup and no internet**.

- `assistant.php` — the chat page (signed-in users; history is saved per user,
  guests can read but not send until they sign in).
- `api/ai-chat.php` — JSON endpoint, POST only, CSRF checked, rate limited.
- `python-ai/app/main.py` — FastAPI service exposing `/health` and `/v1/chat`.

Requirements: `pip install -r python-ai/requirements.txt` (FastAPI + uvicorn
only) and `python run.py start`. Keep `AI_SERVICE_TOKEN` identical in
`python-ai/.env` and `config/config.php`.

`run.py` sits inside the `python-ai` folder, so go there first. Windows PowerShell:

```powershell
cd "C:\xampp\htdocs\agrifert-php\..\python-ai"   # or wherever python-ai is
python -m pip install -r requirements.txt
python run.py start
python run.py status    # should say: running, port 8000 open
python run.py stop
```

On Linux or macOS use `cd python-ai && python3 run.py start`.
`start` runs the service in the background and writes `python-ai/runtime/ai.pid`
and `python-ai/runtime/ai.log`.

Verified: `/health` reports `provider: local`, `api_key_required: false`;
`/v1/chat` answers `"How much urea for wheat?"` with `mode: local`,
`provider: local`, `model: knowledge-base` and recommends catalogue products.

> Note: the earlier plant-disease photo scanner has been **removed** from this
> build (page, endpoint, model code, upload folder). No API key is needed
> anywhere in the app.
