# AK Optic — فروشگاه عینک طبی و آفتابی

Storefront and administration panel for **AK OPTIC | عینک طبی و آفتابی**
(Instagram: [@ak._optic](https://www.instagram.com/ak._optic/)).
Persian-first, right-to-left, prices in Iranian toman.

The application is a real Laravel e-commerce system — catalogue, cart, checkout,
payment verification, customer accounts and a full staff back office — not a
static prototype.

---

## 1. What is inside

**Storefront**

- Home page composed of configurable sections (hero, editorial, collections,
  best sellers, new arrivals, brand story, service promises, journal, newsletter).
- Catalogue with category / brand / gender / shape / material / price filters,
  sorting, pagination, and every filter preserved in the URL.
- Search with Persian normalisation (ی/ك folding, ZWNJ handling, numeral
  conversion) plus a JSON suggest endpoint.
- Product page: image gallery with zoom, variant selection, stock awareness,
  approved reviews with rating breakdown, review submission, related products and
  a "recently viewed" trail.
- Cart (drawer + page), coupon entry, shipping method selection, guest or
  signed-in checkout, Iranian mobile / province / postal-code validation.
- Zarinpal payment with **server-side verification only**, an idempotent callback
  and a customer-facing result page.
- Accounts: profile, password, orders and order detail, addresses, reviews,
  wishlist, recently viewed.
- Static pages (about, contact, shipping, returns, privacy) driven from the admin
  content editor, and newsletter subscription.

**Administration (`/admin`)**

- Dashboard with revenue / order / stock metrics and Chart.js series.
- Products: create, edit, duplicate, activate/deactivate, soft delete, variants,
  images with validation, SEO fields, flags (featured / new / best seller), and
  bulk CSV import with a downloadable template and per-row error reporting.
- Categories, brands, collections, coupons, reviews moderation, banners and home
  sections, announcements.
- Orders: list and filters, detail, status transitions through a guarded state
  machine, internal notes and a printable invoice.
- Customers, inventory levels and full stock-movement ledger with manual
  adjustments, activity log, staff accounts and role assignment, store settings.

Content and prices are seeded as **demo data**. Brands, reviews and products in
the seeders are explicitly fictional; nothing about the real shop (prices,
certifications, opening hours, phone number) has been invented. Replace them
before going live.

---

## 2. Requirements

| Component | Version |
| --- | --- |
| PHP | 8.3 or newer, with `pdo_mysql`, `mbstring`, `intl`, `gd` (or `imagick`), `fileinfo` |
| Composer | 2.6+ |
| Node.js | 20 LTS or newer |
| Database | MySQL 8+ / MariaDB 10.6+ in production, SQLite for local work |

Built with Laravel 13, Blade, Tailwind CSS 4, Alpine.js, GSAP + ScrollTrigger,
Swiper, Lucide icons, Chart.js and Vite. No React, no Vue.

---

## 3. Installation

```bash
composer install
cp .env.example .env
php artisan key:generate

# local: SQLite is already the default
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link   # required, or uploaded product images never display

npm install
npm run build

php artisan serve
```

Or in one step, then start the dev processes:

```bash
composer setup
composer dev
```

### Local demo account

The seeder only creates it outside production (guarded by `app()->environment()`):

```
/admin  →  admin@akoptic.test  /  password
```

Change or delete this account before any deployment.

### Production database (MySQL)

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=akoptic
DB_USERNAME=akoptic
DB_PASSWORD=…
```

```bash
php artisan migrate --force
```

Money is stored as an **integer number of toman** in every table. Formatting
(grouping, Persian digits, "تومان" suffix) happens at the edge through
`App\Support\Money` and `App\Support\Persian`, so no rounding drift is possible
between cart, order and payment.

---

## 4. Assets

```bash
npm install     # or npm ci with the committed lockfile
npm run build   # production build into public/build
npm run dev     # Vite dev server with HMR
```

Two entry points: `resources/js/app.js` (storefront) and
`resources/js/admin-chart.js` (Chart.js, loaded only in the admin panel).

Design tokens — palette, type scale, spacing, radii, motion — live in the
`@theme` block of `resources/css/app.css`. Change colours and fonts there, not
in individual templates. `prefers-reduced-motion` is honoured globally.

---

## 5. Payments (Zarinpal)

Amounts are sent as `currency: "IRT"` (toman) to
`POST https://payment.zarinpal.com/pg/v4/payment/request.json`, the customer is
redirected to `/pg/StartPay/{authority}`, and the callback carries
`?Authority=…&Status=OK|NOK`.

Rules the code enforces:

- A browser redirect never marks an order paid. `PaymentProcessingService`
  treats the query string as a hint and calls the gateway's verify endpoint
  server-side with the amount **we** originally requested.
- Success codes `100` (fresh) and `101` (already verified) both count as paid.
- Every callback is idempotent: a refresh or a provider retry cannot double-record
  a payment, transition an order twice, or restock twice.
- An unknown authority is rejected; a status other than `OK` records a
  cancellation and leaves the order pending.

Configure it in `.env`:

```dotenv
PAYMENT_DEFAULT=zarinpal
ZARINPAL_MERCHANT_ID=…   # secret, never commit
ZARINPAL_SANDBOX=false   # true while integrating
```

Without a merchant id the gateway reports itself unconfigured and checkout
degrades gracefully instead of failing with an exception.

**Local development** uses a fake gateway (registered only when `APP_ENV` is
`local` or `testing`): `/dev/bank/{authority}` renders a confirm/cancel page that
sends the real callback, so the production verification path is exercised end to
end without touching a payment provider.

---

## 6. Mail and SMS

Order confirmations and password resets go through Laravel's mailer. Set the
`MAIL_*` values in `.env`; in development `MAIL_MAILER=log` writes messages to
`storage/logs/laravel.log`.

**SMS is not wired.** No Iranian SMS provider (Kavenegar, SMS.ir, …) is
installed, because that requires an account and API key that do not exist yet.
Adding one means implementing a small service in `app/Services` and calling it
from the same places that currently send mail. Treat this as an explicit gap, not
a hidden one.

---

## 7. Administration and roles

Roles are a `users.role` column (`super_admin`, `admin`, `product_manager`,
`order_manager`, `content_editor`, `customer`) enforced by policies. The `staff`
middleware keeps customers out of `/admin`; the policies decide who may write
what. For example a content editor can edit banners but not delete a product, and
only a super administrator can change a staff role.

Order status changes go through `OrderStateMachine::transition()`: the graph is
validated, history rows are written, timestamps set, stock returned on
cancellation and the action logged. Cancelling a paid order restores stock but
leaves `payment_status = paid` — a refund is a separate, explicit action.

---

## 8. Testing

```bash
php artisan test
```

The suite runs against an in-memory SQLite database and covers authentication
(email/mobile/Persian numerals, rate limiting, inactive accounts, password
reset), role authorisation for every admin area, catalogue search and filters,
cart arithmetic and clamping, coupons, checkout recalculation, payment
verification and idempotency, order status transitions, inventory concurrency,
upload validation, CSV import, wishlist, reviews and newsletter.

```bash
vendor/bin/pint --dirty     # code style
```

---

## 9. Deploying

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build

php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Checklist:

- `APP_ENV=production`, `APP_DEBUG=false`, a fresh `APP_KEY`, and the real
  `APP_URL` over HTTPS.
- Point the web root at `public/`.
- A queue worker if you enable queued mail; the store works without one.
- Nightly database backups. Uploaded product images live on the `public` disk
  under `storage/app/public/products` (symlinked by `storage:link`).
- Clear the OPcache / restart PHP-FPM after deploying.
- Replace the seeded demo catalogue, demo brands and the demo admin account.

---

## 10. Features that need external credentials

| Feature | What you must provide |
| --- | --- |
| Online payment | `ZARINPAL_MERCHANT_ID` from the Zarinpal panel, then set `ZARINPAL_SANDBOX=false` |
| Order / account email | SMTP or API credentials in `MAIL_*` |
| SMS notifications | **Not implemented.** Requires a provider account plus a small adapter |
| Product photography | Real photos of the frames; the repo ships a neutral placeholder SVG |
| Off-site image storage | Optional: configure an S3-compatible disk and point the upload path at it |
| Analytics | Optional: any script tag in `layouts/app.blade.php` |

---

## 11. Known limitations

- No real product photography is included; `public/images/placeholder-product.svg`
  is used wherever an uploaded image is missing.
- Seeded brands, reviews and orders are fictional demo data.
- Store contact details, opening hours and prices are placeholders — they were
  not verified against the Instagram profile and must be filled in from the admin
  settings before launch.
- SMS is not integrated (see above).
- Zarinpal refunds are exposed as an adapter capability but no admin screen
  triggers one; refunds are currently handled from the provider panel.
