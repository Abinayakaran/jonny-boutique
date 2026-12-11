# Jonny Boutique

A catalogue and price-comparison storefront built with Laravel 12 and MySQL/MariaDB. Customers browse products, compare prices on Amazon, Flipkart and Meesho, and are redirected to the marketplace to buy. The site takes no payments.

## Local setup (Windows + XAMPP)

```bash
# 1. Start MariaDB (XAMPP)
C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:\xampp\mysql\bin\my.ini --standalone

# 2. Create the databases (once)
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE jonny_boutique CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE jonny_boutique_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 3. Install and build
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan storage:link
php artisan migrate --seed      # seeds ILLUSTRATIVE demo products (about 2 minutes: it renders images)

# 4. Run
php artisan serve               # http://127.0.0.1:8000
php artisan test                # feature tests (uses jonny_boutique_test)
```

## Admin portal

```bash
php artisan admin:create          # interactive; or --name= --email= --role=owner --password=
```

Then sign in at `/admin/login`. Two-factor authentication is controlled by `ADMIN_REQUIRE_2FA`. With `true` (the default in `.env.example`, recommended for the live site), every admin must scan a QR code in **My security** on first sign-in. With `false` (the current local setting), it is optional and can still be switched on per account in **My security**.

| Role | Access |
|---|---|
| Owner | Everything, including team, roles and store settings |
| Manager | Analytics, catalogue, content, activity log |
| Editor | Catalogue and content |
| Analyst | Analytics only (read-only) |

Sections:
- **Dashboard:** key metrics compared with the previous period, a trend chart, marketplace share, top products and a "needs attention" list.
- **Analytics:** daily, weekly or monthly views and redirections; marketplace comparison; top products and links; devices, click sources and traffic sources; CSV export.
- **Products:** CRUD, bulk publish/archive/trash/restore, marketplace offers with host validation, size-specific links, photo upload (WebP renditions), and SEO fields with a live Google preview.
- **Other sections:** categories, marketplace-link health, banners, pages, settings (including search-console tokens), team, and an append-only activity log.
- **Home page (editors and owners):** every home section's wording, visibility and photos are editable in one place. This covers the announcement bar, the hero (a model photo in the pink circle and three feature points), the handwritten line on the promo banner, the headings and text of each section, and an optional featured lifestyle photo and Smart Fit photo. The headline and its button come from the first **Home banner**; the second and third banners become the promo banners, and each banner and category can carry its own photo. Uploads are checked (JPEG, PNG or WebP, at least 500 × 500 px, 10 MB maximum), converted to WebP in 400–1800 px sizes, and the old files are deleted when a photo is replaced or removed. A PNG with a transparent background is detected as a cut-out: on the hero and the promo banners it stands free over the circle or gradient (as in the design), while an ordinary photo is shown in a frame.
- **Newsletter (owners):** the footer's subscribe form saves the email address, where it was submitted and a salted hash of the IP (never the raw IP). It has a honeypot field and allows 5 attempts per minute. It shows the same message whether an address is new or already on the list, so the form never reveals who has subscribed. Admin › Newsletter lists, searches and removes subscribers, and exports a CSV (formula-safe, and logged in the activity log).

Security: Fortify login rate-limited per email and IP, TOTP 2FA with recovery codes, role gates on every route, a last-owner guard, password breach check, a full audit trail of every admin change, sign-in and failed sign-in, and `no-store` plus `noindex` on every admin response.

## Smart Fit (size recommendations)

Shoppers enter their body measurements, or the flat measurements of a garment they own. The recommendation is calculated **entirely in the browser** (`resources/js/smart-fit/engine.js`). Measurements are never sent to the server, put in URLs or recorded in analytics. They are saved in the browser only if the shopper ticks "Remember".

- **Chart setup:** each product has its own chart (the **Smart Fit** button on the product form).
  - Either *garment* dimensions (recommended) or *body* ranges.
  - Settings: fit category, cut, stretch and tolerance.
- **Going live:** Smart Fit appears only when the chart is **verified** and **switched on**.
  - Verification is blocked until every size has all the measurements its fit category requires.
  - Any later change to the dimensions returns the chart to draft and increases its version.
- **Starting points:** import a chart from CSV (`size,bust,waist,hip,shoulder,length`, or `bust_min,bust_max…` for body ranges), or copy another product's verified chart. Either way it arrives as a draft to review.
- **Size mapping:** map each size to the marketplace's own size name and seller SKU. The buy box then says "Select size *Medium* on Amazon".
- **No chart:** products without a live chart show "Fit check unavailable" and a link to the `size-guide` page.
- **Engine tests:** `npm run test:js`.

## Catalogue import and export

Open **Import & export** in the admin menu. Download the template, or export the current catalogue (formula-safe CSV).

1. **Upload:** a `.csv` or `.xlsx` file of up to 2,000 rows goes to a review queue.
2. **Review:** each row is matched by SKU and marked *new*, *existing* (with a field-by-field diff), *invalid* or *duplicate*.
3. **Apply:** nothing changes until you select rows and apply them.
   - New products are created as **drafts**.
   - Existing products receive only the non-blank fields. Blank cells never erase data, and existing sizes and marketplace links are kept.

## Marketplace connections (owner only)

Open **Marketplace connections** in the admin menu. Credentials are encrypted with `APP_KEY`, never shown again after saving, and deleted when you disconnect.

| Marketplace | Connection | What it does |
|---|---|---|
| Amazon.in | SP-API private app: seller ID, LWA client ID and secret, refresh token | Test access; sync price and stock by seller SKU; fetch your listings into the import queue |
| Flipkart | Seller API self-access app: app ID and secret | Test access; sync price, MRP and stock by seller SKU (Flipkart has no listing-export API, so import its Seller Hub CSV instead) |
| Meesho | Manual / CSV | Meesho has no public seller API; keep prices current by editing them or by importing a CSV |

- **What a sync changes:** only the marketplace listing (price, MRP, stock and ASIN/FSN). It never touches your product content.
- **Run log:** every run is logged with per-SKU results.
- **Automatic syncs:** they run daily at 06:30 (`php artisan marketplaces:sync`). For this to happen, the scheduler must be running: locally `php artisan schedule:work`, in production a cron entry for `php artisan schedule:run` every minute.

## Selling on the website (stock and Razorpay)

Products can be sold here as well as compared with marketplaces.

- **Turn it on per product:** open the **Prices & links** tab, tick **Sell on this website** and enter a **Website price**. Then type the pieces for each size on the **Sizes & stock** tab.
- **Stock:** **Admin › Stock** shows every size and filters to low or sold-out sizes. You can change many counts at once, choosing a reason (restock, correction, return, damaged). Every change is recorded in **Stock history** with who made it.
- **How stock moves:**
  - Checkout holds the stock for 30 minutes while the shopper pays.
  - A paid order keeps it.
  - An unpaid order gives it back (`php artisan shop:release-expired` runs every 5 minutes with the scheduler; checkout and the Orders page also run it).
  - Cancelling an order before it ships gives the stock back.
- **Orders:** **Admin › Orders** (owners and managers). Flow: Paid → Packed → Shipped (add the courier and tracking number) → Delivered. The customer gets an email and a private order page; the shop's contact email gets a copy of each new order.
- **Refunds:** cancelling does not refund automatically. Refund from the Razorpay dashboard; the order page links to the payment.

### Connecting Razorpay

1. In the Razorpay dashboard, switch to **Test mode**. Under **Account & Settings → API keys**, generate a key.
2. Put the keys in `.env`:
   ```
   RAZORPAY_KEY_ID=rzp_test_...
   RAZORPAY_KEY_SECRET=...
   ```
3. Add a webhook under **Account & Settings → Webhooks**:
   - URL: `https://your-domain/webhooks/razorpay`
   - Events: `payment.captured` and `order.paid`
   - Copy the secret you type into `RAZORPAY_WEBHOOK_SECRET`.

   The webhook confirms orders even if the shopper closes the tab after paying. A local machine can't receive webhooks unless you use a tunnel; the in-browser confirmation still works locally.
4. Run `php artisan config:clear`. Test payments use Razorpay's test cards and UPI ids.
5. For real money, complete Razorpay KYC, switch to **Live** keys, and serve the site over HTTPS.

Delivery charge settings in `.env`:

- `SHOP_SHIPPING_FEE` (default ₹79)
- `SHOP_FREE_SHIPPING_OVER` (default ₹999; 0 means always charge)
- `SHOP_LOW_STOCK` (default 3)

Keys live only in `.env`, never in the database or the admin. Card and UPI details go straight to Razorpay. The server checks every payment's signature and amount before marking an order paid.

## Demo data

`DemoCatalogSeeder` creates 23 sample products. Their marketplace links point to marketplace **search pages** and are marked unverified. Replace them with your real listing URLs before launch.

`DemoProductPhotoSeeder` (also run by `db:seed`) gives 13 demo products real photographs and realistic names. These are licensed stand-ins: CC BY-SA, CC BY and CC0 images from Flickr and Wikimedia Commons, listed in `database/seeders/demo-photos/products/credits.json` and credited on the published **Photo credits** page (linked in the footer). Every other demo product is set to draft, so no product without a photo is shown. Replace the photos with the boutique's own, then delete the Photo credits page.

`DemoPhotoSeeder` (also run by `db:seed`) fills the hero and the first promo banner with model cut-outs made from two of those photos (background removed, still CC BY-SA), and the second promo with a kurta close-up (sources in `database/seeders/demo-photos/SOURCES.md`). The seeder never replaces a photo an admin has chosen. Swap them for the boutique's own photographs in Admin › Home page and Home banners.

`DemoSmartFitSeeder` (also run by `db:seed`) adds **verified, illustrative** Smart Fit charts to every demo product with sizes, so the feature can be tried. These charts are not real measurements. Measure each garment, update its chart and re-verify it before launch.

`php artisan db:seed --class=DemoAnalyticsSeeder` generates 90 days of illustrative views and redirections, so the dashboards can be reviewed. It **replaces** existing analytics events and refuses to run in production.

## Design

A soft pink fashion-store look: Poppins for all text and Great Vibes for the handwritten accent words (both self-hosted through `@fontsource`), a wine (`brand-700` #931c45) and pink palette defined as tokens in `resources/css/app.css`, pill buttons, rounded white product cards with a discount badge, and a charcoal footer with a newsletter bar. Star ratings, a cart and account icons are deliberately left out: the store has no reviews, cart or customer accounts.

The Amazon, Flipkart and Meesho logos in `public/images/marketplaces` come from Wikimedia Commons (the Flipkart file trimmed, the Meesho wordmark cut from its square app tile). They are trademarks of their owners and appear only to name the store a price comes from, through `<x-marketplace-logo>`. If a marketplace's brand rules or your affiliate terms ask for a different file, replace it there.

## How it works

| URL | Purpose |
|---|---|
| `/`, `/category/{slug}`, `/product/{slug}`, `/page/{slug}` | Indexable storefront pages |
| `/search?q=`, `/wishlist` | Not indexed (`noindex`) |
| `/go/{listingId}` | Saves the click in `marketplace_clicks`, **then** redirects (302) to the marketplace |
| `/sitemap.xml`, `/robots.txt` | Generated dynamically; robots.txt blocks all crawling outside production |

- **Click tracking:** every redirection is stored with product, marketplace, price at the time of the click, source page and device. Bots are flagged and excluded from counters. Visitors are identified only by a hash that changes daily; no IP addresses are stored. Redirections are kept separate from purchases.
- **Product views:** counted once per visitor, per product, per day (`product_views`).
- **Open-redirect protection:** `/go/` accepts only a listing ID. Listing URLs must be `https` on the marketplace's own domain (`App\Enums\Marketplace::allowedHosts()`).
- **SEO:** unique titles and descriptions, canonicals, `noindex` on filtered/sorted/search pages, 301 redirects when a slug changes, JSON-LD (Product + AggregateOffer, BreadcrumbList, ItemList, Organization, WebSite + SearchAction), Open Graph, image sitemaps, and responsive WebP images with fixed dimensions.
- **Security:** nonce-based CSP (Alpine.js CSP build, no `unsafe-eval`), security headers, admin HTML sanitised on save, rate limiting on redirects and suggestions, and parameterised queries throughout.
